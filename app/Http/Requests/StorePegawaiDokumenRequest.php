<?php

namespace App\Http\Requests;

use App\Models\Dokumen;
use Illuminate\Validation\Rule;

class StorePegawaiDokumenRequest extends StoreDokumenRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageDocuments', $this->route('pegawai')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'jenis_dokumen' => ['required', Rule::in(array_keys(Dokumen::EMPLOYEE_NAMES))],
            'judul_lainnya' => ['exclude_unless:jenis_dokumen,lainnya', 'required', 'string', 'max:150'],
            'file' => parent::rules()['file'],
            'judul' => ['prohibited'], 'kategori' => ['prohibited'],
            'owner_id' => ['prohibited'], 'owner_type' => ['prohibited'],
            'siswa_id' => ['prohibited'], 'pegawai_id' => ['prohibited'],
            'disk' => ['prohibited'], 'path' => ['prohibited'], 'storage_file_id' => ['prohibited'],
            'uploaded_by' => ['prohibited'], 'status' => ['prohibited'],
        ];
    }

    /** @return array{judul: string, kategori: string} */
    public function documentMetadata(): array
    {
        $data = $this->validated();
        $name = Dokumen::EMPLOYEE_NAMES[$data['jenis_dokumen']];

        return [
            'judul' => $data['jenis_dokumen'] === 'lainnya' ? $data['judul_lainnya'] : $name['label'],
            'kategori' => $name['category'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'jenis_dokumen.required' => 'Pilih nama dokumen.',
            'jenis_dokumen.in' => 'Pilih nama dokumen yang tersedia atau Lainnya.',
            'judul_lainnya.required' => 'Isi nama dokumen untuk pilihan Lainnya.',
            'judul_lainnya.string' => 'Nama dokumen harus berupa teks.',
            'judul_lainnya.max' => 'Nama dokumen maksimal 150 karakter.',
            '*.prohibited' => 'Pemilik dan informasi penyimpanan ditentukan otomatis oleh aplikasi.',
        ];
    }
}
