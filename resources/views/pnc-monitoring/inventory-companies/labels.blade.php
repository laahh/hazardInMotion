<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Label QR — {{ $company->name }}</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 24px; }
        h1 { font-size: 16px; margin: 0 0 16px; }
        .grid { display: flex; flex-wrap: wrap; gap: 16px; }
        .label { border: 1px dashed #999; border-radius: 8px; padding: 12px; width: 220px; text-align: center; page-break-inside: avoid; }
        .label img { width: 140px; height: 140px; }
        .label h3 { margin: 6px 0 0; font-size: 13px; word-break: break-word; }
        .label p { margin: 2px 0; color: #555; font-size: 11px; }
        .label .rfid { font-family: monospace; }
        .no-print { margin-bottom: 16px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()">Cetak Semua Label</button>
    </div>
    <h1>{{ $company->name }} — {{ $company->assets->count() }} unit aset</h1>
    <div class="grid">
        @forelse ($company->assets as $asset)
            <div class="label">
                <img src="{{ route('pnc-monitoring.inventory-tool-assets.qr', $asset) }}" alt="QR Code">
                <h3>{{ $asset->inventory_id }}</h3>
                <p class="rfid">RFID: {{ $asset->rfid_code ?? '-' }}</p>
                <p>{{ $asset->toolMaster?->standard_name }}</p>
            </div>
        @empty
            <p>Belum ada unit aset untuk perusahaan ini.</p>
        @endforelse
    </div>
</body>
</html>
