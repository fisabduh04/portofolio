<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IndexBukuTamuRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-buku-tamu') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'jenis' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Models\BukuTamu::TYPES))],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'search' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Models\BukuTamu::CATEGORIES))],
            'status' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Models\BukuTamu::STATUSES))],
            'format' => ['nullable', 'in:xlsx,print'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'jenis' => $this->input('jenis', 'umum'),
            'start_date' => $this->input('start_date') ?: now()->startOfMonth()->toDateString(),
            'end_date' => $this->input('end_date') ?: now()->toDateString(),
        ]);
    }
}
