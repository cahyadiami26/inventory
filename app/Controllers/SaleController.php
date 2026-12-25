<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Buyer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\SalesPerson;
use App\Services\ActivityLogger;
use App\Services\CommissionService;
use App\Services\PaymentService;

final class SaleController extends Controller
{
    public function index(Request $request): void
    {
        $search = $request->str('q');
        $buyerId = $request->int('buyer_id');
        $deliveryStatus = $request->str('delivery_status');
        $paymentStatus = $request->str('payment_status');
        $page = max(1, $request->int('page', 1));
        $perPage = 15;

        $result = Sale::paginate($search, $buyerId, $deliveryStatus, $paymentStatus, $page, $perPage);
        $pagination = $this->pagination($result['total'], $page, $perPage);
        $form = $this->takeFormState();

        // Mode ubah (?edit=ID): hanya invoice yang belum memiliki surat jalan.
        $editing = null;
        $editingItems = [];
        $editId = $request->int('edit');
        if ($editId > 0 && Auth::can('sales.manage')) {
            $candidate = Sale::find($editId);
            if ($candidate === null) {
                $this->flash('error', 'Invoice tidak ditemukan.');
                $this->redirectRoute('sales');
            }
            if ($candidate['delivery_status'] !== 'pending') {
                $this->flash('error', 'Invoice ' . $candidate['invoice_no'] . ' sudah memiliki surat jalan sehingga tidak dapat diubah.');
                $this->redirectRoute('sales.show', ['id' => $editId]);
            }
            $editing = $candidate;
            $editingItems = array_map(static fn (array $it): array => [
                'product_id' => (int) $it['product_id'],
                'qty'        => (int) $it['qty'],
                'unit_price' => (float) $it['unit_price'],
                'discount'   => Sale::unitDiscount($it),
            ], Sale::items($editId));
        }
        if ($editing !== null && $form['old'] === []) {
            $form = [
                'old' => [
                    'buyer_id'   => (string) $editing['buyer_id'],
                    'sale_date'  => $editing['sale_date'],
                    'due_date'   => (string) ($editing['due_date'] ?? ''),
                    'discount'   => (string) (0 + $editing['discount']),
                    'price_type' => $editing['price_type'],
                    'sales_person_id' => (string) ($editing['sales_person_id'] ?? ''),
                    'commission_rate' => $editing['commission_rate'] !== null ? (string) (0 + $editing['commission_rate']) : '',
                    'commission_fixed' => isset($editing['commission_fixed']) && $editing['commission_fixed'] !== null ? (string) (0 + $editing['commission_fixed']) : '',
                    'notes'      => (string) ($editing['notes'] ?? ''),
                    'items'      => $editingItems,
                ],
                'errors' => $form['errors'],
            ];
        }

        $this->render('sales/index', [
            'editing' => $editing,
            'title' => 'Penjualan & Invoice',
            'activeRoute' => 'sales',
            'sales' => $result['rows'],
            'pagination' => $pagination,
            'search' => $search,
            'buyerId' => $buyerId,
            'deliveryStatus' => $deliveryStatus,
            'paymentStatus' => $paymentStatus,
            'buyers' => Buyer::all(true),
            'products' => Product::all(true),
            'old' => $form['old'],
            'errors' => $form['errors'],
            'canManage' => Auth::can('sales.manage'),
            'showCost' => Auth::can('cost.view') || Auth::isOwnerOrAdmin(),
            'salesPersons' => SalesPerson::all(true),
            'commission' => CommissionService::settings(),
            'canSeeCommission' => Auth::can('commissions.view') || Auth::isOwnerOrAdmin(),
        ]);
    }

    public function show(Request $request): void
    {
        $id = $request->int('id');
        $sale = Sale::find($id);
        if (!$sale) {
            $this->flash('error', 'Invoice tidak ditemukan.');
            $this->redirectRoute('sales');
        }

        $form = $this->takeFormState();

        $this->render('sales/show', [
            'title' => 'Detail Invoice ' . $sale['invoice_no'],
            'activeRoute' => 'sales',
            'sale' => $sale,
            'items' => Sale::items($id),
            'payments' => Payment::forReference(PaymentService::TYPE_SALE, $id),
            'deliveries' => Sale::deliveries($id),
            'canManage' => Auth::can('sales.manage'),
            'canPay' => Auth::can('payments.manage'),
            'canDeliver' => Auth::can('deliveries.manage'),
            'returns' => Sale::returns($id),
            'canReturn' => Auth::can('returns.manage'),
            'canPostReturn' => Auth::can('returns.post'),
            'commission' => CommissionService::settings(),
            'canSeeCommission' => Auth::can('commissions.view') || Auth::isOwnerOrAdmin(),
            'canManageCommission' => Auth::can('commissions.manage'),
            'commissionPaid' => (float) Database::fetchValue(
                'SELECT COALESCE(SUM(amount), 0) FROM commission_payout_items WHERE sale_id = ?',
                [$id],
                0
            ),
            'old' => $form['old'],
            'errors' => $form['errors'],
        ]);
    }

