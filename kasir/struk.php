<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/koneksi.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? '../admin/laporan.php' : 'riwayat.php'));
    exit;
}

$stmt = $conn->prepare("
    SELECT t.*, u.nama AS kasir
    FROM transaksi t
    JOIN users u ON u.id = t.user_id
    WHERE t.id = ?
    LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$trx = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$trx) {
    set_flash('danger', 'Transaksi tidak ditemukan.');
    header('Location: ' . ($_SESSION['role'] === 'admin' ? '../admin/laporan.php' : 'riwayat.php'));
    exit;
}

// Kasir hanya bisa melihat struk transaksinya sendiri
if ($_SESSION['role'] === 'kasir' && (int)$trx['user_id'] !== (int)$_SESSION['user_id']) {
    http_response_code(403);
    die('Anda tidak memiliki akses ke struk ini.');
}

$stmtDet = $conn->prepare("SELECT * FROM detail_transaksi WHERE transaksi_id = ? ORDER BY id ASC");
$stmtDet->bind_param('i', $id);
$stmtDet->execute();
$items = $stmtDet->get_result()->fetch_all(MYSQLI_ASSOC);
$stmtDet->close();

$pageTitle  = 'Struk Transaksi';
$activePage = $_SESSION['role'] === 'admin' ? 'laporan' : 'riwayat';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="receipt-box">
  <div class="text-center mb-3">
    <h5 class="fw-bold mb-0">KANTIN UNIDA FOOD COURT</h5>
    <div class="small">Struk Bukti Pembayaran</div>
    <hr class="my-2">
  </div>

  <div class="small mb-2">
    <div class="d-flex justify-content-between"><span>Kode</span><span><?= e($trx['kode_transaksi']) ?></span></div>
    <div class="d-flex justify-content-between"><span>Waktu</span><span><?= e(date('d/m/Y H:i', strtotime($trx['tanggal']))) ?></span></div>
    <div class="d-flex justify-content-between"><span>Kasir</span><span><?= e($trx['kasir']) ?></span></div>
    <div class="d-flex justify-content-between"><span>Pembeli</span><span><?= e($trx['nama_pembeli']) ?></span></div>
    <div class="d-flex justify-content-between"><span>Metode</span><span><?= e($trx['metode_bayar']) ?></span></div>
  </div>

  <hr class="my-2">

  <div class="small mb-2">
    <?php foreach ($items as $item): ?>
      <div class="mb-1">
        <div class="fw-semibold"><?= e($item['nama_menu_snapshot']) ?></div>
        <div class="d-flex justify-content-between">
          <span><?= (int)$item['qty'] ?> x <?= e(rupiah($item['harga_satuan'])) ?></span>
          <span><?= e(rupiah($item['subtotal'])) ?></span>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <hr class="my-2">

  <div class="small">
    <div class="d-flex justify-content-between fw-bold fs-6">
      <span>TOTAL</span>
      <span><?= e(rupiah($trx['total_harga'])) ?></span>
    </div>
    <div class="d-flex justify-content-between">
      <span>BAYAR</span>
      <span><?= e(rupiah($trx['jumlah_bayar'])) ?></span>
    </div>
    <div class="d-flex justify-content-between">
      <span>KEMBALIAN</span>
      <span><?= e(rupiah($trx['kembalian'])) ?></span>
    </div>
  </div>

  <hr class="my-2">
  <div class="text-center small mt-3">
    Terima kasih atas kunjungan Anda!<br>
    Selamat menikmati hidangan.
  </div>
</div>

<div class="text-center mt-3 no-print d-flex justify-content-center gap-2 flex-wrap">
  <button type="button" class="btn btn-dark" onclick="window.print()">
    <i class="bi bi-printer me-1"></i> Cetak Struk
  </button>
  <?php if ($_SESSION['role'] === 'kasir'): ?>
    <a href="transaksi.php" class="btn btn-senja">
      <i class="bi bi-cart-plus me-1"></i> Transaksi Baru
    </a>
    <a href="riwayat.php" class="btn btn-outline-secondary">Riwayat</a>
  <?php else: ?>
    <a href="../admin/laporan.php" class="btn btn-outline-secondary">Kembali ke Laporan</a>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
