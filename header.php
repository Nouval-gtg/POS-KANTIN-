<?php
// Variabel yang dipakai: $page (key menu aktif), $title
$u = $_SESSION['user'];
$menu = [
    'dashboard' => ['Dashboard', 'bi-house-door',  'dashboard.php', ['admin','owner']],
    'barang'    => ['Barang',    'bi-box-seam',    'barang.php',    ['admin','owner']],
    'kategori'  => ['Kategori',  'bi-folder2',     'kategori.php',  ['admin','owner']],
    'transaksi' => ['Transaksi', 'bi-receipt',     'transaksi.php', ['admin','kasir']],
    'laporan'   => ['Laporan',   'bi-bar-chart',   'laporan.php',   ['admin','owner']],
    'pengguna'  => ['Pengguna',  'bi-people',      'pengguna.php',  ['admin']],
];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> - POS Kantin Digital</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app">
  <aside class="sidebar">
    <div class="brand"><i class="bi bi-shop"></i><span>POS Kantin<br>Digital</span></div>
    <nav>
      <?php foreach ($menu as $key => [$label, $icon, $href, $roles]):
          if (!in_array($u['role'], $roles, true)) continue; ?>
        <a href="<?= $href ?>" class="<?= $page === $key ? 'active' : '' ?>"><i class="bi <?= $icon ?>"></i><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <a href="logout.php" class="logout"><i class="bi bi-box-arrow-left"></i>Logout</a>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="menu-toggle" onclick="document.body.classList.toggle('nav-open')"><i class="bi bi-list"></i></button>
      <div class="user"><i class="bi bi-person"></i> <?= e(ucfirst($u['role'])) ?> &middot; <?= e($u['nama_lengkap']) ?></div>
    </header>
    <main class="content">
      <?php if (!empty($_SESSION['flash'])): [$ft, $fm] = $_SESSION['flash']; unset($_SESSION['flash']); ?>
        <div class="alert alert-<?= e($ft) ?>"><?= e($fm) ?></div>
      <?php endif; ?>
