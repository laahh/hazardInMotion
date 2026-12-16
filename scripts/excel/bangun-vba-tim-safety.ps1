# Bangun ulang resources/excel/tim-safety-vbaProject.bin dari
# resources/excel/tim-safety-multi-pilih.bas (makro dropdown multi-pilih
# template Roster Tim Safety). Butuh Microsoft Excel di Windows.
#
# Excel hanya mengizinkan kode VBA disisipkan lewat otomasi bila
# "Trust access to the VBA project object model" (AccessVBOM) aktif; skrip ini
# menyalakannya sementara dan mengembalikannya ke nilai semula di akhir.
#
# Workbook dibuat dengan 3 sheet (codename Sheet1..Sheet3) — sama dengan
# jumlah sheet template (Roster, Master, Petunjuk); kode ada di ThisWorkbook.

$ErrorActionPreference = 'Stop'
$root = Resolve-Path (Join-Path $PSScriptRoot '..\..')
$bas = Join-Path $root 'resources\excel\tim-safety-multi-pilih.bas'
$out = Join-Path $root 'resources\excel\tim-safety-vbaProject.bin'
$kerja = Join-Path ([IO.Path]::GetTempPath()) ('vba-tim-safety-' + [guid]::NewGuid())
New-Item -ItemType Directory -Path $kerja | Out-Null
$xlsm = Join-Path $kerja 'makro.xlsm'

$kunci = 'HKCU:\Software\Microsoft\Office\16.0\Excel\Security'
if (-not (Test-Path $kunci)) { New-Item -Path $kunci -Force | Out-Null }
$lama = (Get-ItemProperty $kunci -Name AccessVBOM -ErrorAction SilentlyContinue).AccessVBOM

$xl = $null
try {
    Set-ItemProperty -Path $kunci -Name AccessVBOM -Value 1 -Type DWord
    $xl = New-Object -ComObject Excel.Application
    $xl.Visible = $false
    $xl.DisplayAlerts = $false
    $wb = $xl.Workbooks.Add()
    while ($wb.Worksheets.Count -lt 3) { [void]$wb.Worksheets.Add() }
    while ($wb.Worksheets.Count -gt 3) { $wb.Worksheets.Item($wb.Worksheets.Count).Delete() }

    $kode = (Get-Content -Path $bas -Raw -Encoding UTF8)
    $wb.VBProject.VBComponents.Item('ThisWorkbook').CodeModule.AddFromString($kode)
    $nama = @(); foreach ($c in $wb.VBProject.VBComponents) { $nama += $c.Name }
    Write-Output ('Komponen VBA: ' + ($nama -join ', '))

    $wb.SaveAs($xlsm, 52)   # xlOpenXMLWorkbookMacroEnabled
    $wb.Close($false)
}
finally {
    if ($xl) { $xl.Quit(); [void][Runtime.InteropServices.Marshal]::ReleaseComObject($xl) }
    if ($null -eq $lama) { Remove-ItemProperty -Path $kunci -Name AccessVBOM -ErrorAction SilentlyContinue }
    else { Set-ItemProperty -Path $kunci -Name AccessVBOM -Value $lama -Type DWord }
}

Add-Type -AssemblyName System.IO.Compression.FileSystem
$zip = [IO.Compression.ZipFile]::OpenRead($xlsm)
try {
    $entri = $zip.Entries | Where-Object { $_.FullName -eq 'xl/vbaProject.bin' }
    [IO.Compression.ZipFileExtensions]::ExtractToFile($entri, $out, $true)
}
finally { $zip.Dispose() }
Remove-Item -Recurse -Force $kerja
Write-Output ('vbaProject.bin: ' + (Get-Item $out).Length + ' byte -> ' + $out)
