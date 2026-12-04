@props(['document', 'trash' => false])
@php
    $ready = !$trash && $document->status === 'ready';
    $label = $trash ? 'Di sampah' : match ($document->status) { 'ready' => 'Siap dibuka', 'failed' => 'Perlu diperiksa', default => 'Unggahan belum selesai' };
@endphp
<span role="img" aria-label="{{ $label }}" title="{{ $label }}" class="inline-flex rounded-full p-1.5 {{ $ready ? 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">
    <svg class="h-4 w-4" aria-hidden="true" fill="none" viewBox="0 0 24 24">
        @if($ready)<path stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="m8 12 3 3 5-6m5 3a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        @else<path stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01m9-4a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />@endif
    </svg>
</span>
