@props(['breadcrumbs', 'title' => null, 'hideTitle' => false])

<div class="mb-4 mt-1 min-w-0 col-span-full">
    <nav class="mb-3 min-w-0" aria-label="Breadcrumb">
        <ol class="flex min-w-0 flex-wrap items-center gap-x-1 gap-y-2 md:gap-x-2">
            @foreach ($breadcrumbs as $breadcrumb)
            <li class="inline-flex min-w-0 max-w-full items-center">
                {{-- separator --}}
                @if (!$loop->first)
                <div class="flex items-center">
                    <svg class="w-3.5 h-3.5 rtl:rotate-180 text-gray-500 dark:text-gray-400" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7"/></svg>
                </div>
                @endif

                @if (!$loop->last)
                <a href="{{ $breadcrumb['href'] }}" class="inline-flex min-w-0 items-center break-words text-sm font-medium text-gray-700 hover:text-blue-600 dark:text-gray-400 dark:hover:text-white {{ !$loop->first ? 'ms-1 md:ms-2' : '' }}">
                    @if ($loop->first)
                    <svg class="w-4 h-4 me-1.5 shrink-0" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4 12 8-8 8 8M6 10.5V19a1 1 0 0 0 1 1h3v-3a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v3h3a1 1 0 0 0 1-1v-8.5"/></svg>
                    @endif
                    <span class="min-w-0 break-words">{{ $breadcrumb['name'] }}</span>
                </a>
                @else
                <span class="ms-1 min-w-0 break-words text-sm font-medium text-gray-500 md:ms-2 dark:text-gray-400">
                    {{ $breadcrumb['name'] }}
                </span>
                @endif
            </li>
            @endforeach
        </ol>
    </nav>
    @if(!$hideTitle)
    <h1 class="break-words text-xl font-semibold text-gray-900 sm:text-2xl dark:text-white mt-1">
        {{ $title ?? end($breadcrumbs)['name'] }}
    </h1>
    @endif
</div>