<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\User;
use App\Support\Akses\AksesModul;
use App\Support\Audit\JejakAudit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Aturan bersama tabel intervensi: siapa yang boleh melihat/mengubah satu record,
 * dan satu-satunya transisi status yang sah (open -> closed).
 */
trait DibatasiPihakIntervensi
{
    /** Pembuat, PIC, atau role yang lingkupnya mencakup record ini. */
    public function scopeTerlihatOleh(Builder $query, ?User $user): void
    {
        if ($user === null) {
            $query->whereRaw('1 = 0');

            return;
        }
        if (AksesModul::lingkup($user) === null) {
            return;
        }

        $email = trim((string) $user->email);
        $query->where(function (Builder $q) use ($user, $email): void {
            $q->whereRaw('1 = 0');
            if ($email !== '') {
                // users.email berisi kode SID untuk sebagian besar akun, sama dengan pic_username.
                $q->orWhere('created_by_email', $email)->orWhere('pic_username', $email);
            }
            $this->tambahLingkupRole($q, $user);
        });
    }

    /** Ditimpa model yang punya kaitan ke perusahaan/site. */
    protected function tambahLingkupRole(Builder $query, User $user): void {}

    /**
     * Tutup intervensi. Status ditentukan server; record yang sudah tertutup tidak bisa
     * dibuka lagi atau ditimpa resolusinya.
     *
     * @param  array<string, mixed>  $isian  resolution / evidence_path
     * @param  (callable(static): void)|null  $sebelumSimpan
     */
    public static function tutup(int|string $id, User $user, array $isian, ?callable $sebelumSimpan = null): static
    {
        return DB::transaction(function () use ($id, $user, $isian, $sebelumSimpan): static {
            $intervensi = static::query()->terlihatOleh($user)->lockForUpdate()->findOrFail($id);
            $intervensi->pastikanMasihTerbuka();

            $lama = $intervensi->only(['status', 'resolution', 'evidence_path']);
            $intervensi->fill($isian + [
                'status' => 'closed',
                'closed_at' => now(),
                'closed_by' => $user->name,
            ]);
            if ($sebelumSimpan !== null) {
                $sebelumSimpan($intervensi);
            }
            $intervensi->save();

            JejakAudit::catat('intervensi.ditutup', [
                'tabel' => $intervensi->getTable(),
                'intervensi_id' => $intervensi->getKey(),
                'sebelum' => $lama,
                'sesudah' => $intervensi->only(['status', 'resolution', 'evidence_path']),
            ]);

            return $intervensi;
        });
    }

    public function pastikanMasihTerbuka(): void
    {
        if ($this->status !== 'open') {
            throw new ConflictHttpException('Intervensi sudah ditutup dan tidak bisa diubah lagi.');
        }
    }
}
