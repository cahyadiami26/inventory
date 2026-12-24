<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Setting;

/**
 * Mesin perhitungan komisi sales.
 *
 * Mendukung 5 mode (disimpan di Pengaturan & di-snapshot pada setiap invoice):
 *  - cash              : komisi = rate x nilai yang sudah dibayar buyer
 *  - accrual           : komisi = rate x nilai netto invoice (saat invoice terbit)
 *  - on_paid           : komisi = rate x nilai netto invoice, hanya bila invoice lunas
 *  - per_invoice       : rate wajib diisi pada setiap invoice, dihitung seperti cash
 *  - per_invoice_fixed : nominal (Rp) tetap per invoice, bukan persentase;
 *                        nilai global di Pengaturan atau input manual per invoice
 *
 * Nilai netto = total_amount - return_amount (retur mengurangi dasar komisi).
 * Komisi nominal tetap diakui saat invoice terbit dan tidak dikurangi retur.
 */
final class CommissionService
{
    public const MODE_CASH = 'cash';
    public const MODE_ACCRUAL = 'accrual';
    public const MODE_ON_PAID = 'on_paid';
    public const MODE_PER_INVOICE = 'per_invoice';
    public const MODE_FIXED = 'per_invoice_fixed';

    public const MODES = [self::MODE_CASH, self::MODE_ACCRUAL, self::MODE_ON_PAID, self::MODE_PER_INVOICE, self::MODE_FIXED];

    /** @return array{enabled:bool,mode:string,rate_default:float,fixed_default:float,base:string,round_to:float,allow_override:bool,min_payout:float} */
    public static function settings(): array
    {
        $mode = Setting::get('commission_mode', self::MODE_CASH);
        if (!in_array($mode, self::MODES, true)) {
            $mode = self::MODE_CASH;
        }
        return [
            'enabled'        => Setting::get('commission_enabled', '1') === '1',
            'mode'           => $mode,
            'rate_default'   => (float) Setting::get('commission_rate_default', '2'),
            'fixed_default'  => (float) Setting::get('commission_fixed_default', '0'),
            'base'           => Setting::get('commission_base', 'net') === 'gross' ? 'gross' : 'net',
            'round_to'       => (float) Setting::get('commission_round_to', '0'),
            'allow_override' => Setting::get('commission_allow_invoice_override', '1') === '1',
            'min_payout'     => (float) Setting::get('commission_min_payout', '0'),
        ];
    }

    public static function enabled(): bool
    {
        return self::settings()['enabled'];
    }

    public static function modeLabel(?string $mode): string
    {
        return match ($mode) {
            self::MODE_CASH        => 'Cash basis (per pembayaran)',
            self::MODE_ACCRUAL     => 'Saat invoice',
            self::MODE_ON_PAID     => 'Saat lunas',
            self::MODE_PER_INVOICE => 'Persentase per invoice',
            self::MODE_FIXED       => 'Nominal per invoice',
            default                => '-',
        };
    }

    /** @return array<string,string> */
    public static function modeOptions(): array
    {
        $out = [];
        foreach (self::MODES as $mode) {
            $out[$mode] = self::modeLabel($mode);
        }
        return $out;
    }

    public static function baseLabel(?string $base): string
    {
        return $base === 'gross' ? 'Bruto (sebelum diskon)' : 'Netto (setelah diskon & retur)';
    }

    /**
     * Resolusi rate saat invoice dibuat/diubah.
     *
     * @param array<string,mixed>|null $salesPerson baris sales_persons (default_rate)
     * @return array{rate:float,source:string}
     */
    public static function resolveRate(?float $invoiceRate, ?array $salesPerson, float $defaultRate, string $mode, bool $allowOverride): array
    {
        if ($mode === self::MODE_PER_INVOICE) {
            return ['rate' => max(0.0, (float) ($invoiceRate ?? 0)), 'source' => 'invoice'];
        }
        if ($allowOverride && $invoiceRate !== null && $invoiceRate >= 0) {
            return ['rate' => (float) $invoiceRate, 'source' => 'invoice'];
        }
        if ($salesPerson !== null && (float) $salesPerson['default_rate'] > 0) {
            return ['rate' => (float) $salesPerson['default_rate'], 'source' => 'master'];
        }
        return ['rate' => $defaultRate, 'source' => 'master'];
    }

