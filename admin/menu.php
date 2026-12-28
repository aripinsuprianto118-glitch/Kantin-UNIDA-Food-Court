<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'tambah') {
            $kategori_id = (int)($_POST['kategori_id'] ?? 0);
            $nama_menu   = trim($_POST['nama_menu'] ?? '');
            $harga       = max(0, (int)($_POST['harga'] ?? 0));
            $stok        = max(0, (int)($_POST['stok'] ?? 0));
            $satuan      = trim($_POST['satuan'] ?? 'porsi');
            $deskripsi   = trim($_POST['deskripsi'] ?? '');
            $status      = $stok > 0 ? 'tersedia' : 'habis';

            if ($kategori_id <= 0 || $nama_menu === '' || $harga <= 0) {
                set_flash('danger', 'Kategori, nama menu, dan harga wajib valid.');
            } else {
                $stmt = $conn->prepare("
                    INSERT INTO menu (kategori_id, nama_menu, harga, stok, satuan, status, deskripsi)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param('isiisss', $kategori_id, $nama_menu, $harga, $stok, $satuan, $status, $deskripsi);
                $stmt->execute();
                $newMenuId = (int)$conn->insert_id;
                $stmt->close();

                if ($stok > 0) {
                    $log = $conn->prepare("
                        INSERT INTO riwayat_stok (menu_id, user_id, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan)
                        VALUES (?, ?, 'masuk', ?, 0, ?, 'Stok awal menu baru')
                    ");
                    $uid = (int)$_SESSION['user_id'];
                    $log->bind_param('iiii', $newMenuId, $uid, $stok, $stok);
                    $log->execute();
                    $log->close();
                }
                set_flash('success', 'Menu berhasil ditambahkan.');
            }
        } elseif ($aksi === 'edit') {
            $id          = (int)($_POST['id'] ?? 0);
            $kategori_id = (int)($_POST['kategori_id'] ?? 0);
            $nama_menu   = trim($_POST['nama_menu'] ?? '');
            $harga       = max(0, (int)($_POST['harga'] ?? 0));
            $satuan      = trim($_POST['satuan'] ?? 'porsi');
            $deskripsi   = trim($_POST['deskripsi'] ?? '');
            $status      = ($_POST['status'] ?? 'tersedia') === 'habis' ? 'habis' : 'tersedia';

            if ($id <= 0 || $kategori_id <= 0 || $nama_menu === '' || $harga <= 0) {
                set_flash('danger', 'Data menu tidak valid.');
            } else {
                $stmt = $conn->prepare("
                    UPDATE menu
                    SET kategori_id = ?, nama_menu = ?, harga = ?, satuan = ?, status = ?, deskripsi = ?
                    WHERE id = ?
                ");
                $stmt->bind_param('isisssi', $kategori_id, $nama_menu, $harga, $satuan, $status, $deskripsi, $id);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Data menu berhasil diperbarui. (Perubahan stok dilakukan di halaman Kelola Stok.)');
            }
        } elseif ($aksi === 'hapus') {
            $id = (int)($_POST['id'] ?? 0);
            $cek = $conn->prepare("SELECT COUNT(*) AS total FROM detail_transaksi WHERE menu_id = ?");
            $cek->bind_param('i', $id);
            $cek->execute();
            $dipakai = (int)$cek->get_result()->fetch_assoc()['total'];
            $cek->close();

            if ($dipakai > 0) {
                set_flash('warning', 'Menu sudah tercatat dalam riwayat transaksi sehingga tidak dapat dihapus. Ubah status menjadi "Habis" jika tidak dijual.');
            } else {
                $stmt = $conn->prepare("DELETE FROM menu WHERE id = ?");
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Menu berhasil dihapus.');
            }
        }
    } catch (mysqli_sql_exception $ex) {
        set_flash('danger', 'Terjadi kesalahan database: ' . $ex->getMessage());
    }

    header('Location: menu.php');
    exit;
}

$pageTitle  = 'Data Menu';
$activePage = 'menu';

$kategoriList = $conn->query("SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC")->fetch_all(MYSQLI_ASSOC);

$filterKat = (int)($_GET['kategori'] ?? 0);
$cari      = trim($_GET['q'] ?? '');

$sql = "SELECT m.*, k.nama_kategori FROM menu m JOIN kategori k ON k.id = m.kategori_id WHERE 1=1";
$params = [];
$types  = '';

if ($filterKat > 0) {
    $sql .= " AND m.kategori_id = ?";
    $types .= 'i';
    $params[] = $filterKat;
}
if ($cari !== '') {
    $sql .= " AND m.nama_menu LIKE ?";
    $types .= 's';
    $params[] = '%' . $cari . '%';
}
$sql .= " ORDER BY k.nama_kategori ASC, m.nama_menu ASC";

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$menuList = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <form method="GET" class="d-flex flex-wrap gap-2">
    <select name="kategori" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
      <option value="0">Semua Kategori</option>
      <?php foreach ($kategoriList as $k): ?>
        <option value="<?= (int)$k['id'] ?>" <?= $filterKat === (int)$k['id'] ? 'selected' : '' ?>>
          <?= e($k['nama_kategori']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <div class="input-group input-group-sm" style="width: 220px;">
      <input type="text" name="q" class="form-control" placeholder="Cari menu..." value="<?= e($cari) ?>">
      <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
    </div>
  </form>

  <button class="btn btn-senja btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
    <i class="bi bi-plus-lg me-1"></i> Tambah Menu
  </button>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Nama Menu</th>
          <th>Kategori</th>
          <th class="text-end">Harga</th>
          <th class="text-center">Stok</th>
          <th class="text-center">Status</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($menuList)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada menu ditemukan.</td></tr>
        <?php else: foreach ($menuList as $m): ?>
          <tr>
            <td>
              <div class="fw-semibold"><?= e($m['nama_menu']) ?></div>
              <?php if (!empty($m['deskripsi'])): ?>
                <small class="text-muted"><?= e($m['deskripsi']) ?></small>
              <?php endif; ?>
            </td>
            <td><?= e($m['nama_kategori']) ?></td>
            <td class="text-end fw-semibold"><?= e(rupiah($m['harga'])) ?></td>
            <td class="text-center">
              <span class="badge <?= (int)$m['stok'] === 0 ? 'bg-danger' : ((int)$m['stok'] <= 5 ? 'bg-warning text-dark' : 'bg-light text-dark border') ?>">
                <?= (int)$m['stok'] . ' ' . e($m['satuan']) ?>
              </span>
            </td>
            <td class="text-center">
              <span class="badge <?= $m['status'] === 'tersedia' && (int)$m['stok'] > 0 ? 'bg-success' : 'bg-secondary' ?>">
                <?= $m['status'] === 'tersedia' && (int)$m['stok'] > 0 ? 'Tersedia' : 'Habis' ?>
              </span>
            </td>
            <td class="text-end text-nowrap">
              <button class="btn btn-sm btn-outline-primary"
                      data-bs-toggle="modal" data-bs-target="#modalEdit"
                      data-id="<?= (int)$m['id'] ?>"
                      data-kategori="<?= (int)$m['kategori_id'] ?>"
                      data-nama="<?= e($m['nama_menu']) ?>"
                      data-harga="<?= (int)$m['harga'] ?>"
                      data-satuan="<?= e($m['satuan']) ?>"
                      data-status="<?= e($m['status']) ?>"
                      data-deskripsi="<?= e($m['deskripsi']) ?>">
                <i class="bi bi-pencil"></i>
              </button>
              <form method="POST" class="d-inline" onsubmit="return confirm('Hapus menu ini?')">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger">
                  <i class="bi bi-trash"></i>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="aksi" value="tambah">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Menu Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body row g-3">
        <div class="col-12">
          <label class="form-label fw-semibold">Nama Menu</label>
          <input type="text" name="nama_menu" class="form-control" maxlength="100" required>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Kategori</label>
          <select name="kategori_id" class="form-select" required>
            <option value="">-- Pilih --</option>
            <?php foreach ($kategoriList as $k): ?>
              <option value="<?= (int)$k['id'] ?>"><?= e($k['nama_kategori']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Harga (Rp)</label>
          <input type="number" name="harga" class="form-control" min="100" required>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Stok Awal</label>
          <input type="number" name="stok" class="form-control" min="0" value="0" required>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Satuan</label>
          <input type="text" name="satuan" class="form-control" value="porsi" maxlength="30" required>
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold">Deskripsi (opsional)</label>
          <input type="text" name="deskripsi" class="form-control" maxlength="255">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-senja">Simpan Menu</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEdit" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="aksi" value="edit">
      <input type="hidden" name="id" id="editMenuId">
      <div class="modal-header">
        <h5 class="modal-title">Edit Menu</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body row g-3">
        <div class="col-12">
          <label class="form-label fw-semibold">Nama Menu</label>
          <input type="text" name="nama_menu" id="editMenuNama" class="form-control" maxlength="100" required>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Kategori</label>
          <select name="kategori_id" id="editMenuKat" class="form-select" required>
            <?php foreach ($kategoriList as $k): ?>
              <option value="<?= (int)$k['id'] ?>"><?= e($k['nama_kategori']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Harga (Rp)</label>
          <input type="number" name="harga" id="editMenuHarga" class="form-control" min="100" required>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Satuan</label>
          <input type="text" name="satuan" id="editMenuSatuan" class="form-control" maxlength="30" required>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Status</label>
          <select name="status" id="editMenuStatus" class="form-select">
            <option value="tersedia">Tersedia</option>
            <option value="habis">Habis</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold">Deskripsi</label>
          <input type="text" name="deskripsi" id="editMenuDeskripsi" class="form-control" maxlength="255">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-senja">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<script>
document.getElementById('modalEdit').addEventListener('show.bs.modal', (event) => {
  const b = event.relatedTarget;
  document.getElementById('editMenuId').value = b.dataset.id;
  document.getElementById('editMenuKat').value = b.dataset.kategori;
  document.getElementById('editMenuNama').value = b.dataset.nama;
  document.getElementById('editMenuHarga').value = b.dataset.harga;
  document.getElementById('editMenuSatuan').value = b.dataset.satuan;
  document.getElementById('editMenuStatus').value = b.dataset.status;
  document.getElementById('editMenuDeskripsi').value = b.dataset.deskripsi || '';
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
