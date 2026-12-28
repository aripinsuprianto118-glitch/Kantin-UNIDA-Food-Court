<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('kasir');
require_once __DIR__ . '/../config/koneksi.php';

$pageTitle  = 'Riwayat Transaksi';
$activePage = 'riwayat';
$uid        = (int)$_SESSION['user_id'];

$dari   = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$cari   = trim($_GET['q'] ?? '');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) {
    $dari = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
    $sampai = date('Y-m-d');
}

$sql = "
    SELECT id, kode_transaksi, nama_pembeli, total_harga, jumlah_bayar, kembalian, metode_bayar, tanggal
    FROM transaksi
    WHERE user_id = ? AND DATE(tanggal) BETWEEN ? AND ?
";
$types  = 'iss';
$params = [$uid, $dari, $sampai];

if ($cari !== '') {
    $sql .= " AND (kode_transaksi LIKE ? OR nama_pembeli LIKE ?)";
    $like = '%' . $cari . '%';
    $types .= 'ss';
    $params[] = $like;
    $params[] = $like;
}
$sql .= " ORDER BY tanggal DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$totalNominal = 0;
foreach ($list as $row) {
    $totalNominal += (int)$row['total_harga'];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card mb-3">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-6 col-md-3">
        <label class="form-label small fw-semibold">Dari Tanggal</label>
        <input type="date" name="dari" class="form-control form-control-sm" value="<?= e($dari) ?>">
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label small fw-semibold">Sampai Tanggal</label>
        <input type="date" name="sampai" class="form-control form-control-sm" value="<?= e($sampai) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Cari Kode / Pembeli</label>
        <input type="text" name="q" class="form-control form-control-sm" value="<?= e($cari) ?>" placeholder="KNT-... / Nama">
      </div>
      <div class="col-md-auto">
        <button type="submit" class="btn btn-senja btn-sm">
          <i class="bi bi-search me-1"></i> Filter
        </button>
      </div>
    </form>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-6 col-md-3">
    <div class="card p-3">
      <div class="text-muted small">Jumlah Transaksi</div>
      <div class="fs-5 fw-bold"><?= count($list) ?></div>
    </div>
  </div>
  <div class="col-6 col-md-4">
    <div class="card p-3">
      <div class="text-muted small">Total Nominal (Periode Filter)</div>
      <div class="fs-5 fw-bold text-success"><?= e(rupiah($totalNominal)) ?></div>
    </div>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Kode</th>
          <th>Waktu</th>
          <th>Pembeli</th>
          <th>Metode</th>
          <th class="text-end">Total</th>
          <th class="text-end">Bayar</th>
          <th class="text-end">Kembali</th>
          <th class="text-center">Struk</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($list)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada transaksi ditemukan.</td></tr>
        <?php else: foreach ($list as $t): ?>
          <tr>
            <td class="small fw-semibold"><?= e($t['kode_transaksi']) ?></td>
            <td class="small"><?= e(date('d/m/Y H:i', strtotime($t['tanggal']))) ?></td>
            <td><?= e($t['nama_pembeli']) ?></td>
            <td><span class="badge bg-light text-dark border"><?= e($t['metode_bayar']) ?></span></td>
            <td class="text-end fw-semibold"><?= e(rupiah($t['total_harga'])) ?></td>
            <td class="text-end small"><?= e(rupiah($t['jumlah_bayar'])) ?></td>
            <td class="text-end small"><?= e(rupiah($t['kembalian'])) ?></td>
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