    public function store(Request $request): void
    {
        $data = $this->payload($request);
        [$items, $itemErrors] = $this->parseItems($request);
        $errors = $this->validate($data, $items);
        foreach ($itemErrors as $field => $message) {
            $errors[$field] = $message;
        }
        if ($errors === [] && $items === []) {
            $errors['items'] = 'Tambahkan minimal satu barang pada invoice.';
        }
        if ($errors !== []) {
            Response::redirectWithErrors('sales', [], array_merge($data, ['items' => $items]), $errors);
        }

        $data = $this->withCommission($data);
        $id = Sale::create($data, $items, Auth::id());
        $sale = Sale::find($id);
        ActivityLogger::log('sale.create', 'Buat invoice ' . ($sale['invoice_no'] ?? '#' . $id) . ' total ' . rupiah($sale['total_amount'] ?? 0));
        $this->flash('success', 'Invoice ' . ($sale['invoice_no'] ?? '') . ' berhasil dibuat. Stok belum berkurang — kirim barang lewat Surat Jalan.');
        $this->redirectRoute('sales.show', ['id' => $id]);
    }

    public function update(Request $request): void
    {
        $id = $request->int('id');
        $sale = Sale::find($id);
        if (!$sale) {
            $this->flash('error', 'Invoice tidak ditemukan.');
            $this->redirectRoute('sales');
        }
        if ($sale['delivery_status'] !== 'pending') {
            $this->flash('error', 'Invoice sudah memiliki surat jalan sehingga tidak dapat diubah.');
            $this->redirectRoute('sales.show', ['id' => $id]);
        }

        $data = $this->payload($request);
        [$items, $itemErrors] = $this->parseItems($request);
        $errors = $this->validate($data, $items);
        foreach ($itemErrors as $field => $message) {
            $errors[$field] = $message;
        }
        if ($errors === [] && $items === []) {
            $errors['items'] = 'Tambahkan minimal satu barang pada invoice.';
        }
        if ($errors !== []) {
            Response::redirectWithErrors('sales', ['edit' => $id], array_merge($data, ['items' => $items]), $errors);
        }

        try {
            Sale::update($id, $this->withCommission($data), $items);
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
            $this->redirectRoute('sales.show', ['id' => $id]);
        }
        ActivityLogger::log('sale.update', 'Ubah invoice #' . $id);
        $this->flash('success', 'Invoice berhasil diperbarui.');
        $this->redirectRoute('sales.show', ['id' => $id]);
    }

    public function delete(Request $request): void
    {
        $id = $request->int('id');
        $sale = Sale::find($id);
        if (!$sale) {
            $this->flash('error', 'Invoice tidak ditemukan.');
            $this->redirectRoute('sales');
        }
        if (!Sale::delete($id)) {
            $this->flash('error', 'Invoice ' . $sale['invoice_no'] . ' tidak dapat dihapus karena sudah ada surat jalan, pembayaran, atau pembayaran komisi.');
            $this->redirectRoute('sales.show', ['id' => $id]);
        }
        ActivityLogger::log('sale.delete', 'Hapus invoice ' . $sale['invoice_no']);
        $this->flash('success', 'Invoice ' . $sale['invoice_no'] . ' berhasil dihapus.');
        $this->redirectRoute('sales');
    }

    private function payload(Request $request): array
    {
        return [
            'buyer_id'   => $request->int('buyer_id'),
            'sale_date'  => $request->str('sale_date', today()),
            'due_date'   => $request->str('due_date'),
            'discount'   => $request->float('invoice_discount'),
            'price_type' => $request->str('price_type', 'retail'),
            'sales_person_id' => $request->int('sales_person_id'),
            'commission_rate_input' => $request->str('commission_rate'),
            'commission_fixed_input' => $request->str('commission_fixed'),
            'notes'      => $request->str('notes'),
        ];
    }

