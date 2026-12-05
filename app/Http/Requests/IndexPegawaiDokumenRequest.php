<?php

namespace App\Http\Requests;

class IndexPegawaiDokumenRequest extends IndexDokumenRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageDocuments', $this->route('pegawai')) ?? false;
    }
}
