<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGoogleDriveSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-google-drive-settings') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'account_email' => ['required', 'email', 'max:254'],
            'client_id' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._-]+$/'],
            'client_secret' => ['nullable', 'string', 'max:2048', 'regex:/^\S+$/u'],
            'redirect_uri' => ['prohibited'], 'refresh_token' => ['prohibited'],
            'access_token' => ['prohibited'], 'folder_id' => ['prohibited'], 'account_id' => ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'account_email.*' => 'Isi alamat email akun Google sekolah yang valid.',
            'client_id.*' => 'Isi Client ID yang valid dari Google Cloud.',
            'client_secret.*' => 'Client Secret harus berupa teks tanpa spasi, maksimal 2048 karakter.',
            '*.prohibited' => 'Pengaturan ini dikelola otomatis dan tidak dapat dikirim melalui formulir.',
        ];
    }
}
