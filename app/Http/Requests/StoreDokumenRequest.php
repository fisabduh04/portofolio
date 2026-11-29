<?php

namespace App\Http\Requests;

use App\Models\Dokumen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StoreDokumenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Dokumen::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(array_keys(Dokumen::CATEGORIES))],
            'owner_type' => ['required', Rule::in(['siswa', 'pegawai'])],
            'owner_id' => ['required', 'integer', Rule::exists($this->input('owner_type') === 'pegawai' ? 'pegawais' : 'siswas', 'id')],
            'file' => ['required', File::types(['jpg', 'jpeg', 'png', 'webp', 'pdf'])->max(5120), 'extensions:jpg,jpeg,png,webp,pdf'],
            'siswa_id' => ['prohibited'], 'pegawai_id' => ['prohibited'],
            'disk' => ['prohibited'], 'path' => ['prohibited'], 'storage_file_id' => ['prohibited'],
            'uploaded_by' => ['prohibited'], 'status' => ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'judul.required' => 'Isi judul dokumen.', 'judul.max' => 'Judul maksimal 150 karakter.',
            'kategori.*' => 'Pilih kategori dokumen yang tersedia.',
            'owner_type.*' => 'Pilih pemilik siswa atau pegawai.',
            'owner_id.required' => 'Pilih pemilik dokumen dari hasil pencarian.',
            'owner_id.integer' => 'Pemilik dokumen tidak valid.', 'owner_id.exists' => 'Pemilik dokumen tidak ditemukan.',
            'file.required' => 'Pilih berkas yang akan diunggah.',
            'file.uploaded' => 'Berkas gagal diterima. Periksa koneksi dan batas ukuran unggahan pada server.',
            'file.mimes' => 'Berkas harus berupa JPG, PNG, WebP, atau PDF.',
            'file.extensions' => 'Ekstensi berkas harus JPG, JPEG, PNG, WebP, atau PDF.',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
            '*.prohibited' => 'Informasi penyimpanan dan pemilik ditentukan oleh aplikasi.',
        ];
    }
}
