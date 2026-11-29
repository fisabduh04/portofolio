<?php

namespace App\Http\Requests;

use App\Models\Dokumen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchDokumenOwnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Dokumen::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'owner_type' => ['required', Rule::in(['siswa', 'pegawai'])],
            'search' => ['required', 'string', 'min:2', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['owner_type.*' => 'Pilih siswa atau pegawai.', 'search.*' => 'Kata pencarian harus berisi 2 sampai 100 karakter.'];
    }
}
