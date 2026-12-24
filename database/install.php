<?php
/**
 * Installer web sederhana: membuat database, menjalankan schema.sql,
 * membuat akun admin, dan seed data contoh.
 *
 * Jalankan lewat browser: http://host/database/install.php
 * atau CLI: php database/install.php --cli
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$isCli = PHP_SAPI === 'cli';
$cfg = config('db');
$errors = [];
$done = false;

function installer_connect_server(array $cfg): PDO
{
    $dsn = sprintf('mysql:host=%s;port=%d;charset=%s', $cfg['host'], $cfg['port'], $cfg['charset']);
    return new PDO($dsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

/**
 * Deteksi error yang berarti nama constraint FK sudah dipakai objek lain
 * (MySQL 5.7: error 1022 pada CREATE TABLE, MySQL 8/MariaDB: errno 121).
 */
function installer_is_fk_name_conflict(Throwable $e): bool
{
    $message = $e->getMessage();
    return str_contains($message, 'errno: 121')
        || str_contains($message, 'Duplicate key on write or update')
        || str_contains($message, 'Duplicate foreign key constraint name')
        || (str_contains($message, "Can't create table") && str_contains($message, '1005'))
        || (str_contains($message, '1022') && str_contains($message, "Can't write"));
}

/**
 * Bersihkan sisa objek yang membuat CREATE TABLE / ADD CONSTRAINT gagal:
 *  - tabel temporer `#sql-...` sisa ALTER yang terputus;
 *  - constraint FK dengan nama yang akan dipakai schema/migrasi, tetapi masih
 *    menempel pada tabel lain (InnoDB mewajibkan nama constraint unik per database).
 *
 * Aman dijalankan berulang: hanya menghapus objek yatim/duplikat, bukan data.
 *
 * @return array<int,string> catatan tindakan
 */
