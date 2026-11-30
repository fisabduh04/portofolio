<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\User;
use App\Notifications\AccountEmailChangeNotice;
use App\Notifications\ConfirmAccountEmailChange;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use stdClass;
use Throwable;

class AccountEmailChangeService
{
    public function request(User $actor, Pegawai $employee, string $email, #[\SensitiveParameter] ?string $currentPassword): string
    {
        $actor = $actor->fresh();
        $target = $employee->user()->firstOrFail();
        Gate::forUser($actor)->authorize('manage', $target);
        $key = 'account-email-password:'.$actor->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['current_password' => 'Terlalu banyak percobaan. Tunggu satu menit sebelum mencoba lagi.']);
        }
        RateLimiter::hit($key, 60);
        if (! is_string($currentPassword) || ! Hash::check($currentPassword, $actor->password)) {
            throw ValidationException::withMessages(['current_password' => 'Masukkan password akun pengelola Anda yang benar untuk mengubah email login.']);
        }
        RateLimiter::clear($key);
        $mailKey = 'account-email-requests:'.$actor->id;
        if (RateLimiter::tooManyAttempts($mailKey, 10)) {
            throw ValidationException::withMessages(['email' => 'Batas pengajuan perubahan email tercapai. Coba lagi nanti.']);
        }
        $email = strtolower(trim($email));
        $root = rtrim((string) config('app.url'), '/');
        if (! in_array(parse_url($root, PHP_URL_SCHEME), ['https', 'http'], true)
            || (! app()->environment(['local', 'testing']) && parse_url($root, PHP_URL_SCHEME) !== 'https')) {
            throw new \LogicException('APP_URL untuk konfirmasi email harus memakai alamat HTTPS aplikasi.');
        }

        return DB::transaction(function () use ($actor, $employee, $email, $root, $mailKey): string {
            $employee = Pegawai::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            $target = $employee->user()->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('manage', $target);
            Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($target->id)]])->validate();
            if ($employee->email !== $target->email) {
                throw ValidationException::withMessages(['email' => 'Data email akun belum sinkron. Hubungi administrator sebelum mengubah email.']);
            }
            if ($email === $target->email) {
                throw ValidationException::withMessages(['email' => 'Email baru harus berbeda dari email login saat ini.']);
            }
            DB::table('account_email_changes')->where('user_id', $target->id)
                ->whereNull('confirmed_at')->whereNull('cancelled_at')->update(['cancelled_at' => now(), 'updated_at' => now()]);
            $id = (string) Str::uuid();
            $token = bin2hex(random_bytes(32));
            DB::table('account_email_changes')->insert([
                'id' => $id, 'user_id' => $target->id, 'requested_by' => $actor->id,
                'old_email' => $target->email, 'new_email' => $email, 'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes(30), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $url = $root.route('account-email.confirm', ['change' => $id, 'token' => $token], false);
            $oldEmail = $target->email;
            RateLimiter::hit($mailKey, 3600);
            $userId = $target->id;
            $actorId = $actor->id;
            DB::afterCommit(function () use ($id, $url, $email, $oldEmail, $userId, $actorId): void {
                Log::info('Perubahan email akun diajukan', ['change_id' => $id, 'user_id' => $userId, 'actor_id' => $actorId]);
                $this->send($email, new ConfirmAccountEmailChange($url), $id);
                $this->send($oldEmail, new AccountEmailChangeNotice($email), $id);
            });

            return $id;
        });
    }

    public function pending(string $id, #[\SensitiveParameter] string $token): stdClass
    {
        $change = DB::table('account_email_changes')->where('id', $id)->first();
        $this->validateToken($change, $token);

        return $change;
    }

    public function confirm(string $id, #[\SensitiveParameter] string $token): User
    {
        $initial = $this->pending($id, $token);

        return DB::transaction(function () use ($initial, $id, $token): User {
            $account = User::findOrFail($initial->user_id);
            abort_unless($account->pegawai_id !== null, 404);
            $employee = Pegawai::whereKey($account->pegawai_id)->lockForUpdate()->firstOrFail();
            $account = User::whereKey($account->id)->lockForUpdate()->firstOrFail();
            $change = DB::table('account_email_changes')->where('id', $id)->lockForUpdate()->first();
            $this->validateToken($change, $token);
            abort_unless($account->email === $change->old_email && $employee->email === $change->old_email, 404);
            $actor = User::find($change->requested_by);
            abort_unless($actor && Gate::forUser($actor)->allows('manage', $account), 403);
            $employee->applyConfirmedLoginEmail($change->new_email);
            $account->refresh()->forceFill(['email_verified_at' => now(), 'remember_token' => Str::random(60)])->save();
            Password::broker(config('fortify.passwords'))->deleteToken($account);
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $account->id)->delete();
            }
            DB::table('account_email_changes')->where('id', $id)->update(['confirmed_at' => now(), 'updated_at' => now()]);
            DB::afterCommit(function () use ($change, $id): void {
                Log::info('Perubahan email akun dikonfirmasi', ['change_id' => $id, 'user_id' => $change->user_id]);
                $this->send($change->old_email, new AccountEmailChangeNotice($change->new_email, true), $id);
            });

            return $account;
        });
    }

    private function validateToken(?stdClass $change, #[\SensitiveParameter] string $token): void
    {
        abort_unless($change && strlen($token) === 64 && hash_equals($change->token_hash, hash('sha256', $token))
            && $change->confirmed_at === null && $change->cancelled_at === null && Carbon::parse($change->expires_at)->isFuture(), 404);
    }

    private function send(string $email, \Illuminate\Notifications\Notification $notification, string $id): void
    {
        try {
            Notification::route('mail', $email)->notify($notification);
        } catch (Throwable $exception) {
            Log::warning('Pemberitahuan perubahan email belum terkirim', ['change_id' => $id, 'exception_type' => $exception::class]);
        }
    }
}
