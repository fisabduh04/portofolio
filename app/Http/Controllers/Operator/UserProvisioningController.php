<?php

namespace App\Http\Controllers\Operator;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserProvisioningController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', User::class);
        $q = trim((string) $request->query('q', ''));

        $pegawais = Pegawai::query()
            ->with(['user', 'waliKelas' => fn ($query) => $query->where('is_active', true)->whereHas('tahun', fn ($year) => $year->aktif())->with('kelas'), 'jadwalPikets' => fn ($query) => $query->whereHas('tahun', fn ($year) => $year->aktif())])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($qq) use ($q) {
                    $qq->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('nuptk', 'like', "%{$q}%");
                });
            })
            ->when($request->filter_role, function ($query) use ($request) {
                $query->whereHas('user', function ($q) use ($request) {
                    $q->where('role', $request->filter_role);
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('operator.users.index', compact('pegawais', 'q'));
    }

    /**
     * Menyimpan Data User Baru (Create Account).
     */
    public function store(Request $request)
    {
        Gate::authorize('viewAny', User::class);
        $data = $request->validate([
            'pegawai_id' => ['required', 'integer', 'exists:pegawais,id'],
            'role' => ['required', 'in:'.implode(',', array_column(UserRole::cases(), 'value'))],
        ]);

        // CEK WEWENANG (Authorization)
        $targetRole = UserRole::from($data['role']);
        $myRole = $request->user()->role;

        // Jika Rank saya lebih kecil dari Rank yang mau dibuat, TOLAK.
        if (! $myRole->canAssign($targetRole)) {
            return back()->with('error', 'Anda tidak memiliki wewenang untuk membuat user dengan role lebih tinggi dari Anda.');
        }

        // Cek apakah pegawai ini sudah punya akun sebelumnya?
        $pegawai = Pegawai::findOrFail($data['pegawai_id']);

        if (User::where('pegawai_id', $pegawai->id)->exists()) {
            return back()
                ->withErrors(['pegawai_id' => 'Pegawai ini sudah memiliki akun user.'])
                ->withInput();
        }

        Validator::make(['email' => $pegawai->email], [
            'email' => ['required', 'email', 'max:255'],
        ], ['email.required' => 'Isi email pada data pegawai sebelum membuat akun.'])->validate();

        if (User::forLoginEmail($pegawai->email)->exists()) {
            throw ValidationException::withMessages(['email' => 'Email pegawai sudah digunakan oleh akun lain.']);
        }

        // Buat User Baru
        $user = User::create([
            'pegawai_id' => $pegawai->id,
            'name' => $pegawai->name ?? 'Pegawai',
            'email' => $pegawai->email,
            'password' => bcrypt(Str::random(40)),
            'role' => $data['role'],
            'is_active' => 0,
        ]);

        // Log aktivitas pembuatan user
        Log::info('User Provisioning - Akun baru dibuat oleh ID: '.auth()->id(), [
            'target_user_id' => $user->id,
            'role' => $user->role->value,
            'email' => $user->email,
        ]);

        return redirect()
            ->route('operator.users.index')
            ->with('success', "Akun {$user->role->label()} berhasil dibuat (Status: Nonaktif). Silakan aktifkan untuk mengirim email password.");
    }

    /**
     * Mengubah Status Aktif/Nonaktif (Switch ON/OFF).
     */
    public function toggleActive(User $user)
    {
        // 1. Cek Policy: Apakah saya boleh mengelola user ini?
        if (Gate::denies('toggleStatus', $user)) {
            return back()->with('error', 'Tindakan Ditolak: Anda tidak memiliki akses untuk mengubah status pengguna ini.');
        }

        // Simpan status lama untuk pengecekan
        $wasInactive = (int) $user->is_active === 0;

        // Update status kebalikan (Toggle)
        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        // JIKA status berubah jadi AKTIF, kirim email reset password
        if ($wasInactive && (int) $user->is_active === 1) {
            try {
                $status = Password::sendResetLink(['email' => $user->email]);

                if ($status !== Password::RESET_LINK_SENT) {
                    return back()->with('success', 'Akun aktif, namun gagal mengirim email reset password. Silakan coba fitur "Resend Reset".');
                }

                return back()->with('success', 'Akun diaktifkan! Link atur password telah dikirim ke email pegawai.');
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Aktivasi User - Gagal mengirim email: '.$e->getMessage());

                return back()->with('warning', 'Akun berhasil diaktifkan, namun sistem gagal mengirim email reset password. Pastikan konfigurasi SMTP email (.env) sudah benar.');
            }
        }

        // Log perubahan status
        Log::info('User Provisioning - Status user diperbarui oleh ID: '.auth()->id(), [
            'target_user_id' => $user->id,
            'is_active' => $user->is_active,
        ]);

        return back()->with('success', 'Status akun berhasil diperbarui.');
    }

    /**
     * Mengubah Role (Jabatan) User.
     */
    public function updateRole(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => ['required', 'in:'.implode(',', array_column(UserRole::cases(), 'value'))],
        ]);

        // 1. Cek Policy Dasar: Boleh gak saya edit user ini?
        if (Gate::denies('updateRole', $user)) {
            return back()->with('error', 'Tindakan Ditolak: Anda tidak bisa mengubah role pengguna ini.');
        }

        // 2. Cek Policy Lanjutan: Boleh gak saya mengangkat dia ke role baru ini?
        $newRole = UserRole::from($data['role']);
        $myRole = $request->user()->role;

        if (! $myRole->canAssign($newRole)) {
            return back()->with('error', 'Tindakan Ditolak: Anda tidak bisa menaikkan role ke tingkat yang lebih tinggi dari Anda.');
        }

        $user->update(['role' => $data['role']]);

        return back()->with('success', 'Role pengguna berhasil diperbarui.');
    }

    /**
     * Mengirim Ulang Link Reset Password.
     */
    public function resendReset(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = Auth::createUserProvider(config('auth.guards.'.config('fortify.guard').'.provider'))
            ->retrieveByCredentials($request->only('email'));
        abort_unless($user, 404);

        // Security Check
        if (Gate::denies('manage', $user)) {
            return back()->with('error', 'Anda tidak berwenang mengelola pengguna ini.');
        }

        // Pastikan akun aktif dulu
        if (! $user->is_active) {
            return back()->with('warning', 'Akun masih nonaktif. Harap aktifkan terlebih dahulu.');
        }

        // Kirim Email via Laravel Fortify/Password Broker
        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            return back()->with('error', 'Gagal mengirim link reset. Periksa konfigurasi email.');
        }

        return back()->with('success', 'Link reset password berhasil dikirim ulang.');
    }
}
