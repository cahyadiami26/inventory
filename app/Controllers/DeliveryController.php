<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\DeliveryOrder;
use App\Models\Sale;
use App\Services\ActivityLogger;

final class DeliveryController extends Controller
{
    /** Daftar surat jalan (SJ) */
    public function index(Request $request): void
    {
        $search = $request->str('q');
        $saleId = $request->int('sale_id');
        $page = max(1, $request->int('page', 1));
        $perPage = 15;

        $result = DeliveryOrder::paginate($search, $saleId, $page, $perPage);
        $pagination = $this->pagination($result['total'], $page, $perPage);

        $this->render('deliveries/index', [
            'title' => 'Surat Jalan',
            'activeRoute' => 'deliveries',
            'deliveries' => $result['rows'],
            'pagination' => $pagination,
            'search' => $search,
            'saleId' => $saleId,
        ]);
    }

    /** Form pengiriman barang untuk sebuah invoice (penuh atau parsial). */
    public function create(Request $request): void
    {
        $saleId = $request->int('sale_id');
        $sale = null;
        $items = [];
        if ($saleId > 0) {
            $sale = Sale::find($saleId);
            if ($sale !== null) {
                $items = Sale::items($saleId);
            } else {
                $this->flash('error', 'Invoice tidak ditemukan.');
                $this->redirectRoute('deliveries.create');
            }
        }

        $form = $this->takeFormState();
        $alreadyDelivered = $sale !== null && $sale['delivery_status'] === 'delivered';

        // Pilihan invoice yang masih menunggu pengiriman (pending/partial).
        $openSales = Database::fetchAll(
            "SELECT s.id, s.invoice_no, s.delivery_status, s.sale_date, s.delivery_status, b.name AS buyer_name, b.type AS buyer_type
             FROM sales s JOIN buyers b ON b.id = s.buyer_id
             WHERE s.delivery_status IN ('pending','partial')
             ORDER BY s.sale_date DESC, s.id DESC"
        );

        $this->render('deliveries/create', [
            'title' => 'Proses Surat Jalan',
            'activeRoute' => 'deliveries',
            'openSales' => $openSales,
            'sale' => $sale,
            'items' => $items,
            'alreadyDelivered' => $alreadyDelivered,
            'old' => $form['old'],
            'errors' => $form['errors'],
        ]);
    }

    /** Simpan pengiriman: menulis mutasi stok OUT + update status invoice (dalam transaksi). */
    public function store(Request $request): void
    {
        $saleId = $request->int('sale_id');
        $sale = Sale::find($saleId);
        if (!$sale) {
            $this->flash('error', 'Invoice tidak ditemukan.');
            $this->redirectRoute('deliveries');
        }

        $deliveryDate = $request->str('delivery_date', today());
        $driverName = $request->str('driver_name');
        $vehicleNo = $request->str('vehicle_no');
        $notes = $request->str('notes');

        $old = [
            'delivery_date' => $deliveryDate,
            'driver_name'   => $driverName,
            'vehicle_no'    => $vehicleNo,
            'notes'         => $notes,
        ];

        $errors = Validator::validate(['delivery_date' => $deliveryDate], ['delivery_date' => 'required|date']);
        if ($driverName !== '' && mb_strlen($driverName) > 100) {
            $errors['driver_name'] = 'Nama supir maksimal 100 karakter.';
        }
        if ($vehicleNo !== '' && mb_strlen($vehicleNo) > 30) {
            $errors['vehicle_no'] = 'Nomor kendaraan maksimal 30 karakter.';
        }
        if ($errors !== []) {
            Response::redirectWithErrors('deliveries.create', ['sale_id' => $saleId], $old, $errors);
        }

        $qtyRaw = $request->arr('qty_delivered');
        $qtyByItem = [];
        $sum = 0;
        foreach ($qtyRaw as $itemId => $qty) {
            $qtyInt = is_numeric($qty) ? (int) $qty : 0;
            if ($qtyInt < 0) {
                Response::redirectWithErrors('deliveries.create', ['sale_id' => $saleId], $old, ['qty' => 'Qty kirim tidak boleh negatif.']);
            }
            if ($qtyInt > 0) {
                $qtyByItem[(int) $itemId] = $qtyInt;
                $sum += $qtyInt;
            }
        }
        if ($sum <= 0) {
            Response::redirectWithErrors('deliveries.create', ['sale_id' => $saleId], $old, ['qty' => 'Isi minimal satu kuantitas barang yang dikirim.']);
        }

        try {
            $result = DeliveryOrder::deliver($saleId, $deliveryDate, $qtyByItem, $driverName, $vehicleNo, $notes, Auth::id());
        } catch (\Throwable $e) {
            Response::redirectWithErrors('deliveries.create', ['sale_id' => $saleId], $old, ['qty' => $e->getMessage()], $e->getMessage());
        }

        ActivityLogger::log('delivery.create', 'Surat jalan ' . $result['do_no'] . ' untuk invoice ' . $sale['invoice_no']);
        $statusText = match ($result['delivery_status']) {
            'delivered' => 'Invoice sudah terkirim lengkap.',
            'partial'   => 'Invoice masih berstatus terkirim sebagian (sisa bisa dikirim lewat surat jalan berikutnya).',
            default     => '',
        };
        $this->flash('success', 'Surat jalan ' . $result['do_no'] . ' tersimpan. Stok berkurang otomatis. ' . $statusText);
        $this->redirectRoute('deliveries.show', ['id' => $result['delivery_id']]);
    }

    /** Detail / pratinjau surat jalan — TANPA harga jual. */
    public function show(Request $request): void
    {
        $id = $request->int('id');
        $delivery = DeliveryOrder::find($id);
        if (!$delivery) {
            $this->flash('error', 'Surat jalan tidak ditemukan.');
            $this->redirectRoute('deliveries');
        }
        $this->render('deliveries/show', [
            'title' => 'Surat Jalan ' . $delivery['do_no'],
            'activeRoute' => 'deliveries',
            'delivery' => $delivery,
            'items' => DeliveryOrder::items($id),
            'deliveryStatus' => $delivery['delivery_status'],
        ]);
    }
}
