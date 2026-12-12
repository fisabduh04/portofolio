<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PrintBarcodeCardsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-data-master') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tahun_id' => ['required', 'integer', 'exists:tahuns,id,isActive,1'],
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'siswa_ids' => ['required', 'array', 'min:1', 'max:200'],
            'siswa_ids.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['tahun_id.exists' => 'Pilih tahun ajaran/semester yang aktif.', 'siswa_ids.required' => 'Pilih setidaknya satu siswa.', 'siswa_ids.max' => 'Cetak maksimal 200 kartu dalam satu batch.'];
    }
}
