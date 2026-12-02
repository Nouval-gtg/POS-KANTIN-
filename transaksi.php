<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['kasir', 'admin']);
$uid = (int)$_SESSION['user']['id_user'];
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];   // [id_barang => jumlah]

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = $_POST['aksi'] ?? '';
    $back = 'transaksi.php' . (!empty($_POST['q']) ? '?q=' . urlencode($_POST['q']) : '');

    if ($aksi === 'tambah') {
        $id = (int)$_POST['id_barang'];
        $st = $db->prepare('SELECT nama_barang, stok FROM barang WHERE id_barang=?');
        $st->bind_param('i', $id); $st->execute();
        if ($b = $st->get_result()->fetch_assoc()) {
            $now = $_SESSION['cart'][$id] ?? 0;
            if ($now + 1 > $b['stok']) flash('warning', 'Stok ' . $b['nama_barang'] . ' tidak mencukupi.');
            else $_SESSION['cart'][$id] = $now + 1;
        }
        redirect($back);
    }
    if ($aksi === 'kurang') {
        $id = (int)$_POST['id_barang'];
        if (isset($_SESSION['cart'][$id])) { if (--$_SESSION['cart'][$id] <= 0) unset($_SESSION['cart'][$id]); }
        redirect($back);
    }
    if ($aksi === 'hapus') { unset($_SESSION['cart'][(int)$_POST['id_barang']]); redirect($back); }
    if ($aksi === 'kosongkan') { $_SESSION['cart'] = []; redirect($back); }

    if ($aksi === 'bayar') {
        $cart = $_SESSION['cart'];
        $diskon = max(0, (float)($_POST['diskon'] ?? 0));
        $bayar = (float)($_POST['bayar'] ?? 0);
        try {
            if (!$cart) throw new Exception('Keranjang masih kosong.');
            $db->begin_transaction();
            $items = []; $subtotal = 0;
            foreach ($cart as $id => $qty) {          // harga selalu diambil ulang dari database
                $st = $db->prepare('SELECT harga, nama_barang FROM barang WHERE id_barang=? FOR UPDATE');
                $st->bind_param('i', $id); $st->execute();
                $b = $st->get_result()->fetch_assoc();
                if (!$b) throw new Exception('Ada barang yang sudah tidak tersedia.');
                $items[] = [$id, $qty, (float)$b['harga'], $b['nama_barang']];
                $subtotal += $qty * $b['harga'];
            }
            $diskon = min($diskon, $subtotal);
            $total = $subtotal - $diskon;
            if ($bayar < $total) throw new Exception('Uang pembayaran kurang dari total.');
            $kembali = $bayar - $total;

            $st = $db->prepare('INSERT INTO transaksi (id_user, total, bayar, kembalian) VALUES (?,?,?,?)');
            $st->bind_param('iddd', $uid, $total, $bayar, $kembali); $st->execute();
            $idTrx = $db->insert_id;

            $ins = $db->prepare('INSERT INTO detail_transaksi (id_transaksi, id_barang, jumlah, harga) VALUES (?,?,?,?)');
            $upd = $db->prepare('UPDATE barang SET stok = stok - ? WHERE id_barang=? AND stok >= ?');
            foreach ($items as [$id, $qty, $harga, $nama]) {
                $ins->bind_param('iiid', $idTrx, $id, $qty, $harga); $ins->execute();
                $upd->bind_param('iii', $qty, $id, $qty); $upd->execute();
                if ($upd->affected_rows !== 1) throw new Exception("Stok $nama tidak mencukupi.");
            }
            $db->commit();
            $_SESSION['cart'] = [];
            redirect('struk.php?id=' . $idTrx . '&baru=1');
        } catch (Exception $ex) {
            $db->rollback();
            flash('danger', $ex instanceof mysqli_sql_exception ? 'Transaksi gagal disimpan.' : $ex->getMessage());
            redirect($back);
        }
    }
}

// ---------- Data tampilan ----------
$q = trim($_GET['q'] ?? '');
$like = "%$q%";
$st = $db->prepare('SELECT id_barang, nama_barang, harga, stok FROM barang WHERE nama_barang LIKE ? ORDER BY nama_barang LIMIT 50');
$st->bind_param('s', $like); $st->execute();
$barang = $st->get_result();

$cartRows = []; $subtotal = 0;
if ($_SESSION['cart']) {
    $ids = implode(',', array_map('intval', array_keys($_SESSION['cart'])));
    $r = $db->query("SELECT id_barang, nama_barang, harga FROM barang WHERE id_barang IN ($ids)");
    while ($b = $r->fetch_assoc()) {
        $b['qty'] = $_SESSION['cart'][$b['id_barang']];
        $b['sub'] = $b['qty'] * $b['harga'];
        $subtotal += $b['sub'];
        $cartRows[] = $b;
    }
}

$page = 'transaksi'; $title = 'Transaksi Penjualan';
require __DIR__ . '/includes/header.php';
?>
<div class="page-title"><h1>Transaksi Penjualan</h1></div>

