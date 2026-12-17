<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\CashTransaction;
use App\Services\ActivityLogger;

final class CashController extends Controller
{
    /** Halaman Arus Kas: ringkasan, daftar transaksi + saldo berjalan, form transaksi manual. */
    public function index(Request $request): void
    {
        $filters = [
            'search'    => $request->str('q'),
            'type'      => $request->str('type'),
            'category'  => $request->str('category'),
            'source'    => $request->str('source'),
            'date_from' => $request->str('date_from'),
            'date_to'   => $request->str('date_to'),
        ];
        if ($filters['date_from'] !== '' && $filters['date_to'] !== '' && $filters['date_from'] > $filters['date_to']) {
            [$filters['date_from'], $filters['date_to']] = [$filters['date_to'], $filters['date_from']];
        }

        $page = max(1, $request->int('page', 1));
        $perPage = 25;

        $ledger = CashTransaction::ledger($filters);
        $allRows = $ledger['rows'];
        $total = count($allRows);

        // Potong baris sesuai halaman (urutan tampilan: terbaru di atas).
        $pagination = $this->pagination($total, $page, $perPage);
        $ordered = array_reverse($allRows); // terbaru lebih dulu
        $rows = array_slice($ordered, $pagination['offset'], $perPage);

        $form = $this->takeFormState();

        $this->render('cash/index', [
            'title' => 'Arus Kas',
            'activeRoute' => 'cash',
            'rows' => $rows,
            'pagination' => $pagination,
            'ledger' => $ledger,
            'overall' => CashTransaction::overallSummary(),
            'filters' => $filters,
            'categories' => CashTransaction::categories(),
            'manualCategories' => CashTransaction::MANUAL_CATEGORIES,
            'old' => $form['old'],
            'errors' => $form['errors'],
            'canManage' => Auth::can('cash.manage'),
        ]);
    }

    /** Simpan transaksi kas manual (pemasukan/pengeluaran operasional). */
    public function store(Request $request): void
    {
        $data = [
            'trx_date'    => $request->str('trx_date', today()),
            'type'        => $request->str('type', 'out'),
            'category'    => $request->str('category', 'operasional'),
            'amount'      => $request->float('amount'),
            'description' => $request->str('description'),
        ];

        $errors = Validator::validate($data, [
            'trx_date'    => 'required|date',
            'type'        => 'required|in:in,out',
            'category'    => 'required|in:' . implode(',', CashTransaction::MANUAL_CATEGORIES),
            'amount'      => 'required|numeric|min:1',
            'description' => 'required|max:255',
        ]);

        if ($errors !== []) {
            Response::redirectWithErrors('cash', [], $data, $errors, 'Periksa kembali data transaksi kas.');
        }

        $id = CashTransaction::createManual($data, Auth::id());
        $label = $data['type'] === 'in' ? 'Kas masuk' : 'Kas keluar';
        ActivityLogger::log('cash.create', $label . ' manual: ' . rupiah($data['amount']) . ' — ' . $data['description']);
        $this->flash('success', $label . ' manual ' . rupiah($data['amount']) . ' (' . CashTransaction::categoryLabel($data['category']) . ') berhasil dicatat.');
        $this->redirectRoute('cash', ['highlight' => $id]);
    }

    /** Hapus transaksi kas manual (transaksi otomatis dari pembayaran dilindungi). */
    public function delete(Request $request): void
    {
        $id = $request->int('id');
        $row = CashTransaction::find($id);
        if (!$row) {
            $this->flash('error', 'Transaksi kas tidak ditemukan.');
            $this->redirectRoute('cash');
        }
        if (!CashTransaction::deleteManual($id)) {
            $this->flash('error', 'Transaksi kas otomatis dari pembayaran tidak dapat dihapus. Batalkan lewat modul pembayaran terkait.');
            $this->redirectRoute('cash');
        }
        ActivityLogger::log('cash.delete', 'Hapus transaksi kas manual #' . $id . ' ' . rupiah($row['amount']));
        $this->flash('success', 'Transaksi kas manual ' . rupiah($row['amount']) . ' berhasil dihapus.');
        $this->redirectRoute('cash');
    }
}
