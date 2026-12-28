<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'tambah') {
            $nama     = trim($_POST['nama'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = (string)($_POST['password'] ?? '');
            $role     = ($_POST['role'] ?? 'kasir') === 'admin' ? 'admin' : 'kasir';

            if ($nama === '' || $username === '' || strlen($password) < 6) {
                set_flash('danger', 'Nama, username wajib diisi dan password minimal 6 karakter.');
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, ?)");
                $stmt->bind_param('ssss', $nama, $username, $hash, $role);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Pengguna berhasil ditambahkan.');
            }
        } elseif ($aksi === 'edit') {
            $id       = (int)($_POST['id'] ?? 0);
            $nama     = trim($_POST['nama'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = (string)($_POST['password'] ?? '');
            $role     = ($_POST['role'] ?? 'kasir') === 'admin' ? 'admin' : 'kasir';

            if ($id <= 0 || $nama === '' || $username === '') {
                set_flash('danger', 'Data pengguna tidak valid.');
            } elseif ($password !== '' && strlen($password) < 6) {
                set_flash('danger', 'Password baru minimal 6 karakter.');
            } else {
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET nama = ?, username = ?, password = ?, role = ? WHERE id = ?");
                    $stmt->bind_param('ssssi', $nama, $username, $hash, $role, $id);
                } else {
                    $stmt = $conn->prepare("UPDATE users SET nama = ?, username = ?, role = ? WHERE id = ?");
                    $stmt->bind_param('sssi', $nama, $username, $role, $id);
                }
                $stmt->execute();
                $stmt->close();

                if ($id === (int)$_SESSION['user_id']) {
                    $_SESSION['nama'] = $nama;
                    $_SESSION['username'] = $username;
                }
                set_flash('success', 'Data pengguna berhasil diperbarui.');
            }
        } elseif ($aksi === 'hapus') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id === (int)$_SESSION['user_id']) {
                set_flash('warning', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
            } else {
                $cek1 = $conn->prepare("SELECT COUNT(*) AS t FROM transaksi WHERE user_id = ?");
                $cek1->bind_param('i', $id);
                $cek1->execute();
                $jmlTrx = (int)$cek1->get_result()->fetch_assoc()['t'];
                $cek1->close();

                $cek2 = $conn->prepare("SELECT COUNT(*) AS t FROM riwayat_stok WHERE user_id = ?");
                $cek2->bind_param('i', $id);
                $cek2->execute();
                $jmlLog = (int)$cek2->get_result()->fetch_assoc()['t'];
                $cek2->close();

                if ($jmlTrx > 0 || $jmlLog > 0) {
                    set_flash('warning', 'Pengguna memiliki riwayat transaksi/stok sehingga tidak dapat dihapus.');
                } else {
                    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $stmt->close();
                    set_flash('success', 'Pengguna berhasil dihapus.');
                }
            }
        }
    } catch (mysqli_sql_exception $ex) {
        if ($ex->getCode() === 1062) {
            set_flash('danger', 'Username sudah digunakan.');
        } else {
            set_flash('danger', 'Terjadi kesalahan: ' . $ex->getMessage());
        }
    }

    header('Location: pengguna.php');
    exit;
}

$pageTitle  = 'Data Pengguna';
$activePage = 'pengguna';

$users = $conn->query("SELECT id, nama, username, role, created_at FROM users ORDER BY role ASC, nama ASC")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="text-muted mb-0 small">Kelola akun Admin dan Kasir yang dapat mengakses sistem.</p>
  <button class="btn btn-senja" data-bs-toggle="modal" data-bs-target="#modalTambah">
    <i class="bi bi-person-plus me-1"></i> Tambah Pengguna
  </button>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Nama</th>
          <th>Username</th>
          <th>Hak Akses</th>
          <th>Dibuat</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td class="fw-semibold"><?= e($u['nama']) ?></td>
            <td><code><?= e($u['username']) ?></code></td>
            <td>
              <span class="badge <?= $u['role'] === 'admin' ? 'bg-senja' : 'bg-info text-dark' ?> text-uppercase">
                <?= e($u['role']) ?>
              </span>
            </td>
            <td class="small text-muted"><?= e(date('d/m/Y', strtotime($u['created_at']))) ?></td>
            <td class="text-end">
              <button class="btn btn-sm btn-outline-primary"
                      data-bs-toggle="modal" data-bs-target="#modalEdit"
                      data-id="<?= (int)$u['id'] ?>"
                      data-nama="<?= e($u['nama']) ?>"
                      data-username="<?= e($u['username']) ?>"
                      data-role="<?= e($u['role']) ?>">
                <i class="bi bi-pencil"></i> Edit
              </button>
              <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus pengguna ini?')">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="aksi" value="hapus">
                  <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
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
        <h5 class="modal-title">Tambah Pengguna</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body row g-3">
        <div class="col-12">
          <label class="form-label fw-semibold">Nama Lengkap</label>
          <input type="text" name="nama" class="form-control" maxlength="100" required>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Username</label>
          <input type="text" name="username" class="form-control" maxlength="50" required>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Hak Akses</label>
          <select name="role" class="form-select" required>
            <option value="kasir">Kasir</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold">Password (min. 6 karakter)</label>
          <input type="password" name="password" class="form-control" minlength="6" required>
        </div>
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
      <input type="hidden" name="id" id="editUserId">
      <div class="modal-header">
        <h5 class="modal-title">Edit Pengguna</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body row g-3">
        <div class="col-12">
          <label class="form-label fw-semibold">Nama Lengkap</label>
          <input type="text" name="nama" id="editUserNama" class="form-control" maxlength="100" required>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Username</label>
          <input type="text" name="username" id="editUserUsername" class="form-control" maxlength="50" required>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Hak Akses</label>
          <select name="role" id="editUserRole" class="form-select" required>
            <option value="kasir">Kasir</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold">Password Baru <small class="text-muted">(kosongkan jika tidak diubah)</small></label>
          <input type="password" name="password" class="form-control" minlength="6">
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
  document.getElementById('editUserId').value = b.dataset.id;
  document.getElementById('editUserNama').value = b.dataset.nama;
  document.getElementById('editUserUsername').value = b.dataset.username;
  document.getElementById('editUserRole').value = b.dataset.role;
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
