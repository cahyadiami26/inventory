<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\CommissionService;
use App\Services\NumberSequence;

/**
 * Pembayaran komisi sales.
 *
 * Satu pembayaran dapat mencakup beberapa invoice. Nilai komisi yang menjadi
 * hak sales dihitung ulang dari snapshot invoice (CommissionService), lalu
 * dikurangi komisi yang sudah dibayar sebelumnya. Sisa per invoice adalah
 * `earned - total pembayaran komisi untuk invoice tersebut`.
 */
final class CommissionPayout
{
    public const STATUS_NONE = 'none';
    public const STATUS_UNPAID = 'unpaid';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_PAID = 'paid';
    public const STATUS_OVERPAID = 'overpaid';

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_UNPAID   => 'Belum Dibayar',
            self::STATUS_PARTIAL  => 'Dibayar Sebagian',
            self::STATUS_PAID     => 'Sudah Dibayar',
            self::STATUS_OVERPAID => 'Kelebihan Bayar',
            default               => 'Tanpa Komisi',
        };
    }

    public static function statusTone(string $status): string
    {
        return match ($status) {
            self::STATUS_PAID     => 'success',
            self::STATUS_PARTIAL  => 'warning',
            self::STATUS_OVERPAID => 'danger',
            self::STATUS_UNPAID   => 'neutral',
            default               => 'neutral',
        };
    }

    /** Status komisi sebuah invoice berdasarkan komisi hak dan yang sudah dibayar. */
    public static function invoiceStatus(float $earned, float $paid): string
    {
        if ($earned <= 0.004 && $paid <= 0.004) {
            return self::STATUS_NONE;
        }
        $remaining = round($earned - $paid, 2);
        if ($remaining < -0.004) {
            return self::STATUS_OVERPAID;
        }
        if ($remaining <= 0.004) {
            return self::STATUS_PAID;
        }
        return $paid > 0.004 ? self::STATUS_PARTIAL : self::STATUS_UNPAID;
    }

    /**
     * Daftar invoice beserta komisi, pembayaran komisi, dan sisanya.
     *
     * @param array{sales_person_id?:int,sale_id?:int,status?:string,date_from?:string,date_to?:string,search?:string,only_payable?:bool} $filters
     * @return array<int,array<string,mixed>>
     */
    public static function invoiceRows(array $filters = []): array
    {
        $conds = ['s.sales_person_id IS NOT NULL'];
        $params = [];

        $salesPersonId = (int) ($filters['sales_person_id'] ?? 0);
        if ($salesPersonId > 0) {
            $conds[] = 's.sales_person_id = ?';
            $params[] = $salesPersonId;
        }
        if ((int) ($filters['sale_id'] ?? 0) > 0) {
            $conds[] = 's.id = ?';
            $params[] = (int) $filters['sale_id'];
        }
        if (($filters['date_from'] ?? '') !== '') {
            $conds[] = 's.sale_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (($filters['date_to'] ?? '') !== '') {
            $conds[] = 's.sale_date <= ?';
            $params[] = $filters['date_to'];
        }
        if (($filters['search'] ?? '') !== '') {
            $like = '%' . $filters['search'] . '%';
            $conds[] = '(s.invoice_no LIKE ? OR b.name LIKE ? OR sp.name LIKE ?)';
            array_push($params, $like, $like, $like);
        }

        $rows = Database::fetchAll(
            'SELECT s.id, s.invoice_no, s.sale_date, s.due_date, s.total_amount, s.return_amount,
                    s.item_discount, s.discount, s.paid_amount, s.payment_status,
                    s.commission_mode, s.commission_rate, s.commission_fixed, s.commission_base,
                    s.sales_person_id, sp.code AS sales_person_code, sp.name AS sales_person_name,
                    sp.phone AS sales_person_phone, b.name AS buyer_name,
                    COALESCE((
                        SELECT SUM(cpi.amount) FROM commission_payout_items cpi WHERE cpi.sale_id = s.id
                    ), 0) AS commission_paid
             FROM sales s
             JOIN sales_persons sp ON sp.id = s.sales_person_id
             JOIN buyers b ON b.id = s.buyer_id
             WHERE ' . implode(' AND ', $conds) . '
             ORDER BY s.sale_date ASC, s.id ASC',
            $params
        );

        $roundTo = CommissionService::settings()['round_to'];
        $statusFilter = (string) ($filters['status'] ?? '');
        $onlyPayable = (bool) ($filters['only_payable'] ?? false);
        $out = [];
        foreach ($rows as $row) {
            $earned = CommissionService::earnedForSale($row, $roundTo);
            $paid = round((float) $row['commission_paid'], 2);
            $remaining = round($earned - $paid, 2);
            $status = self::invoiceStatus($earned, $paid);

            if ($onlyPayable && $remaining <= 0.004) {
                continue;
            }
            if ($statusFilter !== '' && $statusFilter !== $status) {
                continue;
            }

            $row['net_amount'] = CommissionService::netTotal($row);
            $row['base_amount'] = CommissionService::baseForSale($row);
            $row['commission_earned'] = $earned;
            $row['commission_paid'] = $paid;
            $row['commission_remaining'] = max(0.0, $remaining);
            $row['commission_overpaid'] = max(0.0, -$remaining);
            $row['commission_status'] = $status;
            $out[] = $row;
        }

        return $out;
    }

    /**
     * Ringkasan komisi dari sekumpulan baris invoice.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<string,mixed>
     */
    public static function summarize(array $rows): array
    {
        $summary = [
            'count' => 0,
            'earned' => 0.0,
            'paid' => 0.0,
            'remaining' => 0.0,
            'overpaid' => 0.0,
            'unpaid_count' => 0,
            'partial_count' => 0,
            'paid_count' => 0,
            'overpaid_count' => 0,
        ];
        foreach ($rows as $row) {
            $summary['count']++;
            $summary['earned'] += (float) $row['commission_earned'];
            $summary['paid'] += (float) $row['commission_paid'];
            $summary['remaining'] += (float) $row['commission_remaining'];
            $summary['overpaid'] += (float) $row['commission_overpaid'];
            $status = (string) $row['commission_status'];
            if ($status === self::STATUS_UNPAID) {
                $summary['unpaid_count']++;
            } elseif ($status === self::STATUS_PARTIAL) {
                $summary['partial_count']++;
            } elseif ($status === self::STATUS_PAID) {
                $summary['paid_count']++;
            } elseif ($status === self::STATUS_OVERPAID) {
                $summary['overpaid_count']++;
            }
        }
        return $summary;
    }

    /**
     * Catat pembayaran komisi untuk satu sales person.
     *
     * @param array<int,float|string> $amounts nominal per sale_id
     * @return array{id:int,payout_no:string,total:float,count:int}
     */
    public static function create(int $salesPersonId, string $payoutDate, string $notes, array $amounts, ?int $userId): array
    {
        if ($salesPersonId <= 0) {
            throw new \RuntimeException('Pilih sales person terlebih dahulu.');
        }
        if ($payoutDate === '' || !strtotime($payoutDate)) {
            throw new \RuntimeException('Tanggal pembayaran tidak valid.');
        }
        $clean = [];
        foreach ($amounts as $saleId => $raw) {
            $saleId = (int) $saleId;
            $amount = round((float) $raw, 2);
            if ($saleId <= 0) {
                continue;
            }
            if ($amount < 0) {
                throw new \RuntimeException('Nominal komisi tidak boleh negatif.');
            }
            if ($amount <= 0) {
                continue;
            }
            $clean[$saleId] = $amount;
        }
        if ($clean === []) {
            throw new \RuntimeException('Isi nominal komisi untuk minimal satu invoice.');
        }

        return Database::transaction(static function () use ($salesPersonId, $payoutDate, $notes, $clean, $userId): array {
            $person = Database::fetch('SELECT * FROM sales_persons WHERE id = ?', [$salesPersonId]);
            if ($person === null) {
                throw new \RuntimeException('Sales person tidak ditemukan.');
            }

            $roundTo = CommissionService::settings()['round_to'];
            $lines = [];
            $total = 0.0;
            foreach ($clean as $saleId => $amount) {
                $sale = Database::lockRow('sales', $saleId);
                if ($sale === null) {
                    throw new \RuntimeException('Invoice #' . $saleId . ' tidak ditemukan.');
                }
                if ((int) ($sale['sales_person_id'] ?? 0) !== $salesPersonId) {
                    throw new \RuntimeException('Invoice ' . ($sale['invoice_no'] ?? ('#' . $saleId)) . ' bukan milik sales person yang dipilih.');
                }
                $earned = CommissionService::earnedForSale($sale, $roundTo);
                $paidBefore = round((float) Database::fetchValue(
                    'SELECT COALESCE(SUM(amount), 0) FROM commission_payout_items WHERE sale_id = ?',
                    [$saleId],
                    0
                ), 2);
                $remaining = round($earned - $paidBefore, 2);
                if ($remaining <= 0.004) {
                    throw new \RuntimeException('Komisi invoice ' . ($sale['invoice_no'] ?? ('#' . $saleId)) . ' sudah dibayar lunas.');
                }
                if ($amount > $remaining + 0.0001) {
                    throw new \RuntimeException('Nominal komisi untuk invoice ' . ($sale['invoice_no'] ?? ('#' . $saleId))
                        . ' melebihi sisa (' . rupiah(max(0.0, $remaining)) . ').');
                }
                $lines[] = [
                    'sale_id' => $saleId,
                    'invoice_no' => (string) ($sale['invoice_no'] ?? ('#' . $saleId)),
                    'earned' => $earned,
                    'paid_before' => $paidBefore,
                    'amount' => round($amount, 2),
                    'remaining_after' => round($remaining - $amount, 2),
                ];
                $total += $amount;
            }

            $minPayout = CommissionService::settings()['min_payout'];
            if ($minPayout > 0 && $total + 0.0001 < $minPayout) {
                throw new \RuntimeException('Total pembayaran komisi (' . rupiah($total)
                    . ') masih di bawah minimum payout (' . rupiah($minPayout) . ').');
            }

            $payoutNo = NumberSequence::next('KOM', $payoutDate);
            $payoutId = Database::insert('commission_payouts', [
                'payout_no' => $payoutNo,
                'sales_person_id' => $salesPersonId,
                'payout_date' => $payoutDate,
                'total_amount' => round($total, 2),
                'notes' => $notes !== '' ? $notes : null,
                'created_by' => $userId,
            ]);

            foreach ($lines as $line) {
                Database::insert('commission_payout_items', [
                    'payout_id' => $payoutId,
                    'sale_id' => $line['sale_id'],
                    'commission_earned' => $line['earned'],
                    'paid_before' => $line['paid_before'],
                    'amount' => $line['amount'],
                    'remaining_after' => $line['remaining_after'],
                ]);
            }

            // Pembayaran komisi adalah kas keluar.
            Database::insert('cash_transactions', [
                'trx_date' => $payoutDate,
                'type' => 'out',
                'category' => 'komisi',
                'reference_type' => 'commission_payout',
                'reference_id' => $payoutId,
                'amount' => round($total, 2),
                'description' => 'Pembayaran komisi ' . $payoutNo . ' untuk ' . $person['code'] . ' ' . $person['name'],
                'created_by' => $userId,
            ]);

            return [
                'id' => $payoutId,
                'payout_no' => $payoutNo,
                'total' => round($total, 2),
                'count' => count($lines),
            ];
        });
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT p.*, sp.code AS sales_person_code, sp.name AS sales_person_name,
                    sp.phone AS sales_person_phone, sp.email AS sales_person_email,
                    u.name AS creator_name
             FROM commission_payouts p
             JOIN sales_persons sp ON sp.id = p.sales_person_id
             LEFT JOIN users u ON u.id = p.created_by
             WHERE p.id = ?',
            [$id]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function items(int $payoutId): array
    {
        return Database::fetchAll(
            'SELECT cpi.*, s.invoice_no, s.sale_date,
                    b.name AS buyer_name, b.code AS buyer_code
             FROM commission_payout_items cpi
             JOIN sales s ON s.id = cpi.sale_id
             JOIN buyers b ON b.id = s.buyer_id
             WHERE cpi.payout_id = ?
             ORDER BY cpi.id',
            [$payoutId]
        );
    }

    /**
     * Riwayat pembayaran komisi.
     *
     * @param array{sales_person_id?:int,date_from?:string,date_to?:string,search?:string} $filters
     * @return array<int,array<string,mixed>>
     */
    public static function list(array $filters = [], int $limit = 100): array
    {
        $conds = [];
        $params = [];
        if ((int) ($filters['sales_person_id'] ?? 0) > 0) {
            $conds[] = 'p.sales_person_id = ?';
            $params[] = (int) $filters['sales_person_id'];
        }
        if (($filters['date_from'] ?? '') !== '') {
            $conds[] = 'p.payout_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (($filters['date_to'] ?? '') !== '') {
            $conds[] = 'p.payout_date <= ?';
            $params[] = $filters['date_to'];
        }
        if (($filters['search'] ?? '') !== '') {
            $like = '%' . $filters['search'] . '%';
            $conds[] = '(p.payout_no LIKE ? OR sp.name LIKE ?)';
            array_push($params, $like, $like);
        }
        $where = $conds === [] ? '' : 'WHERE ' . implode(' AND ', $conds);
        $limit = max(1, min(500, $limit));

        return Database::fetchAll(
            'SELECT p.*, sp.code AS sales_person_code, sp.name AS sales_person_name,
                    u.name AS creator_name,
                    (SELECT COUNT(*) FROM commission_payout_items x WHERE x.payout_id = p.id) AS item_count
             FROM commission_payouts p
             JOIN sales_persons sp ON sp.id = p.sales_person_id
             LEFT JOIN users u ON u.id = p.created_by
             ' . $where . '
             ORDER BY p.payout_date DESC, p.id DESC
             LIMIT ' . $limit,
            $params
        );
    }

    /** Hapus pembayaran (koreksi) beserta kas keluar dan rinciannya. */
    public static function delete(int $id): bool
    {
        return Database::transaction(static function () use ($id): bool {
            $payout = Database::lockRow('commission_payouts', $id);
            if ($payout === null) {
                return false;
            }
            Database::execute(
                "DELETE FROM cash_transactions WHERE reference_type = 'commission_payout' AND reference_id = ?",
                [$id]
            );
            Database::execute('DELETE FROM commission_payouts WHERE id = ?', [$id]);
            return true;
        });
    }
}
