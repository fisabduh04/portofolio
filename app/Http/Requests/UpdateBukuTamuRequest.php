<?php

namespace App\Http\Requests;

class UpdateBukuTamuRequest extends StoreBukuTamuRequest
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
        $rules = parent::rules();
        unset($rules['submission_key'], $rules['consent'], $rules['photo_consent'], $rules['foto'], $rules['website'], $rules['signature_consent']);
        unset($rules['guardian_signature_consent']);

        return [...$rules, 'jenis' => ['required', \Illuminate\Validation\Rule::in([$this->route('bukuTamu')->jenis])],
            'version' => ['required', 'integer', 'min:0'], 'foto' => ['prohibited'], 'signature' => ['prohibited'], 'guardian_signature' => ['prohibited']];
    }

    public function after(): array
    {
        return [];
    }
}
