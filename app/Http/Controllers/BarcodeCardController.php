<?php

namespace App\Http\Controllers;

use App\Http\Requests\PrintBarcodeCardsRequest;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\Tahun;
use App\Services\BarcodeSecurityService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class BarcodeCardController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'tahun_id' => ['sometimes', 'nullable', 'integer', 'exists:tahuns,id,isActive,1'],
            'kelas_id' => ['sometimes', 'nullable', 'integer', 'exists:kelas,id'],
        ], ['tahun_id.exists' => 'Pilih tahun ajaran/semester yang aktif.']);
        $years = Tahun::aktif()->orderByDesc('id')->get();
        $yearId = $data['tahun_id'] ?? $years->first()?->id;
        $classId = $data['kelas_id'] ?? null;
        $students = $yearId && $classId ? $this->students((int) $yearId, (int) $classId)->orderBy('nama')->paginate(200)->withQueryString() : null;

        return view('siswa.barcode-cards', [
            'years' => $years, 'classes' => Kelas::orderBy('kelas')->get(),
            'yearId' => $yearId, 'classId' => $classId, 'students' => $students,
        ]);
    }

    public function print(PrintBarcodeCardsRequest $request, BarcodeSecurityService $security): View
    {
        $data = $request->validated();
        $students = $this->students((int) $data['tahun_id'], (int) $data['kelas_id'])
            ->whereKey($data['siswa_ids'])->orderBy('nama')->get();
        if ($students->count() !== count($data['siswa_ids'])) {
            throw ValidationException::withMessages(['siswa_ids' => 'Sebagian siswa tidak aktif atau bukan anggota kelas/periode yang dipilih.']);
        }
        $writer = new Writer(new ImageRenderer(new RendererStyle(240, 4), new SvgImageBackEnd));
        $cards = $students->map(function (Siswa $student) use ($writer, $security): array {
            try {
                $payload = $security->generatePayload($student->nipd);
            } catch (InvalidArgumentException $exception) {
                throw ValidationException::withMessages(['siswa_ids' => 'Periksa NIPD siswa '.$student->nama.': '.$exception->getMessage()]);
            }

            return ['student' => $student, 'qr' => 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($payload))];
        });

        return view('siswa.barcode-cards-print', ['cards' => $cards, 'kelas' => Kelas::findOrFail($data['kelas_id'])]);
    }

    private function students(int $yearId, int $classId): Builder
    {
        return Siswa::query()->where('aktif', 'Aktif')->whereHas('KelasSiswa', fn (Builder $query) => $query
            ->where('tahun_id', $yearId)->where('kelas_id', $classId)
            ->where(fn (Builder $query) => $query->whereNull('ket')->orWhere('ket', 'aktif')));
    }
}
