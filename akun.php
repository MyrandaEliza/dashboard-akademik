<?php
require_once 'includes/functions.php';
require_role('kepala_sekolah');
$pageTitle = 'Akun Wali Kelas'; $active = 'akun';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = $_POST['aksi'] ?? '';
    try {
        if ($a === 'simpan') {
            $id = (int)($_POST['id'] ?? 0); $nm = trim($_POST['nama'] ?? ''); $un = trim($_POST['username'] ?? ''); $pw = $_POST['password'] ?? ''; $st = $_POST['status'] ?? 'aktif';
            if ($nm === '' || $un === '' || !in_array($st, ['aktif', 'nonaktif'], true)) throw new RuntimeException('Nama dan username wajib diisi.');
            if (!$id && strlen($pw) < 6) throw new RuntimeException('Password minimal 6 karakter.');
            if ($pw !== '' && strlen($pw) < 6) throw new RuntimeException('Password minimal 6 karakter.');
            if ($id) {
                x("UPDATE users SET nama=?,username=?,status=? WHERE id_user=? AND role='wali_kelas'", [$nm, $un, $st, $id]);
                if ($pw !== '') x("UPDATE users SET password=? WHERE id_user=? AND role='wali_kelas'", [password_hash($pw, PASSWORD_DEFAULT), $id]);
            } else x("INSERT INTO users (nama,username,password,role,status) VALUES (?,?,?,'wali_kelas',?)", [$nm, $un, password_hash($pw, PASSWORD_DEFAULT), $st]);
            flash('ok', 'Akun wali kelas disimpan.');
        } elseif ($a === 'hapus') { x("DELETE FROM users WHERE id_user=? AND role='wali_kelas'", [(int)($_POST['id'] ?? 0)]); flash('ok', 'Akun dihapus.'); }
    } catch (PDOException $ex) { flash('err', $ex->getCode() === '23000' ? 'Username sudah digunakan.' : 'Gagal menyimpan data.'); }
    catch (RuntimeException $ex) { flash('err', $ex->getMessage()); }
    redirect('akun.php');
}
$edit = !empty($_GET['edit']) ? q1("SELECT * FROM users WHERE id_user=? AND role='wali_kelas'", [(int)$_GET['edit']]) : null;
$rows = q("SELECT u.*,k.nama_kelas FROM users u LEFT JOIN kelas k ON k.id_user=u.id_user WHERE u.role='wali_kelas' ORDER BY u.nama");
include 'includes/header.php';
?>
<div class="grid g21">
  <div class="card"><table><tr><th>No</th><th>Nama</th><th>Username</th><th>Kelas</th><th>Status</th><th>Aksi</th></tr>
  <?php foreach ($rows as $i => $r): ?><tr><td><?= $i + 1 ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['username']) ?></td><td><?= e($r['nama_kelas'] ?? '-') ?></td>
    <td><span class="badge <?= $r['status'] === 'aktif' ? '' : 'off' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
    <td class="act"><a class="btn sec sm" href="?edit=<?= $r['id_user'] ?>">Ubah</a>
    <form method="post" data-confirm="Hapus akun ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id_user'] ?>"><button class="btn danger sm">Hapus</button></form></td></tr>
  <?php endforeach; ?></table></div>
  <div class="card"><h3><?= $edit ? 'Ubah' : 'Tambah' ?> Akun</h3>
    <form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= (int)($edit['id_user'] ?? 0) ?>">
      <label>Nama</label><input name="nama" required value="<?= e($edit['nama'] ?? '') ?>">
      <label>Username</label><input name="username" required value="<?= e($edit['username'] ?? '') ?>">
      <label>Password <?= $edit ? '(kosongkan jika tidak diubah)' : '' ?></label><input type="password" name="password" <?= $edit ? '' : 'required' ?>>
      <label>Status</label><select name="status"><?= opts(['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'], $edit['status'] ?? 'aktif') ?></select>
      <div style="margin-top:16px;display:flex;gap:8px"><button class="btn">Simpan</button><?php if ($edit): ?><a class="btn sec" href="akun.php">Batal</a><?php endif; ?></div></form></div>
</div>
<?php include 'includes/footer.php'; ?>