function installer_cleanup_orphans(PDO $pdo): array
{
    $notes = [];
    $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($dbName === '') {
        return $notes;
    }

    // 1) Tabel temporer sisa ALTER yang gagal.
    $stmt = $pdo->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME LIKE ?');
    $stmt->execute([$dbName, '#sql-%']);
    $orphanTables = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    if ($orphanTables !== []) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($orphanTables as $table) {
            $quoted = '`' . str_replace('`', '``', (string) $table) . '`';
            try {
                $pdo->exec('DROP TABLE IF EXISTS ' . $quoted);
                $notes[] = 'Tabel temporer ' . $table . ' dibersihkan.';
            } catch (Throwable $e) {
                $notes[] = 'Tabel temporer ' . $table . ' tidak bisa dihapus: ' . $e->getMessage();
            }
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    // 2) Kumpulkan nama constraint yang didefinisikan schema + migrasi.
    $files = [__DIR__ . '/schema.sql'];
    foreach (glob(__DIR__ . '/migrations/*.sql') ?: [] as $file) {
        $files[] = $file;
    }
    $defined = [];
    $expectedTables = [];
    foreach ($files as $file) {
        $sql = (string) file_get_contents($file);
        if (preg_match_all('/CONSTRAINT\s+`([^`]+)`/i', $sql, $matches)) {
            foreach ($matches[1] as $name) {
                $defined[strtolower($name)] = $name;
            }
        }
        if (preg_match_all('/CREATE TABLE IF NOT EXISTS\s+`([^`]+)`/i', $sql, $matches)) {
            foreach ($matches[1] as $table) {
                $expectedTables[strtolower($table)] = true;
            }
        }
    }
    if ($defined === []) {
        return $notes;
    }

    // 3) Cari constraint FK bernama sama di database ini.
    $stmt = $pdo->prepare(
        "SELECT CONSTRAINT_NAME, TABLE_NAME
           FROM information_schema.TABLE_CONSTRAINTS
          WHERE CONSTRAINT_SCHEMA = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
    );
    $stmt->execute([$dbName]);
    $conflicts = [];
    foreach ($stmt->fetchAll() as $row) {
        $key = strtolower((string) $row['CONSTRAINT_NAME']);
        $table = (string) $row['TABLE_NAME'];
        if (!isset($defined[$key])) {
            continue;
        }
        // Constraint pada tabel yang memang dibuat schema = normal (tabel sudah ada).
        if (isset($expectedTables[strtolower($table)])) {
            continue;
        }
        $conflicts[] = ['constraint' => (string) $row['CONSTRAINT_NAME'], 'table' => $table];
    }

    if ($conflicts !== []) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($conflicts as $row) {
            $table = '`' . str_replace('`', '``', $row['table']) . '`';
            $constraint = '`' . str_replace('`', '``', $row['constraint']) . '`';
            try {
                $pdo->exec('ALTER TABLE ' . $table . ' DROP FOREIGN KEY ' . $constraint);
                $notes[] = 'Constraint ' . $row['constraint'] . ' pada tabel ' . $row['table'] . ' dilepas.';
            } catch (Throwable $e) {
                $notes[] = 'Constraint ' . $row['constraint'] . ' pada tabel ' . $row['table'] . ' gagal dilepas: ' . $e->getMessage();
            }
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    return $notes;
}

function installer_run_sql_file(PDO $pdo, string $file): void
{
    $sql = (string) file_get_contents($file);
    // Split per statement; abaikan komentar "--".
    $statements = [];
    $buffer = '';
    foreach (preg_split("/\r?\n/", $sql) as $line) {
        $trimmed = ltrim($line);
        if (str_starts_with($trimmed, '--') || $trimmed === '') {
            continue;
        }
        $buffer .= $line . "\n";
        if (str_ends_with(rtrim($line), ';')) {
            $statements[] = $buffer;
            $buffer = '';
        }
    }
    if (trim($buffer) !== '') {
        $statements[] = $buffer;
    }
    foreach ($statements as $stmt) {
        $stmt = trim($stmt);
        if ($stmt === '') {
            continue;
        }
        try {
            $pdo->exec($stmt);
        } catch (PDOException $e) {
            if (!installer_is_fk_name_conflict($e)) {
                throw $e;
            }
            // Nama constraint FK bentrok dengan objek yatim — bersihkan lalu coba sekali lagi.
            installer_cleanup_orphans($pdo);
            // Bila statement membuat tabel baru, buang sisa dictionary/tablespace
            // dengan nama sama (CREATE TABLE atomik: tabel belum terbentuk saat gagal).
            if (preg_match('/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`([^`]+)`/i', $stmt, $m) === 1) {
                $table = '`' . str_replace('`', '``', $m[1]) . '`';
                try {
                    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
                    $pdo->exec('DROP TABLE IF EXISTS ' . $table);
                } catch (Throwable $dropError) {
                    // Biarkan percobaan ulang di bawah menampilkan error aslinya.
                } finally {
                    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
                }
            }
            $pdo->exec($stmt);
        }
    }
}

/**
 * Jalankan migrasi di database/migrations (berurutan). Aman diulang: error
 * "duplicate column/key/constraint" diabaikan karena objeknya sudah ada.
 */
function installer_apply_migrations(PDO $pdo): array
{
    $applied = [];
    $dir = __DIR__ . '/migrations';
    if (!is_dir($dir)) {
        return $applied;
    }
    $files = glob($dir . '/*.sql') ?: [];
    sort($files);
    foreach ($files as $file) {
        $sql = (string) file_get_contents($file);
        $statements = [];
        $buffer = '';
        foreach (preg_split("/\r?\n/", $sql) as $line) {
            $trimmed = ltrim($line);
            if (str_starts_with($trimmed, '--') || $trimmed === '') {
                continue;
            }
            $buffer .= $line . "\n";
            if (str_ends_with(rtrim($line), ';')) {
                $statements[] = $buffer;
                $buffer = '';
            }
        }
        if (trim($buffer) !== '') {
            $statements[] = $buffer;
        }
        foreach ($statements as $stmt) {
            $stmt = trim($stmt);
            if ($stmt === '') {
                continue;
            }
            try {
                $pdo->exec($stmt);
            } catch (PDOException $e) {
                $message = $e->getMessage();
                $ignorable = str_contains($message, 'Duplicate column')
                    || str_contains($message, 'Duplicate key name')
                    || str_contains($message, 'Duplicate foreign key constraint name')
                    || str_contains($message, 'already exists')
                    // MySQL 5.7 melaporkan FK yang sudah ada sebagai error 1022
                    // ("duplicate key in table '#sql-...'") saat ADD CONSTRAINT.
                    || (str_contains($message, '1022') && preg_match('/ADD\s+CONSTRAINT/i', $stmt) === 1)
                    // Konflik nama FK (errno 121 / 1005) tidak boleh menggagalkan
                    // seluruh instalasi — FK bisa ditambahkan pada percobaan berikutnya.
                    || installer_is_fk_name_conflict($e);
                if (!$ignorable) {
                    throw $e;
                }
            }
        }
        $applied[] = basename($file);
    }
    return $applied;
}

function installer_seed(PDO $pdo): array
{
    $notes = [];
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    // Master: kategori
    $categories = ['Sembako', 'Minuman', 'Elektronik', 'Kebutuhan Rumah'];
    foreach ($categories as $c) {
        $pdo->prepare('INSERT IGNORE INTO categories (name) VALUES (?)')->execute([$c]);
    }
    $catIds = [];
    foreach ($pdo->query('SELECT id, name FROM categories')->fetchAll() as $row) {
        $catIds[$row['name']] = (int) $row['id'];
    }

    // Master: satuan
    $units = [['Pcs', 'pcs'], ['Dus', 'dus'], ['Sak', 'sak'], ['Kg', 'kg'], ['Karton', 'ktn'], ['Lusin', 'lusin']];
    foreach ($units as [$name, $symbol]) {
        $pdo->prepare('INSERT IGNORE INTO units (name, symbol) VALUES (?, ?)')->execute([$name, $symbol]);
    }
    $unitIds = [];
    foreach ($pdo->query('SELECT id, name FROM units')->fetchAll() as $row) {
        $unitIds[$row['name']] = (int) $row['id'];
    }

    // Master: suppliers
    $suppliers = [
        ['SUP-001', 'PT Pangan Nusantara', '0812-1111-2222', 'Jakarta Timur'],
        ['SUP-002', 'CV Agro Makmur', '0812-3333-4444', 'Bandung'],
        ['SUP-003', 'PT Sumber Elektronik', '0812-5555-6666', 'Tangerang'],
    ];
    foreach ($suppliers as $s) {
        $pdo->prepare('INSERT IGNORE INTO suppliers (code, name, phone, address) VALUES (?, ?, ?, ?)')->execute($s);
    }
    $supplierIds = [];
    foreach ($pdo->query('SELECT id, code FROM suppliers')->fetchAll() as $row) {
        $supplierIds[$row['code']] = (int) $row['id'];
    }

    // Master: sales person
    $salesPersons = [
        ['SP-001', 'Budi Santoso', '0813-1111-0001', 'budi@stokflow.local', 2.00],
        ['SP-002', 'Siti Rahmawati', '0813-2222-0002', 'siti@stokflow.local', 1.50],
    ];
    foreach ($salesPersons as [$code, $name, $phone, $email, $rate]) {
        $pdo->prepare('INSERT IGNORE INTO sales_persons (code, name, phone, email, default_rate, joined_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$code, $name, $phone, $email, $rate, date('Y-m-d', strtotime('-1 year'))]);
    }
    $salesPersonIds = [];
    foreach ($pdo->query('SELECT id, code FROM sales_persons')->fetchAll() as $row) {
        $salesPersonIds[$row['code']] = (int) $row['id'];
    }

    // Master: buyers
    $buyers = [
        ['BYR-001', 'Umum / Walk-in', 'retail', null, null, 0],
        ['BYR-002', 'Toko Grosir Sejahtera', 'grosir', '0813-7777-8888', 'Pasar Bawah, Bandar Lampung', 50000000],
        ['BYR-003', 'Minimarket Berkah', 'grosir', '0813-9999-0000', 'Jl. Raden Intan, Bandar Lampung', 30000000],
    ];
    foreach ($buyers as $b) {
        $pdo->prepare('INSERT IGNORE INTO buyers (code, name, type, phone, address, credit_limit) VALUES (?, ?, ?, ?, ?, ?)')->execute($b);
    }
    $buyerIds = [];
    foreach ($pdo->query('SELECT id, code FROM buyers')->fetchAll() as $row) {
        $buyerIds[$row['code']] = (int) $row['id'];
    }
    // Sales penanggung jawab pelanggan (contoh).
    $pdo->prepare('UPDATE buyers SET sales_person_id = ? WHERE code = ? AND sales_person_id IS NULL')
        ->execute([$salesPersonIds['SP-001'], 'BYR-002']);
    $pdo->prepare('UPDATE buyers SET sales_person_id = ? WHERE code = ? AND sales_person_id IS NULL')
        ->execute([$salesPersonIds['SP-002'], 'BYR-003']);

    // Master: products (stok awal 0; stok masuk via transaksi)
    $products = [
        ['BRS-05', 'Beras Premium 5kg', $catIds['Sembako'], $unitIds['Sak'], 62000, 68000, 65000, 0, 20],
        ['GLP-01', 'Gula Pasir 1kg', $catIds['Sembako'], $unitIds['Pcs'], 14500, 17000, 16000, 0, 30],
        ['MYK-02', 'Minyak Goreng 2L', $catIds['Sembako'], $unitIds['Karton'], 310000, 345000, 335000, 0, 10],
        ['TPG-25', 'Tepung Terigu 25kg', $catIds['Sembako'], $unitIds['Sak'], 185000, 205000, 198000, 0, 10],
        ['KOP-01', 'Kopi Bubuk 200g', $catIds['Minuman'], $unitIds['Pcs'], 12000, 15000, 14000, 0, 24],
        ['ARM-01', 'Air Mineral 600ml', $catIds['Minuman'], $unitIds['Dus'], 28000, 32000, 30000, 0, 15],
    ];
    foreach ($products as $p) {
        $pdo->prepare('INSERT IGNORE INTO products (sku, name, category_id, unit_id, buy_price_last, sell_price_retail, sell_price_wholesale, current_stock, min_stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute($p);
    }
    $productIds = [];
    foreach ($pdo->query('SELECT id, sku FROM products')->fetchAll() as $row) {
        $productIds[$row['sku']] = (int) $row['id'];
    }

    $userId = (int) $pdo->query("SELECT id FROM users WHERE role IN ('admin','owner') ORDER BY id LIMIT 1")->fetchColumn();

    $sequence = static function (PDO $pdo, string $prefix, string $period): string {
        $stmt = $pdo->prepare('SELECT id, last_number FROM number_sequences WHERE prefix = ? AND period = ?');
        $stmt->execute([$prefix, $period]);
        $row = $stmt->fetch();
        if ($row === false) {
            $pdo->prepare('INSERT INTO number_sequences (prefix, period, last_number) VALUES (?, ?, 1)')->execute([$prefix, $period]);
            $number = 1;
        } else {
            $number = (int) $row['last_number'] + 1;
            $pdo->prepare('UPDATE number_sequences SET last_number = ? WHERE id = ?')->execute([$number, (int) $row['id']]);
        }
        return sprintf('%s-%s-%03d', strtoupper($prefix), $period, $number);
    };

    $today = date('Y-m-d');

    // ---- Pembelian contoh 1: PO lunas, diterima penuh, stok masuk
    $period = date('Ym', strtotime($today));
    $po1 = $sequence($pdo, 'PO', $period);
    $pdo->prepare('INSERT INTO purchases (purchase_no, supplier_id, purchase_date, due_date, subtotal, discount, total_amount, paid_amount, payment_status, receipt_status, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$po1, $supplierIds['SUP-001'], $today, date('Y-m-d', strtotime('+14 day')), 0, 0, 0, 0, 'unpaid', 'pending', 'Seed data', $userId]);
    $purchase1 = (int) $pdo->lastInsertId();
    $po1Items = [
        ['BRS-05', 100, 62000],
        ['GLP-01', 400, 14500],
        ['MYK-02', 50, 310000],
    ];
    $subtotal1 = 0;
    $itemIds1 = [];
    foreach ($po1Items as [$sku, $qty, $price]) {
        $sub = $qty * $price;
        $subtotal1 += $sub;
        $pdo->prepare('INSERT INTO purchase_items (purchase_id, product_id, qty_ordered, qty_received, unit_price, subtotal) VALUES (?, ?, ?, 0, ?, ?)')
            ->execute([$purchase1, $productIds[$sku], $qty, $price, $sub]);
        $itemIds1[$sku] = ['id' => (int) $pdo->lastInsertId(), 'qty' => $qty, 'price' => $price];
    }
    $pdo->prepare('UPDATE purchases SET subtotal = ?, total_amount = ? WHERE id = ?')->execute([$subtotal1, $subtotal1, $purchase1]);

    // Penerimaan Barang penuh untuk PO1
    $receiptNo1 = $sequence($pdo, 'PB', $period);
    $pdo->prepare('INSERT INTO goods_receipts (receipt_no, purchase_id, receipt_date, received_by, notes) VALUES (?, ?, ?, ?, ?)')
        ->execute([$receiptNo1, $purchase1, $today, $userId, 'Penerimaan lengkap']);
    $receipt1 = (int) $pdo->lastInsertId();
    foreach ($itemIds1 as $sku => $it) {
        $pdo->prepare('INSERT INTO goods_receipt_items (receipt_id, purchase_item_id, product_id, qty_received) VALUES (?, ?, ?, ?)')
            ->execute([$receipt1, $it['id'], $productIds[$sku], $it['qty']]);
        $pdo->prepare('UPDATE purchase_items SET qty_received = ? WHERE id = ?')->execute([$it['qty'], $it['id']]);
        // Mutasi stok IN
        $before = (int) $pdo->query('SELECT current_stock FROM products WHERE id = ' . (int) $productIds[$sku])->fetchColumn();
        $after = $before + $it['qty'];
        $pdo->prepare('INSERT INTO stock_movements (product_id, movement_date, type, qty, stock_before, stock_after, reference_type, reference_id, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$productIds[$sku], $today . ' 09:00:00', 'in', $it['qty'], $before, $after, 'goods_receipt', $receipt1, 'Penerimaan Barang ' . $receiptNo1, $userId]);
        $pdo->prepare('UPDATE products SET current_stock = ?, buy_price_last = ? WHERE id = ?')->execute([$after, $it['price'], $productIds[$sku]]);
    }
    $pdo->prepare("UPDATE purchases SET receipt_status = 'received' WHERE id = ?")->execute([$purchase1]);
    // Pembayaran lunas PO1
    $payment1 = $sequence($pdo, 'PAY', $period);
    $pdo->prepare('INSERT INTO payments (payment_no, reference_type, reference_id, payment_date, amount, method, type, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$payment1, 'purchase', $purchase1, $today, $subtotal1, 'transfer', 'full', 'Pelunasan PO ' . $po1, $userId]);
    $pdo->prepare("UPDATE purchases SET paid_amount = ?, payment_status = 'paid' WHERE id = ?")->execute([$subtotal1, $purchase1]);
    $pdo->prepare('INSERT INTO cash_transactions (trx_date, type, category, reference_type, reference_id, amount, description, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$today, 'out', 'pembelian', 'payment', (int) $pdo->lastInsertId(), $subtotal1, 'Pembayaran PO ' . $po1, $userId]);

    // ---- Pembelian contoh 2: PO belum diterima (pending)
    $po2 = $sequence($pdo, 'PO', $period);
    $pdo->prepare('INSERT INTO purchases (purchase_no, supplier_id, purchase_date, due_date, subtotal, discount, total_amount, paid_amount, payment_status, receipt_status, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$po2, $supplierIds['SUP-002'], $today, date('Y-m-d', strtotime('+7 day')), 0, 0, 0, 0, 'unpaid', 'pending', 'Seed data', $userId]);
    $purchase2 = (int) $pdo->lastInsertId();
    $po2Items = [
        ['TPG-25', 40, 185000],
        ['KOP-01', 60, 12000],
    ];
    $subtotal2 = 0;
    foreach ($po2Items as [$sku, $qty, $price]) {
        $sub = $qty * $price;
        $subtotal2 += $sub;
        $pdo->prepare('INSERT INTO purchase_items (purchase_id, product_id, qty_ordered, qty_received, unit_price, subtotal) VALUES (?, ?, ?, 0, ?, ?)')
            ->execute([$purchase2, $productIds[$sku], $qty, $price, $sub]);
    }
    $pdo->prepare('UPDATE purchases SET subtotal = ?, total_amount = ? WHERE id = ?')->execute([$subtotal2, $subtotal2, $purchase2]);

    // ---- Penjualan contoh 1: grosir, dikirim penuh, cicilan
    $inv1 = $sequence($pdo, 'INV', $period);
    $sale1Items = [
        ['BRS-05', 20, 65000],
        ['GLP-01', 100, 16000],
    ];
    $saleSub1 = 0;
    foreach ($sale1Items as [, $qty, $price]) {
        $saleSub1 += $qty * $price;
    }
    $pdo->prepare('INSERT INTO sales (invoice_no, buyer_id, sale_date, due_date, subtotal, item_discount, discount, total_amount, paid_amount, payment_status, delivery_status, price_type, sales_person_id, commission_mode, commission_rate, commission_base, commission_source, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$inv1, $buyerIds['BYR-002'], $today, date('Y-m-d', strtotime('+14 day')), $saleSub1, 0, 0, $saleSub1, 0, 'unpaid', 'pending', 'grosir', $salesPersonIds['SP-001'], 'cash', 2.00, 'net', 'master', 'Seed data', $userId]);
    $sale1 = (int) $pdo->lastInsertId();
    $saleItemIds1 = [];
    foreach ($sale1Items as [$sku, $qty, $price]) {
        $pdo->prepare('INSERT INTO sale_items (sale_id, product_id, qty, qty_delivered, unit_price, subtotal) VALUES (?, ?, ?, 0, ?, ?)')
            ->execute([$sale1, $productIds[$sku], $qty, $price, $qty * $price]);
        $saleItemIds1[$sku] = ['id' => (int) $pdo->lastInsertId(), 'qty' => $qty];
    }
    // Surat jalan penuh
    $sj1 = $sequence($pdo, 'SJ', $period);
    $pdo->prepare('INSERT INTO delivery_orders (do_no, sale_id, delivery_date, driver_name, vehicle_no, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$sj1, $sale1, $today, 'Pak Joko', 'BE 1234 XY', 'Pengiriman seed', $userId]);
    $doId1 = (int) $pdo->lastInsertId();
    foreach ($saleItemIds1 as $sku => $it) {
        $pdo->prepare('INSERT INTO delivery_order_items (delivery_order_id, sale_item_id, product_id, qty_delivered) VALUES (?, ?, ?, ?)')
            ->execute([$doId1, $it['id'], $productIds[$sku], $it['qty']]);
        $pdo->prepare('UPDATE sale_items SET qty_delivered = ? WHERE id = ?')->execute([$it['qty'], $it['id']]);
        $before = (int) $pdo->query('SELECT current_stock FROM products WHERE id = ' . (int) $productIds[$sku])->fetchColumn();
        $after = max(0, $before - $it['qty']);
        $pdo->prepare('INSERT INTO stock_movements (product_id, movement_date, type, qty, stock_before, stock_after, reference_type, reference_id, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$productIds[$sku], $today . ' 13:00:00', 'out', $it['qty'], $before, $after, 'delivery_order', $doId1, 'SJ ' . $sj1, $userId]);
        $pdo->prepare('UPDATE products SET current_stock = ? WHERE id = ?')->execute([$after, $productIds[$sku]]);
    }
    $pdo->prepare("UPDATE sales SET delivery_status = 'delivered' WHERE id = ?")->execute([$sale1]);
    // Pembayaran DP 50%
    $dp = (int) round($saleSub1 * 0.5);
    $pay2 = $sequence($pdo, 'PAY', $period);
    $pdo->prepare('INSERT INTO payments (payment_no, reference_type, reference_id, payment_date, amount, method, type, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$pay2, 'sale', $sale1, $today, $dp, 'cash', 'dp', 'DP 50% ' . $inv1, $userId]);
    $pdo->prepare("UPDATE sales SET paid_amount = ?, payment_status = 'partial' WHERE id = ?")->execute([$dp, $sale1]);
    $pdo->prepare('INSERT INTO cash_transactions (trx_date, type, category, reference_type, reference_id, amount, description, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$today, 'in', 'penjualan', 'payment', (int) $pdo->lastInsertId(), $dp, 'DP penjualan ' . $inv1, $userId]);

    // ---- Penjualan contoh 2: retail, belum dikirim, belum dibayar
    $inv2 = $sequence($pdo, 'INV', $period);
    $sale2Sub = 5 * 15000;
    $pdo->prepare('INSERT INTO sales (invoice_no, buyer_id, sale_date, due_date, subtotal, item_discount, discount, total_amount, paid_amount, payment_status, delivery_status, price_type, sales_person_id, commission_mode, commission_rate, commission_base, commission_source, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$inv2, $buyerIds['BYR-001'], $today, null, $sale2Sub, 0, 0, $sale2Sub, 0, 'unpaid', 'pending', 'retail', $salesPersonIds['SP-002'], 'cash', 1.50, 'net', 'master', 'Seed data', $userId]);
    $sale2 = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO sale_items (sale_id, product_id, qty, qty_delivered, unit_price, subtotal) VALUES (?, ?, ?, 0, ?, ?)')
        ->execute([$sale2, $productIds['KOP-01'], 5, 15000, $sale2Sub]);

    // Pengaturan komisi default.
    $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES
            ('commission_enabled', '1'),
            ('commission_mode', 'cash'),
            ('commission_rate_default', '2.00'),
            ('commission_fixed_default', '0'),
            ('commission_base', 'net'),
            ('commission_round_to', '0'),
            ('commission_allow_invoice_override', '1'),
            ('commission_min_payout', '0')
        ON DUPLICATE KEY UPDATE setting_value = setting_value")->execute();

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    $notes[] = 'Data master & contoh transaksi berhasil dibuat.';
    return $notes;
}

if ($isCli || ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        $pdo = installer_connect_server($cfg);
        $dbName = preg_replace('/[^A-Za-z0-9_]/', '', (string) $cfg['name']);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$dbName}`");

        // Bersihkan sisa objek dari percobaan instalasi/migrasi sebelumnya agar
        // CREATE TABLE tidak gagal karena nama constraint FK duplikat (errno 121).
        installer_cleanup_orphans($pdo);

        installer_run_sql_file($pdo, __DIR__ . '/schema.sql');
        installer_apply_migrations($pdo);
        installer_run_sql_file($pdo, __DIR__ . '/seed.sql');

        // Pastikan minimal ada admin & akun demo.
        $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($userCount === 0) {
            $defaults = [
                ['Administrator', 'admin', 'admin@stokflow.local', 'admin', 'password'],
                ['Owner Toko', 'owner', 'owner@stokflow.local', 'owner', 'password'],
                ['Staf Gudang', 'gudang', 'gudang@stokflow.local', 'gudang', 'password'],
                ['Kasir Sales', 'sales', 'sales@stokflow.local', 'sales', 'password'],
            ];
            $stmt = $pdo->prepare('INSERT INTO users (name, username, email, password, role, is_active) VALUES (?, ?, ?, ?, ?, 1)');
            foreach ($defaults as [$name, $username, $email, $role, $plain]) {
                $stmt->execute([$name, $username, $email, password_hash($plain, PASSWORD_DEFAULT), $role]);
            }
        }

        $productCount = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
        if ($productCount === 0) {
            installer_seed($pdo);
        }

        @file_put_contents(ROOT_PATH . '/storage/installed.lock', date('c'));
        $done = true;
    } catch (\Throwable $e) {
        $errors[] = $e->getMessage();
        if (installer_is_fk_name_conflict($e)) {
            $errors[] = 'Petunjuk: nama constraint/tablespace tabel masih tersisa di database. '
                . 'Jalankan ulang installer (pembersihan otomatis), atau gunakan database baru yang kosong '
                . '(mis. DB_NAME=stokflow2 lalu sesuaikan .env). Lihat bagian Troubleshooting di README.';
        }
    }

    if ($isCli) {
        if ($done) {
            echo "Instalasi selesai.\n";
            echo "Login default: admin / password (role admin, owner, gudang, sales juga tersedia).\n";
            exit(0);
        }
        fwrite(STDERR, "Instalasi gagal:\n" . implode("\n", $errors) . "\n");
        exit(1);
    }
}

// Ambil daftar user untuk ditampilkan setelah sukses
$userList = [];
if (!$isCli && $done) {
    try {
        $userList = $pdo->query('SELECT name, username, role FROM users ORDER BY id')->fetchAll();
    } catch (\Throwable) {
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Instalasi — StokFlow</title>
  <style>
    body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#FAF8FF;color:#1A1B23;margin:0;padding:24px;line-height:1.5}
    .wrap{max-width:720px;margin:0 auto}
    .card{background:#fff;border:1px solid #C4C5D7;border-radius:16px;padding:28px;margin-bottom:16px}
    h1{font-size:24px;margin:0 0 6px} h2{font-size:18px;margin:0 0 10px}
    p,li{font-size:14px;color:#434655}
    code{background:#F3F2FE;padding:2px 6px;border-radius:6px;font-size:13px}
    table{width:100%;border-collapse:collapse;margin-top:12px;font-size:14px}
    th,td{text-align:left;padding:8px 10px;border-bottom:1px solid #E8E7F3}
    .ok{background:#86F2E4;color:#006F66;padding:10px 14px;border-radius:10px;font-weight:600}
    .err{background:#FFDAD6;color:#93000A;padding:10px 14px;border-radius:10px;font-weight:600;white-space:pre-wrap}
    button{background:#0037B0;color:#fff;border:0;border-radius:10px;padding:10px 18px;font-size:14px;font-weight:600;cursor:pointer}
    a.btn{display:inline-block;background:#006A61;color:#fff;border-radius:10px;padding:10px 18px;font-size:14px;font-weight:600;text-decoration:none;margin-top:12px}
    label{display:block;font-size:12px;font-weight:600;color:#434655;margin:10px 0 4px}
    input{width:100%;box-sizing:border-box;border:1px solid #C4C5D7;border-radius:10px;padding:8px 12px;font-size:14px}
  </style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <h1>Instalasi StokFlow</h1>
    <p>Installer akan membuat database <code><?= htmlspecialchars($cfg['name'], ENT_QUOTES) ?></code> di host <code><?= htmlspecialchars($cfg['host'] . ':' . $cfg['port'], ENT_QUOTES) ?></code>, menjalankan skema tabel, membuat 4 akun default, dan mengisi data contoh.</p>
    <p><strong>Pastikan kredensial database di <code>config/config.php</code> atau <code>.env</code> sudah benar.</strong></p>
  </div>

  <?php foreach ($errors as $err): ?>
    <div class="card"><div class="err"><?= htmlspecialchars($err, ENT_QUOTES) ?></div></div>
  <?php endforeach; ?>

  <?php if ($done): ?>
    <div class="card">
      <div class="ok">Instalasi berhasil! Database dan data awal sudah siap.</div>
      <h2 style="margin-top:18px">Akun default (password: <code>password</code>)</h2>
      <table>
        <thead><tr><th>Nama</th><th>Username</th><th>Role</th></tr></thead>
        <tbody>
          <?php foreach ($userList as $u): ?>
            <tr><td><?= htmlspecialchars($u['name'], ENT_QUOTES) ?></td><td><code><?= htmlspecialchars($u['username'], ENT_QUOTES) ?></code></td><td><?= htmlspecialchars($u['role'], ENT_QUOTES) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <p style="margin-top:14px"><strong>Penting:</strong> segera ganti password default setelah login pertama.</p>
      <a class="btn" href="../index.php?r=login">Buka Halaman Login →</a>
    </div>
  <?php else: ?>
    <div class="card">
      <form method="post">
        <p>Klik tombol di bawah untuk memulai instalasi (aman dijalankan ulang: tidak menghapus data yang ada).</p>
        <button type="submit">Jalankan Instalasi</button>
      </form>
    </div>
  <?php endif; ?>
</div>
</body>
</html>
