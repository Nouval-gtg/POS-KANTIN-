<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['admin', 'owner']);
$canEdit = $_SESSION['user']['role'] === 'admin';   // owner hanya melihat

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canEdit) { http_response_code(403); die('Akses ditolak.'); }
    csrf_check();
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'simpan') {
            $id = (int)($_POST['id_barang'] ?? 0);
            $kat = (int)$_POST['id_kategori'];
            $nama = trim($_POST['nama_barang']);
            $harga = max(0, (float)$_POST['harga']);
            $stok = max(0, (int)$_POST['stok']);
            if ($nama === '' || $kat <= 0) throw new Exception('Nama barang dan kategori wajib diisi.');
            if ($id > 0) {
                $st = $db->prepare('UPDATE barang SET id_kategori=?, nama_barang=?, harga=?, stok=? WHERE id_barang=?');
                $st->bind_param('isdii', $kat, $nama, $harga, $stok, $id);
                $st->execute(); flash('success', 'Barang berhasil diperbarui.');
            } else {
                $st = $db->prepare('INSERT INTO barang (id_kategori, nama_barang, harga, stok) VALUES (?,?,?,?)');
                $st->bind_param('isdi', $kat, $nama, $harga, $stok);
                $st->execute(); flash('success', 'Barang berhasil ditambahkan.');
            }
        } elseif ($aksi === 'hapus') {
            $id = (int)$_POST['id_barang'];
            $st = $db->prepare('DELETE FROM barang WHERE id_barang=?');
            $st->bind_param('i', $id);
            $st->execute(); flash('success', 'Barang berhasil dihapus.');
        }
    } catch (mysqli_sql_exception $ex) {
        flash('danger', $ex->getCode() == 1451 ? 'Barang tidak bisa dihapus karena sudah dipakai di transaksi.' : 'Kesalahan database.');
    } catch (Exception $ex) {
        flash('danger', $ex->getMessage());
    }
    redirect('barang.php?' . http_build_query(['q' => $_GET['q'] ?? '', 'page' => $_GET['page'] ?? 1]));
}

$q = trim($_GET['q'] ?? '');
$perPage = 10;
$pg = max(1, (int)($_GET['page'] ?? 1));
$like = "%$q%";

$st = $db->prepare('SELECT COUNT(*) FROM barang b WHERE b.nama_barang LIKE ?');
$st->bind_param('s', $like); $st->execute();
$total = $st->get_result()->fetch_row()[0];
$pages = max(1, (int)ceil($total / $perPage));
$pg = min($pg, $pages);
$off = ($pg - 1) * $perPage;

$st = $db->prepare('SELECT b.*, k.nama_kategori FROM barang b JOIN kategori k ON k.id_kategori=b.id_kategori
                    WHERE b.nama_barang LIKE ? ORDER BY b.id_barang LIMIT ? OFFSET ?');
$st->bind_param('sii', $like, $perPage, $off); $st->execute();
$rows = $st->get_result();
$kategori = $db->query('SELECT * FROM kategori ORDER BY nama_kategori')->fetch_all(MYSQLI_ASSOC);

$page = 'barang'; $title = 'Data Barang';
require __DIR__ . '/includes/header.php';
?>
<div class="page-title"><h1>Data Barang</h1>
  <?php if ($canEdit): ?><button class="btn btn-primary" onclick="openForm()"><i class="bi bi-plus-lg"></i> Tambah Barang</button><?php endif; ?>
</div>

<form class="search" method="get">
  <div class="input-icon"><i class="bi bi-search"></i><input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari barang..."></div>
  <button class="btn">Cari</button>
</form>

<div class="table-wrap"><table>
  <thead><tr><th>No</th><th>Nama Barang</th><th>Kategori</th><th>Harga</th><th>Stok</th><?php if ($canEdit): ?><th>Aksi</th><?php endif; ?></tr></thead>
  <tbody>
  <?php if ($total === 0): ?><tr><td colspan="6" class="empty">Belum ada data barang.</td></tr><?php endif; ?>
  <?php $no = $off; while ($b = $rows->fetch_assoc()): $no++; ?>
    <tr>
      <td><?= $no ?></td><td><?= e($b['nama_barang']) ?></td><td><?= e($b['nama_kategori']) ?></td>
      <td><?= rupiah($b['harga']) ?></td>
      <td class="<?= $b['stok'] <= 5 ? 'text-red' : '' ?>"><?= $b['stok'] ?></td>
      <?php if ($canEdit): ?><td>
        <button class="btn-icon edit" title="Edit" onclick='openForm(<?= json_encode([
            "id" => $b["id_barang"], "kat" => $b["id_kategori"], "nama" => $b["nama_barang"],
            "harga" => (int)$b["harga"], "stok" => $b["stok"]], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button>
        <form method="post" style="display:inline" onsubmit="return confirm('Hapus barang ini?')">
          <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_barang" value="<?= $b['id_barang'] ?>">
          <button class="btn-icon del" title="Hapus"><i class="bi bi-trash"></i></button></form>
      </td><?php endif; ?>
    </tr>
  <?php endwhile; ?>
  </tbody></table></div>

<?php if ($pages > 1): ?><div class="pagination">
  <?php if ($pg > 1): ?><a href="?q=<?= urlencode($q) ?>&page=<?= $pg - 1 ?>">&lsaquo;</a><?php endif; ?>
  <?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $pg ? 'on' : '' ?>" href="?q=<?= urlencode($q) ?>&page=<?= $i ?>"><?= $i ?></a><?php endfor; ?>
  <?php if ($pg < $pages): ?><a href="?q=<?= urlencode($q) ?>&page=<?= $pg + 1 ?>">&rsaquo;</a><?php endif; ?>
</div><?php endif; ?>

<?php if ($canEdit): ?>
<div class="modal" id="modal"><div class="modal-box">
  <h3 id="mTitle">Tambah Barang</h3>
  <form method="post"><?= csrf_field() ?>
    <input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_barang" id="fId" value="0">
    <label class="field">Nama Barang<input type="text" name="nama_barang" id="fNama" required></label>
    <label class="field">Kategori<select name="id_kategori" id="fKat" required>
      <?php foreach ($kategori as $k): ?><option value="<?= $k['id_kategori'] ?>"><?= e($k['nama_kategori']) ?></option><?php endforeach; ?>
    </select></label>
    <label class="field">Harga (Rp)<input type="number" name="harga" id="fHarga" min="0" step="100" required></label>
    <label class="field">Stok<input type="number" name="stok" id="fStok" min="0" required></label>
    <div class="modal-actions"><button type="button" class="btn" onclick="closeForm()">Batal</button><button class="btn btn-primary">Simpan</button></div>
  </form></div></div>
<script>
const m = document.getElementById('modal');
function openForm(d) {
  d = d || {id: 0, kat: '', nama: '', harga: '', stok: ''};
  document.getElementById('mTitle').textContent = d.id ? 'Edit Barang' : 'Tambah Barang';
  fId.value = d.id; fNama.value = d.nama; fHarga.value = d.harga; fStok.value = d.stok;
  if (d.kat) fKat.value = d.kat;
  m.classList.add('open'); fNama.focus();
}
function closeForm() { m.classList.remove('open'); }
m.addEventListener('click', e => { if (e.target === m) closeForm(); });
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
