<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/koneksi.php';

$pageTitle  = 'Dashboard Admin';
$activePage = 'dashboard';

$hariIni = $conn->query("
    SELECT COUNT(*) AS jml_trx, COALESCE(SUM(total_harga), 0) AS omzet
    FROM transaksi
    WHERE DATE(tanggal) = CURDATE()
")->fetch_assoc();

$bulanIni = $conn->query("
    SELECT COALESCE(SUM(total_harga), 0) AS omzet
    FROM transaksi
    WHERE DATE_FORMAT(tanggal, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
")->fetch_assoc();

$totalMenu = (int)$conn->query("SELECT COUNT(*) AS total FROM menu")->fetch_assoc()['total'];
$stokMenipisCount = (int)$conn->query("SELECT COUNT(*) AS total FROM menu WHERE stok <= 5")->fetch_assoc()['total'];

$menuTerlaris = $conn->query("
    SELECT d.menu_id, d.nama_menu_snapshot,
           SUM(d.qty) AS total_terjual,
           SUM(d.subtotal) AS total_omzet
    FROM detail_transaksi d
    GROUP BY d.menu_id, d.nama_menu_snapshot
    ORDER BY total_terjual DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$stokMenipis = $conn->query("
    SELECT m.id, m.nama_menu, m.stok, m.satuan, k.nama_kategori
    FROM menu m
    JOIN kategori k ON k.id = m.kategori_id
    WHERE m.stok <= 5
    ORDER BY m.stok ASC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$trxTerbaru = $conn->query("
    SELECT t.id, t.kode_transaksi, t.nama_pembeli, t.total_harga, t.metode_bayar, t.tanggal, u.nama AS kasir
    FROM transaksi t
    JOIN users u ON u.id = t.user_id
    ORDER BY t.tanggal DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="card stat-card p-3 h-100">
      <div class="d-flex align-items-center justify-content-between">
        <div>
          <div class="text-muted small">Omzet Hari Ini</div>
          <div class="fs-5 fw-bold mt-1"><?= e(rupiah($hariIni['omzet'])) ?></div>
          <small class="text-muted">Bulan ini: <?= e(rupiah($bulanIni['omzet'])) ?></small>
        </div>
        <div class="stat-icon bg-success bg-opacity-10 text-success">
          <i class="bi bi-cash-stack"></i>
        </div>
      </div>
    </div>
  </div>

  <div class="col-6 col-xl-3">
    <div class="card stat-card p-3 h-100">
      <div class="d-flex align-items-center justify-content-between">
        <div>
          <div class="text-muted small">Transaksi Hari Ini</div>
          <div class="fs-4 fw-bold mt-1"><?= (int)$hariIni['jml_trx'] ?></div>
          <small class="text-muted">Penjualan tercatat</small>
        </div>
        <div class="stat-icon bg-primary bg-opacity-10 text-primary">
          <i class="bi bi-receipt"></i>
        </div>
      </div>
    </div>
  </div>

  <div class="col-6 col-xl-3">
    <div class="card stat-card p-3 h-100">
      <div class="d-flex align-items-center justify-content-between">
        <div>
          <div class="text-muted small">Total Data Menu</div>
          <div class="fs-4 fw-bold mt-1"><?= $totalMenu ?></div>
          <small class="text-muted">Makanan &amp; minuman</small>
        </div>
        <div class="stat-icon bg-warning bg-opacity-10 text-warning">
          <i class="bi bi-egg-fried"></i>
        </div>
      </div>
    </div>
  </div>

  <div class="col-6 col-xl-3">
    <div class="card stat-card p-3 h-100">
      <div class="d-flex align-items-center justify-content-between">
        <div>
          <div class="text-muted small">Stok Menipis (&le; 5)</div>
          <div class="fs-4 fw-bold mt-1 <?= $stokMenipisCount > 0 ? 'text-danger' : 'text-success' ?>">
            <?= $stokMenipisCount ?>
          </div>
          <a href="stok.php" class="small text-decoration-none">Kelola stok &rarr;</a>
        </div>
        <div class="stat-icon bg-danger bg-opacity-10 text-danger">
          <i class="bi bi-exclamation-triangle"></i>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header bg-white fw-bold py-3">
        <i class="bi bi-trophy text-warning me-1"></i> Menu Paling Banyak Terjual
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Menu</th>
              <th class="text-end">Qty Terjual</th>
              <th class="text-end">Total Omzet</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($menuTerlaris)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data penjualan.</td></tr>
            <?php else: foreach ($menuTerlaris as $idx => $m): ?>
              <tr>
                <td><?= $idx + 1 ?></td>
                <td class="fw-semibold"><?= e($m['nama_menu_snapshot']) ?></td>
                <td class="text-end"><span class="badge bg-senja"><?= (int)$m['total_terjual'] ?></span></td>
                <td class="text-end"><?= e(rupiah($m['total_omzet'])) ?></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
        <span><i class="bi bi-box-seam text-danger me-1"></i> Peringatan Stok</span>
        <a href="stok.php" class="btn btn-sm btn-outline-secondary">Semua</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Menu</th>
              <th class="text-end">Sisa</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($stokMenipis)): ?>
              <tr><td colspan="2" class="text-center text-success py-4">Semua stok aman (&gt; 5).</td></tr>
            <?php else: foreach ($stokMenipis as $s): ?>
              <tr>
                <td>
                  <div class="fw-semibold"><?= e($s['nama_menu']) ?></div>
                  <small class="text-muted"><?= e($s['nama_kategori']) ?></small>
                </td>
                <td class="text-end">
                  <span class="badge <?= (int)$s['stok'] === 0 ? 'bg-danger' : 'bg-warning text-dark' ?>">
                    <?= (int)$s['stok'] . ' ' . e($s['satuan']) ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
    <span><i class="bi bi-clock-history me-1"></i> Transaksi Terbaru</span>
    <a href="laporan.php" class="btn btn-sm btn-outline-secondary">Lihat Laporan</a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Kode</th>
          <th>Waktu</th>
          <th>Kasir</th>
          <th>Pembeli</th>
          <th>Metode</th>
          <th class="text-end">Total</th>
          <th class="text-center">Struk</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($trxTerbaru)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Belum ada transaksi tercatat.</td></tr>
        <?php else: foreach ($trxTerbaru as $t): ?>
          <tr>
            <td class="fw-semibold small"><?= e($t['kode_transaksi']) ?></td>
            <td class="small"><?= e(date('d/m/Y H:i', strtotime($t['tanggal']))) ?></td>
            <td><?= e($t['kasir']) ?></td>
            <td><?= e($t['nama_pembeli']) ?></td>
            <td><span class="badge bg-light text-dark border"><?= e($t['metode_bayar']) ?></span></td>
            <td class="text-end fw-semibold"><?= e(rupiah($t['total_harga'])) ?></td>
            <td class="text-center">
              <a href="../kasir/struk.php?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-primary">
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
