<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ForceDeleteDokumenRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = $this->route('document') ?? $this->route('dokumen');

        return $document instanceof \App\Models\Dokumen && ($this->user()?->can('forceDelete', $document) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'confirm_permanent' => ['required', 'accepted'],
        ];
    }
}
