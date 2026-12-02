<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['admin', 'owner']);

$valid = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
$from = $valid($_GET['dari'] ?? '') ? $_GET['dari'] : date('Y-m-01');
$to   = $valid($_GET['sampai'] ?? '') ? $_GET['sampai'] : date('Y-m-t');
if ($from > $to) [$from, $to] = [$to, $from];
if (strtotime($to) - strtotime($from) > 92 * 86400) $to = date('Y-m-d', strtotime($from . ' +92 day'));
$toEnd = date('Y-m-d', strtotime($to . ' +1 day'));

$st = $db->prepare('SELECT COALESCE(SUM(total),0) s, COUNT(*) c FROM transaksi WHERE tanggal >= ? AND tanggal < ?');
$st->bind_param('ss', $from, $toEnd); $st->execute();
$sum = $st->get_result()->fetch_assoc();
$avg = $sum['c'] > 0 ? $sum['s'] / $sum['c'] : 0;

$st = $db->prepare('SELECT DATE(tanggal) d, SUM(total) s FROM transaksi WHERE tanggal >= ? AND tanggal < ? GROUP BY DATE(tanggal)');
$st->bind_param('ss', $from, $toEnd); $st->execute();
$map = [];
foreach ($st->get_result() as $r) $map[$r['d']] = (float)$r['s'];
$labels = $values = [];
for ($t = strtotime($from); $t <= strtotime($to); $t += 86400) {
    $labels[] = date('d/m', $t); $values[] = $map[date('Y-m-d', $t)] ?? 0;
}

$st = $db->prepare('SELECT b.nama_barang, SUM(d.jumlah) jml FROM detail_transaksi d
    JOIN transaksi t ON t.id_transaksi=d.id_transaksi JOIN barang b ON b.id_barang=d.id_barang
    WHERE t.tanggal >= ? AND t.tanggal < ? GROUP BY b.id_barang ORDER BY jml DESC LIMIT 5');
$st->bind_param('ss', $from, $toEnd); $st->execute();
$terlaris = $st->get_result();

$st = $db->prepare('SELECT t.id_transaksi, t.tanggal, t.total, u.nama_lengkap FROM transaksi t JOIN users u ON u.id_user=t.id_user
    WHERE t.tanggal >= ? AND t.tanggal < ? ORDER BY t.tanggal DESC LIMIT 50');
$st->bind_param('ss', $from, $toEnd); $st->execute();
$trx = $st->get_result();

$page = 'laporan'; $title = 'Laporan Penjualan';
require __DIR__ . '/includes/header.php';
?>
<div class="page-title"><h1>Laporan Penjualan</h1></div>

<form method="get" class="search" style="align-items:center">
  <input type="date" name="dari" value="<?= e($from) ?>" style="max-width:180px"> <span>-</span>
  <input type="date" name="sampai" value="<?= e($to) ?>" style="max-width:180px">
  <button class="btn btn-primary">Lihat Laporan</button>
</form>

<div class="grid grid-3">
  <div class="card stat"><span class="label">Total Penjualan</span><span class="value"><?= rupiah($sum['s']) ?></span></div>
  <div class="card stat"><span class="label">Jumlah Transaksi</span><span class="value"><?= $sum['c'] ?></span></div>
  <div class="card stat"><span class="label">Rata-rata per Transaksi</span><span class="value"><?= rupiah($avg) ?></span></div>
</div>

<div class="grid grid-2-1" style="margin-top:14px">
  <div class="card"><h3>Grafik Penjualan</h3><div class="chart-box"><canvas id="chart"></canvas></div></div>
  <div class="card"><h3>Produk Terlaris</h3>
    <table><thead><tr><th>Nama Barang</th><th class="num">Jumlah</th></tr></thead><tbody>
    <?php if ($terlaris->num_rows === 0): ?><tr><td colspan="2" class="muted">Belum ada penjualan.</td></tr><?php endif; ?>
    <?php while ($p = $terlaris->fetch_assoc()): ?><tr><td><?= e($p['nama_barang']) ?></td><td class="num"><?= $p['jml'] ?></td></tr><?php endwhile; ?>
    </tbody></table></div>
</div>

<h3 style="margin:18px 0 10px">Riwayat Transaksi</h3>
<div class="table-wrap"><table>
  <thead><tr><th>No. Struk</th><th>Tanggal</th><th>Kasir</th><th class="num">Total</th><th></th></tr></thead><tbody>
  <?php if ($trx->num_rows === 0): ?><tr><td colspan="5" class="empty">Tidak ada transaksi pada periode ini.</td></tr><?php endif; ?>
  <?php while ($r = $trx->fetch_assoc()): ?>
    <tr><td>#<?= str_pad($r['id_transaksi'], 5, '0', STR_PAD_LEFT) ?></td><td><?= date('d/m/Y H:i', strtotime($r['tanggal'])) ?></td>
      <td><?= e($r['nama_lengkap']) ?></td><td class="num"><?= rupiah($r['total']) ?></td>
      <td><a class="btn btn-sm" href="struk.php?id=<?= $r['id_transaksi'] ?>">Struk</a></td></tr>
  <?php endwhile; ?></tbody></table></div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chart'), {
  type: 'bar',
  data: { labels: <?= json_encode($labels) ?>, datasets: [{ data: <?= json_encode($values) ?>, backgroundColor: '#2563eb', borderRadius: 4 }] },
  options: { maintainAspectRatio: false, plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true, ticks: { callback: v => v >= 1e6 ? (v/1e6)+'M' : (v >= 1e3 ? (v/1e3)+'K' : v) } } } }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
