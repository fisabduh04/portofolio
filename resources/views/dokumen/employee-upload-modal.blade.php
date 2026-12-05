<x-modal.upload-dokumen id="employee-document-upload" :action="route('pegawai.dokumen.store', $pegawai)" :show-trigger="false"
    :description="'Dokumen untuk '.$pegawai->name" data-employee-document-upload>
    @include('dokumen.employee-document-fields', ['prefix' => 'employee-upload', 'names' => \App\Models\Dokumen::EMPLOYEE_NAMES])
    <p class="text-xs text-body">Gambar maksimal 2048 × 2048 piksel. Dokumen ini disimpan terpisah dari perubahan profil pegawai.</p>
</x-modal.upload-dokumen>
