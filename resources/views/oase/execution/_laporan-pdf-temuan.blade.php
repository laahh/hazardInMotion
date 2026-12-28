{{-- Tabel temuan laporan PDF OASe; dipakai kolom 3 dan lampiran. --}}
<table class="data data--temuan">
    <thead><tr><th>No</th><th>Level</th><th>PEEPO</th><th>Temuan Ketidaksesuaian</th><th>Tindak Lanjut</th></tr></thead>
    <tbody>
        @foreach($daftar as $t)
        <tr>
            <td class="tengah">{{ $t['no'] }}</td>
            <td class="tengah"><span class="lv lv--{{ $t['level'] }}">{{ $t['level'] }}</span>@if($t['kritis'])<span class="kritis">CRITICAL</span>@endif</td>
            <td class="tengah" style="white-space:nowrap">{{ $t['peepo'] ?? '-' }}@if($t['no_pertanyaan'])<br><span class="halus kecil">(no. {{ $t['no_pertanyaan'] }})</span>@endif</td>
            <td>{!! nl2br(e($t['deskripsi'])) !!}@if($t['kriteria'])<br><span class="halus kecil">Kriteria: {{ $t['kriteria'] }}</span>@endif</td>
            <td class="tengah"><b>{{ $t['tindak_lanjut'] }}</b></td>
        </tr>
        @endforeach
    </tbody>
</table>
