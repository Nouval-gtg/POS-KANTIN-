<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['admin', 'owner']);

function pct($now, $prev) {
    if ($prev <= 0) return $now > 0 ? 100 : 0;
    return round(($now - $prev) / $prev * 100);
}
function delta($p) {
    if ($p === 0) return '<span class="delta muted">0%</span>';
    return $p > 0 ? "<span class='delta text-green'>&uarr; {$p}%</span>" : '<span class="delta text-red">&darr; ' . abs($p) . '%</span>';
}

// 7 hari terakhir vs 7 hari sebelumnya
$cur = $db->query("SELECT COALESCE(SUM(total),0) s, COUNT(*) c FROM transaksi WHERE tanggal >= CURDATE() - INTERVAL 6 DAY")->fetch_assoc();
$prev = $db->query("SELECT COALESCE(SUM(total),0) s, COUNT(*) c FROM transaksi WHERE tanggal >= CURDATE() - INTERVAL 13 DAY AND tanggal < CURDATE() - INTERVAL 6 DAY")->fetch_assoc();
$jmlBarang = $db->query("SELECT COUNT(*) c FROM barang")->fetch_row()[0];
$barangBaru = $db->query("SELECT COUNT(*) c FROM barang WHERE created_at >= CURDATE() - INTERVAL 6 DAY")->fetch_row()[0];
$jmlUser = $db->query("SELECT COUNT(*) c FROM users")->fetch_row()[0];

// Data grafik 7 hari (hari tanpa transaksi = 0)
$hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$map = [];
$r = $db->query("SELECT DATE(tanggal) d, SUM(total) s FROM transaksi WHERE tanggal >= CURDATE() - INTERVAL 6 DAY GROUP BY DATE(tanggal)");
while ($row = $r->fetch_assoc()) $map[$row['d']] = (float)$row['s'];
$labels = $values = [];
for ($i = 6; $i >= 0; $i--) {
    $ts = strtotime("-$i day");
    $labels[] = $hari[(int)date('w', $ts)];
    $values[] = $map[date('Y-m-d', $ts)] ?? 0;
}

$menipis = $db->query("SELECT nama_barang, stok FROM barang WHERE stok <= 5 ORDER BY stok ASC, nama_barang LIMIT 6");

$page = 'dashboard'; $title = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="page-title"><h1>Dashboard</h1></div>

<div class="grid grid-4">
  <div class="card stat"><i class="bi bi-cart"></i><span class="label">Total Penjualan (7 hari)</span>
    <span class="value"><?= rupiah($cur['s']) ?></span><?= delta(pct($cur['s'], $prev['s'])) ?></div>
  <div class="card stat"><i class="bi bi-box-seam"></i><span class="label">Jumlah Barang</span>
    <span class="value"><?= $jmlBarang ?></span><span class="delta text-green">+<?= $barangBaru ?> baru (7 hari)</span></div>
  <div class="card stat"><i class="bi bi-people"></i><span class="label">Total Transaksi (7 hari)</span>
    <span class="value"><?= $cur['c'] ?></span><?= delta(pct($cur['c'], $prev['c'])) ?></div>
  <div class="card stat"><i class="bi bi-person"></i><span class="label">Pengguna Aktif</span>
    <span class="value"><?= $jmlUser ?></span><span class="delta muted">-</span></div>
</div>

<div class="grid grid-2-1" style="margin-top:14px">
  <div class="card"><h3>Grafik Penjualan (7 Hari Terakhir)</h3>
    <div class="chart-box"><canvas id="chart"></canvas></div></div>
  <div class="card"><h3>Stok Menipis</h3>
    <table><thead><tr><th>Nama Barang</th><th class="num">Stok</th></tr></thead><tbody>
    <?php if ($menipis->num_rows === 0): ?><tr><td colspan="2" class="muted">Semua stok aman.</td></tr><?php endif; ?>
    <?php while ($b = $menipis->fetch_assoc()): ?>
      <tr><td><?= e($b['nama_barang']) ?></td><td class="num text-red"><?= $b['stok'] ?></td></tr>
    <?php endwhile; ?></tbody></table></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chart'), {
  type: 'line',
  data: { labels: <?= json_encode($labels) ?>, datasets: [{
    data: <?= json_encode($values) ?>, borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,.12)',
    fill: true, tension: .35, pointRadius: 3 }] },
  options: { maintainAspectRatio: false, plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true, ticks: { callback: v => v >= 1e6 ? (v/1e6)+'M' : (v >= 1e3 ? (v/1e3)+'K' : v) } } } }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