<form class="search" method="get">
  <div class="input-icon"><i class="bi bi-search"></i><input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari barang..." autofocus></div>
  <button class="btn">Cari</button>
</form>

<div class="pos">
  <div class="table-wrap"><table>
    <thead><tr><th>No</th><th>Nama Barang</th><th>Harga</th><th>Stok</th><th></th></tr></thead><tbody>
    <?php if ($barang->num_rows === 0): ?><tr><td colspan="5" class="empty">Barang tidak ditemukan.</td></tr><?php endif; ?>
    <?php $no = 0; while ($b = $barang->fetch_assoc()): $no++; ?>
      <tr><td><?= $no ?></td><td><?= e($b['nama_barang']) ?></td><td><?= rupiah($b['harga']) ?></td>
        <td class="<?= $b['stok'] <= 5 ? 'text-red' : '' ?>"><?= $b['stok'] ?></td>
        <td><form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
          <input type="hidden" name="id_barang" value="<?= $b['id_barang'] ?>"><input type="hidden" name="q" value="<?= e($q) ?>">
          <button class="btn btn-sm btn-plus" <?= $b['stok'] < 1 ? 'disabled' : '' ?>><i class="bi bi-plus-lg"></i></button></form></td></tr>
    <?php endwhile; ?></tbody></table></div>

  <div class="card"><h3>Keranjang</h3>
    <table><thead><tr><th>Nama Barang</th><th>Jml</th><th class="num">Harga</th><th class="num">Subtotal</th><th></th></tr></thead><tbody>
    <?php if (!$cartRows): ?><tr><td colspan="5" class="empty">Belum ada barang di keranjang.</td></tr><?php endif; ?>
    <?php foreach ($cartRows as $c): ?>
      <tr><td><?= e($c['nama_barang']) ?></td>
        <td><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="kurang"><input type="hidden" name="id_barang" value="<?= $c['id_barang'] ?>"><input type="hidden" name="q" value="<?= e($q) ?>">
          <button class="btn-icon" title="Kurangi">&minus;</button></form><?= $c['qty'] ?></td>
        <td class="num"><?= rupiah($c['harga']) ?></td><td class="num"><?= rupiah($c['sub']) ?></td>
        <td><form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_barang" value="<?= $c['id_barang'] ?>"><input type="hidden" name="q" value="<?= e($q) ?>">
          <button class="btn-icon del" title="Hapus"><i class="bi bi-trash"></i></button></form></td></tr>
    <?php endforeach; ?></tbody></table>

    <form method="post" id="payForm" class="cart-total"><?= csrf_field() ?><input type="hidden" name="aksi" value="bayar">
      <div class="line"><span>Subtotal</span><strong id="subtotal" data-v="<?= $subtotal ?>"><?= rupiah($subtotal) ?></strong></div>
      <div class="line"><span>Diskon (Rp)</span><input type="number" name="diskon" id="diskon" min="0" value="0"></div>
      <div class="line grand"><span>Total</span><span id="total"><?= rupiah($subtotal) ?></span></div>
      <div class="line"><span>Bayar</span><input type="number" name="bayar" id="bayar" min="0" placeholder="0"></div>
      <div class="line"><span>Kembalian</span><input type="text" id="kembali" value="Rp 0" readonly></div>
      <button class="btn btn-primary btn-block" id="btnBayar" style="margin-top:10px" <?= $cartRows ? '' : 'disabled' ?>><i class="bi bi-printer"></i> Proses Pembayaran</button>
    </form>
    <?php if ($cartRows): ?>
    <form method="post" style="margin-top:8px" onsubmit="return confirm('Kosongkan keranjang?')"><?= csrf_field() ?>
      <input type="hidden" name="aksi" value="kosongkan"><input type="hidden" name="q" value="<?= e($q) ?>">
      <button class="btn btn-block btn-sm">Kosongkan Keranjang</button></form>
    <?php endif; ?>
  </div>
</div>

<script>
const sub = +document.getElementById('subtotal').dataset.v;
const dEl = document.getElementById('diskon'), bEl = document.getElementById('bayar');
const rp = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
dEl.value = sessionStorage.getItem('pos_diskon') || 0;       // simpan input saat halaman reload (tambah/hapus item)
bEl.value = sessionStorage.getItem('pos_bayar') || '';
function hitung() {
  const diskon = Math.min(Math.max(+dEl.value || 0, 0), sub);
  const total = sub - diskon, bayar = +bEl.value || 0;
  document.getElementById('total').textContent = rp(total);
  document.getElementById('kembali').value = rp(Math.max(bayar - total, 0));
  document.getElementById('btnBayar').disabled = sub <= 0 || bayar < total;
  sessionStorage.setItem('pos_diskon', dEl.value); sessionStorage.setItem('pos_bayar', bEl.value);
}
dEl.addEventListener('input', hitung); bEl.addEventListener('input', hitung); hitung();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
