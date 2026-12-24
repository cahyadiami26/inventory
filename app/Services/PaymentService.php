<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Logika terpusat pembayaran / hutang / piutang (lihat dokumen rancangan bagian 4).
 *
 * Aturan status (selalu dihitung ulang dari SUM(payments.amount)):
 *   paid_amount == 0                         -> unpaid
 *   0 < paid_amount < total_amount           -> partial
 *   paid_amount >= total_amount              -> paid
 */
final class PaymentService
{
    public const TYPE_PURCHASE = 'purchase';
    public const TYPE_SALE = 'sale';

    public static function tableFor(string $referenceType): string
    {
        return $referenceType === self::TYPE_SALE ? 'sales' : 'purchases';
    }

    public static function totalPaid(string $referenceType, int $referenceId): float
    {
        return (float) Database::fetchValue(
            'SELECT COALESCE(SUM(amount), 0) FROM payments WHERE reference_type = ? AND reference_id = ?',
            [$referenceType, $referenceId],
            0
        );
    }

    public static function statusFromAmounts(float $total, float $paid): string
    {
        if ($paid <= 0) {
            return 'unpaid';
        }
        if ($paid + 0.0001 >= $total) {
            return 'paid';
        }
        return 'partial';
    }

    /** Nilai dokumen setelah dikurangi retur (netto tagihan). */
    public static function netTotal(string $referenceType, int $referenceId): float
    {
        $table = self::tableFor($referenceType);
        $row = Database::fetch("SELECT total_amount, return_amount FROM `$table` WHERE id = ?", [$referenceId]);
        if ($row === null) {
            return 0.0;
        }
        return max(0.0, round((float) $row['total_amount'] - (float) $row['return_amount'], 2));
    }

    /**
     * Hitung ulang paid_amount & payment_status dari tabel payments, lalu simpan.
     * @return array{paid_amount:float,total_amount:float,remaining:float,payment_status:string}
     */
    public static function recalculate(string $referenceType, int $referenceId): array
    {
        $table = self::tableFor($referenceType);
        $doc = Database::fetch("SELECT id, total_amount, return_amount FROM `$table` WHERE id = ?", [$referenceId]);
        if ($doc === null) {
            throw new \RuntimeException('Dokumen referensi tidak ditemukan.');
        }
        $total = max(0.0, (float) $doc['total_amount'] - (float) $doc['return_amount']);
        $paid = self::totalPaid($referenceType, $referenceId);
        if ($paid > $total) {
            // Data tidak konsisten (mis. dokumen diedit setelah dibayar) — jangan melebihi total.
            $paid = $total;
        }
        $status = self::statusFromAmounts($total, $paid);

        Database::update($table, [
            'paid_amount'    => $paid,
            'payment_status' => $status,
        ], 'id = :where_id', ['where_id' => $referenceId]);

        return [
            'paid_amount'    => $paid,
            'total_amount'   => $total,
            'return_amount'  => (float) $doc['return_amount'],
            'remaining'      => max(0.0, $total - $paid),
            'payment_status' => $status,
        ];
    }

    /**
     * Catat pembayaran baru (penuh/DP/cicilan) untuk PO atau invoice.
     *
     * @return array{payment_id:int,payment_no:string,status:array}
     */
    public static function record(
        string $referenceType,
        int $referenceId,
        float $amount,
        string $method,
        string $paymentDate,
        ?string $notes,
        ?int $userId
    ): array {
        if (!in_array($referenceType, [self::TYPE_PURCHASE, self::TYPE_SALE], true)) {
            throw new \InvalidArgumentException('Jenis referensi pembayaran tidak valid.');
        }
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Jumlah pembayaran harus lebih besar dari 0.');
        }
        if (!in_array($method, ['cash', 'transfer', 'qris'], true)) {
            throw new \InvalidArgumentException('Metode pembayaran tidak valid.');
        }

        $table = self::tableFor($referenceType);

        return Database::transaction(static function () use ($referenceType, $referenceId, $amount, $method, $paymentDate, $notes, $userId, $table): array {
            // Kunci dokumen agar pembayaran bersamaan tidak melebihi tagihan.
            $doc = Database::lockRow($table, $referenceId);
            if ($doc === null) {
                throw new \RuntimeException('Dokumen yang akan dibayar tidak ditemukan.');
            }

            $total = max(0.0, (float) $doc['total_amount'] - (float) ($doc['return_amount'] ?? 0));
            $alreadyPaid = self::totalPaid($referenceType, $referenceId);
            $remaining = round($total - $alreadyPaid, 2);

            if ($remaining <= 0) {
                throw new \RuntimeException('Tagihan ini sudah lunas.');
            }
            if ($amount > $remaining + 0.0001) {
                throw new \RuntimeException('Jumlah pembayaran melebihi sisa tagihan (' . rupiah($remaining) . ').');
            }

            // Tipe pembayaran ditentukan otomatis: full / dp / installment.
            if ($amount >= $remaining - 0.0001) {
                $paymentType = 'full';
            } elseif ($alreadyPaid <= 0) {
                $paymentType = 'dp';
            } else {
                $paymentType = 'installment';
            }

            $paymentNo = NumberSequence::next('PAY', $paymentDate);
            $paymentId = Database::insert('payments', [
                'payment_no'     => $paymentNo,
                'reference_type' => $referenceType,
                'reference_id'   => $referenceId,
                'payment_date'   => $paymentDate,
                'amount'         => $amount,
                'method'         => $method,
                'type'           => $paymentType,
                'notes'          => $notes !== null && $notes !== '' ? $notes : null,
                'created_by'     => $userId,
            ]);

            $status = self::recalculate($referenceType, $referenceId);

            // Arus kas otomatis: pembelian = kas keluar, penjualan = kas masuk.
            $docNo = $referenceType === self::TYPE_SALE
                ? ($doc['invoice_no'] ?? ('#' . $referenceId))
                : ($doc['purchase_no'] ?? ('#' . $referenceId));
            Database::insert('cash_transactions', [
                'trx_date'       => $paymentDate,
                'type'           => $referenceType === self::TYPE_SALE ? 'in' : 'out',
                'category'       => $referenceType === self::TYPE_SALE ? 'penjualan' : 'pembelian',
                'reference_type' => 'payment',
                'reference_id'   => $paymentId,
                'amount'         => $amount,
                'description'    => ($referenceType === self::TYPE_SALE ? 'Pembayaran penjualan ' : 'Pembayaran pembelian ')
                    . $docNo . ' (' . $paymentNo . ')',
                'created_by'     => $userId,
            ]);

            return ['payment_id' => $paymentId, 'payment_no' => $paymentNo, 'status' => $status];
        });
    }

    /** Sisa tagihan dokumen. */
    public static function remaining(string $referenceType, int $referenceId): float
    {
        $total = self::netTotal($referenceType, $referenceId);
        $paid = self::totalPaid($referenceType, $referenceId);
        return max(0.0, round($total - $paid, 2));
    }

    public static function methodLabel(?string $method): string
    {
        return match ($method) {
            'cash'     => 'Tunai',
            'transfer' => 'Transfer',
            'qris'     => 'QRIS',
            default    => (string) $method,
        };
    }

    public static function typeLabel(?string $type): string
    {
        return match ($type) {
            'full'        => 'Pelunasan',
            'dp'          => 'DP',
            'installment' => 'Cicilan',
            default       => (string) $type,
        };
    }
}
