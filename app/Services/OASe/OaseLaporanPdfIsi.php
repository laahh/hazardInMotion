<?php

declare(strict_types=1);

namespace App\Services\OASe;

use App\Enums\OaseFindingRisk;
use App\Enums\OasePeepoCategory;
use App\Models\OASe\OaseEvent;
use App\Models\OASe\OaseFinding;
use Illuminate\Support\Collection;

/**
 * Menyusun isi laporan PDF 1 halaman lebar "Laporan OASe" (contoh dari user,
 * 28 Des 2026) dari event yang relasinya SUDAH di-load: checklist.items,
 * checklistAnswers, findings.beatsReports.
 *
 * Semua isi berasal dari yang diinput assessor; tidak ada kalimat penilaian
 * yang dikarang. Yang tidak tercatat di aplikasi (mis. performance
 * requirement per Critical Control) memang tidak ditampilkan.
 */
final class OaseLaporanPdfIsi
{
    /** Bobot skor per level (metode skoring di laporan contoh). */
    public const BOBOT = ['Red' => 4, 'Yellow' => 3, 'Blue' => 2, 'Green' => 1];

    /** level => [tindak lanjut, kriteria]. */
    public const LEGENDA = [
        'Red' => ['STOP & Eskalasi ke PJO', 'Critical Control tidak tersedia, tidak berfungsi, atau tidak dapat dipastikan efektif sehingga pekerjaan berpotensi menyebabkan Major/Fatality.'],
        'Yellow' => ['STOP dan Eskalasi ke Supt/Kabag', 'Terdapat kelemahan signifikan yang dapat menyebabkan Critical Control gagal atau tidak dijalankan dengan benar.'],
        'Blue' => ['STOP Sementara hingga perbaikan selesai', 'Terdapat kelemahan sistem pendukung yang memengaruhi keandalan pengendalian, tetapi tidak secara langsung membuktikan kegagalan Critical Control.'],
        'Green' => ['Jadwalkan tindakan perbaikan', 'Terdapat kelemahan administratif atau peluang peningkatan sistem tanpa mengurangi efektivitas Critical Control yang sedang digunakan.'],
    ];

    /** Hasil verifikasi Critical Control => [kalimat status, nada warna]. */
    private const STATUS_KONTROL = [
        'Comply' => ['Sesuai (Comply)', 'baik'],
        'Non-Comply' => ['Tidak sesuai (Non-Comply)', 'buruk'],
        'N/A' => ['Tidak berlaku (N/A)', 'netral'],
        'Pending' => ['Belum diverifikasi', 'catatan'],
    ];

    /** kolom => [judul, keterangan, pilihan => nada warna]. Pilihan sama dengan form execution. */
    private const KESIMPULAN = [
        'conclusion_system_evaluation' => [
            'System & Evaluation',
            'Menilai perencanaan risiko, kesiapan, pengawasan, dan mekanisme tindak lanjut.',
            ['Memadai' => 'baik', 'Memadai dengan Catatan' => 'catatan', 'Tidak Memadai' => 'buruk'],
        ],
        'conclusion_critical_control' => [
            'Critical Control',
            'Memastikan tahapan kerja memadai, kontrol tersedia dan digunakan, serta deviasi dikenali dan direspon.',
            ['Direncanakan & Diterapkan' => 'baik', 'Direncanakan & Tidak Diterapkan' => 'buruk', 'Tidak Direncanakan' => 'buruk'],
        ],
        'conclusion_residual_risk' => [
            'Residual Risk',
            'Mengevaluasi apakah terdapat risiko sisa (significant) yang belum teridentifikasi.',
            ['Tidak Ada' => 'baik', 'Ada - Non Kritis' => 'catatan', 'Ada - Kritis' => 'buruk'],
        ],
    ];

