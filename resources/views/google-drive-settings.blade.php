<x-layout.layout>
    <div class="mx-auto w-full min-w-0 max-w-5xl">
        <x-breadcrumb :breadcrumbs="[
            ['name' => 'Home', 'href' => route('dashboard.index')],
            ['name' => 'Pengaturan', 'href' => '#'],
            ['name' => 'Google Drive', 'href' => route('settings.google-drive.edit')],
        ]" />

        <div class="space-y-5">
            <p class="max-w-2xl text-sm leading-6 text-body">Kelola koneksi akun sekolah untuk menyimpan arsip dokumen.</p>

            @if(session('error') || $errors->any() || $settingsError)
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-gray-800 dark:text-red-300">
                    @if($settingsError)<p>{{ $settingsError }}</p>@endif
                    @if(session('error'))<p>{{ session('error') }}</p>@endif
                    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            @if(!$settingsError)
                <section aria-labelledby="drive-status-heading" class="rounded-xl border border-default bg-neutral-primary-soft p-5 shadow-xs sm:p-6">
                    <div class="flex flex-col gap-1">
                        <h2 id="drive-status-heading" class="text-base font-semibold text-heading">Status koneksi</h2>
                        <p class="text-sm leading-6 text-body">Periksa akses sebelum mengunggah atau membuka arsip.</p>
                    </div>
                    <dl class="mt-5 grid gap-5 rounded-lg border border-default bg-neutral-secondary-soft p-4 text-sm sm:grid-cols-2">
                        <div class="min-w-0">
                            <dt class="text-body">Kondisi</dt>
                            <dd class="mt-2 inline-flex items-center gap-2 rounded-lg border border-default bg-neutral-primary-soft px-3 py-1.5 font-medium text-heading">
                                <span aria-hidden="true" class="size-2 shrink-0 rounded-full {{ $lastCheck && $lastCheck['status'] === 'ok' && $connected ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                                @if(!$configured) Belum disiapkan
                                @elseif(!$connected) Belum dihubungkan atau pengaturan tidak cocok
                                @elseif(!$lastCheck) Izin tersimpan — belum diperiksa
                                @elseif($lastCheck['status'] === 'ok') Pemeriksaan terakhir berhasil
                                @else Perlu diperiksa kembali
                                @endif
                            </dd>
                        </div>
                        <div><dt class="text-body">Akun yang terhubung</dt><dd class="mt-1 break-all font-medium text-heading">{{ $connection['account_email'] ?: 'Belum ada akun' }}</dd></div>
                        <div class="border-t border-default pt-4 sm:col-span-2">
                            <dt class="text-body">Pemeriksaan terakhir</dt>
                            <dd class="mt-1 text-heading">
                                @if($lastCheck)
                                    <time datetime="{{ $lastCheck['checked_at'] }}">{{ \Illuminate\Support\Carbon::parse($lastCheck['checked_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</time>
                                    <p class="mt-1 leading-6">{{ $lastCheck['message'] }}</p>
                                @else
                                    Belum diperiksa. Klik Periksa koneksi untuk menguji akses arsip.
                                @endif
                            </dd>
                        </div>
                    </dl>
                    <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                        @if($configured)
                            <form method="POST" action="{{ route('settings.google-drive.check') }}" class="w-full sm:w-auto">
                                @csrf
                                <x-btn type="submit" text="Periksa koneksi" :disabled="!$connected" class="min-h-11 w-full" />
                            </form>
                            <form method="POST" action="{{ route('google-drive.connect') }}" class="w-full sm:w-auto">
                                @csrf
                                <input type="hidden" name="from_settings" value="1">
                                <x-btn type="submit" :color="$connected ? 'light' : 'blue'" :text="$connection['saved'] ? 'Hubungkan ulang' : 'Hubungkan akun'" class="min-h-11 w-full" />
                            </form>
                        @endif
                        <x-btn :href="route('dokumen.index')" color="light" text="Buka arsip dokumen" class="min-h-11 w-full sm:w-auto sm:ml-auto" />
                    </div>
                    <p class="mt-4 text-xs leading-5 text-body">Pemeriksaan membaca identitas akun dan akses folder tanpa mengubah dokumen. Hasil berlaku pada waktu pemeriksaan.</p>
                </section>

                <details class="rounded-xl border border-default bg-neutral-primary-soft p-5 shadow-xs sm:p-6" @if(!$configured || $errors->any()) open @endif>
                    <summary class="min-h-11 cursor-pointer text-base font-semibold text-heading">Pengaturan awal</summary>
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

                <details class="rounded-xl border border-default bg-neutral-primary-soft p-5 shadow-xs sm:p-6">
                    <summary class="min-h-11 cursor-pointer text-base font-semibold text-heading">Panduan pemasangan</summary>
                    <ol class="mt-4 list-decimal space-y-3 pl-5 text-sm leading-6 text-body">
                        <li>Siapkan proyek Google Cloud sekolah, aktifkan Google Drive API, dan buat OAuth client untuk aplikasi web.</li>
                        <li>Daftarkan alamat callback di atas pada OAuth client, lalu simpan email sekolah, Client ID, dan Client Secret di Pengaturan awal.</li>
                        <li>Klik Hubungkan akun, pilih akun sekolah yang sama, dan berikan izin penyimpanan arsip.</li>
                        <li>Setelah kembali ke halaman ini, klik Periksa koneksi. Jika berhasil, buka arsip dokumen untuk melanjutkan pekerjaan.</li>
                    </ol>
                    <p class="mt-4 text-sm leading-6 text-body">Untuk pemakaian berkelanjutan, selesaikan persyaratan Google Cloud dan periksa status publikasi OAuth. Mode External / Testing dapat menyebabkan izin berkelanjutan berakhir setelah tujuh hari. Status tersebut diperiksa di Google Cloud, bukan dideteksi otomatis oleh aplikasi ini.</p>
                    <p class="mt-3 text-sm leading-6 text-body">Menghubungkan ulang akun yang sama memperbarui izin. Mengganti akun Google tidak otomatis memindahkan dokumen lama.</p>
                    <dl class="mt-5 space-y-3 text-sm">
                        <div><dt class="font-medium text-heading">Application home page</dt><dd class="break-all text-body"><a href="{{ route('public.about') }}" class="underline underline-offset-4">{{ route('public.about') }}</a></dd></div>
                        <div><dt class="font-medium text-heading">Privacy policy</dt><dd class="break-all text-body"><a href="{{ route('public.privacy') }}" class="underline underline-offset-4">{{ route('public.privacy') }}</a></dd></div>
                        <div><dt class="font-medium text-heading">Terms of service</dt><dd class="break-all text-body"><a href="{{ route('public.terms') }}" class="underline underline-offset-4">{{ route('public.terms') }}</a></dd></div>
                    </dl>
                </details>
            @endif
        </div>
    </div>
</x-layout.layout>
