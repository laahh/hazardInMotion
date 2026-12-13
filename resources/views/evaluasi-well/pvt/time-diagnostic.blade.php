@extends('evaluasi-well.layouts.app')

@section('title', 'Diagnostik Jam PVT')

@section('content')
<div class="card">
  <div class="card-body p-24">
    <h5 class="mb-4">Diagnostik Selisih Jam — Dashboard PVT</h5>
    <p class="text-sm text-secondary-light mb-16">
      Halaman ini membandingkan jam server BeWell (sumber data tes PVT) dengan jam aplikasi ini (Asia/Makassar).
      Screenshot atau salin hasilnya (tombol di bawah) lalu kirim untuk menentukan nilai <code>BEWELL_DB_TIMEZONE</code> yang benar.
    </p>

    @if ($error)
      <div class="alert alert-danger">{{ $error }}</div>
    @endif

    <table class="table table-sm table-bordered mb-24" id="pvt-diag-table">
      <tbody>
        <tr><th style="width:280px">App timezone (config)</th><td>{{ $app_timezone }}</td></tr>
        <tr><th>App sekarang (Asia/Makassar)</th><td>{{ $app_now }}</td></tr>
        <tr><th>PHP default timezone (runtime)</th><td>{{ $php_default_timezone }}</td></tr>
        <tr><th>PHP now() (default tz)</th><td>{{ $php_now_default_tz }}</td></tr>
        <tr><th>Jam server web (OS)</th><td>{{ $server_wall_clock }}</td></tr>
        <tr><th>Koneksi bewell_db</th><td>{{ $bewell_up ? 'Hidup' : 'Mati / tidak terjangkau' }}</td></tr>
        @if ($bewell_up)
          <tr><th>NOW() di server BeWell</th><td>{{ $db_now ?? '-' }}</td></tr>
          <tr><th>UTC_TIMESTAMP() di server BeWell</th><td>{{ $db_utc_now ?? '-' }}</td></tr>
          <tr><th>@@session.time_zone BeWell</th><td>{{ $db_session_time_zone ?? '-' }}</td></tr>
          <tr><th>@@global.time_zone BeWell</th><td>{{ $db_global_time_zone ?? '-' }}</td></tr>
          <tr class="table-warning">
            <th>Selisih NOW() BeWell − App sekarang</th>
            <td>
              @if ($selisih_jam_db_vs_app !== null)
                <strong>{{ $selisih_jam_db_vs_app }} jam</strong>
                ({{ $selisih_jam_db_vs_app > 0 ? 'BeWell lebih CEPAT/di depan' : ($selisih_jam_db_vs_app < 0 ? 'BeWell lebih LAMBAT/di belakang' : 'sama') }}
                dari app ini)
              @else
                -
              @endif
            </td>
          </tr>
        @endif
      </tbody>
    </table>

    @if (! empty($sample_pvt_rows))
      <h6 class="mb-8">5 hasil tes PVT terbaru (mentah dari <code>cognitive_pvt_results.tested_at</code>)</h6>
      <p class="text-sm text-secondary-light mb-8">
        Kolom "Tanggal beda?" = Ya artinya menganggap jam ini sebagai lokal (Asia/Makassar) vs sebagai UTC
        menghasilkan TANGGAL kalender yang berbeda — itu skenario yang paling berisiko bikin tes "hilang"/telat muncul.
      </p>
      <table class="table table-sm table-bordered mb-24">
        <thead>
          <tr>
            <th>SID</th>
            <th>tested_at (mentah, apa adanya di DB)</th>
            <th>Jika dianggap lokal (Asia/Makassar)</th>
            <th>Jika dianggap UTC → dikonversi ke Makassar</th>
            <th>Tanggal beda?</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($sample_pvt_rows as $row)
            <tr class="{{ $row['tanggal_beda'] ? 'table-danger' : '' }}">
              <td>{{ $row['kode_sid'] }}</td>
              <td>{{ $row['tested_at_raw'] }}</td>
              <td>{{ $row['jika_dianggap_lokal'] ?? '-' }}</td>
              <td>{{ $row['jika_dianggap_utc'] ?? '-' }}</td>
              <td>{{ $row['tanggal_beda'] ? 'Ya' : 'Tidak' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif

    <button type="button" class="btn btn-primary btn-sm" id="pvt-diag-copy">Salin sebagai teks</button>
    <span class="text-sm text-success-600 ms-8" id="pvt-diag-copied" style="display:none">Tersalin!</span>
  </div>
</div>
@endsection

@section('page-scripts')
<script>
(function () {
    var btn = document.querySelector('#pvt-diag-copy');
    var copiedLabel = document.querySelector('#pvt-diag-copied');
    if (!btn) return;
    btn.addEventListener('click', function () {
        var text = document.querySelector('#pvt-diag-table').innerText;
        var sampleTable = document.querySelectorAll('table')[1];
        if (sampleTable) {
            text += '\n\n' + sampleTable.innerText;
        }
        navigator.clipboard.writeText(text).then(function () {
            if (copiedLabel) {
                copiedLabel.style.display = '';
                setTimeout(function () { copiedLabel.style.display = 'none'; }, 2000);
            }
        });
    });
})();
</script>
@endsection
