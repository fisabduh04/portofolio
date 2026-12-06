@props(['document', 'student' => null, 'employee' => null, 'trash' => false])
@php
    $parameters = $student ? ['siswa' => $student, 'document' => $document] : ($employee ? ['pegawai' => $employee, 'document' => $document] : $document);
    $prefix = $student ? 'siswa.dokumen.' : ($employee ? 'pegawai.dokumen.' : 'dokumen.');
    $ownerName = $student ? $student->nama : ($employee ? $employee->name : ($document->siswa?->nama ?? $document->pegawai?->name));
    $ownerId = $student ? $student->nipd : ($employee ? $employee->nuptk : ($document->siswa?->nipd ?? $document->pegawai?->nuptk));
@endphp
<div class="flex flex-nowrap items-center gap-1">
    @if($trash)
        <form method="POST" action="{{ route($prefix.'restore', $parameters) }}" @if($student) data-student-document-action data-confirm="Pulihkan dokumen ini?" @elseif($employee) data-employee-document-action data-confirm="Pulihkan dokumen ini?" @else data-document-confirm="Pulihkan dokumen ini?" @endif>
            @csrf
            <x-btn type="submit" icon="export" variant="ghost" size="sm" aria-label="Pulihkan dokumen" title="Pulihkan dokumen"><span class="sr-only">Pulihkan</span></x-btn>
        </form>
        @can('forceDelete', $document)
            <form method="POST" action="{{ route($prefix.'force-delete', $parameters) }}" @if($student) data-student-document-action @elseif($employee) data-employee-document-action @endif
                data-permanent-delete
                @if($student || $employee) data-confirm="Hapus permanen dokumen ini dari aplikasi dan Google Drive? Tindakan ini tidak dapat dibatalkan."
                @else data-document-confirm="Hapus permanen dokumen ini dari aplikasi dan Google Drive? Tindakan ini tidak dapat dibatalkan." @endif>
                @csrf @method('DELETE')
                <input type="hidden" name="confirm_permanent" value="1">
                <x-btn type="submit" icon="trash" color="red" variant="ghost" size="sm" aria-label="Hapus permanen dokumen" title="Hapus permanen dari aplikasi dan Google Drive"><span class="sr-only">Hapus permanen</span></x-btn>
            </form>
        @endcan
    @else
        @if($document->status === 'ready')
            <x-btn icon="eye" variant="ghost" size="sm" aria-label="Pratinjau dokumen" title="Pratinjau dokumen"
                data-document-preview-url="{{ route($prefix.'preview', $parameters) }}" data-preview-download="{{ route($prefix.'download', $parameters) }}"
                data-preview-title="{{ $document->judul }}" data-preview-file="{{ $document->original_name }}" data-preview-owner="{{ $ownerName }}" data-preview-identity="{{ $ownerId }}"
                data-preview-size="{{ number_format($document->size_bytes / 1024, 1) }} KB" data-preview-type="{{ strtoupper($document->extension) }}" data-preview-date="{{ $document->created_at->format('d/m/Y H:i') }}" data-preview-uploader="{{ $document->uploader?->name }}"
                aria-haspopup="dialog" aria-controls="document-preview"><span class="sr-only">Pratinjau</span></x-btn>
            <x-btn :href="route($prefix.'download', $parameters)" icon="import" variant="ghost" size="sm" aria-label="Unduh dokumen" title="Unduh dokumen"><span class="sr-only">Unduh</span></x-btn>
            @if($student)
                <x-btn icon="pencil" variant="ghost" size="sm" data-student-document-edit data-document-title="{{ $document->judul }}" data-update-url="{{ route($prefix.'update', $parameters) }}" aria-controls="student-document-editor" aria-expanded="false" aria-label="Ubah nama dokumen" title="Ubah nama dokumen"><span class="sr-only">Ubah</span></x-btn>
            @elseif($employee)
                <x-btn icon="pencil" variant="ghost" size="sm" data-employee-document-edit data-document-title="{{ $document->judul }}" data-update-url="{{ route($prefix.'update', $parameters) }}" aria-controls="employee-document-editor" aria-expanded="false" aria-label="Ubah nama dokumen" title="Ubah nama dokumen"><span class="sr-only">Ubah</span></x-btn>
            @else
                <x-btn :href="route('dokumen.edit', $document)" icon="pencil" variant="ghost" size="sm" aria-label="Ubah informasi dokumen" title="Ubah informasi dokumen"><span class="sr-only">Ubah</span></x-btn>
            @endif
        @else
            <form method="POST" action="{{ route($prefix.'recover', $parameters) }}" @if($student) data-student-document-action @elseif($employee) data-employee-document-action @endif>
                @csrf
                <x-btn type="submit" icon="eye" variant="ghost" size="sm" aria-label="Periksa ulang dokumen" title="Periksa ulang dokumen"><span class="sr-only">Periksa ulang</span></x-btn>
            </form>
        @endif
        <form method="POST" action="{{ route($prefix.'destroy', $parameters) }}" @if($student) data-student-document-action data-confirm="Pindahkan dokumen ini ke sampah? Dokumen masih dapat dipulihkan." @elseif($employee) data-employee-document-action data-confirm="Pindahkan dokumen ini ke sampah? Dokumen masih dapat dipulihkan." @else data-document-confirm="Pindahkan dokumen ini ke sampah? Dokumen masih dapat dipulihkan." @endif>
            @csrf @method('DELETE')
            <x-btn type="submit" icon="trash" color="red" variant="ghost" size="sm" aria-label="Hapus dokumen" title="Pindahkan ke sampah"><span class="sr-only">Hapus</span></x-btn>
        </form>
    @endif
</div>
