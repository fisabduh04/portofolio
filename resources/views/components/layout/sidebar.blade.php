<aside id="top-bar-sidebar"
    class="fixed top-0 left-0 z-50 sm:z-40 w-64 h-full transition-transform -translate-x-full sm:translate-x-0"
    aria-label="Sidebar">
    <div class="flex h-full flex-col px-3 py-4 overflow-y-auto bg-neutral-primary-soft border-e border-default">
        <div class="flex items-center justify-between mb-5">
            <a href="{{ route('dashboard.index') }}" class="flex items-center ps-2.5">
                <img src="{{ $sekolah->logo_url }}" class="h-6 me-3"
                    alt="{{ $sekolah->nama_sekolah ?? 'SISTEM INFORMASI SEKOLAH' }} Logo" />
                <span
                    class="self-center text-lg text-heading font-semibold whitespace-nowrap">{{ $sekolah->nama_sekolah ?? 'SISTEM INFORMASI SEKOLAH' }}</span>
            </a>
            <button type="button" data-drawer-hide="top-bar-sidebar" aria-controls="top-bar-sidebar"
                class="text-body bg-transparent hover:bg-neutral-tertiary rounded-lg text-sm w-8 h-8 md:hidden inline-flex justify-center items-center">
                <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 14 14">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                </svg>
                <span class="sr-only">Close menu</span>
            </button>
        </div>
        <ul class="shrink-0 space-y-2 font-medium">
            @if(auth()->user()->role->isPayrollOnly() && auth()->user()->pegawai_id && auth()->user()->can('view', auth()->user()->pegawai))
                <li><a href="{{ route('pegawai.edit', auth()->user()->pegawai_id) }}" class="flex items-center px-2 py-1.5 text-body rounded-base hover:bg-neutral-tertiary hover:text-fg-brand">Data Pegawai Saya</a></li>
            @endif
            @can('access-school-modules')
                <li>
                    <a href="{{ route('dashboard.index') }}"
                        class="flex items-center px-2 py-1.5 text-body rounded-base hover:bg-neutral-tertiary hover:text-fg-brand group">
                        <svg class="w-5 h-5 transition duration-75 group-hover:text-fg-brand" aria-hidden="true"
                            xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round">
                            <rect width="7" height="9" x="3" y="3" rx="1" />
                            <rect width="7" height="5" x="14" y="3" rx="1" />
                            <rect width="7" height="9" x="14" y="12" rx="1" />
                            <rect width="7" height="5" x="3" y="16" rx="1" />
                        </svg>
                        <span class="ms-3">Dashboard</span>
                    </a>
                </li>

                @if(auth()->user()->can('manage-data-master') || auth()->user()->can('viewAny', \App\Models\Pegawai::class) || (auth()->user()->pegawai_id && auth()->user()->can('view', auth()->user()->pegawai)))
                    @php($masterMenuActive = request()->routeIs('tahun.*', 'jurusan.*', 'pegawai.*', 'kelas.*', 'mapel.*', 'siswa.*', 'kelassiswa.*', 'walikelas.*', 'dokumen.*'))
                    <li>
                        <button type="button"
                            class="flex items-center w-full px-2 py-1.5 transition duration-75 rounded-base group {{ $masterMenuActive ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}"
                            aria-controls="dropdown-akademik" data-collapse-toggle="dropdown-akademik"
                            aria-expanded="{{ $masterMenuActive ? 'true' : 'false' }}">
                            <svg class="w-5 h-5 transition duration-75 {{ $masterMenuActive ? 'text-fg-brand' : 'group-hover:text-fg-brand' }}"
                                aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                                <path d="M6 12v5c3.333 3 8.667 3 12 0v-5" />
                            </svg>
                            <span class="flex-1 text-left ms-3 rtl:text-right whitespace-nowrap">Data Master</span>
                            <svg class="w-3 h-3 {{ $masterMenuActive ? 'text-fg-brand' : 'group-hover:text-fg-brand' }}"
                                aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="m1 1 4 4 4-4" />
                            </svg>
                        </button>
                        <ul id="dropdown-akademik" class="{{ $masterMenuActive ? '' : 'hidden' }} py-2 space-y-2">
                            @can('manage-data-master')
                            <li>
                                <a href="{{ route('tahun.index') }}"
                                    class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Tahun
                                    Akademik</a>
                            </li>

                            <li>
                                <a href="{{ route('jurusan.index') }}"
                                    class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Jurusan</a>
                            </li>
                            <li>
                                <a href="{{ route('kelas.index') }}"
                                    class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Kelas</a>
                            </li>
                            <li>
                                <a href="{{ route('mapel.index') }}"
                                    class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Mata
                                    Pelajaran</a>
                            </li>
                              @can('viewAny', \App\Models\Pegawai::class)
                                <li><a href="{{ route('pegawai.index') }}" class="flex items-center w-full px-2 py-1.5 text-body rounded-base pl-11 hover:bg-neutral-tertiary hover:text-fg-brand">Data Pegawai</a></li>
                            @else
                                @if(auth()->user()->pegawai_id && auth()->user()->can('view', auth()->user()->pegawai))
                                    <li><a href="{{ route('pegawai.edit', auth()->user()->pegawai_id) }}" class="flex items-center w-full px-2 py-1.5 text-body rounded-base pl-11 hover:bg-neutral-tertiary hover:text-fg-brand">Data Pegawai Saya</a></li>
                                @endif
                            @endcan
                            <li>
                                <a href="{{ route('siswa.index') }}"
                                    class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Siswa</a>
                            </li>
                            <li>
                                <a href="{{ route('kelassiswa.index') }}"
                                    class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Rombongan
                                    Belajar</a>
                            </li>

                            <li>
                                <a href="{{ route('walikelas.index') }}"
                                    class="flex items-center w-full px-2 py-1.5 transition duration-75 rounded-base pl-11 group {{ request()->routeIs('walikelas.*') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}">Wali
                                    Kelas</a>
                            </li>
                            @can('viewAny', \App\Models\Dokumen::class)
                                <li>
                                    <a href="{{ route('dokumen.index') }}"
                                        @if (request()->routeIs('dokumen.*', 'google-drive.*')) aria-current="page" @endif
                                        class="flex items-center w-full px-2 py-1.5 transition duration-75 rounded-base pl-11 group {{ request()->routeIs('dokumen.*', 'google-drive.*') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}">Arsip
                                        Dokumen</a>
                                </li>
                            @endcan
                            @endcan
                        </ul>
                    </li>
                @endif



                @can('manage-buku-tamu')
                    @php($guestbookActive = request()->routeIs('buku-tamu.*'))
                    @php($boundVisit = request()->route('bukuTamu'))
                    @php($activeGuestType = $boundVisit instanceof \App\Models\BukuTamu ? $boundVisit->jenis : request('jenis', 'umum'))
                    <li>
                        <button type="button" class="flex w-full items-center rounded-base px-2 py-1.5 text-body hover:bg-neutral-tertiary hover:text-fg-brand" aria-controls="dropdown-buku-tamu" data-collapse-toggle="dropdown-buku-tamu" aria-expanded="{{ $guestbookActive ? 'true' : 'false' }}">
                            <svg class="size-5 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4h13a3 3 0 0 1 3 3v13H7a3 3 0 0 1-3-3V4Zm0 12h16M8 8h8m-8 4h5" /></svg>
                            <span class="ms-3 flex-1 text-left">Buku Tamu</span>
                            <svg class="size-3" aria-hidden="true" viewBox="0 0 10 6" fill="none"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 4 4 4-4" /></svg>
                        </button>
                        <ul id="dropdown-buku-tamu" class="{{ $guestbookActive ? '' : 'hidden' }} space-y-1 py-2">
                            @foreach(\App\Models\BukuTamu::TYPES as $guestType => $guestLabel)
                                <li><a href="{{ route('buku-tamu.index', ['jenis' => $guestType]) }}" @if($guestbookActive && $activeGuestType === $guestType) aria-current="page" @endif class="flex min-h-11 items-center rounded-base py-1.5 pl-10 pr-2 text-sm {{ $guestbookActive && $activeGuestType === $guestType ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}">{{ $guestLabel }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @endcan

                @can('view-kepegawaian')
                    <!-- Menu Kepegawaian Baru -->
                    <li>
                        <button type="button"
                            class="flex items-center w-full px-2 py-1.5 transition duration-75 rounded-base group {{ request()->routeIs('attendance.*') && !request()->routeIs('attendance.payroll.*', 'attendance.fingerprint.*', 'attendance.setting') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}"
                            aria-controls="dropdown-kepegawaian" data-collapse-toggle="dropdown-kepegawaian"
                            aria-expanded="{{ request()->routeIs('attendance.*') && !request()->routeIs('attendance.payroll.*', 'attendance.fingerprint.*', 'attendance.setting') ? 'true' : 'false' }}">
                            <svg class="w-5 h-5 transition duration-75 {{ request()->routeIs('attendance.*') && !request()->routeIs('attendance.payroll.*', 'attendance.fingerprint.*', 'attendance.setting') ? 'text-fg-brand' : 'group-hover:text-fg-brand' }}"
                                aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            <span class="flex-1 text-left ms-3 rtl:text-right whitespace-nowrap">Kepegawaian</span>
                            <svg class="w-3 h-3 {{ request()->routeIs('attendance.*') && !request()->routeIs('attendance.payroll.*', 'attendance.fingerprint.*', 'attendance.setting') ? 'text-fg-brand' : 'group-hover:text-fg-brand' }}"
                                aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="m1 1 4 4 4-4" />
                            </svg>
                        </button>
                        <ul id="dropdown-kepegawaian"
                            class="{{ request()->routeIs('attendance.*') && !request()->routeIs('attendance.payroll.*', 'attendance.fingerprint.*', 'attendance.setting') ? '' : 'hidden' }} py-2 space-y-2">
                            <li>
                                <a href="{{ route('attendance.create') }}"
                                    class="flex items-center w-full px-2 py-1.5 transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand {{ request()->routeIs('attendance.create') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body' }}">Presensi
                                    Manual Guru</a>
                            </li>
                            <li>
                                <a href="{{ route('attendance.rekap-guru') }}"
                                    class="flex items-center w-full px-2 py-1.5 transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand {{ request()->routeIs('attendance.rekap-guru*') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body' }}">Rekap
                                    Presensi Guru</a>
                            </li>
                            <li>
                                <a href="{{ route('attendance.rules.index') }}"
                                    class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Aturan
                                    Kehadiran</a>
                            </li>
                            <li>
                                <a href="{{ route('attendance.index') }}"
                                    class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Dashboard
                                    Absensi</a>
                            </li>
                            <li>
                                <a href="{{ route('attendance.report') }}"
                                    class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Laporan
                                    Absensi</a>
                            </li>
                            <li>
                                <a href="{{ route('attendance.wajib-hadir.index') }}"
                                    class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Jadwal
                                    Wajib Hadir</a>
                            </li>
                            <li>
                                <a href="{{ route('attendance.events.index') }}"
                                    class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Event
                                    Khusus</a>
                            </li>
                            <li>
                                <a href="{{ route('attendance.izin.index') }}"
                                    class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Izin/Cuti</a>
                            </li>
                        </ul>
                    </li>
                @endcan

                <li>
                    <button type="button"
                        class="flex items-center w-full px-2 py-1.5 transition duration-75 rounded-base group {{ request()->routeIs('jadwal.presensiHarian', 'absensi.harian.*', 'absensi.piket') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}"
                        aria-controls="dropdown-presensi" data-collapse-toggle="dropdown-presensi"
                        aria-expanded="{{ request()->routeIs('jadwal.presensiHarian', 'absensi.harian.*', 'absensi.piket') ? 'true' : 'false' }}">
                        <svg class="w-5 h-5 transition duration-75 {{ request()->routeIs('jadwal.presensiHarian', 'absensi.harian.*', 'absensi.piket') ? 'text-fg-brand' : 'group-hover:text-fg-brand' }}"
                            aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path
                                d="M11 5H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-5m-1.414-9.414a2 2 0 1 1 2.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span class="flex-1 text-left ms-3 rtl:text-right whitespace-nowrap">Presensi</span>
                        <svg class="w-3 h-3 {{ request()->routeIs('jadwal.presensiHarian', 'absensi.harian.*', 'absensi.piket') ? 'text-fg-brand' : 'group-hover:text-fg-brand' }}"
                            aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m1 1 4 4 4-4" />
                        </svg>
                    </button>
                    <ul id="dropdown-presensi"
                        class="{{ request()->routeIs('jadwal.presensiHarian', 'absensi.harian.*', 'absensi.piket') ? '' : 'hidden' }} py-2 space-y-2">
                        <li>
                            <a href="{{ route('jadwal.presensiHarian') }}"
                                class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Presensi
                                Siswa</a>
                        </li>

                        <li>
                            <a href="{{ route('absensi.harian.index') }}"
                                class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Absensi
                                Harian</a>
                        </li>
                        @if (auth()->user()->hasPiketSchedule())
                            <li>
                                <a href="{{ route('absensi.piket') }}"
                                    class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Guru
                                    Piket</a>
                            </li>
                        @endif
                    </ul>
                </li>

                <li>
                    <button type="button"
                        class="flex items-center w-full px-2 py-1.5 transition duration-75 rounded-base group {{ request()->routeIs('jadwal.index', 'jadwal-piket.*', 'hari-libur.*') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}"
                        aria-controls="dropdown-absensi" data-collapse-toggle="dropdown-absensi"
                        aria-expanded="{{ request()->routeIs('jadwal.index', 'jadwal-piket.*', 'hari-libur.*') ? 'true' : 'false' }}">
                        <svg class="w-5 h-5 transition duration-75 {{ request()->routeIs('jadwal.index', 'jadwal-piket.*', 'hari-libur.*') ? 'text-fg-brand' : 'group-hover:text-fg-brand' }}"
                            aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0z" />
                        </svg>
                        <span class="flex-1 text-left ms-3 rtl:text-right whitespace-nowrap">Jadwal</span>
                        <svg class="w-3 h-3 {{ request()->routeIs('jadwal.index', 'jadwal-piket.*', 'hari-libur.*') ? 'text-fg-brand' : 'group-hover:text-fg-brand' }}"
                            aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m1 1 4 4 4-4" />
                        </svg>
                    </button>
                    <ul id="dropdown-absensi"
                        class="{{ request()->routeIs('jadwal.index', 'jadwal-piket.*', 'hari-libur.*') ? '' : 'hidden' }} py-2 space-y-2">
                        <li>
                            <a href="{{ route('jadwal.index') }}"
                                class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Jadwal
                                Mata Pelajaran</a>
                        </li>
                        @can('manage-jadwal')
                            <li>
                                <a href="{{ route('jadwal-piket.index') }}"
                                    class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Jadwal
                                    Piket</a>
                            </li>
                            <li>
                                <a href="{{ route('hari-libur.index') }}"
                                    class="flex items-center w-full px-2 py-1.5 text-body transition duration-75 rounded-base pl-11 group hover:bg-neutral-tertiary hover:text-fg-brand">Jadwal
                                    Libur</a>
                            </li>
                        @endcan
                    </ul>
                </li>

                @can('view-rekapitulasi')
                    <li>
                        <button type="button"
                            class="flex items-center w-full px-2 py-1.5 transition duration-75 rounded-base group {{ request()->routeIs('absensi.rekap*', 'jadwal.rekap') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}"
                            aria-controls="dropdown-rekap" data-collapse-toggle="dropdown-rekap"
                            aria-expanded="{{ request()->routeIs('absensi.rekap*', 'jadwal.rekap') ? 'true' : 'false' }}">
                            <svg class="w-5 h-5 transition duration-75 {{ request()->routeIs('absensi.rekap*', 'jadwal.rekap') ? 'text-fg-brand' : 'group-hover:text-fg-brand' }}"
                                aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 3v18h18" />
                                <path d="M18 17V9" />
                                <path d="M13 17V5" />
                                <path d="M8 17v-3" />
                            </svg>
                            <span class="flex-1 text-left ms-3 rtl:text-right whitespace-nowrap">Rekapitulasi</span>
                            <svg class="w-3 h-3 {{ request()->routeIs('absensi.rekap*', 'jadwal.rekap') ? 'text-fg-brand' : 'group-hover:text-fg-brand' }}"
                                aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="m1 1 4 4 4-4" />
                            </svg>
                        </button>
                        <ul id="dropdown-rekap"
                            class="{{ request()->routeIs('absensi.rekap*', 'jadwal.rekap') ? '' : 'hidden' }} py-2 space-y-2">
                            <li>
                                <a href="{{ route('absensi.rekap-harian') }}"
                                    class="flex items-center w-full px-2 py-1.5 transition duration-75 rounded-base pl-11 group {{ request()->routeIs('absensi.rekap-harian') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}">Laporan
                                    Harian</a>
                            </li>
                            <li>
                                <a href="{{ route('absensi.rekap-bulanan') }}"
                                    class="flex items-center w-full px-2 py-1.5 transition duration-75 rounded-base pl-11 group {{ request()->routeIs('absensi.rekap-bulanan') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}">Bulanan</a>
                            </li>
                            <li>
                                <a href="{{ route('absensi.rekap-tahunan') }}"
                                    class="flex items-center w-full px-2 py-1.5 transition duration-75 rounded-base pl-11 group {{ request()->routeIs('absensi.rekap-tahunan') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}">Tahunan</a>
                            </li>
                            <li>
                                <a href="{{ route('absensi.rekap-periode') }}"
                                    class="flex items-center w-full px-2 py-1.5 transition duration-75 rounded-base pl-11 group {{ request()->routeIs('absensi.rekap-periode') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}">Laporan
                                    Periode</a>
                            </li>

                        </ul>
                    </li>
                @endcan
            @endcan
            @if(auth()->user()->can('manage-sekolah') || auth()->user()->can('manage-data-master') || auth()->user()->can('manage-google-drive-settings') || auth()->user()->can('view-kepegawaian'))
                @php($settingsMenuActive = request()->routeIs('sekolah.*', 'operator.users.*', 'settings.google-drive.*', 'google-drive.*', 'attendance.fingerprint.*', 'attendance.setting'))
                <li>
                    <button type="button" aria-controls="dropdown-pengaturan" data-collapse-toggle="dropdown-pengaturan" aria-expanded="{{ $settingsMenuActive ? 'true' : 'false' }}"
                        class="flex min-h-11 w-full items-center rounded-base px-2 py-1.5 group {{ $settingsMenuActive ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}">
                        <svg class="h-5 w-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 17h16M8 4v6m8 4v6" /></svg>
                        <span class="ms-3 flex-1 text-left">Pengaturan</span>
                        <svg class="h-3 w-3" aria-hidden="true" fill="none" viewBox="0 0 10 6"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 4 4 4-4" /></svg>
                    </button>
                    <ul id="dropdown-pengaturan" class="{{ $settingsMenuActive ? '' : 'hidden' }} space-y-2 py-2">
                        @can('manage-sekolah')
                            <li><a href="{{ route('sekolah.index') }}" class="flex min-h-11 items-center rounded-base px-2 py-1.5 pl-11 {{ request()->routeIs('sekolah.*') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}">Identitas Sekolah</a></li>
                        @endcan
                        @can('manage-data-master')
                            <li><a href="{{ route('operator.users.index') }}" class="flex min-h-11 items-center rounded-base px-2 py-1.5 pl-11 {{ request()->routeIs('operator.users.*') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}">Pengguna &amp; Hak Akses</a></li>
                        @endcan
                        @can('manage-google-drive-settings')
                            <li><a href="{{ route('settings.google-drive.edit') }}" class="flex min-h-11 items-center rounded-base px-2 py-1.5 pl-11 {{ request()->routeIs('settings.google-drive.*') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}">Google Drive</a></li>
                        @endcan
                        @can('view-kepegawaian')
                            <li><a href="{{ route('attendance.fingerprint.index') }}" class="flex min-h-11 items-center rounded-base px-2 py-1.5 pl-11 {{ request()->routeIs('attendance.fingerprint.*') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}">Mesin Finger</a></li>
                            <li><a href="{{ route('attendance.setting') }}" class="flex min-h-11 items-center rounded-base px-2 py-1.5 pl-11 {{ request()->routeIs('attendance.setting') ? 'bg-neutral-tertiary text-fg-brand' : 'text-body hover:bg-neutral-tertiary hover:text-fg-brand' }}">Konfigurasi</a></li>
                        @endcan
                    </ul>
                </li>
            @endif
        </ul>

        <footer class="mt-auto shrink-0 px-2 pt-6 pb-2">
            <p class="border-t border-default pt-3 text-xs leading-relaxed text-body-subtle">
                Luaran Pengabdian kepada Masyarakat
                <span class="block font-medium text-body">Politeknik Negeri Madura</span>
            </p>
        </footer>
    </div>
</aside>
