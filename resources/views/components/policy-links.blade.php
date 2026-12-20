<nav aria-label="Informasi aplikasi" {{ $attributes->class(['flex flex-wrap items-center justify-center gap-x-5 gap-y-1 text-sm']) }}>
    <a href="{{ route('public.about') }}" class="inline-flex min-h-11 items-center rounded underline underline-offset-4 hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-600 dark:hover:text-blue-300">Tentang aplikasi</a>
    <a href="{{ route('public.privacy') }}" class="inline-flex min-h-11 items-center rounded underline underline-offset-4 hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-600 dark:hover:text-blue-300">Kebijakan privasi</a>
    <a href="{{ route('public.terms') }}" class="inline-flex min-h-11 items-center rounded underline underline-offset-4 hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-600 dark:hover:text-blue-300">Ketentuan layanan</a>
</nav>
