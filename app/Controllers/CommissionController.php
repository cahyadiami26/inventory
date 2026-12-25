<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\CommissionPayout;
use App\Services\ActivityLogger;
use App\Services\CommissionService;
use App\Services\PrintDocument;

/**
 * Pembayaran komisi sales berbasis invoice.
 *
 * Halaman daftar menampilkan status komisi tiap invoice (belum / sebagian /
 * sudah dibayar), sisa komisi, serta riwayat pembayaran. Form pembayaran
 * memilih invoice milik satu sales person dan mencatat nominal per invoice.
 */
final class CommissionController extends Controller
{
    public function index(Request $request): void
    {
        $filters = [
            'sales_person_id' => max(0, $request->int('sales_person_id')),
            'status' => $request->str('status'),
            'date_from' => $request->str('date_from'),
            'date_to' => $request->str('date_to'),
            'search' => $request->str('q'),
        ];
        if (!in_array($filters['status'], [
            CommissionPayout::STATUS_UNPAID,
            CommissionPayout::STATUS_PARTIAL,
            CommissionPayout::STATUS_PAID,
            CommissionPayout::STATUS_OVERPAID,
        ], true)) {
            $filters['status'] = '';
        }

        $rows = CommissionPayout::invoiceRows($filters);
        $summary = CommissionPayout::summarize($rows);
        $payouts = CommissionPayout::list($filters);

        $this->render('commissions/index', [
            'title' => 'Komisi Sales',
            'activeRoute' => 'commissions',
            'filters' => $filters,
            'rows' => $rows,
            'summary' => $summary,
            'payouts' => $payouts,
            'salesPersons' => CommissionService::salesPersons(false),
            'canManage' => Auth::can('commissions.manage'),
            'settings' => CommissionService::settings(),
        ]);
    }

    /** Form pembayaran komisi untuk invoice milik satu sales person. */
    public function create(Request $request): void
    {
        $salesPersonId = max(0, $request->int('sales_person_id'));
        $saleId = max(0, $request->int('sale_id'));
        $salesPersons = CommissionService::salesPersons(false);
        $selectedPerson = null;
        foreach ($salesPersons as $person) {
            if ((int) $person['id'] === $salesPersonId) {
                $selectedPerson = $person;
                break;
            }
        }
        if ($selectedPerson === null) {
            $salesPersonId = 0;
        }

        $form = $this->takeFormState();
        $rows = $salesPersonId > 0
            ? CommissionPayout::invoiceRows([
                'sales_person_id' => $salesPersonId,
                'sale_id' => $saleId,
                'only_payable' => true,
            ])
            : [];

        $this->render('commissions/create', [
            'title' => 'Catat Pembayaran Komisi',
            'activeRoute' => 'commissions',
            'salesPersons' => $salesPersons,
            'salesPersonId' => $salesPersonId,
            'saleId' => $saleId,
            'selectedPerson' => $selectedPerson,
            'rows' => $rows,
            'old' => $form['old'],
            'errors' => $form['errors'],
            'settings' => CommissionService::settings(),
        ]);
    }

    /** Simpan pembayaran komisi (satu header, banyak invoice). */
    public function store(Request $request): void
    {
        $salesPersonId = max(0, $request->int('sales_person_id'));
        $payoutDate = $request->str('payout_date', today());
        $notes = $request->str('notes');
        $amounts = $request->arr('amount');

        $old = [
            'sales_person_id' => $salesPersonId,
            'payout_date' => $payoutDate,
            'notes' => $notes,
            'amount' => $amounts,
        ];

        $errors = [];
        if ($salesPersonId <= 0) {
            $errors['sales_person_id'] = 'Pilih sales person terlebih dahulu.';
        }
        if ($payoutDate === '' || !strtotime($payoutDate)) {
            $errors['payout_date'] = 'Tanggal pembayaran tidak valid.';
        }

        $hasAmount = false;
        foreach ($amounts as $raw) {
            if ((float) $raw > 0) {
                $hasAmount = true;
                break;
            }
        }
        if (!$hasAmount) {
            $errors['amount'] = 'Isi nominal komisi untuk minimal satu invoice.';
        }

        if ($errors !== []) {
            Response::redirectWithErrors(
                'commissions.create',
                ['sales_person_id' => $salesPersonId],
                $old,
                $errors,
                'Periksa kembali data pembayaran komisi.'
            );
        }

        try {
            $result = CommissionPayout::create($salesPersonId, $payoutDate, $notes, $amounts, Auth::id());
        } catch (\Throwable $e) {
            Response::redirectWithErrors(
                'commissions.create',
                ['sales_person_id' => $salesPersonId],
                $old,
                ['amount' => $e->getMessage()],
                $e->getMessage()
            );
        }

        ActivityLogger::log(
            'commission.payout',
            'Pembayaran komisi ' . $result['payout_no'] . ' sebesar ' . rupiah($result['total'])
                . ' untuk ' . $result['count'] . ' invoice'
        );
        $this->flash(
            'success',
            'Pembayaran komisi ' . $result['payout_no'] . ' (' . rupiah($result['total']) . ') berhasil dicatat untuk '
                . $result['count'] . ' invoice.'
        );
        $this->redirectRoute('commissions.show', ['id' => $result['id']]);
    }

    public function show(Request $request): void
    {
        $id = $request->int('id');
        $payout = CommissionPayout::find($id);
        if ($payout === null) {
            $this->flash('error', 'Pembayaran komisi tidak ditemukan.');
            $this->redirectRoute('commissions');
        }

        $this->render('commissions/show', [
            'title' => 'Pembayaran Komisi ' . $payout['payout_no'],
            'activeRoute' => 'commissions',
            'payout' => $payout,
            'items' => CommissionPayout::items($id),
            'canManage' => Auth::can('commissions.manage'),
        ]);
    }

    public function delete(Request $request): void
    {
        $id = $request->int('id');
        $payout = CommissionPayout::find($id);
        if ($payout === null) {
            $this->flash('error', 'Pembayaran komisi tidak ditemukan.');
            $this->redirectRoute('commissions');
        }
        if (!CommissionPayout::delete($id)) {
            $this->flash('error', 'Pembayaran komisi gagal dihapus.');
            $this->redirectRoute('commissions.show', ['id' => $id]);
        }
        ActivityLogger::log('commission.delete', 'Hapus pembayaran komisi ' . $payout['payout_no']);
        $this->flash('success', 'Pembayaran komisi ' . $payout['payout_no'] . ' dihapus dan kas keluar dikoreksi.');
        $this->redirectRoute('commissions');
    }

    /** Cetak struk / bukti pembayaran komisi sebagai PDF. */
    public function printPayout(Request $request): void
    {
        $id = $request->int('id');
        $payout = CommissionPayout::find($id);
        if ($payout === null) {
            $this->flash('error', 'Pembayaran komisi tidak ditemukan.');
            $this->redirectRoute('commissions');
        }

        PrintDocument::serve($request, [
            'view' => 'print/pdf/commission',
            'data' => [
                'payout' => $payout,
                'items' => CommissionPayout::items($id),
            ],
            'documentTitle' => 'Bukti Pembayaran Komisi',
            'filename' => 'Bukti-Komisi-' . $payout['payout_no'],
            'previewRoute' => 'print.commission',
            'params' => ['id' => $id],
            'backUrl' => url('commissions.show', ['id' => $id]),
        ]);
    }
}
