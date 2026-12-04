<x-modal.upload-dokumen id="student-document-upload" :action="route('siswa.dokumen.store', $siswa)" :show-trigger="false"
    :description="'Dokumen untuk '.$siswa->nama" data-student-document-upload>
    @include('dokumen.student-document-fields', ['prefix' => 'student-upload', 'names' => \App\Models\Dokumen::STUDENT_NAMES])
    <p class="text-xs text-body">Gambar maksimal 2048 × 2048 piksel. Dokumen ini disimpan terpisah dari perubahan profil siswa.</p>
</x-modal.upload-dokumen>
