<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePasswordRecoveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['email' => ['required', 'string', 'email', 'max:255']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['email.required' => 'Isi alamat email Anda.', 'email.email' => 'Masukkan alamat email yang valid.', 'email.max' => 'Email maksimal 255 karakter.'];
    }
}
