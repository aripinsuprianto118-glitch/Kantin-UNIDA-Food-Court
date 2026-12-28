<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $menu_id    = (int)($_POST['menu_id'] ?? 0);
    $jenis      = $_POST['jenis'] ?? 'masuk';
    $jumlah     = (int)($_POST['jumlah'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');
    $user_id    = (int)$_SESSION['user_id'];

    if (!in_array($jenis, ['masuk', 'keluar', 'penyesuaian'], true) || $menu_id <= 0 || $jumlah < 0) {
        set_flash('danger', 'Input pembaruan stok tidak valid.');
        header('Location: stok.php');
        exit;
    }

    if ($jenis !== 'penyesuaian' && $jumlah <= 0) {
        set_flash('danger', 'Jumlah stok masuk/keluar harus lebih dari 0.');
        header('Location: stok.php');
        exit;
    }

    try {
        $conn->begin_transaction();

        $stmt = $conn->prepare("SELECT nama_menu, stok FROM menu WHERE id = ? FOR UPDATE");
        $stmt->bind_param('i', $menu_id);
        $stmt->execute();
        $menu = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$menu) {
            throw new RuntimeException('Data menu tidak ditemukan.');
        }

        $stok_sebelum = (int)$menu['stok'];
        if ($jenis === 'masuk') {
            $stok_sesudah = $stok_sebelum + $jumlah;
        } elseif ($jenis === 'keluar') {
            if ($jumlah > $stok_sebelum) {
                throw new RuntimeException("Jumlah keluar melebihi stok saat ini ({$stok_sebelum}).");
            }
            $stok_sesudah = $stok_sebelum - $jumlah;
        } else {
            $stok_sesudah = $jumlah;
        }

        $statusBaru = $stok_sesudah > 0 ? 'tersedia' : 'habis';
        $upd = $conn->prepare("UPDATE menu SET stok = ?, status = ? WHERE id = ?");
        $upd->bind_param('isi', $stok_sesudah, $statusBaru, $menu_id);
        $upd->execute();
        $upd->close();

        $log = $conn->prepare("
            INSERT INTO riwayat_stok (menu_id, user_id, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $ketFinal = $keterangan !== '' ? $keterangan : ucfirst($jenis) . ' manual oleh admin';
        $log->bind_param('iisiiis', $menu_id, $user_id, $jenis, $jumlah, $stok_sebelum, $stok_sesudah, $ketFinal);
        $log->execute();
        $log->close();

        $conn->commit();
        set_flash('success', "Stok \"{$menu['nama_menu']}\" diperbarui dari {$stok_sebelum} menjadi {$stok_sesudah}.");
    } catch (Throwable $ex) {
        $conn->rollback();
        set_flash('danger', $ex->getMessage());
    }

    header('Location: stok.php');
    exit;
}

$pageTitle  = 'Kelola Stok Barang';
$activePage = 'stok';

$menuStok = $conn->query("
    SELECT m.id, m.nama_menu, m.stok, m.satuan, m.status, k.nama_kategori
    FROM menu m
    JOIN kategori k ON k.id = m.kategori_id
    ORDER BY m.stok ASC, m.nama_menu ASC
")->fetch_all(MYSQLI_ASSOC);

$riwayatList = $conn->query("
    SELECT r.*, m.nama_menu, u.nama AS petugas
    FROM riwayat_stok r
    JOIN menu m ON m.id = r.menu_id
    JOIN users u ON u.id = r.user_id
    ORDER BY r.created_at DESC
    LIMIT 25
")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header bg-white fw-bold py-3">
        <i class="bi bi-boxes me-1"></i> Daftar Stok Menu
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Menu</th>
              <th>Kategori</th>
              <th class="text-center">Stok</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($menuStok as $m): ?>
              <tr>
                <td class="fw-semibold"><?= e($m['nama_menu']) ?></td>
                <td class="small text-muted"><?= e($m['nama_kategori']) ?></td>
                <td class="text-center">
                  <?php if ((int)$m['stok'] === 0): ?>
                    <span class="badge bg-danger">Habis (0)</span>
                  <?php elseif ((int)$m['stok'] <= 5): ?>
                    <span class="badge bg-warning text-dark">Menipis (<?= (int)$m['stok'] ?> <?= e($m['satuan']) ?>)</span>
                  <?php else: ?>
                    <span class="badge bg-success"><?= (int)$m['stok'] ?> <?= e($m['satuan']) ?></span>
                  <?php endif; ?>
                </td>
                <td class="text-end">
                  <button class="btn btn-sm btn-senja"
                          data-bs-toggle="modal" data-bs-target="#modalStok"
                          data-id="<?= (int)$m['id'] ?>"
                          data-nama="<?= e($m['nama_menu']) ?>"
                          data-stok="<?= (int)$m['stok'] ?>"
                          data-satuan="<?= e($m['satuan']) ?>">
                    <i class="bi bi-arrow-repeat me-1"></i> Atur Stok
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card">
      <div class="card-header bg-white fw-bold py-3">
        <i class="bi bi-journal-text me-1"></i> Riwayat Perubahan Stok (25 Terakhir)
      </div>
      <div class="table-responsive" style="max-height: 560px; overflow-y: auto;">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Menu</th>
              <th class="text-center">Jenis</th>
              <th class="text-center">Ubah</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($riwayatList)): ?>
              <tr><td colspan="3" class="text-center text-muted py-4">Belum ada log stok.</td></tr>
            <?php else: foreach ($riwayatList as $r): ?>
              <?php
                $badge = match ($r['jenis']) {
                    'masuk'       => 'bg-success',
                    'keluar'      => 'bg-danger',
                    'penjualan'   => 'bg-primary',
                    default       => 'bg-warning text-dark',
                };
              ?>
              <tr>
                <td>
                  <div class="fw-semibold small"><?= e($r['nama_menu']) ?></div>
                  <div class="text-muted" style="font-size: 0.72rem;">
                    <?= e(date('d/m H:i', strtotime($r['created_at']))) ?> &bull; <?= e($r['petugas']) ?>
                    <?php if (!empty($r['keterangan'])): ?>
                      <br><?= e($r['keterangan']) ?>
                    <?php endif; ?>
                  </div>
                </td>
                <td class="text-center"><span class="badge <?= $badge ?> text-uppercase" style="font-size: 0.65rem;"><?= e($r['jenis']) ?></span></td>
                <td class="text-center small fw-semibold"><?= (int)$r['stok_sebelum'] ?> &rarr; <?= (int)$r['stok_sesudah'] ?></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal Atur Stok -->
<div class="modal fade" id="modalStok" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="menu_id" id="stokMenuId">
      <div class="modal-header">
        <h5 class="modal-title">Perbarui Stok</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-light border small mb-3">
          <div class="fw-bold" id="stokMenuNama">-</div>
          <div>Stok saat ini: <strong id="stokSaatIni">0</strong></div>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Jenis Perubahan</label>
          <select name="jenis" id="stokJenis" class="form-select" required>
            <option value="masuk">Stok Masuk (+ tambah)</option>
            <option value="keluar">Stok Keluar (- kurangi)</option>
            <option value="penyesuaian">Penyesuaian (set nilai akhir)</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Jumlah</label>
          <input type="number" name="jumlah" class="form-control" min="0" required>
        </div>
        <div class="mb-0">
          <label class="form-label fw-semibold">Keterangan (opsional)</label>
          <input type="text" name="keterangan" class="form-control" maxlength="255"
                 placeholder="Contoh: Kulakan pagi / barang rusak">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-senja">Simpan Stok</button>
      </div>
    </form>
  </div>
</div>

<script>
document.getElementById('modalStok').addEventListener('show.bs.modal', (event) => {
  const b = event.relatedTarget;
  document.getElementById('stokMenuId').value = b.dataset.id;
  document.getElementById('stokMenuNama').textContent = b.dataset.nama;
  document.getElementById('stokSaatIni').textContent = b.dataset.stok + ' ' + b.dataset.satuan;
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
