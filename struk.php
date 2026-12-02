<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['kasir', 'admin', 'owner']);

$id = (int)($_GET['id'] ?? 0);
$st = $db->prepare('SELECT t.*, u.nama_lengkap FROM transaksi t JOIN users u ON u.id_user=t.id_user WHERE t.id_transaksi=?');
$st->bind_param('i', $id); $st->execute();
$t = $st->get_result()->fetch_assoc();

// kasir hanya boleh melihat struk miliknya sendiri
if (!$t || ($_SESSION['user']['role'] === 'kasir' && (int)$t['id_user'] !== (int)$_SESSION['user']['id_user'])) {
    flash('danger', 'Struk tidak ditemukan.');
    redirect(home_for($_SESSION['user']['role']));
}
$st = $db->prepare('SELECT d.jumlah, d.harga, b.nama_barang FROM detail_transaksi d JOIN barang b ON b.id_barang=d.id_barang WHERE d.id_transaksi=?');
$st->bind_param('i', $id); $st->execute();
$det = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$subtotal = array_sum(array_map(fn($d) => $d['jumlah'] * $d['harga'], $det));
$diskon = $subtotal - $t['total'];

$page = $_SESSION['user']['role'] === 'kasir' ? 'transaksi' : 'laporan'; $title = 'Struk #' . $id;
require __DIR__ . '/includes/header.php';
?>
<div class="struk">
  <h2>POS KANTIN DIGITAL</h2>
  <div class="c">Struk Pembelian</div><hr>
  <div>No   : #<?= str_pad($t['id_transaksi'], 5, '0', STR_PAD_LEFT) ?></div>
  <div>Tgl  : <?= date('d/m/Y H:i', strtotime($t['tanggal'])) ?></div>
  <div>Kasir: <?= e($t['nama_lengkap']) ?></div><hr>
  <?php foreach ($det as $d): ?>
    <div><?= e($d['nama_barang']) ?></div>
    <div class="r"><span><?= $d['jumlah'] ?> x <?= rupiah($d['harga']) ?></span><span><?= rupiah($d['jumlah'] * $d['harga']) ?></span></div>
  <?php endforeach; ?><hr>
  <div class="r"><span>Subtotal</span><span><?= rupiah($subtotal) ?></span></div>
  <div class="r"><span>Diskon</span><span><?= rupiah($diskon) ?></span></div>
  <div class="r"><strong>Total</strong><strong><?= rupiah($t['total']) ?></strong></div>
  <div class="r"><span>Bayar</span><span><?= rupiah($t['bayar']) ?></span></div>
  <div class="r"><span>Kembali</span><span><?= rupiah($t['kembalian']) ?></span></div><hr>
  <div class="c">Terima kasih!</div>
</div>
<div class="struk-actions">
  <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Cetak Struk</button>
  <a class="btn" href="<?= $_SESSION['user']['role'] === 'kasir' ? 'transaksi.php' : 'laporan.php' ?>"><?= $_SESSION['user']['role'] === 'kasir' ? 'Transaksi Baru' : 'Kembali' ?></a>
</div>
<?php if (!empty($_GET['baru'])): ?><script>sessionStorage.removeItem('pos_diskon'); sessionStorage.removeItem('pos_bayar');</script><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