    /** @return array<string, mixed> data untuk view oase.execution.laporan-pdf */
    public function susun(OaseEvent $event, ?bool $skemaBaru = null): array
    {
        $pertanyaan = $this->pertanyaan($event);
        $temuan = $this->temuan($event, $pertanyaan);
        $skor = $this->skor($pertanyaan, $temuan);
        $sebaran = collect(OaseFindingRisk::cases())
            ->mapWithKeys(fn (OaseFindingRisk $r) => [$r->value => $temuan->where('level', $r->value)->count()])
            ->all();

        return [
            'kode' => $event->event_code,
            'info' => $this->info($event),
            'skor' => $skor,
            'temuan' => $temuan->all(),
            'sebaran' => $sebaran,
            'ringkasan' => $this->ringkasan($skor, $temuan, $sebaran),
            'poin' => $this->poin($skor),
            'adaRed' => $sebaran['Red'] > 0,
            'temuanRed' => $temuan->where('level', 'Red')->pluck('deskripsi')->all(),
            'stopOperasi' => $event->stop_operation,
            'kejadianUtama' => OaseRencanaEvent::bersihkan($event->major_events),
            'kontrol' => $this->kontrol($event, $skemaBaru),
            'kesimpulan' => $this->kesimpulan($event),
            'catatanTambahan' => self::baris($event->conclusion_notes),
            'perbaikan' => $this->perbaikan($event),
            'legenda' => self::LEGENDA,
        ];
    }

    /** 77.4647 => "77,46%", 100.0 => "100%", null => "—". */
    public static function persen(?float $nilai): string
    {
        if ($nilai === null) {
            return '—';
        }

        return str_replace('.', ',', (string) round($nilai, 2)).'%';
    }

    /**
     * Catatan bebas assessor dipecah per baris; tanda butir/nomor di depan dibuang.
     *
     * @return list<string>
     */
    public static function baris(?string $teks): array
    {
        return collect(preg_split('/\R/u', (string) $teks) ?: [])
            ->map(fn (string $b) => trim((string) preg_replace('/^\s*(?:[-•*–]|\d{1,2}[.)])\s+/u', '', $b)))
            ->filter(fn (string $b) => $b !== '')
            ->values()
            ->all();
    }

    /** @return list<array{0: string, 1: string}> */
    private function info(OaseEvent $event): array
    {
        return [
            ['Objek Assessment', $event->theme ?: '-'],
            ['Perusahaan', $event->company ?: '-'],
            ['Lokasi', $this->lokasi($event)],
            ['Tanggal', $event->actual_date?->locale('id')->translatedFormat('j F Y') ?? '-'],
            ['Assessor', $event->assessor_name ?: '-'],
            ['Dokumen Rujukan', implode(', ', OaseRencanaEvent::bersihkan($event->references)) ?: '-'],
        ];
    }

    /** Event hanya punya site; lokasi rinci diambil dari laporan BEATS temuannya kalau ada. */
    private function lokasi(OaseEvent $event): string
    {
        $rinci = $event->findings
            ->flatMap(fn (OaseFinding $f) => $f->beatsReports)
            ->map(fn ($b) => trim((string) ($b->detail_lokasi ?: $b->lokasi)))
            ->filter()
            ->unique()
            ->take(2)
            ->implode('; ');

        return collect([$rinci, $event->site])->filter()->implode(', ') ?: '-';
    }

    /**
     * Pertanyaan checklist yang dipakai event ini, bernomor per PEEPO seperti di
     * form. Jawaban dari checklist lain (checklist pernah diganti) diabaikan.
     *
     * @return Collection<int, array{peepo: string, no: int, level: string|null, relevan: bool, sesuai: bool|null}>
     */
    private function pertanyaan(OaseEvent $event): Collection
    {
        $jawaban = $event->checklistAnswers->keyBy('master_checklist_item_id');

        return collect($event->checklist?->items ?? [])
            ->groupBy('peepo')
            ->flatMap(fn (Collection $items) => $items->sortBy('sort_order')->values()->map(function ($item, int $i) use ($jawaban) {
                $j = $jawaban->get($item->id);

                return [
                    'id' => $item->id,
                    'peepo' => $item->peepo,
                    'no' => $i + 1,
                    'level' => $j?->level ?: $item->level,
                    'relevan' => $j?->hasil_1 === null || (float) $j->hasil_1 > 0,
                    'sesuai' => $j?->hasil_2 === null ? null : (float) $j->hasil_2 > 0,
                ];
            }))
            ->keyBy('id');
    }

