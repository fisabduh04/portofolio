<?php

namespace App\Http\Requests;

use App\Models\Dokumen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDokumenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('dokumen')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(array_keys(Dokumen::CATEGORIES))],
            'file' => ['prohibited'], 'owner_type' => ['prohibited'], 'owner_id' => ['prohibited'],
            'siswa_id' => ['prohibited'], 'pegawai_id' => ['prohibited'],
            'disk' => ['prohibited'], 'path' => ['prohibited'], 'storage_file_id' => ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'judul.required' => 'Isi judul dokumen.', 'judul.max' => 'Judul maksimal 150 karakter.',
            'kategori.*' => 'Pilih kategori dokumen yang tersedia.',
            '*.prohibited' => 'Pemilik dan berkas tidak dapat diganti melalui formulir ini. Unggah sebagai dokumen baru.',
        ];
    }
}
