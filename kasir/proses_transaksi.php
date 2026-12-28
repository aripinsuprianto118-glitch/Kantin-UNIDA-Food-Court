<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('kasir');
require_once __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: transaksi.php');
    exit;
}

verify_csrf();

$rawItems = json_decode($_POST['items_json'] ?? '[]', true);
if (!is_array($rawItems) || empty($rawItems)) {
    set_flash('danger', 'Keranjang transaksi masih kosong.');
    header('Location: transaksi.php');
    exit;
}

// Gabungkan item duplikat dan validasi qty
$itemsMap = [];
foreach ($rawItems as $row) {
    $id  = filter_var($row['id'] ?? null, FILTER_VALIDATE_INT);
    $qty = filter_var($row['qty'] ?? null, FILTER_VALIDATE_INT);
    if ($id && $qty && $qty > 0) {
        $itemsMap[$id] = ($itemsMap[$id] ?? 0) + $qty;
    }
}

if (empty($itemsMap)) {
    set_flash('danger', 'Format item transaksi tidak valid.');
    header('Location: transaksi.php');
    exit;
}

$namaPembeli = trim($_POST['nama_pembeli'] ?? '');
if ($namaPembeli === '') {
    $namaPembeli = 'Umum';
}
$metodeBayar = ($_POST['metode_bayar'] ?? 'Tunai') === 'QRIS' ? 'QRIS' : 'Tunai';
$jumlahBayar = max(0, (int)($_POST['jumlah_bayar'] ?? 0));
$userId      = (int)$_SESSION['user_id'];

try {
    $conn->begin_transaction();

    $totalHarga = 0;
    $verifiedItems = [];

    $stmtMenu = $conn->prepare("SELECT id, nama_menu, harga, stok, status FROM menu WHERE id = ? FOR UPDATE");
    foreach ($itemsMap as $menuId => $qty) {
        $stmtMenu->bind_param('i', $menuId);
        $stmtMenu->execute();
        $menu = $stmtMenu->get_result()->fetch_assoc();

        if (!$menu) {
            throw new RuntimeException('Salah satu menu yang dipilih tidak ditemukan.');
        }
        if ($menu['status'] !== 'tersedia' || (int)$menu['stok'] < $qty) {
            throw new RuntimeException("Stok \"{$menu['nama_menu']}\" tidak mencukupi (tersisa {$menu['stok']}).");
        }

        $harga    = (int)$menu['harga'];
        $subtotal = $harga * $qty;
        $totalHarga += $subtotal;

        $verifiedItems[] = [
            'menu_id'      => (int)$menu['id'],
            'nama'         => $menu['nama_menu'],
            'harga'        => $harga,
            'qty'          => $qty,
            'subtotal'     => $subtotal,
            'stok_sebelum' => (int)$menu['stok'],
            'stok_sesudah' => (int)$menu['stok'] - $qty,
        ];
    }
    $stmtMenu->close();

    if ($metodeBayar === 'QRIS') {
        $jumlahBayar = $totalHarga;
        $kembalian   = 0;
    } else {
        if ($jumlahBayar < $totalHarga) {
            throw new RuntimeException('Jumlah uang bayar kurang dari total harga transaksi.');
        }
        $kembalian = $jumlahBayar - $totalHarga;
    }

    $kodeTransaksi = 'KNT-' . date('Ymd-His') . '-' . random_int(100, 999);

    $stmtTrx = $conn->prepare("
        INSERT INTO transaksi (kode_transaksi, user_id, nama_pembeli, total_harga, jumlah_bayar, kembalian, metode_bayar)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmtTrx->bind_param('sisiiis', $kodeTransaksi, $userId, $namaPembeli, $totalHarga, $jumlahBayar, $kembalian, $metodeBayar);
    $stmtTrx->execute();
    $transaksiId = (int)$conn->insert_id;
    $stmtTrx->close();

    $stmtDetail = $conn->prepare("
        INSERT INTO detail_transaksi (transaksi_id, menu_id, nama_menu_snapshot, harga_satuan, qty, subtotal)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmtUpdStok = $conn->prepare("UPDATE menu SET stok = ?, status = ? WHERE id = ?");
    $stmtLogStok = $conn->prepare("
        INSERT INTO riwayat_stok (menu_id, user_id, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan)
        VALUES (?, ?, 'penjualan', ?, ?, ?, ?)
    ");

    foreach ($verifiedItems as $item) {
        $stmtDetail->bind_param(
            'iisiii',
            $transaksiId,
            $item['menu_id'],
            $item['nama'],
            $item['harga'],
            $item['qty'],
            $item['subtotal']
        );
        $stmtDetail->execute();

        $statusBaru = $item['stok_sesudah'] > 0 ? 'tersedia' : 'habis';
        $stmtUpdStok->bind_param('isi', $item['stok_sesudah'], $statusBaru, $item['menu_id']);
        $stmtUpdStok->execute();

        $ket = 'Transaksi ' . $kodeTransaksi;
        $stmtLogStok->bind_param(
            'iiiiis',
            $item['menu_id'],
            $userId,
            $item['qty'],
            $item['stok_sebelum'],
            $item['stok_sesudah'],
            $ket
        );
        $stmtLogStok->execute();
    }

    $stmtDetail->close();
    $stmtUpdStok->close();
    $stmtLogStok->close();

    $conn->commit();
    set_flash('success', "Transaksi {$kodeTransaksi} berhasil disimpan dan stok otomatis diperbarui.");
    header('Location: struk.php?id=' . $transaksiId);
    exit;
} catch (Throwable $ex) {
    $conn->rollback();
    set_flash('danger', $ex->getMessage());
    header('Location: transaksi.php');
    exit;
}