    /** @return Collection<int, array<string, mixed>> urut dari level terberat */
    private function temuan(OaseEvent $event, Collection $pertanyaan): Collection
    {
        $urutan = array_flip(array_keys(self::BOBOT));

        return $event->findings
            ->sortBy(fn (OaseFinding $f) => [$urutan[$f->risk] ?? 9, $f->id])
            ->values()
            ->map(fn (OaseFinding $f, int $i) => [
                'no' => $i + 1,
                'level' => $f->risk,
                'peepo' => $f->peepo ?: null,
                'no_pertanyaan' => $pertanyaan->get($f->master_checklist_item_id)['no'] ?? null,
                'deskripsi' => trim((string) $f->description),
                'kriteria' => $f->criteria_detail ?: ($f->criteria ?: null),
                'kritis' => (bool) $f->critical_flag,
                'tindak_lanjut' => self::LEGENDA[$f->risk][0] ?? '-',
            ]);
    }

    /**
     * Skor berbobot: jumlah bobot pertanyaan sesuai / jumlah bobot yang dinilai.
     * Pertanyaan tidak relevan, belum dinilai, atau tanpa level tidak ikut.
     *
     * @return array{total: float|null, dinilai: int, tidakSesuai: int, belumDinilai: int, tanpaLevel: int, jumlahTemuan: int, peepo: list<array<string, mixed>>}
     */
    private function skor(Collection $pertanyaan, Collection $temuan): array
    {
        $relevan = $pertanyaan->where('relevan', true);
        $dinilai = $relevan->filter(fn (array $p) => $p['sesuai'] !== null);
        $berlevel = $dinilai->filter(fn (array $p) => isset(self::BOBOT[$p['level']]));

        $peepo = collect(OasePeepoCategory::ordered())->map(fn (OasePeepoCategory $k) => [
            'nama' => $k->value,
            'persen' => $this->persentase($berlevel->where('peepo', $k->value)),
            'temuan' => $temuan->where('peepo', $k->value)->pluck('level')->all(),
        ]);

        // Finding tanpa PEEPO tetap terlihat, supaya jumlah per baris = total.
        $tanpaPeepo = $temuan->whereNotIn('peepo', $peepo->pluck('nama')->all());
        if ($tanpaPeepo->isNotEmpty()) {
            $peepo->push(['nama' => 'Tanpa PEEPO', 'persen' => null, 'temuan' => $tanpaPeepo->pluck('level')->all()]);
        }

        return [
            'total' => $this->persentase($berlevel),
            'dinilai' => $dinilai->count(),
            'tidakSesuai' => $dinilai->where('sesuai', false)->count(),
            'belumDinilai' => $relevan->count() - $dinilai->count(),
            'tanpaLevel' => $dinilai->count() - $berlevel->count(),
            'jumlahTemuan' => $temuan->count(),
            'peepo' => $peepo->all(),
        ];
    }

    private function persentase(Collection $pertanyaan): ?float
    {
        $bobot = fn (Collection $c): int => $c->sum(fn (array $p) => self::BOBOT[$p['level']]);
        $semua = $bobot($pertanyaan);

        return $semua > 0 ? $bobot($pertanyaan->where('sesuai', true)) / $semua * 100 : null;
    }

    private function ringkasan(array $skor, Collection $temuan, array $sebaran): string
    {
        if ($skor['dinilai'] === 0) {
            return 'Belum ada pertanyaan checklist yang dinilai pada assessment ini.';
        }

        $kalimat = "Dari {$skor['dinilai']} parameter PEEPO yang dinilai, terdapat {$skor['tidakSesuai']} ketidaksesuaian";
        if ($temuan->isEmpty()) {
            return $kalimat.'. Tidak ada temuan yang dicatat.';
        }

        $perLevel = collect($sebaran)->filter()->map(fn (int $n, string $level) => "{$n} {$level}")->values()->all();
        $kalimat .= " dengan {$temuan->count()} temuan: ".self::gabung($perLevel).'.';

        $red = $temuan->where('level', 'Red');
        if ($red->count() === 1 && $red->first()['peepo'] !== null) {
            $kalimat .= " Satu-satunya temuan Red berada pada {$red->first()['peepo']}.";
        }

        return $kalimat;
    }

