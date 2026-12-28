<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('kasir');
require_once __DIR__ . '/../config/koneksi.php';

$pageTitle   = 'Transaksi Penjualan';
$activePage  = 'transaksi';
$extraScript = '../assets/js/kasir.js';

$kategoriList = $conn->query("SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC")->fetch_all(MYSQLI_ASSOC);

$menuList = $conn->query("
    SELECT m.*, k.nama_kategori
    FROM menu m
    JOIN kategori k ON k.id = m.kategori_id
    ORDER BY k.nama_kategori ASC, m.nama_menu ASC
")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-3">
  <!-- Daftar Menu -->
  <div class="col-lg-8">
    <div class="card p-3 mb-3">
      <div class="row g-2 align-items-center">
        <div class="col-md-5">
          <div class="input-group input-group-sm">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" id="searchMenu" class="form-control" placeholder="Cari makanan atau minuman...">
          </div>
        </div>
        <div class="col-md-7 d-flex flex-wrap gap-1">
          <button type="button" class="btn btn-sm btn-outline-dark filter-kategori active" data-kategori="all">Semua</button>
          <?php foreach ($kategoriList as $k): ?>
            <button type="button" class="btn btn-sm btn-outline-dark filter-kategori"
                    data-kategori="<?= (int)$k['id'] ?>">
              <?= e($k['nama_kategori']) ?>
            </button>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="row g-3">
      <?php foreach ($menuList as $m): ?>
        <?php $habis = $m['status'] !== 'tersedia' || (int)$m['stok'] <= 0; ?>
        <div class="col-6 col-md-4 menu-col"
             data-kategori="<?= (int)$m['kategori_id'] ?>"
             data-nama="<?= e($m['nama_menu']) ?>">
          <div class="card h-100 p-3 menu-card <?= $habis ? 'menu-habis' : '' ?>"
               data-id="<?= (int)$m['id'] ?>"
               data-nama="<?= e($m['nama_menu']) ?>"
               data-harga="<?= (int)$m['harga'] ?>"
               data-stok="<?= $habis ? 0 : (int)$m['stok'] ?>">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="badge bg-light text-dark border" style="font-size: 0.7rem;">
                <?= e($m['nama_kategori']) ?>
              </span>
              <?php if ($habis): ?>
                <span class="badge bg-danger">Habis</span>
              <?php else: ?>
                <span class="badge <?= (int)$m['stok'] <= 5 ? 'bg-warning text-dark' : 'bg-success-subtle text-success' ?>">
                  Stok: <?= (int)$m['stok'] ?>
                </span>
              <?php endif; ?>
            </div>
            <div class="fw-bold mb-1"><?= e($m['nama_menu']) ?></div>
            <div class="text-senja fw-bold mt-auto"><?= e(rupiah($m['harga'])) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Panel Keranjang -->
  <div class="col-lg-4">
    <form method="POST" action="proses_transaksi.php" id="checkoutForm" class="card cart-panel">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="items_json" id="itemsJson">

      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="bi bi-cart3 me-1"></i> Keranjang</span>
        <div class="d-flex align-items-center gap-2">
          <span class="badge bg-senja" id="cartCount">0 item</span>
          <button type="button" class="btn btn-sm btn-link text-danger p-0 text-decoration-none" id="clearCart">
            Kosongkan
          </button>
        </div>
      </div>

      <div class="card-body">
        <div class="cart-items-box mb-3" id="cartItems"></div>

        <div class="mb-2">
          <label class="form-label small fw-semibold mb-1">Nama Pembeli</label>
          <input type="text" name="nama_pembeli" class="form-control form-control-sm"
                 placeholder="Umum / nama mahasiswa" maxlength="100">
        </div>

        <div class="mb-2">
          <label class="form-label small fw-semibold mb-1">Metode Pembayaran</label>
          <select name="metode_bayar" id="metodeBayar" class="form-select form-select-sm">
            <option value="Tunai">Tunai</option>
            <option value="QRIS">QRIS</option>
          </select>
        </div>

        <div class="d-flex justify-content-between align-items-center border-top border-bottom py-2 my-2">
          <span class="fw-semibold">Total Bayar</span>
          <span class="fw-bold fs-5 text-senja" id="totalDisplay">Rp 0</span>
        </div>

        <div class="mb-2">
          <label class="form-label small fw-semibold mb-1">Uang Bayar (Rp)</label>
          <input type="number" name="jumlah_bayar" id="jumlahBayar" class="form-control" min="0" required>
          <div class="d-flex flex-wrap gap-1 mt-2">
            <button type="button" class="btn btn-sm btn-outline-secondary quick-cash" data-amount="pas">Uang Pas</button>
            <button type="button" class="btn btn-sm btn-outline-secondary quick-cash" data-amount="10000">10rb</button>
            <button type="button" class="btn btn-sm btn-outline-secondary quick-cash" data-amount="20000">20rb</button>
            <button type="button" class="btn btn-sm btn-outline-secondary quick-cash" data-amount="50000">50rb</button>
            <button type="button" class="btn btn-sm btn-outline-secondary quick-cash" data-amount="100000">100rb</button>
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center bg-light rounded p-2 mb-3">
          <span class="small fw-semibold">Kembalian</span>
          <span class="fw-bold text-secondary fs-5" id="kembalianDisplay">Rp 0</span>
        </div>

        <button type="submit" class="btn btn-senja w-100 py-2 fw-semibold">
          <i class="bi bi-check-circle me-1"></i> Bayar &amp; Simpan Transaksi
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
