<x-layout.layout>
    <x-breadcrumb :breadcrumbs="[
        ['name' => 'Home', 'href' => route('dashboard.index')],
        ['name' => 'Pengaturan', 'href' => '#'],
        ['name' => 'Google Drive', 'href' => route('settings.google-drive.edit')],
    ]" />

    <div class="mx-auto mt-4 max-w-4xl space-y-6">
        <header>
            <h1 class="text-2xl font-semibold text-heading">Google Drive</h1>
            <p class="mt-2 text-sm leading-6 text-body">Atur penyimpanan arsip untuk sekolah ini. Akun Google dihubungkan melalui persetujuan Google; aplikasi tidak meminta password Google.</p>
        </header>

        @if(session('error') || $errors->any() || $settingsError)
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-gray-800 dark:text-red-300">
                @if($settingsError)<p>{{ $settingsError }}</p>@endif
                @if(session('error'))<p>{{ session('error') }}</p>@endif
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        @if(!$settingsError)
            <section aria-labelledby="drive-status-heading" class="rounded-xl border border-default bg-neutral-primary-soft p-5 shadow-xs sm:p-6">
                <h2 id="drive-status-heading" class="text-lg font-semibold text-heading">Status koneksi</h2>
                <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-body">Kondisi</dt>
                        <dd class="mt-1 font-medium text-heading">
                            @if(!$configured) Belum disiapkan
                            @elseif(!$connected) Belum dihubungkan atau pengaturan tidak cocok
                            @elseif(!$lastCheck) Izin tersimpan — belum diperiksa
                            @elseif($lastCheck['status'] === 'ok') Pemeriksaan terakhir berhasil
                            @else Perlu diperiksa kembali
                            @endif
                        </dd>
                    </div>
                    <div><dt class="text-body">Akun yang terhubung</dt><dd class="mt-1 break-all font-medium text-heading">{{ $connection['account_email'] ?: 'Belum ada akun' }}</dd></div>
                    <div class="sm:col-span-2">
                        <dt class="text-body">Pemeriksaan terakhir</dt>
                        <dd class="mt-1 text-heading">
                            @if($lastCheck)
                                <time datetime="{{ $lastCheck['checked_at'] }}">{{ \Illuminate\Support\Carbon::parse($lastCheck['checked_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</time>
                                <p class="mt-1 leading-6">{{ $lastCheck['message'] }}</p>
                            @else
                                Belum ada hasil pemeriksaan. Gunakan tombol Periksa koneksi untuk menguji akses saat ini.
                            @endif
                        </dd>
                    </div>
                </dl>
                <div class="mt-5 flex flex-wrap gap-3">
                    @if($configured)
                        <form method="POST" action="{{ route('google-drive.connect') }}">
                            @csrf
                            <input type="hidden" name="from_settings" value="1">
                            <x-btn type="submit" :text="$connection['saved'] ? 'Hubungkan ulang' : 'Hubungkan Google Drive'" />
                        </form>
                        <form method="POST" action="{{ route('settings.google-drive.check') }}">
                            @csrf
                            <x-btn type="submit" color="light" text="Periksa koneksi" :disabled="!$connected" />
                        </form>
                    @endif
                    <x-btn :href="route('dokumen.index')" color="light" text="Buka arsip dokumen" />
                </div>
                <p class="mt-4 text-xs leading-5 text-body">Pemeriksaan hanya membaca identitas akun dan akses folder arsip. Hasil menunjukkan keadaan pada waktu pemeriksaan, bukan jaminan koneksi akan selalu tersedia.</p>
            </section>

            <details class="rounded-xl border border-default bg-neutral-primary-soft p-5 shadow-xs sm:p-6" @if(!$configured || $errors->any()) open @endif>
                <summary class="min-h-11 cursor-pointer text-lg font-semibold text-heading">Pengaturan awal</summary>
                <p class="mt-3 text-sm leading-6 text-body">Diisi saat pemasangan atau pembaruan kredensial. Jika belum pernah disimpan di sini, aplikasi tetap memakai konfigurasi server yang sudah ada.</p>
                @if($connection['saved'])
                    <p class="mt-3 rounded-lg bg-neutral-secondary-soft p-3 text-sm leading-6 text-body">Akun dan Client ID terikat pada arsip yang sudah ada. Pemindahan ke akun atau aplikasi OAuth lain memerlukan penanganan arsip oleh administrator server.</p>
                @endif
                <form method="POST" action="{{ route('settings.google-drive.update') }}" class="mt-5 space-y-5" autocomplete="off">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="drive-account-email" class="mb-2 block text-sm font-medium text-heading">Email Google sekolah</label>
                        <input id="drive-account-email" name="account_email" type="email" maxlength="254" required value="{{ old('account_email', $configuration['account_email']) }}" @readonly($connection['saved']) class="searchable-select-control">
                    </div>
                    <div>
                        <label for="drive-client-id" class="mb-2 block text-sm font-medium text-heading">Client ID</label>
                        <input id="drive-client-id" name="client_id" type="text" maxlength="255" required value="{{ old('client_id', $configuration['client_id']) }}" @readonly($connection['saved']) class="searchable-select-control">
                    </div>
                    <div>
                        <label for="drive-client-secret" class="mb-2 block text-sm font-medium text-heading">Client Secret</label>
                        <input id="drive-client-secret" name="client_secret" type="password" maxlength="2048" autocomplete="new-password" aria-describedby="drive-secret-help" @required(!$configuration['has_secret']) class="searchable-select-control">
                        <p id="drive-secret-help" class="mt-2 text-xs leading-5 text-body">{{ $configuration['has_secret'] ? 'Rahasia sudah tersedia. Kosongkan untuk mempertahankannya; isi hanya jika memperbarui Client Secret.' : 'Masukkan Client Secret dari konfigurasi OAuth Google Cloud.' }} Nilainya tidak ditampilkan kembali.</p>
                    </div>
                    <div>
                        <label for="drive-callback" class="mb-2 block text-sm font-medium text-heading">Alamat callback untuk Google Cloud</label>
                        <input id="drive-callback" type="url" readonly value="{{ $configuration['redirect_uri'] }}" aria-describedby="drive-callback-help" class="searchable-select-control">
                        <p id="drive-callback-help" class="mt-2 text-xs leading-5 text-body">Salin alamat lengkap ini ke Authorized redirect URIs pada OAuth client. Jika alamat masih localhost atau domain sekolah lain, administrator server perlu memperbaiki alamat aplikasi terlebih dahulu.</p>
                    </div>
                    <x-btn type="submit" text="Simpan pengaturan" />
                </form>
            </details>

            <section aria-labelledby="drive-guide-heading" class="rounded-xl border border-default bg-neutral-primary-soft p-5 shadow-xs sm:p-6">
                <h2 id="drive-guide-heading" class="text-lg font-semibold text-heading">Panduan pemasangan</h2>
                <ol class="mt-4 list-decimal space-y-3 pl-5 text-sm leading-6 text-body">
                    <li>Siapkan proyek Google Cloud sekolah, aktifkan Google Drive API, dan buat OAuth client untuk aplikasi web.</li>
                    <li>Daftarkan alamat callback di atas pada OAuth client, lalu simpan email sekolah, Client ID, dan Client Secret di Pengaturan awal.</li>
                    <li>Klik Hubungkan Google Drive, pilih akun sekolah yang sama, dan berikan izin penyimpanan arsip.</li>
                    <li>Setelah kembali ke halaman ini, klik Periksa koneksi. Jika berhasil, buka arsip dokumen untuk melanjutkan pekerjaan.</li>
                </ol>
                <p class="mt-4 text-sm leading-6 text-body">Untuk pemakaian berkelanjutan, selesaikan persyaratan Google Cloud dan periksa status publikasi OAuth. Mode External / Testing dapat menyebabkan izin berkelanjutan berakhir setelah tujuh hari. Status tersebut diperiksa di Google Cloud, bukan dideteksi otomatis oleh aplikasi ini.</p>
                <p class="mt-3 text-sm leading-6 text-body">Menghubungkan ulang akun yang sama memperbarui izin. Mengganti akun Google tidak otomatis memindahkan dokumen lama.</p>
                <dl class="mt-5 space-y-3 text-sm">
                    <div><dt class="font-medium text-heading">Application home page</dt><dd class="break-all text-body"><a href="{{ route('public.about') }}" class="underline underline-offset-4">{{ route('public.about') }}</a></dd></div>
                    <div><dt class="font-medium text-heading">Privacy policy</dt><dd class="break-all text-body"><a href="{{ route('public.privacy') }}" class="underline underline-offset-4">{{ route('public.privacy') }}</a></dd></div>
                    <div><dt class="font-medium text-heading">Terms of service</dt><dd class="break-all text-body"><a href="{{ route('public.terms') }}" class="underline underline-offset-4">{{ route('public.terms') }}</a></dd></div>
                </dl>
            </section>
        @endif
    </div>
</x-layout.layout>
