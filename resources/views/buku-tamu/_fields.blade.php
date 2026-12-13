@php($input = 'block min-h-11 w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white')
@if($errors->any())
    <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200">
        <p class="font-semibold">Periksa kembali isian berikut.</p>
        <ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
@if($editing)
    <input type="hidden" name="version" value="{{ old('version', $visit->version) }}">
@else
    <input type="hidden" name="submission_key" value="{{ $submissionKey }}">
@endif
<div class="hidden" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
<fieldset class="space-y-4">
    <legend class="mb-4 text-base font-semibold text-gray-900 dark:text-white">1. Identitas tamu</legend>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label for="guest-name" class="mb-2 block text-sm font-medium">Nama lengkap <span class="text-red-600">*</span></label><input id="guest-name" name="nama" required maxlength="150" autocomplete="name" value="{{ old('nama', $visit->nama) }}" class="{{ $input }}"></div>
        <div><label for="guest-category" class="mb-2 block text-sm font-medium">Kategori tamu <span class="text-red-600">*</span></label><select id="guest-category" name="kategori" required class="{{ $input }}"><option value="">Pilih kategori</option>@foreach(\App\Models\BukuTamu::CATEGORIES as $value => $label)<option value="{{ $value }}" @selected(old('kategori', $visit->kategori) === $value)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="guest-phone" class="mb-2 block text-sm font-medium">Nomor HP / WhatsApp <span class="text-xs font-normal text-gray-500">Opsional</span></label><input id="guest-phone" name="telepon" type="tel" maxlength="25" autocomplete="tel" value="{{ old('telepon', $visit->telepon) }}" class="{{ $input }}"></div>
        <div><label for="guest-origin" class="mb-2 block text-sm font-medium">Asal instansi / alamat singkat <span class="text-xs font-normal text-gray-500">Opsional</span></label><input id="guest-origin" name="asal" maxlength="200" value="{{ old('asal', $visit->asal) }}" placeholder="Instansi atau wilayah asal" class="{{ $input }}"></div>
    </div>
</fieldset>
<fieldset class="space-y-4 border-t border-gray-200 pt-5 dark:border-gray-700">
    <legend class="mb-4 text-base font-semibold text-gray-900 dark:text-white">2. Tujuan kunjungan</legend>
    @unless($public)
        <div><label for="guest-employee" class="mb-2 block text-sm font-medium">Pegawai yang dituju</label><select id="guest-employee" name="pegawai_id" class="{{ $input }}"><option value="">Pilih pegawai, atau isi tujuan di bawah</option>@foreach($pegawai as $person)<option value="{{ $person->id }}" @selected((string) old('pegawai_id', $visit->pegawai_id) === (string) $person->id)>{{ $person->name }}</option>@endforeach</select></div>
    @endunless
    <div><label for="guest-destination" class="mb-2 block text-sm font-medium">{{ $public ? 'Guru / pegawai atau unit yang dituju' : 'Tujuan lainnya (jika tidak memilih pegawai)' }}</label><input id="guest-destination" name="tujuan" @required($public) maxlength="150" value="{{ old('tujuan', $visit->tujuan) }}" placeholder="Contoh: Tata Usaha atau nama guru" class="{{ $input }}"></div>
    <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_10rem]">
        <div><label for="guest-purpose" class="mb-2 block text-sm font-medium">Keperluan <span class="text-red-600">*</span></label><textarea id="guest-purpose" name="keperluan" required maxlength="1000" rows="3" placeholder="Jelaskan keperluan secara singkat. Hindari informasi pribadi yang tidak diperlukan." class="{{ $input }}">{{ old('keperluan', $visit->keperluan) }}</textarea></div>
        <div><label for="guest-size" class="mb-2 block text-sm font-medium">Jumlah orang <span class="text-red-600">*</span></label><input id="guest-size" name="jumlah_orang" type="number" min="1" max="100" required value="{{ old('jumlah_orang', $visit->jumlah_orang ?? 1) }}" class="{{ $input }}"><p class="mt-2 text-xs text-gray-500">Termasuk pengisi formulir.</p></div>
    </div>
    @unless($public)
        <div><label for="guest-notes" class="mb-2 block text-sm font-medium">Catatan petugas <span class="text-xs font-normal text-gray-500">Internal</span></label><textarea id="guest-notes" name="catatan_petugas" maxlength="1000" rows="2" class="{{ $input }}">{{ old('catatan_petugas', $visit->catatan_petugas) }}</textarea></div>
    @endunless
