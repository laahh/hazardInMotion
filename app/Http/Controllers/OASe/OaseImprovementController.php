<?php

declare(strict_types=1);

namespace App\Http\Controllers\OASe;

use App\Http\Controllers\Controller;
use App\Models\OASe\OaseEvent;
use App\Services\OASe\OaseAccessScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menu "Perbaikan Berkelanjutan" — worklist lintas event buat PIC yang
 * ditunjuk di step Aktualisasi (Execution Tracker) mengisi/update due date
 * item perbaikannya sendiri.
 *
 * index() SELALU menampilkan SEMUA item (tidak disembunyikan sampai user
 * mengetik sesuatu) — kolom pencarian 'pic' murni filter opsional buat
 * mempersempit ke nama PIC tertentu, bukan syarat supaya daftar muncul.
 * Kalau tabel masih kosong begitu halaman dibuka, itu berarti memang belum
 * ada item yang pernah diisi di step 3 manapun, bukan bug tampilan.
 *
 * SENGAJA TIDAK dibatasi ke assessor_user_id milik user yang login (beda
 * dari Findings & CAPA) — PIC lintas event, bukan worklist pribadi
 * assessor. Tetap dibatasi ke site yang ditugaskan lewat OaseAccessScope
 * kalau user tidak punya 'oase.sites.all'.
 */
class OaseImprovementController extends Controller
{
    public function index(Request $request): View
    {
        $scope = new OaseAccessScope($request->user());
        $picFilter = trim((string) $request->query('pic', ''));

        $events = OaseEvent::query()
            ->whereNotNull('continuous_improvements')
            ->when($scope->allowedSites(), fn ($q, $sites) => $q->whereIn('site', $sites))
            ->orderByDesc('actual_date')
            ->get(['id', 'event_code', 'theme', 'site', 'company', 'assessor_name', 'actual_date', 'continuous_improvements']);

        $needle = mb_strtolower($picFilter);
        $rows = [];
        foreach ($events as $event) {
            foreach ($event->continuous_improvements ?? [] as $item) {
                $issue = trim((string) ($item['issue'] ?? ''));
                $perbaikan = trim((string) ($item['perbaikan'] ?? ''));
                $pic = trim((string) ($item['pic'] ?? ''));
                $dueDate = $item['due_date'] ?? null;
                if ($issue === '' && $perbaikan === '' && $pic === '' && $dueDate === null) {
                    continue;
                }
                if ($needle !== '' && ! str_contains(mb_strtolower($pic), $needle)) {
                    continue;
                }

                $rows[] = [
                    'event_id' => $event->id,
                    'event_code' => $event->event_code,
                    'theme' => $event->theme,
                    'site' => $event->site,
                    'company' => $event->company,
                    'assessor_name' => $event->assessor_name,
                    'item_id' => $item['id'] ?? null,
                    'issue' => $issue,
                    'perbaikan' => $perbaikan,
                    'pic' => $pic,
                    'due_date' => $dueDate,
                ];
            }
        }

        usort($rows, static function (array $a, array $b): int {
            $left = (string) ($a['due_date'] ?? '9999-99-99');
            $right = (string) ($b['due_date'] ?? '9999-99-99');

            return $left <=> $right;
        });

        return view('oase.improvements.index', [
            'rows' => $rows,
            'picFilter' => $picFilter,
        ]);
    }

    public function updateDueDate(Request $request, OaseEvent $event, string $item): RedirectResponse
    {
        $data = $request->validate([
            'due_date' => ['required', 'date'],
        ]);

        $items = $event->continuous_improvements ?? [];
        $found = false;
        foreach ($items as $i => $row) {
            if ((string) ($row['id'] ?? '') === $item) {
                $items[$i]['due_date'] = $data['due_date'];
                $found = true;
                break;
            }
        }
        abort_unless($found, 404, 'Item perbaikan tidak ditemukan.');

        $event->continuous_improvements = $items;
        $event->save();

        return back()->with('success', 'Due date berhasil diperbarui.');
    }
}
