<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/koneksi.php';

$pageTitle  = 'Laporan Penjualan';
$activePage = 'laporan';

$mode    = ($_GET['mode'] ?? 'harian') === 'bulanan' ? 'bulanan' : 'harian';
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$bulan   = $_GET['bulan'] ?? date('Y-m');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    $tanggal = date('Y-m-d');
}
if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) {
    $bulan = date('Y-m');
}

if ($mode === 'harian') {
    $whereSQL  = "DATE(t.tanggal) = ?";
    $paramVal  = $tanggal;
    $labelPeriode = 'Harian — ' . date('d M Y', strtotime($tanggal));
} else {
    $whereSQL  = "DATE_FORMAT(t.tanggal, '%Y-%m') = ?";
    $paramVal  = $bulan;
    $labelPeriode = 'Bulanan — ' . date('F Y', strtotime($bulan . '-01'));
}

// Ringkasan
$stmtSum = $conn->prepare("
    SELECT COUNT(*) AS total_trx,
           COALESCE(SUM(t.total_harga), 0) AS total_pendapatan
    FROM transaksi t
    WHERE {$whereSQL}
");
$stmtSum->bind_param('s', $paramVal);
$stmtSum->execute();
$summary = $stmtSum->get_result()->fetch_assoc();
$stmtSum->close();

$stmtQty = $conn->prepare("
    SELECT COALESCE(SUM(d.qty), 0) AS total_item
    FROM detail_transaksi d
    JOIN transaksi t ON t.id = d.transaksi_id
    WHERE {$whereSQL}
");
$stmtQty->bind_param('s', $paramVal);
$stmtQty->execute();
$totalItem = (int)$stmtQty->get_result()->fetch_assoc()['total_item'];
$stmtQty->close();

$rataRata = (int)$summary['total_trx'] > 0
    ? (int)round($summary['total_pendapatan'] / $summary['total_trx'])
    : 0;

// Menu Terlaris pada periode terpilih
$stmtTop = $conn->prepare("
    SELECT d.menu_id, d.nama_menu_snapshot,
           SUM(d.qty) AS total_qty,
           SUM(d.subtotal) AS total_omzet
    FROM detail_transaksi d
    JOIN transaksi t ON t.id = d.transaksi_id
    WHERE {$whereSQL}
    GROUP BY d.menu_id, d.nama_menu_snapshot
    ORDER BY total_qty DESC
");
$stmtTop->bind_param('s', $paramVal);
$stmtTop->execute();
$menuTerlaris = $stmtTop->get_result()->fetch_all(MYSQLI_ASSOC);
$stmtTop->close();

// Daftar Transaksi
$stmtTrx = $conn->prepare("
    SELECT t.*, u.nama AS kasir
    FROM transaksi t
    JOIN users u ON u.id = t.user_id
    WHERE {$whereSQL}
    ORDER BY t.tanggal DESC
");
$stmtTrx->bind_param('s', $paramVal);
$stmtTrx->execute();
$daftarTrx = $stmtTrx->get_result()->fetch_all(MYSQLI_ASSOC);
$stmtTrx->close();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="print-only text-center mb-3">
  <h4 class="fw-bold mb-0">LAPORAN PENJUALAN KANTIN UNIDA FOOD COURT</h4>
  <div>Periode: <?= e($labelPeriode) ?></div>
  <hr>
</div>

<div class="card mb-3 no-print">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Jenis Laporan</label>
        <select name="mode" id="modeLaporan" class="form-select form-select-sm" onchange="togglePeriode()">
          <option value="harian" <?= $mode === 'harian' ? 'selected' : '' ?>>Harian</option>
          <option value="bulanan" <?= $mode === 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
        </select>
      </div>
      <div class="col-md-3" id="wrapHarian" style="<?= $mode === 'harian' ? '' : 'display:none;' ?>">
        <label class="form-label small fw-semibold">Pilih Tanggal</label>
        <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= e($tanggal) ?>">
      </div>
      <div class="col-md-3" id="wrapBulanan" style="<?= $mode === 'bulanan' ? '' : 'display:none;' ?>">
        <label class="form-label small fw-semibold">Pilih Bulan</label>
        <input type="month" name="bulan" class="form-control form-control-sm" value="<?= e($bulan) ?>">
      </div>
      <div class="col-md-auto">
        <button type="submit" class="btn btn-senja btn-sm">
          <i class="bi bi-funnel me-1"></i> Tampilkan
        </button>
        <button type="button" class="btn btn-outline-dark btn-sm" onclick="window.print()">
          <i class="bi bi-printer me-1"></i> Cetak Laporan
        </button>
      </div>
    </form>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card p-3">
      <div class="text-muted small">Total Pendapatan</div>
      <div class="fs-5 fw-bold text-success mt-1"><?= e(rupiah($summary['total_pendapatan'])) ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card p-3">
      <div class="text-muted small">Jumlah Transaksi</div>
      <div class="fs-5 fw-bold mt-1"><?= (int)$summary['total_trx'] ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card p-3">
      <div class="text-muted small">Item Terjual</div>
      <div class="fs-5 fw-bold mt-1"><?= $totalItem ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card p-3">
      <div class="text-muted small">Rata-rata / Transaksi</div>
      <div class="fs-5 fw-bold mt-1"><?= e(rupiah($rataRata)) ?></div>
    </div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header bg-white fw-bold py-3">
    Rekap Penjualan per Menu — <?= e($labelPeriode) ?>
  </div>
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>#</th>
          <th>Nama Menu</th>
          <th class="text-end">Qty Terjual</th>
          <th class="text-end">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($menuTerlaris)): ?>
          <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada penjualan pada periode ini.</td></tr>
        <?php else: foreach ($menuTerlaris as $i => $m): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td class="fw-semibold"><?= e($m['nama_menu_snapshot']) ?></td>
            <td class="text-end"><?= (int)$m['total_qty'] ?></td>
            <td class="text-end"><?= e(rupiah($m['total_omzet'])) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header bg-white fw-bold py-3">
    Rincian Transaksi — <?= e($labelPeriode) ?>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Kode Transaksi</th>
          <th>Waktu</th>
          <th>Kasir</th>
          <th>Pembeli</th>
          <th>Metode</th>
          <th class="text-end">Total</th>
          <th class="text-center no-print">Struk</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($daftarTrx)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Belum ada transaksi pada periode ini.</td></tr>
        <?php else: foreach ($daftarTrx as $t): ?>
          <tr>
            <td class="small fw-semibold"><?= e($t['kode_transaksi']) ?></td>
            <td class="small"><?= e(date('d/m/Y H:i', strtotime($t['tanggal']))) ?></td>
            <td><?= e($t['kasir']) ?></td>
            <td><?= e($t['nama_pembeli']) ?></td>
            <td><?= e($t['metode_bayar']) ?></td>
            <td class="text-end fw-semibold"><?= e(rupiah($t['total_harga'])) ?></td>
            <td class="text-center no-print">
              <a href="../kasir/struk.php?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-printer"></i>
              </a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
      <?php if (!empty($daftarTrx)): ?>
        <tfoot class="table-light fw-bold">
          <tr>
            <td colspan="5" class="text-end">Grand Total</td>
            <td class="text-end text-success"><?= e(rupiah($summary['total_pendapatan'])) ?></td>
            <td class="no-print"></td>
          </tr>
        </tfoot>
      <?php endif; ?>
    </table>
  </div>
</div>

<script>
function togglePeriode() {
  const mode = document.getElementById('modeLaporan').value;
  document.getElementById('wrapHarian').style.display  = mode === 'harian' ? '' : 'none';
  document.getElementById('wrapBulanan').style.display = mode === 'bulanan' ? '' : 'none';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
