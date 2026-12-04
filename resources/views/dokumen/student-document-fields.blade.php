@php
    $documentOptions = array_map(static fn (array $name): string => $name['label'], $names);
@endphp
<x-form.select :id="$prefix.'-name'" name="jenis_dokumen" label="Nama dokumen" placeholder="Pilih nama dokumen" :options="$documentOptions" required data-student-document-name />
<div data-student-document-other hidden>
    <label for="{{ $prefix }}-other-name" class="mb-2 block text-sm font-medium text-heading">Nama dokumen lainnya</label>
    <input id="{{ $prefix }}-other-name" name="judul_lainnya" type="text" maxlength="150" disabled placeholder="Contoh: Surat Keterangan Pindah"
        aria-describedby="{{ $prefix }}-other-help" class="block w-full rounded-base border border-default-medium bg-neutral-secondary-medium p-2.5 text-sm text-heading focus:border-blue-500 focus:ring-blue-500">
    <p id="{{ $prefix }}-other-help" class="mt-2 text-xs text-body">Maksimal 150 karakter.</p>
</div>
