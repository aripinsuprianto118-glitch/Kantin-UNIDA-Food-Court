<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('kasir');
require_once __DIR__ . '/../config/koneksi.php';

$pageTitle  = 'Dashboard Kasir';
$activePage = 'dashboard';
$uid        = (int)$_SESSION['user_id'];

$stmtStats = $conn->prepare("
    SELECT COUNT(*) AS jml_trx, COALESCE(SUM(total_harga), 0) AS total_jual
    FROM transaksi
    WHERE user_id = ? AND DATE(tanggal) = CURDATE()
");
$stmtStats->bind_param('i', $uid);
$stmtStats->execute();
$stats = $stmtStats->get_result()->fetch_assoc();
$stmtStats->close();

$menuTersedia = (int)$conn->query("SELECT COUNT(*) AS total FROM menu WHERE status = 'tersedia' AND stok > 0")->fetch_assoc()['total'];
$menuMenipis  = (int)$conn->query("SELECT COUNT(*) AS total FROM menu WHERE stok <= 5")->fetch_assoc()['total'];

$stmtRecent = $conn->prepare("
    SELECT id, kode_transaksi, nama_pembeli, total_harga, metode_bayar, tanggal
    FROM transaksi
    WHERE user_id = ?
    ORDER BY tanggal DESC
    LIMIT 5
");
$stmtRecent->bind_param('i', $uid);
$stmtRecent->execute();
$trxTerbaru = $stmtRecent->get_result()->fetch_all(MYSQLI_ASSOC);
$stmtRecent->close();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card bg-white p-4 mb-4 d-flex flex-md-row align-items-md-center justify-content-between gap-3">
  <div>
    <h5 class="fw-bold mb-1">Halo, <?= e($_SESSION['nama']) ?>!</h5>
    <p class="text-muted mb-0 small">Siap mencatat pesanan pelanggan? Klik tombol di samping untuk membuka halaman kasir.</p>
  </div>
  <a href="transaksi.php" class="btn btn-senja px-4 py-2 fw-semibold">
    <i class="bi bi-cart-plus me-1"></i> Transaksi Baru
  </a>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card p-3">
      <div class="text-muted small">Transaksi Saya Hari Ini</div>
      <div class="fs-4 fw-bold mt-1"><?= (int)$stats['jml_trx'] ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card p-3">
      <div class="text-muted small">Penjualan Saya Hari Ini</div>
      <div class="fs-5 fw-bold text-success mt-1"><?= e(rupiah($stats['total_jual'])) ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card p-3">
      <div class="text-muted small">Menu Siap Jual</div>
      <div class="fs-4 fw-bold text-primary mt-1"><?= $menuTersedia ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card p-3">
      <div class="text-muted small">Stok Menipis (&le; 5)</div>
      <div class="fs-4 fw-bold <?= $menuMenipis > 0 ? 'text-danger' : 'text-success' ?> mt-1"><?= $menuMenipis ?></div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
    <span><i class="bi bi-clock-history me-1"></i> 5 Transaksi Terakhir Anda</span>
    <a href="riwayat.php" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Kode</th>
          <th>Waktu</th>
          <th>Pembeli</th>
          <th>Metode</th>
          <th class="text-end">Total</th>
          <th class="text-center">Struk</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($trxTerbaru)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada transaksi hari ini.</td></tr>
        <?php else: foreach ($trxTerbaru as $t): ?>
          <tr>
            <td class="small fw-semibold"><?= e($t['kode_transaksi']) ?></td>
            <td class="small"><?= e(date('d/m/Y H:i', strtotime($t['tanggal']))) ?></td>
            <td><?= e($t['nama_pembeli']) ?></td>
            <td><?= e($t['metode_bayar']) ?></td>
            <td class="text-end fw-semibold"><?= e(rupiah($t['total_harga'])) ?></td>
            <td class="text-center">
              <a href="struk.php?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-printer"></i>
              </a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