    /** @return list<array{0: string, 1: string}> [bagian tebal, lanjutan kalimat] */
    private function poin(array $skor): array
    {
        $dinilai = collect($skor['peepo'])->filter(fn (array $p) => $p['persen'] !== null)->sortBy('persen')->values();
        $kurang = $dinilai->filter(fn (array $p) => $p['persen'] < 100);
        $penuh = $dinilai->filter(fn (array $p) => $p['persen'] >= 100)->pluck('nama')->all();
        $poin = [];

        foreach ($kurang->values() as $i => $p) {
            $jumlah = count($p['temuan']);
            $terlemah = $i === 0 && $kurang->count() > 1;
            $poin[] = [
                $p['nama'],
                '('.self::persen($p['persen']).')'.($terlemah ? ' adalah parameter terlemah' : '')
                    .($jumlah > 0 ? ($terlemah ? ' dan' : '')." menyumbang {$jumlah} dari {$skor['jumlahTemuan']} temuan." : '.'),
            ];
        }
        if ($penuh !== []) {
            $poin[] = [self::gabung($penuh), '100%: seluruh pertanyaan yang dinilai sesuai.'];
        }
        if ($skor['belumDinilai'] > 0) {
            $poin[] = ["{$skor['belumDinilai']} pertanyaan belum dinilai", 'dan tidak ikut dihitung dalam skor.'];
        }
        if ($skor['tanpaLevel'] > 0) {
            $poin[] = ["{$skor['tanpaLevel']} pertanyaan belum punya level", 'di Master Checklist, sehingga tidak ikut dihitung dalam skor.'];
        }

        return $poin;
    }

    /** @return list<array{nama: string, jenis: string, status: string, nada: string}> */
    private function kontrol(OaseEvent $event, ?bool $skemaBaru): array
    {
        $isi = OaseRencanaEvent::isi($event, $skemaBaru);
        $daftar = isset($isi['critical_controls_preventive'])
            ? ['Preventive' => $isi['critical_controls_preventive'], 'Mitigative' => $isi['critical_controls_mitigative']]
            : ['' => $isi['critical_controls']];

        return collect($daftar)
            ->flatMap(fn (array $kontrol, string $jenis) => array_map(fn (string $nama) => [$nama, $jenis], $kontrol))
            // Satu kontrol bisa tercatat di dua jenis; hasil verifikasinya satu.
            ->groupBy(0)
            ->map(function (Collection $baris, string $nama) use ($event) {
                [$status, $nada] = self::STATUS_KONTROL[$event->controlResultFor($nama)] ?? self::STATUS_KONTROL['Pending'];

                return ['nama' => $nama, 'jenis' => $baris->pluck(1)->filter()->implode(' & '), 'status' => $status, 'nada' => $nada];
            })
            ->values()
            ->all();
    }

    /** @return list<array<string, mixed>> */
    private function kesimpulan(OaseEvent $event): array
    {
        return collect(self::KESIMPULAN)->map(fn (array $k, string $kolom) => [
            'judul' => $k[0],
            'keterangan' => $k[1],
            'pilihan' => array_keys($k[2]),
            'hasil' => $event->{$kolom} ?: 'Belum diisi',
            'nada' => $k[2][$event->{$kolom} ?? ''] ?? 'netral',
            'catatan' => self::baris($event->{$kolom.'_note'}),
        ])->values()->all();
    }

    /** @return list<array{isu: string, perbaikan: string, pic: string, target: string}> */
    private function perbaikan(OaseEvent $event): array
    {
        return collect($event->continuous_improvements ?? [])->map(fn (array $p) => [
            'isu' => trim((string) ($p['issue'] ?? '')),
            'perbaikan' => trim((string) ($p['perbaikan'] ?? '')),
            'pic' => trim((string) ($p['pic'] ?? '')),
            'target' => filled($p['due_date'] ?? null)
                ? \Carbon\Carbon::parse($p['due_date'])->locale('id')->translatedFormat('j M Y') : '',
        ])->values()->all();
    }

    /** @param  list<string>  $bagian */
    private static function gabung(array $bagian): string
    {
        return collect($bagian)->join(', ', ' dan ');
    }
}