    /**
     * Resolusi nominal komisi tetap (mode per_invoice_fixed).
     *
     * Input manual invoice dipakai bila override diizinkan & diisi; jika tidak,
     * nominal global dari Pengaturan dipakai. Nominal 0 berarti tanpa komisi.
     *
     * @return array{amount:float,source:string}
     */
    public static function resolveFixed(?float $invoiceFixed, float $defaultFixed, string $mode, bool $allowOverride): array
    {
        if ($mode !== self::MODE_FIXED) {
            return ['amount' => 0.0, 'source' => 'master'];
        }
        if ($allowOverride && $invoiceFixed !== null && $invoiceFixed >= 0) {
            return ['amount' => round((float) $invoiceFixed, 2), 'source' => 'invoice'];
        }
        return ['amount' => round(max(0.0, $defaultFixed), 2), 'source' => 'master'];
    }

    /** Nilai netto dokumen (setelah retur) — dasar maksimum komisi. */
    public static function netTotal(array $sale): float
    {
        return max(0.0, (float) $sale['total_amount'] - (float) ($sale['return_amount'] ?? 0));
    }

    /** Dasar komisi (nilai yang dikalikan rate) menurut mode pada invoice. */
    public static function baseForSale(array $sale): float
    {
        $net = self::netTotal($sale);
        $paid = min($net, max(0.0, (float) $sale['paid_amount']));
        $mode = $sale['commission_mode'] ?? self::settings()['mode'];
        if ($mode === self::MODE_FIXED) {
            return 0.0; // nominal tetap: tidak memakai dasar persentase
        }
        return match ($mode) {
            self::MODE_ACCRUAL => $net,
            self::MODE_ON_PAID  => ($sale['payment_status'] ?? '') === 'paid' ? $net : 0.0,
            default             => $paid, // cash & per_invoice
        };
    }

    /** Nominal komisi tetap yang tersimpan pada invoice (0 untuk mode persentase). */
    public static function fixedForSale(array $sale): float
    {
        if (($sale['commission_mode'] ?? '') !== self::MODE_FIXED) {
            return 0.0;
        }
        return round(max(0.0, (float) ($sale['commission_fixed'] ?? 0)), 2);
    }

    /** Komisi yang sudah menjadi hak sales untuk satu invoice. */
    public static function earnedForSale(array $sale, ?float $roundTo = null): float
    {
        $mode = $sale['commission_mode'] ?? self::settings()['mode'];
        if ($mode === self::MODE_FIXED) {
            $fixed = (float) ($sale['commission_fixed'] ?? 0);
            $round = $roundTo ?? self::settings()['round_to'];
            if ($round > 0) {
                $fixed = round($fixed / $round) * $round;
            }
            return round(max(0.0, $fixed), 2);
        }
        $rate = (float) ($sale['commission_rate'] ?? 0);
        if ($rate <= 0) {
            return 0.0;
        }
        $commission = self::baseForSale($sale) * ($rate / 100);
        $round = $roundTo ?? self::settings()['round_to'];
        if ($round > 0) {
            $commission = round($commission / $round) * $round;
        }
        return round(max(0.0, $commission), 2);
    }

