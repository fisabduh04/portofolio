<?php

namespace App\Http\Requests;

use App\Models\BukuTamu;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBukuTamuRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->routeIs('buku-tamu.public.store') || ($this->user()?->can('manage-buku-tamu') ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = $this->input('jenis');

        return [
            'jenis' => ['required', 'string', Rule::in(array_keys(BukuTamu::TYPES))],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(array_keys(BukuTamu::categoriesFor(is_string($type) ? $type : 'umum')))],
            'instansi' => ['required_if:jenis,dinas', 'prohibited_unless:jenis,dinas', 'nullable', 'string', 'max:200'],
            'alamat' => ['required_if:jenis,dinas', 'nullable', 'string', 'max:500'],
            'nama_wali' => ['required_if:jenis,bk', 'prohibited_unless:jenis,bk', 'nullable', 'string', 'max:150'],
            'kelas_siswa' => ['required_if:jenis,bk', 'prohibited_unless:jenis,bk', 'nullable', 'string', 'max:50'],
            'penerima' => ['required', Rule::in(array_keys(BukuTamu::RECIPIENTS))],
            'penerima_lainnya' => ['required_if:penerima,lainnya', 'exclude_unless:penerima,lainnya', 'nullable', 'string', 'max:150'],
            'telepon' => ['nullable', 'string', 'max:25', 'regex:/^[+0-9 ()-]{6,25}$/'],
            'asal' => ['nullable', 'string', 'max:200'],
            'tujuan' => ['nullable', 'string', 'max:150'],
            'pegawai_id' => ['prohibited'],
            'keperluan' => ['required', 'string', 'max:1000'],
            'jumlah_orang' => ['required', 'integer', 'between:1,100'],
            'catatan_petugas' => [Rule::prohibitedIf($this->routeIs('buku-tamu.public.store')), 'nullable', 'string', 'max:1000'],
            'submission_key' => ['required', 'uuid'],
            'consent' => ['required', 'accepted'],
            'photo_consent' => [Rule::excludeIf(! $this->hasFile('foto')), 'required', 'accepted'],
            'foto' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=2048,max_height=2048'],
            'signature' => ['nullable', 'string', 'max:100000'],
            'signature_consent' => [Rule::excludeIf(! filled($this->input('signature'))), 'required', 'accepted'],
            'guardian_signature' => ['prohibited_unless:jenis,bk', 'nullable', 'string', 'max:100000'],
            'guardian_signature_consent' => [Rule::excludeIf(! filled($this->input('guardian_signature'))), 'required', 'accepted'],
            'guardian_signature_file_id' => ['prohibited'], 'guardian_signature_status' => ['prohibited'], 'guardian_signature_size' => ['prohibited'],
            'guardian_signature_sha256' => ['prohibited'], 'guardian_signature_consent_at' => ['prohibited'],
            'signature_file_id' => ['prohibited'], 'signature_status' => ['prohibited'], 'signature_size' => ['prohibited'],
            'signature_sha256' => ['prohibited'], 'signature_consent_at' => ['prohibited'],
            'website' => ['nullable', 'string', 'max:0'],
            'status' => ['prohibited'], 'sumber' => ['prohibited'], 'created_by' => ['prohibited'],
            'received_by' => ['prohibited'], 'completed_by' => ['prohibited'], 'datang_at' => ['prohibited'],
            'diterima_at' => ['prohibited'], 'keluar_at' => ['prohibited'], 'public_id' => ['prohibited'],
            'photo_file_id' => ['prohibited'], 'photo_status' => ['prohibited'], 'photo_sha256' => ['prohibited'],
            'photo_size' => ['prohibited'], 'consent_at' => ['prohibited'], 'photo_consent_at' => ['prohibited'],
        ];
    }

    /** @return array<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->has('submission_key')) {
                return;
            }
            $keys = $this->session()->get('buku_tamu_keys', []);
            $issued = $keys[$this->input('submission_key')] ?? 0;
            if ($issued < now()->subHours(2)->timestamp) {
                $validator->errors()->add('submission_key', 'Formulir kedaluwarsa. Muat ulang halaman lalu kirim kembali.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'jenis.*' => 'Pilih jenis buku tamu yang tersedia.',
            'instansi.required_if' => 'Isi nama instansi untuk kunjungan dinas.',
            'alamat.required_if' => 'Isi alamat instansi untuk kunjungan dinas.',
            'nama_wali.required_if' => 'Isi nama wali siswa untuk kunjungan BK.',
            'kelas_siswa.required_if' => 'Isi kelas siswa untuk kunjungan BK.',
            'penerima.*' => 'Pilih penerima tamu yang tersedia.',
            'penerima_lainnya.required_if' => 'Tuliskan nama atau jabatan penerima lainnya.',
            'guardian_signature.*' => 'Tanda tangan wali tidak valid. Hapus lalu gambar ulang.',
            'guardian_signature_consent.*' => 'Pastikan wali menyetujui penyimpanan tanda tangannya.',
            'nama.required' => 'Isi nama tamu.', 'kategori.*' => 'Pilih kategori tamu yang tersedia.',
            'tujuan.required_without' => 'Isi nama atau unit yang dituju, atau pilih pegawai.',
            'pegawai_id.exists' => 'Pegawai tujuan tidak aktif atau tidak tersedia.',
            'keperluan.required' => 'Isi keperluan kunjungan.', 'jumlah_orang.*' => 'Jumlah pengunjung harus 1 sampai 100 orang.',
            'telepon.regex' => 'Nomor telepon tidak valid.', 'consent.*' => 'Konfirmasikan pemberitahuan penggunaan data kunjungan.',
            'photo_consent.*' => 'Foto hanya boleh diunggah dengan sepengetahuan dan persetujuan tamu.',
            'foto.*' => 'Foto harus JPG, PNG atau WebP, maksimal 2 MB dan 2048 × 2048 piksel.',
            'signature.*' => 'Tanda tangan tidak valid. Hapus lalu gambar ulang.',
            'signature_consent.*' => 'Pastikan tamu menyetujui penyimpanan tanda tangannya.',
            '*.prohibited' => 'Kolom internal ditentukan oleh sistem.', 'website.*' => 'Formulir tidak valid.',
        ];
    }
}
