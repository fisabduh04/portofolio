<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBarcodeBatchRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) ($this->user()?->is_active && $this->user()->pegawai_id && $this->user()->isPiketToday());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'scans' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'scans.*' => ['required', 'array:local_id,barcode,device_id,actor_id,scanned_at,type'],
            'scans.*.local_id' => ['required', 'uuid', 'distinct'],
            'scans.*.barcode' => ['required', 'string', 'max:100'],
            'scans.*.device_id' => ['required', 'uuid'],
            'scans.*.actor_id' => ['required', 'integer', Rule::in([$this->user()?->id])],
            'scans.*.scanned_at' => ['required', 'date', 'max:40'],
            'scans.*.type' => ['required', Rule::in(['masuk', 'pulang'])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'scans.max' => 'Maksimal 20 pemindaian per pengiriman.',
            'scans.*.actor_id.in' => 'Operator antrean berbeda. Masuk kembali menggunakan akun pemindai semula.',
            'scans.*.local_id.distinct' => 'ID pemindaian dalam satu pengiriman harus berbeda.',
            'scans.*.scanned_at.date' => 'Waktu pemindaian tidak valid.',
        ];
    }
}