</fieldset>
@unless($editing)
    <fieldset class="space-y-4 border-t border-gray-200 pt-5 dark:border-gray-700">
        <legend class="mb-4 text-base font-semibold text-gray-900 dark:text-white">3. Dokumentasi <span class="text-sm font-normal text-gray-500">Opsional</span></legend>
        <div><label for="guest-photo" class="mb-2 block text-sm font-medium">Foto dokumentasi</label><input id="guest-photo" type="file" name="foto" accept="image/jpeg,image/png,image/webp" aria-describedby="guest-photo-help" class="{{ $input }}"><p id="guest-photo-help" class="mt-2 text-xs leading-5 text-gray-500 dark:text-gray-400">JPG, PNG atau WebP, maksimal 2 MB dan 2048 × 2048 piksel. Boleh dikosongkan. Foto disimpan privat di Google Drive dan hanya dapat dilihat petugas berwenang.</p></div>
        <label class="flex items-start gap-3 text-sm leading-6"><input type="checkbox" name="photo_consent" value="1" @checked(old('photo_consent')) class="mt-1 size-4 shrink-0 rounded border-gray-300 text-blue-600"><span>{{ $public ? 'Saya menyetujui penyimpanan foto yang saya unggah untuk dokumentasi kunjungan.' : 'Tamu mengetahui dan menyetujui penyimpanan foto untuk dokumentasi kunjungan.' }} <span class="text-gray-500">Wajib hanya jika mengunggah foto.</span></span></label>
    </fieldset>
    <fieldset data-guest-signature class="space-y-3 border-t border-gray-200 pt-5 dark:border-gray-700">
        <legend class="mb-3 text-base font-semibold text-gray-900 dark:text-white">4. Tanda tangan tamu <span class="text-sm font-normal text-gray-500">Opsional</span></legend>
        <p id="guest-signature-help" class="text-sm leading-6 text-gray-500 dark:text-gray-400">{{ $public ? 'Gambar tanda tangan Anda dengan jari, pena layar, atau mouse.' : 'Minta tamu sendiri menggambar tanda tangannya dengan jari, pena layar, atau mouse.' }} Boleh dilewati. Jika formulir gagal divalidasi, gambar ulang tanda tangan.</p>
        <div class="overflow-hidden rounded-xl border border-gray-300 bg-white dark:border-gray-600">
            <canvas width="800" height="240" aria-label="Area menggambar tanda tangan tamu" aria-describedby="guest-signature-help" class="block aspect-[10/3] w-full touch-none cursor-crosshair">Browser tidak mendukung area tanda tangan. Tanda tangan boleh dilewati.</canvas>
        </div>
        <input type="hidden" name="signature" value="">
        <div class="flex flex-wrap items-center justify-between gap-3"><p data-signature-status role="status" aria-live="polite" class="text-xs text-gray-500 dark:text-gray-400">Belum ada tanda tangan. Boleh dikosongkan.</p><button data-signature-clear type="button" class="min-h-11 shrink-0 rounded-lg border border-gray-300 px-4 text-sm font-medium dark:border-gray-600">Hapus / Ulangi</button></div>
        <label class="flex items-start gap-3 text-sm leading-6"><input type="checkbox" name="signature_consent" value="1" class="mt-1 size-4 shrink-0 rounded border-gray-300 text-blue-600"><span>{{ $public ? 'Saya menyetujui penyimpanan tanda tangan ini sebagai dokumentasi kunjungan.' : 'Tamu mengetahui dan menyetujui penyimpanan tanda tangannya sebagai dokumentasi kunjungan.' }}</span></label>
        <p class="text-xs leading-5 text-gray-500 dark:text-gray-400">Tersimpan privat di Google Drive dan hanya dapat dilihat petugas berwenang. Ini gambar tanda tangan untuk dokumentasi, bukan tanda tangan elektronik tersertifikasi.</p>
    </fieldset>
    <div class="space-y-3 rounded-xl bg-blue-50 p-4 text-sm leading-6 text-blue-950 dark:bg-blue-900/30 dark:text-blue-100">
        <p>Data digunakan untuk administrasi dan keamanan kunjungan sekolah. Daftar kunjungan dan foto tidak ditampilkan kepada publik. Tidak ada pengenalan wajah.</p>
        <label class="flex items-start gap-3"><input type="checkbox" name="consent" value="1" required @checked(old('consent')) class="mt-1 size-4 shrink-0 rounded border-gray-300 text-blue-600"><span>{{ $public ? 'Saya telah membaca dan memahami penggunaan data kunjungan ini.' : 'Saya telah menyampaikan penggunaan data kunjungan ini kepada tamu.' }}</span></label>
    </div>
@endunless
