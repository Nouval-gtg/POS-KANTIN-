<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['admin']);
$me = (int)$_SESSION['user']['id_user'];
$roles = ['admin', 'owner', 'kasir'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $aksi = $_POST['aksi'] ?? '';
        if ($aksi === 'simpan') {
            $id = (int)($_POST['id_user'] ?? 0);
            $nama = trim($_POST['nama_lengkap']);
            $username = trim($_POST['username']);
            $role = $_POST['role'] ?? '';
            $pass = $_POST['password'] ?? '';
            if ($nama === '' || $username === '' || !in_array($role, $roles, true)) throw new Exception('Data pengguna belum lengkap.');
            if ($id === 0 && strlen($pass) < 6) throw new Exception('Password minimal 6 karakter.');
            if ($id > 0 && $pass !== '' && strlen($pass) < 6) throw new Exception('Password minimal 6 karakter.');
            if ($id === $me && $role !== 'admin') throw new Exception('Anda tidak bisa mengubah role akun Anda sendiri.');

            if ($id > 0) {
                if ($pass !== '') {
                    $hash = password_hash($pass, PASSWORD_DEFAULT);
                    $st = $db->prepare('UPDATE users SET nama_lengkap=?, username=?, role=?, password=? WHERE id_user=?');
                    $st->bind_param('ssssi', $nama, $username, $role, $hash, $id);
                } else {
                    $st = $db->prepare('UPDATE users SET nama_lengkap=?, username=?, role=? WHERE id_user=?');
                    $st->bind_param('sssi', $nama, $username, $role, $id);
                }
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $st = $db->prepare('INSERT INTO users (nama_lengkap, username, role, password) VALUES (?,?,?,?)');
                $st->bind_param('ssss', $nama, $username, $role, $hash);
            }
            $st->execute(); flash('success', 'Pengguna berhasil disimpan.');
        } elseif ($aksi === 'hapus') {
            $id = (int)$_POST['id_user'];
            if ($id === $me) throw new Exception('Anda tidak bisa menghapus akun yang sedang dipakai.');
            $st = $db->prepare('DELETE FROM users WHERE id_user=?');
            $st->bind_param('i', $id); $st->execute();
            flash('success', 'Pengguna berhasil dihapus.');
        }
    } catch (mysqli_sql_exception $ex) {
        $c = $ex->getCode();
        flash('danger', $c == 1062 ? 'Username sudah dipakai.' : ($c == 1451 ? 'Pengguna tidak bisa dihapus karena sudah punya riwayat transaksi.' : 'Kesalahan database.'));
    } catch (Exception $ex) { flash('danger', $ex->getMessage()); }
    redirect('pengguna.php');
}

$rows = $db->query('SELECT id_user, nama_lengkap, username, role FROM users ORDER BY id_user');
$page = 'pengguna'; $title = 'Data Pengguna';
require __DIR__ . '/includes/header.php';
?>
<div class="page-title"><h1>Data Pengguna</h1>
  <button class="btn btn-primary" onclick="openForm()"><i class="bi bi-plus-lg"></i> Tambah Pengguna</button></div>

<div class="table-wrap"><table>
  <thead><tr><th>No</th><th>Nama</th><th>Username</th><th>Role</th><th>Aksi</th></tr></thead><tbody>
  <?php $no = 0; while ($r = $rows->fetch_assoc()): $no++; ?>
    <tr><td><?= $no ?></td><td><?= e($r['nama_lengkap']) ?></td><td><?= e($r['username']) ?></td>
      <td><span class="badge <?= e($r['role']) ?>"><?= e($r['role']) ?></span></td>
      <td>
        <button class="btn-icon edit" onclick='openForm(<?= json_encode(["id" => $r["id_user"], "nama" => $r["nama_lengkap"], "user" => $r["username"], "role" => $r["role"]], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button>
        <?php if ((int)$r['id_user'] !== $me): ?>
        <form method="post" style="display:inline" onsubmit="return confirm('Hapus pengguna ini?')"><?= csrf_field() ?>
          <input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_user" value="<?= $r['id_user'] ?>">
          <button class="btn-icon del"><i class="bi bi-trash"></i></button></form>
        <?php endif; ?></td></tr>
  <?php endwhile; ?></tbody></table></div>

<div class="modal" id="modal"><div class="modal-box"><h3 id="mTitle">Tambah Pengguna</h3>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_user" id="fId" value="0">
    <label class="field">Nama Lengkap<input type="text" name="nama_lengkap" id="fNama" required></label>
    <label class="field">Username<input type="text" name="username" id="fUser" required></label>
    <label class="field">Role<select name="role" id="fRole"><?php foreach ($roles as $ro): ?><option value="<?= $ro ?>"><?= ucfirst($ro) ?></option><?php endforeach; ?></select></label>
    <label class="field">Password <span class="muted" id="hint"></span><input type="password" name="password" id="fPass" autocomplete="new-password"></label>
    <div class="modal-actions"><button type="button" class="btn" onclick="closeForm()">Batal</button><button class="btn btn-primary">Simpan</button></div>
  </form></div></div>
<script>
const m = document.getElementById('modal');
function openForm(d) { d = d || {id: 0, nama: '', user: '', role: 'kasir'};
  mTitle.textContent = d.id ? 'Edit Pengguna' : 'Tambah Pengguna';
  fId.value = d.id; fNama.value = d.nama; fUser.value = d.user; fRole.value = d.role; fPass.value = '';
  fPass.required = !d.id; hint.textContent = d.id ? '(kosongkan jika tidak diubah)' : '(min. 6 karakter)';
  m.classList.add('open'); fNama.focus(); }
function closeForm() { m.classList.remove('open'); }
m.addEventListener('click', e => { if (e.target === m) closeForm(); });
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
