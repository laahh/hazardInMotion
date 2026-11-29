<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Label {{ $row->inventory_id }}</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 24px; }
        .label { display: inline-block; border: 1px dashed #999; padding: 16px; border-radius: 8px; max-width: 320px; }
        .label img { width: 180px; height: 180px; }
        .label h3 { margin: 8px 0 0; font-size: 15px; word-break: break-word; }
        .label p { margin: 2px 0; color: #555; }
        .label .rfid { font-family: monospace; font-size: 13px; letter-spacing: .5px; }
        .no-print { margin-top: 16px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="label">
        <img src="{{ route('pnc-monitoring.inventory-tool-assets.qr', $row) }}" alt="QR Code">
        <h3>{{ $row->inventory_id }}</h3>
        <p class="rfid">RFID: {{ $row->rfid_code ?? '-' }}</p>
        <p>{{ $row->toolMaster?->standard_name }}</p>
        @if ($row->ownerCompany)
            <p>{{ $row->ownerCompany->name }}</p>
        @endif
        @if ($row->serial_number)
            <p>SN: {{ $row->serial_number }}</p>
        @endif
    </div>
    <div class="no-print">
        <button onclick="window.print()">Cetak</button>
    </div>
</body>
</html>
