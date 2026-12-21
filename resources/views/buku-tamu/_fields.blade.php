@php($jenis = $visit->jenis ?? 'umum')
@php($input = 'block min-h-12 w-full min-w-0 max-w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-base text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white')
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
<input type="hidden" name="jenis" value="{{ $jenis }}">
<div class="hidden" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
<fieldset class="min-w-0 space-y-4">
    <legend class="mb-4 text-base font-semibold text-gray-900 dark:text-white">1. Identitas tamu</legend>
    <div class="grid min-w-0 grid-cols-1 gap-4 md:grid-cols-2">
        <div><label for="guest-name" class="mb-2 block text-sm font-medium">{{ $jenis === 'bk' ? 'Nama lengkap siswa' : 'Nama lengkap tamu' }} <span class="text-red-600">*</span></label><input id="guest-name" name="nama" required maxlength="150" autocomplete="name" value="{{ old('nama', $visit->nama) }}" class="{{ $input }}"></div>
        @if($jenis === 'umum')
            <div><label for="guest-category" class="mb-2 block text-sm font-medium">Kategori tamu <span class="text-red-600">*</span></label><select id="guest-category" name="kategori" required class="{{ $input }}"><option value="">Pilih kategori</option>@foreach(\App\Models\BukuTamu::categoriesFor($jenis) as $value => $label)<option value="{{ $value }}" @selected(old('kategori', $visit->kategori) === $value)>{{ $label }}</option>@endforeach</select></div>
        @else
            <input type="hidden" name="kategori" value="{{ $jenis === 'dinas' ? 'instansi' : 'siswa' }}">
        @endif
        @if($jenis === 'bk')
            <div><label for="guest-class" class="mb-2 block text-sm font-medium">Kelas siswa <span class="text-red-600">*</span></label><input id="guest-class" name="kelas_siswa" required maxlength="50" value="{{ old('kelas_siswa', $visit->kelas_siswa) }}" placeholder="Contoh: XI TKJ 1" class="{{ $input }}"></div>
            <div><label for="guest-guardian" class="mb-2 block text-sm font-medium">Nama lengkap wali siswa <span class="text-red-600">*</span></label><input id="guest-guardian" name="nama_wali" required maxlength="150" value="{{ old('nama_wali', $visit->nama_wali) }}" class="{{ $input }}"></div>
        @endif
        <div><label for="guest-phone" class="mb-2 block text-sm font-medium">Nomor HP / WhatsApp <span class="text-xs font-normal text-gray-500">Opsional</span></label><input id="guest-phone" name="telepon" type="tel" maxlength="25" autocomplete="tel" value="{{ old('telepon', $visit->telepon) }}" class="{{ $input }}"></div>
        @if($jenis === 'dinas')
            <div><label for="guest-institution" class="mb-2 block text-sm font-medium">Nama instansi <span class="text-red-600">*</span></label><input id="guest-institution" name="instansi" required maxlength="200" value="{{ old('instansi', $visit->instansi) }}" placeholder="Dinas Pendidikan atau instansi resmi lainnya" class="{{ $input }}"></div>
        @endif
        <div class="md:col-span-2"><label for="guest-address" class="mb-2 block text-sm font-medium">{{ $jenis === 'dinas' ? 'Alamat instansi' : 'Alamat tamu / wali' }} @if($jenis === 'dinas')<span class="text-red-600">*</span>@else<span class="text-xs font-normal text-gray-500">Opsional</span>@endif</label><textarea id="guest-address" name="alamat" @required($jenis === 'dinas') maxlength="500" rows="2" class="{{ $input }} resize-y">{{ old('alamat', $visit->alamat) }}</textarea></div>
        @if($editing && $visit->asal)
            <p class="text-xs leading-5 text-gray-500 md:col-span-2">Asal pada catatan lama: {{ $visit->asal }}. Data lama tetap disimpan; lengkapi instansi dan alamat pada kolom terpisah bila diperlukan.</p>
        @endif
    </div>
