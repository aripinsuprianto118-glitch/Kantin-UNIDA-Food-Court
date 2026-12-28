<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/koneksi.php';

// Buat akun default otomatis jika tabel users masih kosong
$totalUsers = (int)$conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc()['total'];
if ($totalUsers === 0) {
    $seed = $conn->prepare("INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, ?)");
    $defaults = [
        ['Administrator Kantin', 'admin', password_hash('admin123', PASSWORD_DEFAULT), 'admin'],
        ['Kasir Kantin', 'kasir', password_hash('kasir123', PASSWORD_DEFAULT), 'kasir'],
    ];
    foreach ($defaults as $acc) {
        $seed->bind_param('ssss', $acc[0], $acc[1], $acc[2], $acc[3]);
        $seed->execute();
    }
    $seed->close();
}

// Redirect jika sudah login
if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'kasir/dashboard.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare("SELECT id, nama, username, password, role FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']  = (int)$user['id'];
            $_SESSION['nama']     = $user['nama'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];

            header('Location: ' . ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'kasir/dashboard.php'));
            exit;
        }
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — Kantin UNIDA Food Court</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page">
  <div class="card login-card shadow-lg border-0">
    <div class="card-body p-4 p-sm-5">
      <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-senja mb-3"
             style="width: 64px; height: 64px;">
          <i class="bi bi-cup-hot-fill fs-2 text-white"></i>
        </div>
        <h4 class="fw-bold mb-1">Kantin UNIDA Food Court</h4>
        <p class="text-muted small mb-0">Sistem Informasi Pengelolaan Kantin Berbasis Web</p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Username</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" name="username" class="form-control" placeholder="Masukkan username"
                   value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
          </div>
        </div>

        <div class="mb-4">
          <label class="form-label small fw-semibold">Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" name="password" id="passwordInput" class="form-control"
                   placeholder="Masukkan password" required>
            <button type="button" class="btn btn-outline-secondary" id="togglePass" title="Lihat password">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-senja w-100 py-2 fw-semibold">
          <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
        </button>
      </form>

      <div class="mt-4 p-3 bg-light rounded-3 small text-muted">
        <div class="fw-semibold text-dark mb-1">Akun Default:</div>
        <div>Admin: <code>admin</code> / <code>admin123</code></div>
        <div>Kasir: <code>kasir</code> / <code>kasir123</code></div>
        <div class="mt-1 fst-italic" style="font-size: 0.75rem;">
          Segera ubah password setelah login pertama.
        </div>
      </div>
    </div>
  </div>

  <script>
    const btn = document.getElementById('togglePass');
    const pwd = document.getElementById('passwordInput');
    btn.addEventListener('click', () => {
      const show = pwd.type === 'password';
      pwd.type = show ? 'text' : 'password';
      btn.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    });
  </script>
</body>
</html>
