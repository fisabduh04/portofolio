<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="referrer" content="no-referrer">
    <title>Cetak Kartu Siswa</title>
    <style>
        @page { size: A4; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 16px; color: #111827; background: #f3f4f6; font: 12px Arial, sans-serif; }
        .toolbar { margin-bottom: 16px; } button { padding: 12px 20px; cursor: pointer; }
        .cards { display: grid; grid-template-columns: repeat(2, 86mm); gap: 6mm; }
        .card { width: 86mm; height: 57mm; padding: 4mm; border: 1px solid #64748b; border-radius: 3mm; background: white; break-inside: avoid; page-break-inside: avoid; }
        .school { margin: 0 0 3mm; border-bottom: 2px solid #1d4ed8; padding-bottom: 2mm; font-size: 12px; }
        .identity { display: flex; gap: 3mm; align-items: center; }
        .photo { width: 17mm; height: 23mm; object-fit: cover; background: #e5e7eb; }
        .text { flex: 1; min-width: 0; overflow-wrap: anywhere; } .text strong { display: block; font-size: 12px; margin-bottom: 2mm; }
        .qr { width: 31mm; height: 31mm; flex-shrink: 0; } .note { margin: 2mm 0 0; font-size: 8px; }
        @media print { body { padding: 0; background: white; } .toolbar { display: none; } }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" onclick="window.print()">Cetak kartu</button><p>Gunakan ukuran aktual / skala 100%, tanpa header/footer browser. Uji satu kartu sebelum mencetak massal.</p></div>
    <main class="cards">
        @foreach($cards as $card)
            <article class="card">
                <h1 class="school">{{ $sekolah->nama_sekolah ?? 'Kartu Siswa' }}</h1>
                <div class="identity">
                    @if($card['student']->foto)<img class="photo" src="{{ asset('storage/'.$card['student']->foto) }}" alt="Foto {{ $card['student']->nama }}">@else<div class="photo" aria-label="Foto belum tersedia"></div>@endif
                    <div class="text"><strong>{{ $card['student']->nama }}</strong><div>NIPD: {{ $card['student']->nipd }}</div><div>Kelas: {{ $kelas->kelas }}</div></div>
                    <img class="qr" src="{{ $card['qr'] }}" alt="QR kartu {{ $card['student']->nama }}">
                </div>
                <p class="note">Kartu pribadi · Tunjukkan kepada petugas · Tidak boleh dipindahtangankan</p>
            </article>
        @endforeach
    </main>
</body>
</html>