</fieldset>
<fieldset class="min-w-0 space-y-4 border-t border-gray-200 pt-5 dark:border-gray-700">
    <legend class="mb-4 text-base font-semibold text-gray-900 dark:text-white">2. Tujuan kunjungan</legend>
    <div data-guest-recipient class="space-y-4">
        <div><label for="guest-recipient" class="mb-2 block text-sm font-medium">Penerima tamu <span class="text-red-600">*</span></label><select id="guest-recipient" name="penerima" required class="{{ $input }}"><option value="">Pilih penerima tamu</option>@foreach(\App\Models\BukuTamu::RECIPIENTS as $value => $label)<option value="{{ $value }}" @selected(old('penerima', $visit->penerima ?? ($editing ? 'lainnya' : ($jenis === 'bk' ? 'guru_bk' : ''))) === $value)>{{ $label }}</option>@endforeach</select></div>
        <div data-recipient-other><label for="guest-recipient-other" class="mb-2 block text-sm font-medium">Nama / jabatan penerima lainnya <span class="text-red-600">*</span></label><input id="guest-recipient-other" name="penerima_lainnya" maxlength="150" value="{{ old('penerima_lainnya', $visit->penerima_lainnya ?? ($editing && !$visit->penerima ? $visit->tujuan : '')) }}" class="{{ $input }}"><p class="mt-2 text-xs text-gray-500">Isi hanya jika memilih Lainnya.</p></div>
    </div>
    <div class="grid min-w-0 grid-cols-1 gap-4 md:grid-cols-[minmax(0,1fr)_10rem]">
        <div><label for="guest-purpose" class="mb-2 block text-sm font-medium">Keperluan <span class="text-red-600">*</span></label><textarea id="guest-purpose" name="keperluan" required maxlength="1000" rows="3" placeholder="{{ $jenis === 'bk' ? 'Contoh: memenuhi panggilan Guru BK. Jangan menuliskan isi atau masalah konseling.' : 'Jelaskan keperluan secara singkat. Hindari informasi pribadi yang tidak diperlukan.' }}" class="{{ $input }} resize-y">{{ old('keperluan', $visit->keperluan) }}</textarea></div>
        <div><label for="guest-size" class="mb-2 block text-sm font-medium">Jumlah orang <span class="text-red-600">*</span></label><input id="guest-size" name="jumlah_orang" type="number" min="1" max="100" required value="{{ old('jumlah_orang', $visit->jumlah_orang ?? ($jenis === 'bk' ? 2 : 1)) }}" class="{{ $input }}"><p class="mt-2 text-xs text-gray-500">Termasuk pengisi formulir.</p></div>
    </div>
    @unless($public)
        <div><label for="guest-notes" class="mb-2 block text-sm font-medium">Catatan petugas <span class="text-xs font-normal text-gray-500">Internal</span></label><textarea id="guest-notes" name="catatan_petugas" maxlength="1000" rows="2" class="{{ $input }} resize-y">{{ old('catatan_petugas', $visit->catatan_petugas) }}</textarea></div>
    @endunless
</fieldset>
@unless($editing)
    <fieldset class="min-w-0 space-y-4 border-t border-gray-200 pt-5 dark:border-gray-700">
        <legend class="mb-4 text-base font-semibold text-gray-900 dark:text-white">3. Dokumentasi <span class="text-sm font-normal text-gray-500">Opsional</span></legend>
        <div><label for="guest-photo" class="mb-2 block text-sm font-medium">Foto dokumentasi</label><input id="guest-photo" type="file" name="foto" accept="image/jpeg,image/png,image/webp" aria-describedby="guest-photo-help" class="{{ $input }}"><p id="guest-photo-help" class="mt-2 text-xs leading-5 text-gray-500 dark:text-gray-400">JPG, PNG atau WebP, maksimal 2 MB dan 2048 × 2048 piksel. Boleh dikosongkan. Foto disimpan privat di Google Drive dan hanya dapat dilihat petugas berwenang.</p></div>
        <label class="flex items-start gap-3 text-sm leading-6"><input type="checkbox" name="photo_consent" value="1" @checked(old('photo_consent')) class="mt-1 size-4 shrink-0 rounded border-gray-300 text-blue-600"><span>{{ $public ? 'Saya menyetujui penyimpanan foto yang saya unggah untuk dokumentasi kunjungan.' : 'Tamu mengetahui dan menyetujui penyimpanan foto untuk dokumentasi kunjungan.' }} <span class="text-gray-500">Wajib hanya jika mengunggah foto.</span></span></label>
    </fieldset>
    <div @class(['grid min-w-0 grid-cols-1 gap-6', 'xl:grid-cols-2' => !$public && $jenis === 'bk'])>
        @include('buku-tamu._signature', ['field' => 'signature', 'label' => $jenis === 'bk' ? 'Tanda tangan siswa' : 'Tanda tangan tamu'])
        @if($jenis === 'bk')
            @include('buku-tamu._signature', ['field' => 'guardian_signature', 'label' => 'Tanda tangan wali siswa'])
        @endif
    </div>
    <div class="space-y-3 rounded-xl bg-blue-50 p-4 text-sm leading-6 text-blue-950 dark:bg-blue-900/30 dark:text-blue-100">
        <p>Data digunakan untuk administrasi dan keamanan kunjungan sekolah. Daftar kunjungan dan foto tidak ditampilkan kepada publik. Tidak ada pengenalan wajah.</p>
        <label class="flex items-start gap-3"><input type="checkbox" name="consent" value="1" required @checked(old('consent')) class="mt-1 size-4 shrink-0 rounded border-gray-300 text-blue-600"><span>{{ $public ? 'Saya telah membaca dan memahami penggunaan data kunjungan ini.' : 'Saya telah menyampaikan penggunaan data kunjungan ini kepada tamu.' }}</span></label>
    </div>
@endunless