    /**
     * Lengkapi data invoice dengan snapshot komisi (mode, rate, dasar, sumber).
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function withCommission(array $data): array
    {
        $settings = CommissionService::settings();
        $salesPersonId = (int) ($data['sales_person_id'] ?? 0);
        if (!$settings['enabled']) {
            $data['sales_person_id'] = $salesPersonId > 0 ? $salesPersonId : 0;
            $data['commission_mode'] = null;
            $data['commission_rate'] = null;
            $data['commission_fixed'] = null;
            $data['commission_base'] = 'net';
            $data['commission_source'] = null;
            return $data;
        }

        // Default dari buyer bila tidak dipilih.
        if ($salesPersonId <= 0) {
            $buyerId = (int) ($data['buyer_id'] ?? 0);
            $buyer = $buyerId > 0 ? Buyer::find($buyerId) : null;
            $salesPersonId = (int) ($buyer['sales_person_id'] ?? 0);
        }

        $salesPerson = $salesPersonId > 0 ? SalesPerson::find($salesPersonId) : null;

        // Mode nominal tetap: snapshot nominal (input invoice → default global).
        if ($settings['mode'] === CommissionService::MODE_FIXED) {
            $fixedInput = trim((string) ($data['commission_fixed_input'] ?? ''));
            $invoiceFixed = $fixedInput !== '' && is_numeric($fixedInput) ? (float) $fixedInput : null;
            $fixed = CommissionService::resolveFixed(
                $invoiceFixed,
                $settings['fixed_default'],
                $settings['mode'],
                $settings['allow_override']
            );
            $data['sales_person_id'] = $salesPersonId > 0 ? $salesPersonId : 0;
            $data['commission_mode'] = $settings['mode'];
            $data['commission_rate'] = null;
            $data['commission_fixed'] = $salesPersonId > 0 ? $fixed['amount'] : 0.0;
            $data['commission_base'] = $settings['base'];
            $data['commission_source'] = $salesPersonId > 0 ? $fixed['source'] : null;
            return $data;
        }

        $input = trim((string) ($data['commission_rate_input'] ?? ''));
        $invoiceRate = $input !== '' && is_numeric($input) ? (float) $input : null;

        $resolved = CommissionService::resolveRate(
            $invoiceRate,
            $salesPerson,
            $settings['rate_default'],
            $settings['mode'],
            $settings['allow_override']
        );

        $data['sales_person_id'] = $salesPersonId > 0 ? $salesPersonId : 0;
        $data['commission_mode'] = $settings['mode'];
        $data['commission_rate'] = $resolved['rate'];
        $data['commission_fixed'] = null;
        $data['commission_base'] = $settings['base'];
        $data['commission_source'] = $salesPersonId > 0 ? $resolved['source'] : null;
        if ($salesPersonId <= 0) {
            $data['commission_rate'] = 0;
        }
        return $data;
    }

    /**
     * Baca item invoice dari form (array product_id[], qty[], unit_price[]).
     * Diskon item dibaca sebagai potongan **per satuan** (Rp), bukan total baris.
     * Baris tanpa barang dipilih diabaikan.
     *
     * @return array{0:array<int,array{product_id:int,qty:int,unit_price:float,discount:float}>,1:array<string,string>}
     */
    private function parseItems(Request $request): array
    {
        $productIds = $request->arr('product_id');
        $qtys = $request->arr('qty');
        $prices = $request->arr('unit_price');
        $discounts = $request->arr('discount');
        $items = [];
        $errors = [];
        $seen = [];

        foreach ($productIds as $idx => $productIdRaw) {
            $productId = (int) $productIdRaw;
            if ($productId <= 0) {
                continue; // baris belum diisi barang — abaikan
            }
            $qtyRaw = trim((string) ($qtys[$idx] ?? ''));
            $priceRaw = trim((string) ($prices[$idx] ?? '0'));
            $discountRaw = trim((string) ($discounts[$idx] ?? '0'));
            $qty = (int) $qtyRaw;
            if ($qty <= 0) {
                $errors['items'] = 'Qty pesanan harus lebih besar dari 0.';
                continue;
            }
            if (isset($seen[$productId])) {
                $errors['items'] = 'Barang yang sama tidak boleh dipilih lebih dari sekali dalam satu invoice.';
                continue;
            }
            if (!is_numeric($priceRaw) || (float) $priceRaw < 0) {
                $errors['items'] = 'Harga satuan tidak valid.';
                continue;
            }
            if ($discountRaw === '') {
                $discountRaw = '0';
            }
            if (!is_numeric($discountRaw) || (float) $discountRaw < 0) {
                $errors['items'] = 'Diskon item tidak valid.';
                continue;
            }
            if ((float) $discountRaw > (float) $priceRaw + 0.0001) {
                // Simpan baris apa adanya agar isian pengguna tidak hilang saat
                // form ditampilkan ulang; error tetap mencegah penyimpanan.
                $items[] = [
                    'product_id' => $productId,
                    'qty'        => $qty,
                    'unit_price' => (float) $priceRaw,
                    'discount'   => (float) $discountRaw,
                ];
                $errors['items'] = 'Diskon per item tidak boleh melebihi harga satuan barang.';
                continue;
            }
            $seen[$productId] = true;
            $items[] = [
                'product_id' => $productId,
                'qty'        => $qty,
                'unit_price' => (float) $priceRaw,
                'discount'   => (float) $discountRaw,
            ];
        }

        return [$items, $errors];
    }

