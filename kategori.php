<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['admin', 'owner']);
$canEdit = $_SESSION['user']['role'] === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canEdit) { http_response_code(403); die('Akses ditolak.'); }
    csrf_check();
    try {
        $aksi = $_POST['aksi'] ?? '';
        if ($aksi === 'simpan') {
            $id = (int)($_POST['id_kategori'] ?? 0);
            $nama = trim($_POST['nama_kategori']);
            if ($nama === '') throw new Exception('Nama kategori wajib diisi.');
            if ($id > 0) {
                $st = $db->prepare('UPDATE kategori SET nama_kategori=? WHERE id_kategori=?');
                $st->bind_param('si', $nama, $id);
            } else {
                $st = $db->prepare('INSERT INTO kategori (nama_kategori) VALUES (?)');
                $st->bind_param('s', $nama);
            }
            $st->execute(); flash('success', 'Kategori berhasil disimpan.');
        } elseif ($aksi === 'hapus') {
            $id = (int)$_POST['id_kategori'];
            $st = $db->prepare('DELETE FROM kategori WHERE id_kategori=?');
            $st->bind_param('i', $id); $st->execute();
            flash('success', 'Kategori berhasil dihapus.');
        }
    } catch (mysqli_sql_exception $ex) {
        flash('danger', $ex->getCode() == 1451 ? 'Kategori tidak bisa dihapus karena masih dipakai oleh barang.' : 'Kesalahan database.');
    } catch (Exception $ex) { flash('danger', $ex->getMessage()); }
    redirect('kategori.php');
}

$rows = $db->query('SELECT k.*, COUNT(b.id_barang) jml FROM kategori k LEFT JOIN barang b ON b.id_kategori=k.id_kategori
                    GROUP BY k.id_kategori ORDER BY k.nama_kategori');
$page = 'kategori'; $title = 'Kategori';
require __DIR__ . '/includes/header.php';
?>
<div class="page-title"><h1>Kategori Barang</h1>
  <?php if ($canEdit): ?><button class="btn btn-primary" onclick="openForm()"><i class="bi bi-plus-lg"></i> Tambah Kategori</button><?php endif; ?></div>

<div class="table-wrap"><table>
  <thead><tr><th>No</th><th>Nama Kategori</th><th>Jumlah Barang</th><?php if ($canEdit): ?><th>Aksi</th><?php endif; ?></tr></thead><tbody>
  <?php if ($rows->num_rows === 0): ?><tr><td colspan="4" class="empty">Belum ada kategori.</td></tr><?php endif; ?>
  <?php $no = 0; while ($k = $rows->fetch_assoc()): $no++; ?>
    <tr><td><?= $no ?></td><td><?= e($k['nama_kategori']) ?></td><td><?= $k['jml'] ?></td>
    <?php if ($canEdit): ?><td>
      <button class="btn-icon edit" onclick='openForm(<?= json_encode(["id" => $k["id_kategori"], "nama" => $k["nama_kategori"]], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button>
      <form method="post" style="display:inline" onsubmit="return confirm('Hapus kategori ini?')"><?= csrf_field() ?>
        <input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_kategori" value="<?= $k['id_kategori'] ?>">
        <button class="btn-icon del"><i class="bi bi-trash"></i></button></form></td><?php endif; ?></tr>
  <?php endwhile; ?></tbody></table></div>

<?php if ($canEdit): ?>
<div class="modal" id="modal"><div class="modal-box"><h3 id="mTitle">Tambah Kategori</h3>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_kategori" id="fId" value="0">
    <label class="field">Nama Kategori<input type="text" name="nama_kategori" id="fNama" required></label>
    <div class="modal-actions"><button type="button" class="btn" onclick="closeForm()">Batal</button><button class="btn btn-primary">Simpan</button></div>
  </form></div></div>
<script>
const m = document.getElementById('modal');
function openForm(d) { d = d || {id: 0, nama: ''};
  mTitle.textContent = d.id ? 'Edit Kategori' : 'Tambah Kategori'; fId.value = d.id; fNama.value = d.nama;
  m.classList.add('open'); fNama.focus(); }
function closeForm() { m.classList.remove('open'); }
m.addEventListener('click', e => { if (e.target === m) closeForm(); });
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
