<?php

declare(strict_types=1);

namespace App\Services\OASe;

use DateTimeInterface;

/**
 * Aturan transisi status CAPA finding OASe Mini CA
 * (OASe_End_to_End_Workflow_2026.pdf hlm. 9). Logika murni, tanpa
 * ketergantungan Eloquent, supaya mudah diuji dengan PHPUnit polos.
 *
 * Tidak ada input manual untuk closed_date - closed_date SELALU dihitung
 * ulang di sini dari pasangan (status lama, status baru).
 */
final class OaseCapaStatusService
{
    private const STATUS_CLOSED = 'closed';

    public function resolveClosedDate(
        string $previousStatus,
        string $newStatus,
        ?DateTimeInterface $previousClosedDate,
        DateTimeInterface $now
    ): ?DateTimeInterface {
        if ($newStatus !== self::STATUS_CLOSED) {
            // Open atau In Progress: tidak ada tanggal closing (reset saat reopen).
            return null;
        }

        if ($previousStatus === self::STATUS_CLOSED && $previousClosedDate !== null) {
            // Closed -> Closed: pertahankan tanggal closing sebelumnya.
            return $previousClosedDate;
        }

        // Open/In Progress -> Closed, atau Closed -> Open -> Closed: tanggal baru.
        return $now;
    }

    /**
     * @return string|null 'Overdue' (belum ditutup, lewat due date) atau
     *                     'Closed Overdue' (ditutup setelah due date), null jika tidak.
     */
    public function overdueLabel(
        string $status,
        ?DateTimeInterface $dueDate,
        ?DateTimeInterface $closedDate,
        DateTimeInterface $now
    ): ?string {
        if ($dueDate === null) {
            return null;
        }

        if ($status === self::STATUS_CLOSED) {
            return ($closedDate !== null && $closedDate > $dueDate) ? 'Closed Overdue' : null;
        }

        return $now > $dueDate ? 'Overdue' : null;
    }
}