    /** @return array<string,string> */
    private function validate(array $data, array $items): array
    {
        $errors = Validator::validate($data, [
            'buyer_id'   => 'required|exists:buyers,id',
            'sale_date'  => 'required|date',
            'due_date'   => 'date',
            'discount'   => 'decimal',
            'price_type' => 'required|in:retail,grosir',
        ]);

        if (!empty($data['due_date']) && !empty($data['sale_date']) && $data['due_date'] < $data['sale_date']) {
            $errors['due_date'] = 'Jatuh tempo tidak boleh sebelum tanggal penjualan.';
        }

        [, $itemDiscount, ] = Sale::calculateTotals($items, 0.0);
        $gross = 0.0;
        foreach ($items as $item) {
            $gross += (int) $item['qty'] * (float) $item['unit_price'];
        }
        if ((float) ($data['discount'] ?? 0) > $gross - $itemDiscount + 0.0001) {
            $errors['discount'] = 'Diskon invoice melebihi nilai barang setelah diskon item.';
        }

        $settings = CommissionService::settings();
        $input = trim((string) ($data['commission_rate_input'] ?? ''));
        $fixedInput = trim((string) ($data['commission_fixed_input'] ?? ''));
        if ($settings['enabled']) {
            if ($settings['mode'] === CommissionService::MODE_FIXED
                && $fixedInput !== ''
                && (!is_numeric($fixedInput) || (float) $fixedInput < 0)) {
                $errors['commission_fixed'] = 'Nominal komisi harus angka 0 atau lebih.';
            }
            if ($input !== '' && (!is_numeric($input) || (float) $input < 0 || (float) $input > 100)) {
                $errors['commission_rate'] = 'Persentase komisi harus angka 0–100.';
            }
            if ($settings['mode'] === CommissionService::MODE_PER_INVOICE) {
                $spId = (int) ($data['sales_person_id'] ?? 0);
                if ($spId <= 0) {
                    $buyerId = (int) ($data['buyer_id'] ?? 0);
                    $buyer = $buyerId > 0 ? Buyer::find($buyerId) : null;
                    $spId = (int) ($buyer['sales_person_id'] ?? 0);
                }
                if ($spId <= 0) {
                    $errors['sales_person_id'] = 'Mode persentase per invoice: pilih sales person agar komisi bisa dihitung.';
                }
                if ($input === '' || !is_numeric($input)) {
                    $errors['commission_rate'] = 'Mode persentase per invoice: persentase komisi wajib diisi.';
                }
            } elseif ((int) ($data['sales_person_id'] ?? 0) > 0
                && SalesPerson::find((int) $data['sales_person_id']) === null) {
                $errors['sales_person_id'] = 'Sales person tidak ditemukan.';
            }
        }
        foreach ($items as $item) {
            if (!Database::fetchValue('SELECT COUNT(*) FROM products WHERE id = ?', [(int) $item['product_id']])) {
                $errors['items'] = 'Ada barang yang tidak ditemukan.';
                break;
            }
        }
        return $errors;
    }
}
