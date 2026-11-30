<?php

namespace App\Http\Requests;

class UpdateSiswaDokumenRequest extends StoreSiswaDokumenRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('document')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...parent::rules(), 'file' => ['prohibited']];
    }
}
