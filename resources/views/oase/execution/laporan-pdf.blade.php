{{--
    Laporan OASe (PDF A3 landscape, 4 kolom), mengikuti contoh laporan dari user.
    Dirender Browsershot, jadi CSS & gambar ditanam langsung (tanpa layout,
    tanpa aset dari internet). Isi dari App\Services\OASe\OaseLaporanPdfIsi.
    Kolom boleh berlanjut ke halaman berikutnya kalau temuan/catatannya panjang.
--}}
@php
    use App\Services\OASe\OaseLaporanPdfIsi;

    $foto = public_path('images/portal/modul-hero.jpg');
    $fotoData = is_file($foto) ? 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($foto)) : null;
    $skor = $laporan['skor'];
    $keliling = 2 * M_PI * 42;
    // Lebih dari 7 temuan: kolom 3 hanya memuat 5 terberat, daftar lengkap di lampiran.
    $maksTemuan = 5;
    $pakaiLampiran = count($laporan['temuan']) > 7;
    $isiDonat = $keliling * ($skor['total'] ?? 0) / 100;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan OASe {{ $laporan['kode'] }}</title>
<style>
    @page { size: A3 landscape; margin: 6mm; }
    * { box-sizing: border-box; }
    html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    body { margin: 0; padding-right: 1px; font: 11px/1.36 "Segoe UI", "Noto Sans", "Open Sans", "Liberation Sans", Arial, sans-serif; color: #16202c; background: #fff; }
    h1, h2, h3, p, ul { margin: 0; }
    ul { padding: 0; list-style: none; }

    .kepala { position: relative; display: flex; background: #14202e; border-radius: 6px; overflow: hidden; min-height: 0; }
    .kepala__isi { width: 60%; padding: 12px 18px; }
    .kepala h1 { font-size: 27px; line-height: 1.12; font-weight: 800; color: #fff; }
    .kepala h1 b { color: #ffc91f; }
    .kepala__kode { margin: 2px 0 7px; color: #c5ced8; font-size: 12px; }
    .kepala__foto { width: 40%; background-size: cover; background-position: right center; }
    .info { width: 100%; border-collapse: collapse; background: #fff; border-radius: 4px; overflow: hidden; }
    .info th { width: 150px; background: #ffc91f; text-align: left; font-weight: 700; padding: 3px 10px; vertical-align: top; }
    .info td { padding: 3px 10px; overflow-wrap: anywhere; }
    .info tr + tr th { border-top: 1px solid #e6b10f; }
    .info tr + tr td { border-top: 1px solid #e3e7ec; }

    .kolom { display: flex; align-items: flex-start; gap: 10px; margin-top: 10px; }
    .kolom > section { min-width: 0; }
    .k1 { flex: 22; } .k2 { flex: 21; } .k3 { flex: 31; } .k4 { flex: 26; }
    h2 { background: #14202e; color: #ffc91f; font-size: 15px; font-weight: 800; padding: 6px 10px; border-radius: 4px; margin-bottom: 8px; }
    h2 span { color: #fff; margin-right: 6px; }
    h3 { background: #ffc91f; font-size: 12px; font-weight: 700; padding: 3px 9px; border-radius: 3px; margin: 10px 0 5px; break-after: avoid; }
    .halus { color: #4a5663; }
    .kecil { font-size: 10px; }

    .hasil { display: flex; gap: 12px; align-items: center; }
    .hasil svg { width: 104px; height: 104px; flex: none; }

    table.data { width: 100%; border-collapse: collapse; }
    .data thead { display: table-header-group; }
    .data th { background: #14202e; color: #fff; font-weight: 700; padding: 4px 6px; border: 1px solid #14202e; text-align: center; }
    .data td { padding: 4px 6px; border: 1px solid #cdd4dc; vertical-align: middle; overflow-wrap: break-word; }
    .data tr { break-inside: avoid; }
    .data .tengah { text-align: center; }
    .data tr.lemah td { background: #fde4e4; }
    .data tr.total td { background: #ffc91f; font-weight: 800; }

    .data--temuan { table-layout: fixed; }
    .data--temuan th:nth-child(1) { width: 5%; } .data--temuan th:nth-child(2) { width: 13%; }
    .data--temuan th:nth-child(3) { width: 16%; } .data--temuan th:nth-child(5) { width: 19%; }
    .lampiran { break-before: page; }
    .lampiran .data--temuan th:nth-child(1) { width: 3%; } .lampiran .data--temuan th:nth-child(2) { width: 6%; }
    .lampiran .data--temuan th:nth-child(3) { width: 9%; } .lampiran .data--temuan th:nth-child(5) { width: 15%; }

    .lv { display: inline-block; min-width: 48px; padding: 2px 6px; white-space: nowrap; border-radius: 3px; font-weight: 700; text-align: center; }
    .lv--Red { background: #c81e2b; color: #fff; }
    .lv--Yellow { background: #ffd84a; color: #16202c; }
    .lv--Blue { background: #2f6fd0; color: #fff; }
    .lv--Green { background: #58b957; color: #10240f; }
    .sebaran { display: grid; grid-template-columns: repeat(4, 1fr); gap: 5px; break-inside: avoid; }
    .sebaran div { border: 1px solid #cdd4dc; border-radius: 4px; text-align: center; overflow: hidden; font-size: 20px; font-weight: 800; }
    .sebaran .lv { display: block; font-size: 12px; border-radius: 0; }

    .butir li { position: relative; padding-left: 13px; margin-bottom: 3px; break-inside: avoid; overflow-wrap: anywhere; }
    .butir li::before { content: ""; position: absolute; left: 2px; top: 6px; width: 5px; height: 5px; border-radius: 50%; background: #d99a00; }

    .bahaya { display: flex; gap: 10px; background: #b91420; color: #fff; border-radius: 4px; padding: 9px 11px; margin-top: 12px; break-inside: avoid; }
    .bahaya svg { width: 32px; height: 32px; flex: none; }
    .bahaya b { display: block; font-size: 14px; }

    .cc { border: 1px solid #cdd4dc; border-radius: 4px; margin-bottom: 7px; break-inside: avoid; overflow: hidden; }
    .cc__judul { display: flex; background: #14202e; color: #fff; font-weight: 700; }
    .cc__judul i { font-style: normal; background: #ffc91f; color: #14202e; padding: 5px 9px; flex: none; font-weight: 800; }
    .cc__judul span { padding: 5px 9px; overflow-wrap: anywhere; }
    .cc--buruk .cc__judul { background: #a51420; }
    .cc__isi { display: flex; justify-content: space-between; gap: 8px; padding: 5px 9px; }

    .nada { font-weight: 700; }
    .nada--baik { color: #1c6b2c; } .nada--catatan { color: #8a5a00; } .nada--buruk { color: #b01420; } .nada--netral { color: #4a5663; }
    td.nada--baik { background: #e2f4e3; } td.nada--catatan { background: #fff3cc; } td.nada--buruk { background: #fde4e4; } td.nada--netral { background: #f1f3f5; }

    .kritis { display: block; margin-top: 2px; font-size: 9.5px; font-weight: 700; color: #b01420; }
    .rekap { background: #ffc91f; border-radius: 4px; padding: 5px 10px; margin: 8px 0 0; font-weight: 700; text-align: center; break-inside: avoid; }

    .cetak { display: flex; gap: 14px; align-items: center; padding: 12px 16px; background: #fff3cc; font-size: 14px; }
    .cetak button { font: inherit; font-weight: 700; padding: 8px 16px; border: 0; border-radius: 4px; background: #14202e; color: #fff; cursor: pointer; }
    @media print { .cetak { display: none; } }
    /* Lebar area cetak A3 landscape, dipakai juga saat mengukur tinggi (skrip di bawah). */
    @media screen { body { width: 408mm; } }
</style>
</head>
<body>
@if($cetakManual ?? false)
<div class="cetak">
    <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    <span>PDF otomatis gagal dibuat di server. Tekan tombol ini, lalu pilih tujuan &ldquo;Simpan sebagai PDF&rdquo; dengan ukuran kertas A3 landscape.</span>
</div>
@endif

<header class="kepala">
    <div class="kepala__isi">
        <h1>LAPORAN OPERATIONAL ASSESSMENT &amp;<br>SPECIFIC OBSERVATION <b>(OASe)</b></h1>
        <p class="kepala__kode">{{ $laporan['kode'] }} &middot; dibuat dari BeSentry {{ now()->locale('id')->translatedFormat('j F Y H:i') }}</p>
        <table class="info">
            @foreach($laporan['info'] as [$label, $nilai])
            <tr><th>{{ $label }}</th><td>{{ $nilai }}</td></tr>
            @endforeach
        </table>
    </div>
    @if($fotoData)
    <div class="kepala__foto" style="background-image:url('{{ $fotoData }}')"></div>
    @endif
</header>

<main class="kolom">
    <section class="k1">
        <h2><span>1</span>EXECUTIVE SUMMARY</h2>
        <div class="hasil">
            <svg viewBox="0 0 100 100" role="img" aria-label="Hasil keseluruhan {{ OaseLaporanPdfIsi::persen($skor['total']) }}">
                <circle cx="50" cy="50" r="42" fill="none" stroke="#e3e7ec" stroke-width="10"/>
                @if($isiDonat > 0)
                <circle cx="50" cy="50" r="42" fill="none" stroke="#e8ae00" stroke-width="10" stroke-dasharray="{{ round($isiDonat, 2) }} {{ round($keliling, 2) }}" transform="rotate(-90 50 50)"/>
                @endif
                <text x="50" y="55" text-anchor="middle" font-size="16" font-weight="800" fill="#16202c">{{ OaseLaporanPdfIsi::persen($skor['total']) }}</text>
            </svg>
            <p><b>Hasil keseluruhan</b><br>{{ $laporan['ringkasan'] }}</p>
        </div>

        @if($laporan['adaRed'])
        <div class="bahaya">
            <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M12 3 1.8 21h20.4L12 3Z"/><path d="M12 10v5M12 18v.01"/></svg>
            <div>
                <b>PERINGATAN KESELAMATAN</b>
                Temuan Red: {{ \Illuminate\Support\Str::limit($laporan['temuanRed'][0], 220) }}@if(count($laporan['temuanRed']) > 1) (dan {{ count($laporan['temuanRed']) - 1 }} temuan Red lain)@endif
                <b style="font-size:12px;margin-top:4px">PEKERJAAN WAJIB DIHENTIKAN (STOP) dan dieskalasi ke PJO.</b>
            </div>
        </div>
        @endif
        @if($laporan['stopOperasi'])
        <p style="margin-top:8px">Stop operasi saat assessment: <b>{{ $laporan['stopOperasi'] }}</b></p>
        @endif

        <h3>Tingkat kepatuhan per parameter PEEPO</h3>
        @php $terendah = collect($skor['peepo'])->pluck('persen')->filter(fn ($p) => $p !== null && $p < 100)->min(); @endphp
        <table class="data">
            <thead><tr><th>Parameter</th><th>Tingkat Kepatuhan</th><th>Temuan</th></tr></thead>
            <tbody>
                @foreach($skor['peepo'] as $p)
                <tr @class(['lemah' => $terendah !== null && $p['persen'] === $terendah])>
                    <td><b>{{ $p['nama'] }}</b></td>
                    <td class="tengah">{{ OaseLaporanPdfIsi::persen($p['persen']) }}</td>
                    <td class="tengah">{{ count($p['temuan']) }}@if($p['temuan']) ({{ collect($p['temuan'])->countBy()->map(fn ($n, $l) => $n > 1 ? "$n $l" : $l)->implode(', ') }})@endif</td>
                </tr>
                @endforeach
                <tr class="total"><td>Total</td><td class="tengah">{{ OaseLaporanPdfIsi::persen($skor['total']) }}</td><td class="tengah">{{ $skor['jumlahTemuan'] }}</td></tr>
            </tbody>
        </table>
        <p class="halus kecil" style="margin-top:6px"><b>Metode skoring:</b> setiap pertanyaan berbobot sesuai level risikonya (Red = 4, Yellow = 3, Blue = 2, Green = 1). Pertanyaan yang sesuai memperoleh bobot penuh, yang tidak sesuai memperoleh 0.</p>

        <h3>Sebaran temuan berdasarkan level</h3>
        <div class="sebaran">
            @foreach($laporan['sebaran'] as $level => $jumlah)
            <div><span class="lv lv--{{ $level }}">{{ $level }}</span>{{ $jumlah }}</div>
            @endforeach
        </div>

        @if($laporan['poin'])
        <h3>Poin utama</h3>
        <ul class="butir">
            @foreach($laporan['poin'] as [$tebal, $lanjutan])
            <li><b>{{ $tebal }}</b> {{ $lanjutan }}</li>
            @endforeach
        </ul>
        @endif

    </section>

    <section class="k2">
        <h2><span>2</span>CRITICAL CONTROL</h2>
        @if($laporan['kejadianUtama'])
        <h3 style="margin-top:0">Kejadian utama yang dicegah</h3>
        <ul class="butir">
            @foreach($laporan['kejadianUtama'] as $kejadian)<li>{{ $kejadian }}</li>@endforeach
        </ul>
        @endif
        <h3>Hasil verifikasi Critical Control</h3>
        @forelse($laporan['kontrol'] as $i => $cc)
        <div class="cc cc--{{ $cc['nada'] }}">
            <div class="cc__judul"><i>CC-{{ $i + 1 }}</i><span>{{ $cc['nama'] }}</span></div>
            <div class="cc__isi">
                <span class="nada nada--{{ $cc['nada'] }}">{{ $cc['status'] }}</span>
                @if($cc['jenis'])<span class="halus">{{ $cc['jenis'] }}</span>@endif
            </div>
        </div>
        @empty
        <p class="halus">Critical Control belum diisi pada rencana assessment ini.</p>
        @endforelse

        <h3>Legenda tindak lanjut</h3>
        <table class="data">
            <thead><tr><th>Level</th><th>Tindak Lanjut</th><th>Kriteria</th></tr></thead>
            <tbody>
                @foreach($laporan['legenda'] as $level => [$tindak, $kriteria])
                <tr><td class="tengah"><span class="lv lv--{{ $level }}">{{ $level }}</span></td><td style="width:28%"><b>{{ $tindak }}</b></td><td class="kecil">{{ $kriteria }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section class="k3">
        <h2><span>3</span>TEMUAN KETIDAKSESUAIAN</h2>
        <p style="margin-bottom:7px"><b>Seluruh temuan di bawah ini wajib dimasukkan ke dalam BEATS. Pekerjaan dihentikan jika hasil assessment tidak memadai.</b></p>
        @if($laporan['temuan'])
        @include('oase.execution._laporan-pdf-temuan', ['daftar' => $pakaiLampiran ? array_slice($laporan['temuan'], 0, $maksTemuan) : $laporan['temuan']])
        @if($pakaiLampiran)
        <p class="halus" style="margin-top:5px">{{ count($laporan['temuan']) - $maksTemuan }} temuan lain ada di lampiran daftar temuan lengkap.</p>
        @endif
        @else
        <p class="halus">Tidak ada temuan yang dicatat pada assessment ini.</p>
        @endif
        <p class="rekap">Rekap: @foreach($laporan['sebaran'] as $level => $jumlah){{ $level }} {{ $jumlah }} | @endforeach Total {{ $skor['jumlahTemuan'] }} temuan</p>
    </section>

    <section class="k4">
        <h2><span>4</span>EVALUASI DAN KESIMPULAN</h2>
        <table class="data">
            <thead><tr><th>Aspek Evaluasi</th><th>Hasil</th><th>Pilihan Penilaian</th></tr></thead>
            <tbody>
                @foreach($laporan['kesimpulan'] as $i => $k)
                <tr>
                    <td><b>{{ $i + 1 }}. {{ $k['judul'] }}</b></td>
                    <td class="nada nada--{{ $k['nada'] }}">{{ $k['hasil'] }}</td>
                    <td class="halus kecil">{{ implode(' / ', $k['pilihan']) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        @foreach($laporan['kesimpulan'] as $i => $k)
        <h3>{{ $i + 1 }}. {{ $k['judul'] }}: {{ $k['hasil'] }}</h3>
        <p class="halus" style="margin-bottom:4px">{{ $k['keterangan'] }}</p>
        @if(count($k['catatan']) === 1)
        <p style="overflow-wrap:anywhere">{{ $k['catatan'][0] }}</p>
        @elseif($k['catatan'])
        <ul class="butir">@foreach($k['catatan'] as $baris)<li>{{ $baris }}</li>@endforeach</ul>
        @else
        <p class="halus"><i>Assessor tidak mengisi penjelasan.</i></p>
        @endif
        @endforeach

        @if($laporan['perbaikan'])
        <h3>Perbaikan berkelanjutan</h3>
        <ul class="butir">
            @foreach($laporan['perbaikan'] as $p)
            <li>@if($p['isu'])<b>{{ $p['isu'] }}</b>@endif @if($p['isu'] && $p['perbaikan'])&rarr;@endif {{ $p['perbaikan'] }}
                @if($p['pic'] || $p['target'])<span class="halus kecil">({{ collect([$p['pic'] ? 'PIC '.$p['pic'] : '', $p['target'] ? 'target '.$p['target'] : ''])->filter()->implode(', ') }})</span>@endif</li>
            @endforeach
        </ul>
        @endif

        @if($laporan['catatanTambahan'])
        <h3>Catatan tambahan</h3>
        <ul class="butir">@foreach($laporan['catatanTambahan'] as $baris)<li>{{ $baris }}</li>@endforeach</ul>
        @endif
        <p class="halus kecil" style="margin-top:10px">Penilaian terbatas pada kondisi yang diobservasi pada tanggal assessment. Perubahan kondisi dan aktivitas baru tetap perlu dinilai ulang.</p>
    </section>
</main>
@if($pakaiLampiran)
<section class="lampiran">
    <h2>LAMPIRAN: DAFTAR TEMUAN LENGKAP</h2>
    @include('oase.execution._laporan-pdf-temuan', ['daftar' => $laporan['temuan']])
</section>
@endif
<script>
    // Kalau hanya tumpah sedikit (mis. font server lebih lebar), kecilkan supaya
    // tetap 1 halaman. Kalau tumpahnya banyak, biarkan berlanjut ke halaman 2.
    (() => {
        const tinggiHalaman = (297 - 12) * 96 / 25.4 - 4;
        const batasTerkecil = 0.86;
        const kepala = document.querySelector('.kepala');
        const isi = document.querySelector('.kolom');
        const tinggi = () => isi.getBoundingClientRect().bottom - kepala.getBoundingClientRect().top;
        for (let skala = 1; tinggi() > tinggiHalaman; ) {
            skala = Math.round((skala - 0.02) * 100) / 100;
            if (skala < batasTerkecil) { document.body.style.zoom = ''; return; }
            document.body.style.zoom = skala;
        }
    })();
</script>
</body>
</html>
