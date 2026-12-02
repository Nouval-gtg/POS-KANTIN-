<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/koneksi.php';

if (!empty($_SESSION['user'])) redirect(home_for($_SESSION['user']['role']));

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $st = $db->prepare('SELECT id_user, username, password, role, nama_lengkap FROM users WHERE username = ?');
    $st->bind_param('s', $username);
    $st->execute();
    $user = $st->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        unset($user['password']);
        $_SESSION['user'] = $user;
        if (!empty($_POST['remember'])) {          // "Ingat saya": cookie sesi 7 hari
            setcookie(session_name(), session_id(), time() + 7 * 86400, '/', '', false, true);
        }
        redirect(home_for($user['role']));         // redirect sesuai role
    }
    $error = 'Login gagal. Username atau password salah.';
}
$msg = '';
if (!empty($_SESSION['flash'])) { $msg = $_SESSION['flash'][1]; unset($_SESSION['flash']); }
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login - POS Kantin Digital</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
  <div class="login-card">
    <div class="login-logo"><i class="bi bi-shop"></i></div>
    <h2>POS Kantin Digital</h2>
    <p class="muted">Masuk ke akun Anda untuk melanjutkan</p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <?php if ($msg && !$error): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
      <div class="input-icon"><i class="bi bi-envelope"></i>
        <input type="text" name="username" placeholder="Username" value="<?= e($_POST['username'] ?? '') ?>" required autofocus></div>
      <div class="input-icon"><i class="bi bi-lock"></i>
        <input type="password" name="password" placeholder="Password" required></div>
      <div class="row-between">
        <label class="check"><input type="checkbox" name="remember"> Ingat saya</label>
        <a href="#" class="link" onclick="alert('Hubungi admin untuk mereset password Anda.');return false;">Lupa password?</a>
      </div>
      <button class="btn btn-primary btn-block" type="submit">Login</button>
    </form>
  </div>
</body>
</html>
