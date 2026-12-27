<?php
require_once 'includes/functions.php';
if (current_user()) redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $un = trim($_POST['username'] ?? ''); $pw = $_POST['password'] ?? '';
    $u = q1('SELECT * FROM users WHERE username=?', [$un]);
    if ($u && $u['status'] === 'aktif' && password_verify($pw, $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id_user' => (int)$u['id_user'], 'nama' => $u['nama'], 'role' => $u['role']];
        redirect('dashboard.php');
    }
    $error = $u && $u['status'] !== 'aktif' ? 'Akun Anda dinonaktifkan.' : 'Username atau password salah.';
}
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login - Dashboard Evaluasi Akademik</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body>
<div class="login-wrap">
  <div class="login-left"><div class="logo">SD</div><h2>Dashboard Evaluasi<br>Akademik Siswa</h2><p>SD Negeri Bulakrejo 01</p></div>
  <div class="login-right"><div class="login-box">
    <h3>Login</h3><p class="note">Masuk sebagai Wali Kelas atau Kepala Sekolah.</p>
    <?php if ($error): ?><div class="alert err" style="margin-top:12px"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
      <?= csrf_field() ?>
      <label>Username</label><input name="username" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
      <label>Password</label><input type="password" name="password" required>
      <button class="btn" style="width:100%;margin-top:18px">Masuk</button>
    </form>
  </div></div>
</div>
</body></html>
