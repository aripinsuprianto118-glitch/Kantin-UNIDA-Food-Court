<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'tambah') {
            $nama = trim($_POST['nama_kategori'] ?? '');
            if ($nama === '') {
                set_flash('danger', 'Nama kategori wajib diisi.');
            } else {
                $stmt = $conn->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)");
                $stmt->bind_param('s', $nama);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Kategori berhasil ditambahkan.');
            }
        } elseif ($aksi === 'edit') {
            $id   = (int)($_POST['id'] ?? 0);
            $nama = trim($_POST['nama_kategori'] ?? '');
            if ($id <= 0 || $nama === '') {
                set_flash('danger', 'Data kategori tidak valid.');
            } else {
                $stmt = $conn->prepare("UPDATE kategori SET nama_kategori = ? WHERE id = ?");
                $stmt->bind_param('si', $nama, $id);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Kategori berhasil diperbarui.');
            }
        } elseif ($aksi === 'hapus') {
            $id = (int)($_POST['id'] ?? 0);
            $cek = $conn->prepare("SELECT COUNT(*) AS total FROM menu WHERE kategori_id = ?");
            $cek->bind_param('i', $id);
            $cek->execute();
            $digunakan = (int)$cek->get_result()->fetch_assoc()['total'];
            $cek->close();

            if ($digunakan > 0) {
                set_flash('warning', "Kategori tidak dapat dihapus karena masih digunakan oleh {$digunakan} menu.");
            } else {
                $stmt = $conn->prepare("DELETE FROM kategori WHERE id = ?");
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Kategori berhasil dihapus.');
            }
        }
    } catch (mysqli_sql_exception $ex) {
        if ($ex->getCode() === 1062) {
            set_flash('danger', 'Nama kategori sudah ada.');
        } else {
            set_flash('danger', 'Terjadi kesalahan database: ' . $ex->getMessage());
        }
    }

    header('Location: kategori.php');
    exit;
}

$pageTitle  = 'Data Kategori';
$activePage = 'kategori';

$kategoriList = $conn->query("
    SELECT k.id, k.nama_kategori, COUNT(m.id) AS total_menu
    FROM kategori k
    LEFT JOIN menu m ON m.kategori_id = k.id
    GROUP BY k.id, k.nama_kategori
    ORDER BY k.nama_kategori ASC
")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="text-muted mb-0 small">Kelola pengelompokan makanan dan minuman kantin.</p>
  <button class="btn btn-senja" data-bs-toggle="modal" data-bs-target="#modalTambah">
    <i class="bi bi-plus-lg me-1"></i> Tambah Kategori
  </button>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th style="width: 60px;">#</th>
          <th>Nama Kategori</th>
          <th class="text-center">Jumlah Menu</th>
          <th class="text-end" style="width: 180px;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($kategoriList)): ?>
          <tr><td colspan="4" class="text-center text-muted py-4">Belum ada kategori.</td></tr>
        <?php else: foreach ($kategoriList as $i => $k): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td class="fw-semibold"><?= e($k['nama_kategori']) ?></td>
            <td class="text-center"><span class="badge bg-secondary"><?= (int)$k['total_menu'] ?></span></td>
            <td class="text-end">
              <button class="btn btn-sm btn-outline-primary"
                      data-bs-toggle="modal" data-bs-target="#modalEdit"
                      data-id="<?= (int)$k['id'] ?>"
                      data-nama="<?= e($k['nama_kategori']) ?>">
                <i class="bi bi-pencil"></i> Edit
              </button>
              <form method="POST" class="d-inline" onsubmit="return confirm('Hapus kategori ini?')">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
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
        <h5 class="modal-title">Tambah Kategori</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <label class="form-label fw-semibold">Nama Kategori</label>
        <input type="text" name="nama_kategori" class="form-control" maxlength="60" required>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-senja">Simpan</button>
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
      <input type="hidden" name="id" id="editKatId">
      <div class="modal-header">
        <h5 class="modal-title">Edit Kategori</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <label class="form-label fw-semibold">Nama Kategori</label>
        <input type="text" name="nama_kategori" id="editKatNama" class="form-control" maxlength="60" required>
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
  const btn = event.relatedTarget;
  document.getElementById('editKatId').value = btn.dataset.id;
  document.getElementById('editKatNama').value = btn.dataset.nama;
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
