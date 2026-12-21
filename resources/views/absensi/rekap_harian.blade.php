<x-layout.layout>
    <div class="min-w-0 space-y-4 sm:space-y-6">
        {{-- Header --}}
        <div class="flex min-w-0 flex-col gap-3 [&_nav_ol]:max-w-full [&_nav_ol]:flex-wrap [&_nav_ol]:gap-y-2">
            <div class="min-w-0">
                <x-breadcrumb :title="'Rekapitulasi Presensi Harian'" :breadcrumbs="[
                    ['name' => 'Home', 'href' => route('dashboard.index')],
                    ['name' => 'Rekapitulasi', 'href' => '#'],
                    ['name' => 'Presensi Harian', 'href' => route('absensi.rekap-harian')],
                ]" />
                <p class="text-sm leading-6 text-gray-500 dark:text-gray-400">
                    Monitoring kehadiran siswa dengan tampilan timeline visual.
                </p>
            </div>
        </div>

        {{-- Filter Section --}}
        <div class="p-4 bg-white border border-gray-200 rounded-lg shadow-sm dark:bg-gray-800 dark:border-gray-700">
            <div class="mb-4 pb-4 border-b border-gray-100 dark:border-gray-700">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                    Filter & Pencarian
                </h3>
            </div>
            <form action="{{ route('absensi.rekap-harian') }}" method="GET" class="grid min-w-0 grid-cols-1 items-end gap-4 md:grid-cols-2">
                {{-- Tanggal --}}
                <div class="min-w-0">
                    <label for="date" class="block mb-2 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Tanggal</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 start-0 flex items-center ps-3 pointer-events-none">
                            <svg class="w-4 h-4 text-gray-500 dark:text-gray-400" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M20 4a2 2 0 0 0-2-2h-2V1a1 1 0 0 0-2 0v1h-3V1a1 1 0 0 0-2 0v1H6V1a1 1 0 0 0-2 0v1H2a2 2 0 0 0-2 2v2h20V4ZM0 18a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8H0v10Zm5-8h10a1 1 0 0 1 0 2H5a1 1 0 0 1 0-2Z"/>
                            </svg>
                        </div>
                        <input type="date" name="date" id="date" value="{{ $date }}" required
                            class="bg-gray-50 border border-gray-300 min-h-12 min-w-0 max-w-full text-gray-900 text-base rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full ps-10 p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500">
                    </div>
                </div>

                {{-- Kelas --}}
                <div class="min-w-0">
                    <label for="kelas_id" class="block mb-2 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Kelas</label>
                    <select id="kelas_id" name="kelas_id" required
                        class="bg-gray-50 border border-gray-300 min-h-12 min-w-0 max-w-full text-gray-900 text-base rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($listKelas as $lk)
                            <option value="{{ $lk->id }}" @selected($kelasId == $lk->id)>{{ $lk->kelas }}</option>
                        @endforeach
                    </select>
                </div>

                <details class="min-w-0 rounded-lg border border-gray-200 p-3 dark:border-gray-700 md:col-span-2" @if($typeGuru || $pegawaiId || $viewMode !== 'sederhana') open @endif>
                    <summary class="min-h-11 cursor-pointer py-3 text-sm font-medium text-gray-700 dark:text-gray-200">Filter lanjutan: tipe guru, nama guru, dan mode tampilan</summary>
                    <div class="mt-3 grid min-w-0 grid-cols-1 gap-4 md:grid-cols-3">
                {{-- Tipe Guru --}}
                <div class="min-w-0">
                    <label for="type_guru" class="block mb-2 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Tipe Guru</label>
                    <select id="type_guru" name="type_guru"
                        class="bg-gray-50 border border-gray-300 min-h-12 min-w-0 max-w-full text-gray-900 text-base rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500">
                        <option value="">Semua Tipe</option>
                        <option value="mapel" @selected($typeGuru == 'mapel')>Guru Mata Pelajaran</option>
                        <option value="piket" @selected($typeGuru == 'piket')>Guru Piket Harian</option>
                    </select>
                </div>

                {{-- Guru (Opsional) --}}
                <div class="min-w-0">
                    <label for="pegawai_id" class="block mb-2 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Nama Guru</label>
                    <select id="pegawai_id" name="pegawai_id"
                        class="bg-gray-50 border border-gray-300 min-h-12 min-w-0 max-w-full text-gray-900 text-base rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500">
                        <option value="">-- Semua Guru --</option>
                        @foreach($listPegawai as $lp)
                            <option value="{{ $lp->id }}" @selected($pegawaiId == $lp->id)>{{ $lp->name }}</option>
                        @endforeach
                    </select>
                </div>

                 {{-- Tampilan (View Mode) --}}
                 <div class="min-w-0">
                    <label for="view_mode" class="block mb-2 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Mode Tampilan</label>
                    <select id="view_mode" name="view_mode"
                        class="bg-gray-50 border border-gray-300 min-h-12 min-w-0 max-w-full text-gray-900 text-base rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500">
                        <option value="sederhana" @selected($viewMode == 'sederhana')>Sederhana (Visual)</option>
                        <option value="detail" @selected($viewMode == 'detail')>Detail (Statistik Siswa)</option>
                    </select>
                </div>

                    </div>
                </details>

                {{-- Buttons Group --}}
                <div class="flex min-w-0 gap-2 md:col-span-2 sm:justify-end">
                    <button type="submit" class="text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:ring-blue-300 font-medium rounded-lg min-h-12 text-sm px-4 py-2.5 flex-1 sm:flex-none sm:min-w-40 dark:bg-blue-600 dark:hover:bg-blue-700 focus:outline-none dark:focus:ring-blue-800 flex items-center justify-center gap-2 shadow-md hover:shadow-lg transition-shadow">
                        <svg class="w-4 h-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 20">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 19-4-4m0-7A7 7 0 1 1 1 8a7 7 0 0 1 14 0Z"/>
                        </svg>
                        Tampilkan
                    </button>

                    @if($selectedKelas)
                    <button id="dropdownExportButton" data-dropdown-toggle="dropdownExport" class="text-white bg-green-700 hover:bg-green-800 focus:ring-4 focus:ring-green-300 font-medium rounded-lg min-h-12 min-w-12 text-sm px-3 py-2.5 dark:bg-green-600 dark:hover:bg-green-700 focus:outline-none dark:focus:ring-green-800 flex items-center justify-center shadow-sm" type="button" title="Ekspor laporan" aria-label="Buka menu ekspor laporan">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    </button>
                    
                    <!-- Dropdown menu -->
                    <div id="dropdownExport" class="z-10 hidden bg-white divide-y divide-gray-100 rounded-lg shadow w-44 dark:bg-gray-700">
                        <ul class="py-2 text-sm text-gray-700 dark:text-gray-200" aria-labelledby="dropdownExportButton">
                            <li>
                            <a href="{{ route('absensi.rekap-harian.export', ['format' => 'excel', 'type_guru' => $typeGuru] + request()->except(['format', 'type_guru'])) }}" class="block px-4 py-2 hover:bg-gray-100 dark:hover:bg-gray-600 dark:hover:text-white">
                                <span class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-green-600" fill="currentColor" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zM6 20V4h7v5h5v11H6z"/></svg>
                                    Export Excel
                                </span>
                            </a>
                            </li>
                            <li>
                            <a href="{{ route('absensi.rekap-harian.export', ['format' => 'pdf', 'type_guru' => $typeGuru] + request()->except(['format', 'type_guru'])) }}" target="_blank" class="block px-4 py-2 hover:bg-gray-100 dark:hover:bg-gray-600 dark:hover:text-white">
                                    <span class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                    Cetak PDF
                                </span>
                            </a>
                            </li>
                        </ul>
                    </div>
                    @endif
                </div>
            </form>
        </div>

        <x-attendance-live-recap :enabled="(bool) $selectedKelas">
        @if($selectedKelas)
            {{-- Statistik Cards (Modern Design) --}}
            <div class="grid min-w-0 grid-cols-2 gap-2 md:grid-cols-3 xl:grid-cols-6 sm:gap-3">
                {{-- Total Siswa --}}
                <div class="flex min-w-0 flex-col items-start gap-2 rounded-lg bg-white p-3 sm:p-4 border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
                    <div class="hidden shrink-0 justify-center items-center w-9 h-9 sm:inline-flex text-gray-600 bg-gray-100 rounded-lg dark:bg-gray-700 dark:text-gray-300">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3 3 0 013.75-2.906z"></path></svg>
                    </div>
                    <div class="min-w-0">
                        <p class="mb-0.5 text-sm font-medium text-gray-500 break-words dark:text-gray-400">
                            Total Siswa
                        </p>
                        <h3 class="text-2xl font-bold tabular-nums text-gray-900 dark:text-white">{{ $summaryStats['Total'] }}</h3>
                    </div>
                </div>
                
                {{-- Hadir --}}
                <div class="flex min-w-0 flex-col items-start gap-2 rounded-lg bg-white p-3 sm:p-4 border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
                    <div class="hidden shrink-0 justify-center items-center w-9 h-9 sm:inline-flex text-green-600 bg-green-100 rounded-lg dark:bg-green-900/30 dark:text-green-300">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                    </div>
                    <div class="min-w-0">
                        <p class="mb-0.5 text-sm font-medium text-gray-500 break-words dark:text-gray-400">
                            Hadir
                        </p>
                        <h3 class="text-2xl font-bold tabular-nums text-gray-900 dark:text-white">{{ $summaryStats['Hadir'] }}</h3>
                    </div>
                </div>

                {{-- Sakit --}}
                <div class="flex min-w-0 flex-col items-start gap-2 rounded-lg bg-white p-3 sm:p-4 border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
                    <div class="hidden shrink-0 justify-center items-center w-9 h-9 sm:inline-flex text-yellow-600 bg-yellow-100 rounded-lg dark:bg-yellow-900/30 dark:text-yellow-300">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <div class="min-w-0">
                        <p class="mb-0.5 text-sm font-medium text-gray-500 break-words dark:text-gray-400">
                            Sakit
                        </p>
                        <h3 class="text-2xl font-bold tabular-nums text-gray-900 dark:text-white">{{ $summaryStats['Sakit'] }}</h3>
                    </div>
                </div>

                {{-- Izin --}}
                <div class="flex min-w-0 flex-col items-start gap-2 rounded-lg bg-white p-3 sm:p-4 border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
                    <div class="hidden shrink-0 justify-center items-center w-9 h-9 sm:inline-flex text-blue-600 bg-blue-100 rounded-lg dark:bg-blue-900/30 dark:text-blue-300">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                    </div>
                    <div class="min-w-0">
                        <p class="mb-0.5 text-sm font-medium text-gray-500 break-words dark:text-gray-400">
                            Izin
                        </p>
                        <h3 class="text-2xl font-bold tabular-nums text-gray-900 dark:text-white">{{ $summaryStats['Izin'] }}</h3>
                    </div>
                </div>

                {{-- Alpha --}}
                <div class="flex min-w-0 flex-col items-start gap-2 rounded-lg bg-white p-3 sm:p-4 border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
                    <div class="hidden shrink-0 justify-center items-center w-9 h-9 sm:inline-flex text-red-600 bg-red-100 rounded-lg dark:bg-red-900/30 dark:text-red-300">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <div class="min-w-0">
                        <p class="mb-0.5 text-sm font-medium text-gray-500 break-words dark:text-gray-400">
                            Alpha
                        </p>
                        <h3 class="text-2xl font-bold tabular-nums text-gray-900 dark:text-white">{{ $summaryStats['Alpha'] }}</h3>
                    </div>
                </div>

                {{-- Pulang --}}
                <div class="flex min-w-0 flex-col items-start gap-2 rounded-lg bg-white p-3 sm:p-4 border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
                    <div class="hidden shrink-0 justify-center items-center w-9 h-9 sm:inline-flex text-purple-600 bg-purple-100 rounded-lg dark:bg-purple-900/30 dark:text-purple-300">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    </div>
                    <div class="min-w-0">
                        <p class="mb-0.5 text-sm font-medium text-gray-500 break-words dark:text-gray-400">
                            Pulang
                        </p>
                        <h3 class="text-2xl font-bold tabular-nums text-gray-900 dark:text-white">{{ $summaryStats['Pulang'] ?? 0 }}</h3>
                    </div>
                </div>
            </div>

            {{-- Main Logic Explanation (Dismissible Alert) --}}

            {{-- Info Hari Libur (Major Banner) --}}
            @if($holiday)
                <div class="p-6 mb-6 text-center bg-blue-50 border border-blue-200 rounded-xl dark:bg-blue-900/20 dark:border-blue-800">
                    <div class="inline-flex items-center justify-center w-16 h-16 mb-4 text-blue-600 bg-blue-100 rounded-full dark:bg-blue-900 dark:text-blue-300">
                         <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path></svg>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">Hari Libur: {{ $holiday->keterangan }}</h2>
                    <p class="text-gray-600 dark:text-gray-400 max-w-lg mx-auto">
                        Pada hari ini kegiatan belajar mengajar diliburkan sesuai jadwal akademik.
                    </p>
                    
                    @if($summaryStats['Hadir'] > 0)
                        <div class="mt-6 p-4 bg-white rounded-lg border border-gray-200 inline-block text-left dark:bg-gray-800 dark:border-gray-700">
                             <p class="text-sm font-medium text-gray-900 dark:text-white mb-2 flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-green-500"></span>
                                Aktivitas Terdeteksi:
                             </p>
                             <p class="text-xs text-gray-500 dark:text-gray-400">
                                Meskipun libur, terdapat <b>{{ $summaryStats['Hadir'] }} siswa</b> yang tercatat hadir (kegiatan ekstrakurikuler/tambahan).
                                <button type="button" onclick="document.getElementById('main-rekap-content').classList.toggle('hidden')" class="text-blue-600 hover:underline ml-1">Lihat Detail</button>
                             </p>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Main Content Wrapper --}}
            <div id="main-rekap-content" class="{{ ($holiday && $summaryStats['Hadir'] == 0) ? 'hidden' : '' }}">

            @include('absensi._rekap-harian-mobile')

            {{-- VIEW CONDITIONAL --}}
            @if($viewMode == 'detail')
                 {{-- MODE DETAIL: TABEL STATISTIK SISWA (Quantifiable) --}}
                 <div class="relative hidden min-w-0 w-full overflow-x-auto rounded-lg bg-white border border-gray-200 shadow-sm xl:block dark:bg-gray-800 dark:border-gray-700">
                    <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-700">
                        <h3 class="font-bold text-gray-900 dark:text-white">Rincian Statistik Kehadiran Siswa</h3>
                        <p class="text-xs text-gray-500">Jumlah kehadiran per status (Hadir, Sakit, Izin, Alpha) untuk hari ini.</p>
                    </div>
                     <table class="min-w-[900px] w-full text-sm text-center text-gray-500 dark:text-gray-400">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left font-semibold tracking-wider">Siswa</th>
                                <th scope="col" class="px-4 py-4 font-semibold tracking-wider w-20">Hadir</th>
                                <th scope="col" class="px-4 py-4 font-semibold tracking-wider w-20">Sakit</th>
                                <th scope="col" class="px-4 py-4 font-semibold tracking-wider w-20">Izin</th>
                                <th scope="col" class="px-4 py-4 font-semibold tracking-wider w-20">Alpha</th>
                                <th scope="col" class="px-4 py-4 font-semibold tracking-wider w-20">Pulang</th>
                                <th scope="col" class="px-4 py-4 font-semibold tracking-wider w-20">Telat</th>
                                <th scope="col" class="px-6 py-4 text-left font-semibold tracking-wider">Detail Ketidakhadiran</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse($rekapData as $data)
                                <tr class="bg-white hover:bg-gray-50 dark:bg-gray-800 dark:hover:bg-gray-700 transition-colors duration-200">
                                     <th scope="row" class="px-6 py-4 text-left font-medium text-gray-900 whitespace-nowrap dark:text-white uppercase">
                                        {{ $data->nama }}
                                    </th>
                                    <td class="px-4 py-4">
                                        @if($data->stats['Hadir'] > 0)
                                            <span class="inline-flex items-center justify-center w-8 h-8 text-sm font-bold text-green-800 bg-green-100 rounded-full dark:bg-green-900 dark:text-green-300 border border-green-200">
                                                {{ $data->stats['Hadir'] }}
                                            </span>
                                        @else
                                            <span class="text-gray-300">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        @if($data->stats['Sakit'] > 0)
                                            <span class="inline-flex items-center justify-center w-8 h-8 text-sm font-bold text-yellow-800 bg-yellow-100 rounded-full dark:bg-yellow-900 dark:text-yellow-300 border border-yellow-200">
                                                {{ $data->stats['Sakit'] }}
                                            </span>
                                        @else
                                            <span class="text-gray-300">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        @if($data->stats['Izin'] > 0)
                                            <span class="inline-flex items-center justify-center w-8 h-8 text-sm font-bold text-blue-800 bg-blue-100 rounded-full dark:bg-blue-900 dark:text-blue-300 border border-blue-200">
                                                {{ $data->stats['Izin'] }}
                                            </span>
                                        @else
                                            <span class="text-gray-300">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        @if($data->stats['Alpha'] > 0)
                                            <span class="inline-flex items-center justify-center w-8 h-8 text-sm font-bold text-red-800 bg-red-100 rounded-full dark:bg-red-900 dark:text-red-300 border border-red-200 animate-pulse">
                                                {{ $data->stats['Alpha'] }}
                                            </span>
                                        @else
                                            <span class="text-gray-300">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        @if($data->stats['Pulang'] > 0)
                                            <span class="inline-flex items-center justify-center w-8 h-8 text-sm font-bold text-purple-800 bg-purple-100 rounded-full dark:bg-purple-900 dark:text-purple-300 border border-purple-200">
                                                {{ $data->stats['Pulang'] }}
                                            </span>
                                        @else
                                            <span class="text-gray-300">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        @if($data->stats['Telat'] > 0)
                                            <span class="inline-flex items-center justify-center w-8 h-8 text-sm font-bold text-indigo-800 bg-indigo-100 rounded-full dark:bg-indigo-900 dark:text-indigo-300 border border-indigo-200">
                                                {{ $data->stats['Telat'] }}
                                            </span>
                                        @else
                                            <span class="text-gray-300">-</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-left text-xs">
                                        @php
                                            $alphaDetails = $data->details->where('status', 'Alpha');
                                            $sakitDetails = $data->details->where('status', 'Sakit');
                                            $izinDetails  = $data->details->where('status', 'Izin');
                                            $pulangDetails = $data->details->where('status', 'Pulang');
                                            $telatDetails = $data->details->where('status', 'Telat');
                                            $hasDetails   = $alphaDetails->count() > 0 || $sakitDetails->count() > 0 || $izinDetails->count() > 0 || $pulangDetails->count() > 0 || $telatDetails->count() > 0;
                                        @endphp

                                        @if($hasDetails)
                                            <div class="flex flex-col gap-2 items-start">
                                                {{-- Alpha --}}
                                                @foreach($alphaDetails as $log)
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium text-red-700 bg-red-100 rounded-full border border-red-200 dark:bg-red-900/30 dark:text-red-300 dark:border-red-800">
                                                        <span class="font-bold">{{ $log->mapel }}</span>
                                                        <span class="font-normal opacity-80">({{ $log->guru }})</span>
                                                    </span>
                                                @endforeach

                                                {{-- Sakit --}}
                                                @foreach($sakitDetails as $log)
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium text-yellow-700 bg-yellow-100 rounded-full border border-yellow-200 dark:bg-yellow-900/30 dark:text-yellow-300 dark:border-yellow-800">
                                                        <span class="font-bold">{{ $log->mapel }}</span>
                                                        <span class="font-normal opacity-80">({{ $log->guru }})</span>
                                                    </span>
                                                @endforeach

                                                {{-- Izin --}}
                                                @foreach($izinDetails as $log)
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium text-blue-700 bg-blue-100 rounded-full border border-blue-200 dark:bg-blue-900/30 dark:text-blue-300 dark:border-blue-800">
                                                        <span class="font-bold">{{ $log->mapel }}</span>
                                                        <span class="font-normal opacity-80">({{ $log->guru }})</span>
                                                    </span>
                                                @endforeach

                                                {{-- Pulang --}}
                                                @foreach($pulangDetails as $log)
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium text-purple-700 bg-purple-100 rounded-full border border-purple-200 dark:bg-purple-900/30 dark:text-purple-300 dark:border-purple-800">
                                                        <span class="font-bold">{{ $log->mapel }}</span>
                                                        <span class="font-normal opacity-80">({{ $log->guru }})</span>
                                                    </span>
                                                @endforeach

                                                {{-- Telat --}}
                                                @foreach($telatDetails as $log)
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium text-indigo-700 bg-indigo-100 rounded-full border border-indigo-200 dark:bg-indigo-900/30 dark:text-indigo-300 dark:border-indigo-800">
                                                        <span class="font-bold">{{ $log->mapel }}</span>
                                                        <span class="font-normal opacity-80">({{ $log->guru }})</span>
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-gray-300 text-xs italic">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center text-gray-500 bg-white dark:bg-gray-800">
                                        Tidak ada data siswa.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            @else
                {{-- MODE SEDERHANA: VISUAL TIMELINE TABLE (Flowbite v4 Premium Style) --}}
                <div class="relative hidden min-w-0 w-full overflow-x-auto rounded-lg bg-white border border-gray-200 shadow-sm xl:block dark:bg-gray-800 dark:border-gray-700">
                    <table class="min-w-[800px] w-full text-sm text-left text-gray-500 dark:text-gray-400">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th scope="col" class="px-6 py-4 font-semibold tracking-wider">Siswa</th>
                                <th scope="col" class="px-6 py-4 font-semibold tracking-wider text-center w-32">Status</th>
                                <th scope="col" class="px-6 py-4 font-semibold tracking-wider">Timeline Aktivitas</th>
                                <th scope="col" class="px-6 py-4 font-semibold tracking-wider text-right">Resume</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse($rekapData as $data)
                                <tr class="bg-white hover:bg-gray-50 dark:bg-gray-800 dark:hover:bg-gray-700 transition-colors duration-200">
                                    {{-- Nama Siswa --}}
                                    <th scope="row" class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap dark:text-white">
                                        <div class="flex items-center gap-3">
                                            <div class="flex flex-col">
                                                <span class="text-sm font-semibold">{{ $data->nama }}</span>
                                                @if($data->daily_status == 'Alpha')
                                                    <span class="inline-flex items-center gap-1 mt-0.5 text-[10px] font-bold text-red-600 uppercase tracking-wide">
                                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM9.5 4a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM12 15H8a1 1 0 0 1 0-2h1v-3H8a1 1 0 0 1 0-2h2a1 1 0 0 1 1 1v4h1a1 1 0 0 1 0 2Z"/></svg>
                                                        Perlu Tindakan
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </th>
                                    
                                     {{-- Status Verdict Badge --}}
                                    <td class="px-6 py-4 text-center">
                                         @php
                                             $displayStatus = $data->daily_status == 'Telat' ? 'Hadir' : $data->daily_status;
                                             $badgeClasses = match($displayStatus) {
                                                 'Hadir' => 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-900/30 dark:text-blue-300 dark:border-blue-800',
                                                 'Alpha' => 'bg-red-100 text-red-800 border-red-200 dark:bg-red-900/30 dark:text-red-300 dark:border-red-800',
                                                 'Sakit' => 'bg-orange-100 text-orange-800 border-orange-200 dark:bg-orange-900/30 dark:text-orange-300 dark:border-orange-800',
                                                 'Izin' => 'bg-yellow-100 text-yellow-800 border-yellow-200 dark:bg-yellow-900/30 dark:text-yellow-300 dark:border-yellow-800',
                                                 'Pulang' => 'bg-purple-100 text-purple-800 border-purple-200 dark:bg-purple-900/30 dark:text-purple-300 dark:border-purple-800',
                                                 default => 'bg-gray-100 text-gray-800 border-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600'
                                             };
                                         @endphp
                                         <span class="{{ $badgeClasses }} text-xs font-semibold px-3 py-1 rounded-full border shadow-sm">
                                            {{ $displayStatus }}
                                         </span>
                                    </td>

                                    {{-- Visual Timeline --}}
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @forelse($data->details as $log)
                                                @php
                                                     $sessionColor = match($log->status) {
                                                         'Hadir' => 'bg-blue-500 hover:bg-blue-600 shadow-blue-200',
                                                         'Alpha' => 'bg-red-500 hover:bg-red-600 shadow-red-200',
                                                         'Sakit' => 'bg-orange-400 hover:bg-orange-500 shadow-orange-200',
                                                         'Izin' => 'bg-yellow-400 hover:bg-yellow-500 shadow-yellow-200',
                                                         'Pulang' => 'bg-purple-500 hover:bg-purple-600 shadow-purple-200',
                                                         'Telat' => 'bg-indigo-500 hover:bg-indigo-600 shadow-indigo-200',
                                                         default => 'bg-gray-400'
                                                     };
                                                @endphp
                                                
                                                {{-- Interactive Dot/Block --}}
                                                <button type="button" data-recap-session="{{ json_encode([$log->mapel, $log->guru, $log->jam_ke, $log->status, $log->catatan ?? '', $log->foto ?? '']) }}" aria-label="{{ 'Lihat sesi '.$log->mapel.' - '.$log->status }}" class="relative flex min-h-11 min-w-11 items-center justify-center rounded-md px-2 text-xs font-bold text-white {{ $sessionColor }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                                    {{ substr($log->status, 0, 1) }}
                                                </button>

                                            @empty
                                                <div class="flex items-center gap-2 px-3 py-1.5 bg-gray-50 border border-gray-200 rounded-md text-gray-400 text-xs dark:bg-gray-700/50 dark:border-gray-600">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                    <span>Belum ada sesi</span>
                                                </div>
                                            @endforelse
                                        </div>
                                    </td>

                                    {{-- Ringkasan Text --}}
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex flex-col items-end gap-1.5 text-xs font-medium">
                                            @if($data->keterangan ?? '')
                                                <span class="max-w-64 text-left leading-5 text-red-700 dark:text-red-300">{{ $data->keterangan }}</span>
                                            @endif
                                            @if($data->stats['Alpha'] > 0) 
                                                <span class="px-2 py-0.5 bg-red-50 text-red-600 rounded border border-red-100 dark:bg-red-900/20 dark:text-red-400 dark:border-red-900">
                                                    {{ $data->stats['Alpha'] }} Alpha
                                                </span>
                                            @endif
                                            @if($data->stats['Sakit'] > 0) 
                                                <span class="px-2 py-0.5 bg-orange-50 text-orange-600 rounded border border-orange-100 dark:bg-orange-900/20 dark:text-orange-400 dark:border-orange-900">
                                                    {{ $data->stats['Sakit'] }} Sakit
                                                </span>
                                            @endif
                                            @if($data->stats['Izin'] > 0) 
                                                <span class="px-2 py-0.5 bg-yellow-50 text-yellow-600 rounded border border-yellow-100 dark:bg-yellow-900/20 dark:text-yellow-400 dark:border-yellow-900">
                                                    {{ $data->stats['Izin'] }} Izin
                                                 </span>
                                            @endif
                                            @if($data->stats['Pulang'] > 0) 
                                                <span class="px-2 py-0.5 bg-purple-50 text-purple-600 rounded border border-purple-100 dark:bg-purple-900/20 dark:text-purple-400 dark:border-purple-900">
                                                    {{ $data->stats['Pulang'] }} Pulang
                                                 </span>
                                            @endif
                                            @php
                                                $totalHadir = ($data->stats['Hadir'] ?? 0) + ($data->stats['Telat'] ?? 0);
                                            @endphp
                                            @if($totalHadir > 0)
                                                <span class="px-2 py-0.5 bg-blue-50 text-blue-600 rounded border border-blue-100 dark:bg-blue-900/20 dark:text-blue-400 dark:border-blue-900">{{ $totalHadir }} Hadir</span>
                                            @endif
                                            @if(array_sum($data->stats) == 0)
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center text-gray-500 bg-white dark:bg-gray-800">
                                        <div class="flex flex-col items-center justify-center">
                                            <svg class="w-12 h-12 mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                            <p class="text-base font-medium">Tidak ada data ditampilkan</p>
                                            <p class="text-sm text-gray-400">Pilih kelas atau sesuaikan filter di atas</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 hidden flex-wrap justify-end xl:flex gap-x-6 gap-y-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                     <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 bg-blue-500 rounded-sm"></span> Hadir</div>
                     <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 bg-red-500 rounded-sm"></span> Alpha</div>
                     <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 bg-orange-400 rounded-sm"></span> Sakit</div>
                     <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 bg-yellow-400 rounded-sm"></span> Izin</div>
                     <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 bg-purple-500 rounded-sm"></span> Pulang</div>
                </div>
            @endif
            </div>
        @endif
        </x-attendance-live-recap>
    </div>
    @include('absensi._rekap-harian-dialog')
</x-layout.layout>