    /**
     * Rekap per sales person untuk satu periode.
     *
     * @return array{rows:array<int,array<string,mixed>>,totals:array<string,float|int>}
     */
    public static function recap(?string $dateFrom, ?string $dateTo, int $salesPersonId = 0): array
    {
        $conds = ['s.sales_person_id IS NOT NULL'];
        $params = [];
        if ($dateFrom !== null && $dateFrom !== '') {
            $conds[] = 's.sale_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== null && $dateTo !== '') {
            $conds[] = 's.sale_date <= ?';
            $params[] = $dateTo;
        }
        if ($salesPersonId > 0) {
            $conds[] = 's.sales_person_id = ?';
            $params[] = $salesPersonId;
        }
        $where = 'WHERE ' . implode(' AND ', $conds);
        $invoices = Database::fetchAll(
            "SELECT s.id, s.invoice_no, s.sale_date, s.total_amount, s.item_discount, s.discount,
                    s.return_amount, s.paid_amount, s.payment_status, s.commission_mode,
                    s.commission_rate, s.commission_fixed, s.commission_base, s.sales_person_id,
                    sp.code AS sales_person_code, sp.name AS sales_person_name, sp.default_rate,
                    b.name AS buyer_name
             FROM sales s
             JOIN sales_persons sp ON sp.id = s.sales_person_id
             JOIN buyers b ON b.id = s.buyer_id
             $where
             ORDER BY s.sale_date ASC, s.id ASC",
            $params
        );

        $roundTo = self::settings()['round_to'];
        $byPerson = [];
        $totals = ['count' => 0, 'gross' => 0.0, 'returns' => 0.0, 'net' => 0.0, 'paid' => 0.0, 'base' => 0.0, 'fixed' => 0.0, 'commission' => 0.0];
        foreach ($invoices as $inv) {
            $pid = (int) $inv['sales_person_id'];
            if (!isset($byPerson[$pid])) {
                $byPerson[$pid] = [
                    'sales_person_id' => $pid,
                    'sales_person_code' => $inv['sales_person_code'],
                    'sales_person_name' => $inv['sales_person_name'],
                    'default_rate' => (float) $inv['default_rate'],
                    'count' => 0,
                    'gross' => 0.0,
                    'returns' => 0.0,
                    'net' => 0.0,
                    'paid' => 0.0,
                    'base' => 0.0,
                    'fixed' => 0.0,
                    'commission' => 0.0,
                ];
            }
            $net = self::netTotal($inv);
            $base = self::baseForSale($inv);
            $commission = self::earnedForSale($inv, $roundTo);

            $byPerson[$pid]['count']++;
            $byPerson[$pid]['gross'] += (float) $inv['total_amount'];
            $byPerson[$pid]['returns'] += (float) $inv['return_amount'];
            $byPerson[$pid]['net'] += $net;
            $byPerson[$pid]['paid'] += min($net, (float) $inv['paid_amount']);
            $byPerson[$pid]['base'] += $base;
            $byPerson[$pid]['fixed'] += self::fixedForSale($inv);
            $byPerson[$pid]['commission'] += $commission;

            $totals['count']++;
            $totals['gross'] += (float) $inv['total_amount'];
            $totals['returns'] += (float) $inv['return_amount'];
            $totals['net'] += $net;
            $totals['paid'] += min($net, (float) $inv['paid_amount']);
            $totals['base'] += $base;
            $totals['fixed'] += self::fixedForSale($inv);
            $totals['commission'] += $commission;
        }

        $rows = array_values($byPerson);
        foreach ($rows as &$row) {
            $row['avg_rate'] = $row['base'] > 0 ? round($row['commission'] / $row['base'] * 100, 2) : 0.0;
        }
        unset($row);
        $totals['avg_rate'] = $totals['base'] > 0 ? round($totals['commission'] / $totals['base'] * 100, 2) : 0.0;
        usort($rows, static fn (array $a, array $b): int => $b['commission'] <=> $a['commission']);

        return ['rows' => $rows, 'totals' => $totals];
    }

    /**
     * Detail komisi per invoice untuk satu sales person.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function detail(int $salesPersonId, ?string $dateFrom, ?string $dateTo): array
    {
        // Sertakan semua invoice milik sales person; invoice tanpa snapshot komisi
        // (mis. dibuat saat modul komisi nonaktif) tetap tampil dengan komisi 0.
        $conds = ['s.sales_person_id = ?'];
        $params = [$salesPersonId];
        if ($dateFrom !== null && $dateFrom !== '') {
            $conds[] = 's.sale_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== null && $dateTo !== '') {
            $conds[] = 's.sale_date <= ?';
            $params[] = $dateTo;
        }
        $rows = Database::fetchAll(
            'SELECT s.id, s.invoice_no, s.sale_date, s.total_amount, s.return_amount, s.paid_amount,
                    s.payment_status, s.commission_mode, s.commission_rate, s.commission_fixed, s.commission_base,
                    b.name AS buyer_name
             FROM sales s
             JOIN buyers b ON b.id = s.buyer_id
             WHERE ' . implode(' AND ', $conds) . '
             ORDER BY s.sale_date ASC, s.id ASC',
            $params
        );
        $roundTo = self::settings()['round_to'];
        foreach ($rows as &$row) {
            $row['net_amount'] = self::netTotal($row);
            $row['base_amount'] = self::baseForSale($row);
            $row['fixed_amount'] = self::fixedForSale($row);
            $row['commission_amount'] = self::earnedForSale($row, $roundTo);
            $row['earned'] = $row['commission_amount'] > 0;
        }
        unset($row);
        return $rows;
    }

    /** Ambil sales person aktif untuk dropdown. */
    public static function salesPersons(bool $onlyActive = true): array
    {
        $sql = 'SELECT * FROM sales_persons';
        if ($onlyActive) {
            $sql .= ' WHERE is_active = 1';
        }
        return Database::fetchAll($sql . ' ORDER BY name');
    }
}
