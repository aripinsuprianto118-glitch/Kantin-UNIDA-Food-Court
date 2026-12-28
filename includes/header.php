<?php
$pageTitle  = $pageTitle ?? 'Sistem Informasi Kantin';
$activePage = $activePage ?? '';
$role       = $_SESSION['role'] ?? '';
$userName   = $_SESSION['nama'] ?? 'Pengguna';
$basePrefix = $role === 'admin' ? '../admin/' : '../kasir/';

$menuItems = $role === 'admin'
    ? [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'href' => 'dashboard.php'],
        ['key' => 'kategori',  'label' => 'Data Kategori', 'icon' => 'bi-tags', 'href' => 'kategori.php'],
        ['key' => 'menu',      'label' => 'Data Menu', 'icon' => 'bi-egg-fried', 'href' => 'menu.php'],
        ['key' => 'stok',      'label' => 'Kelola Stok', 'icon' => 'bi-box-seam', 'href' => 'stok.php'],
        ['key' => 'pengguna',  'label' => 'Data Pengguna', 'icon' => 'bi-people', 'href' => 'pengguna.php'],
        ['key' => 'laporan',   'label' => 'Laporan Penjualan', 'icon' => 'bi-bar-chart-line', 'href' => 'laporan.php'],
    ]
    : [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'href' => 'dashboard.php'],
        ['key' => 'transaksi', 'label' => 'Transaksi Baru', 'icon' => 'bi-cart-plus', 'href' => 'transaksi.php'],
        ['key' => 'riwayat',   'label' => 'Riwayat Transaksi', 'icon' => 'bi-clock-history', 'href' => 'riwayat.php'],
    ];

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — Kantin UNIDA Food Court</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="app-wrapper d-flex">
  <!-- Sidebar Desktop -->
  <aside class="sidebar d-none d-lg-flex flex-column p-3 text-white">
    <a href="<?= e($basePrefix) ?>dashboard.php" class="d-flex align-items-center gap-2 mb-4 text-white text-decoration-none brand-box">
      <i class="bi bi-cup-hot-fill fs-3 text-warning"></i>
      <div>
        <div class="fw-bold lh-sm">Kantin UNIDA Food Court</div>
        <small class="text-white-50">Sistem Pengelolaan</small>
      </div>
    </a>

    <ul class="nav nav-pills flex-column gap-1 mb-auto">
      <?php foreach ($menuItems as $item): ?>
        <li class="nav-item">
          <a href="<?= e($basePrefix . $item['href']) ?>"
             class="nav-link d-flex align-items-center gap-2 <?= $activePage === $item['key'] ? 'active' : 'text-white-75' ?>">
            <i class="bi <?= e($item['icon']) ?>"></i>
            <span><?= e($item['label']) ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>

    <hr class="border-secondary">
    <div class="d-flex align-items-center justify-content-between gap-2">
      <div class="overflow-hidden">
        <div class="fw-semibold text-truncate small"><?= e($userName) ?></div>
        <span class="badge bg-senja text-uppercase" style="font-size: 0.65rem;"><?= e($role) ?></span>
      </div>
      <a href="../logout.php" class="btn btn-sm btn-outline-light" title="Keluar"
         onclick="return confirm('Yakin ingin keluar dari sistem?')">
        <i class="bi bi-box-arrow-right"></i>
      </a>
    </div>
  </aside>

  <!-- Offcanvas Mobile -->
  <div class="offcanvas offcanvas-start sidebar-mobile text-white" tabindex="-1" id="mobileMenu">
    <div class="offcanvas-header">
      <h5 class="offcanvas-title d-flex align-items-center gap-2">
        <i class="bi bi-cup-hot-fill text-warning"></i> Kantin UNIDA Food Court
      </h5>
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column">
      <ul class="nav nav-pills flex-column gap-1 mb-auto">
        <?php foreach ($menuItems as $item): ?>
          <li class="nav-item">
            <a href="<?= e($basePrefix . $item['href']) ?>"
               class="nav-link d-flex align-items-center gap-2 <?= $activePage === $item['key'] ? 'active' : 'text-white-75' ?>">
              <i class="bi <?= e($item['icon']) ?>"></i>
              <span><?= e($item['label']) ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
      <hr class="border-secondary">
      <div class="mb-2 small">
        <div class="fw-semibold"><?= e($userName) ?></div>
        <span class="badge bg-senja text-uppercase"><?= e($role) ?></span>
      </div>
      <a href="../logout.php" class="btn btn-outline-light btn-sm w-100"
         onclick="return confirm('Yakin ingin keluar dari sistem?')">
        <i class="bi bi-box-arrow-right me-1"></i> Logout
      </a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="main-area flex-grow-1 d-flex flex-column min-vh-100">
    <header class="topbar d-flex align-items-center justify-content-between px-3 px-lg-4 py-3 bg-white border-bottom no-print">
      <div class="d-flex align-items-center gap-2">
        <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button"
                data-bs-toggle="offcanvas" data-bs-target="#mobileMenu">
          <i class="bi bi-list fs-5"></i>
        </button>
        <h5 class="mb-0 fw-bold text-dark"><?= e($pageTitle) ?></h5>
      </div>
      <div class="text-muted small d-none d-sm-block">
        <i class="bi bi-calendar3 me-1"></i> <?= date('d M Y') ?>
      </div>
    </header>

    <main class="p-3 p-lg-4 flex-grow-1">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show no-print" role="alert">
          <?= e($flash['message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
