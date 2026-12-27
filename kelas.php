<?php
require_once 'includes/functions.php';
require_role('kepala_sekolah');
$pageTitle = 'Data Kelas'; $active = 'kelas';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = $_POST['aksi'] ?? '';
    try {
        if ($a === 'simpan') {
            $id = (int)($_POST['id'] ?? 0); $nm = trim($_POST['nama_kelas'] ?? ''); $tg = (int)($_POST['tingkat'] ?? 0);
            if ($nm === '' || $tg < 1 || $tg > 6) throw new RuntimeException('Nama kelas wajib diisi dan tingkat harus 1-6.');
            if ($id) x('UPDATE kelas SET nama_kelas=?,tingkat=? WHERE id_kelas=?', [$nm, $tg, $id]); else x('INSERT INTO kelas (nama_kelas,tingkat) VALUES (?,?)', [$nm, $tg]);
            flash('ok', 'Data kelas disimpan.');
        } elseif ($a === 'hapus') { x('DELETE FROM kelas WHERE id_kelas=?', [(int)($_POST['id'] ?? 0)]); flash('ok', 'Kelas dihapus.'); }
    } catch (PDOException $ex) { flash('err', $ex->getCode() === '23000' ? 'Kelas masih memiliki siswa, tidak dapat dihapus.' : 'Gagal menyimpan data.'); }
    catch (RuntimeException $ex) { flash('err', $ex->getMessage()); }
    redirect('kelas.php');
}
$edit = !empty($_GET['edit']) ? q1('SELECT * FROM kelas WHERE id_kelas=?', [(int)$_GET['edit']]) : null;
$rows = q('SELECT k.*,u.nama wali,(SELECT COUNT(*) FROM siswa s WHERE s.id_kelas=k.id_kelas) jml FROM kelas k LEFT JOIN users u ON u.id_user=k.id_user ORDER BY k.tingkat');
include 'includes/header.php';
?>
<div class="grid g21">
  <div class="card"><table><tr><th>No</th><th>Nama Kelas</th><th>Tingkat</th><th>Wali Kelas</th><th>Siswa</th><th>Aksi</th></tr>
  <?php foreach ($rows as $i => $r): ?><tr><td><?= $i + 1 ?></td><td><?= e($r['nama_kelas']) ?></td><td><?= $r['tingkat'] ?></td><td><?= e($r['wali'] ?? '-') ?></td><td><?= $r['jml'] ?></td>
    <td class="act"><a class="btn sec sm" href="?edit=<?= $r['id_kelas'] ?>">Ubah</a>
    <form method="post" data-confirm="Hapus kelas ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id_kelas'] ?>"><button class="btn danger sm">Hapus</button></form></td></tr>
  <?php endforeach; ?></table></div>
  <div class="card"><h3><?= $edit ? 'Ubah' : 'Tambah' ?> Kelas</h3>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= (int)($edit['id_kelas'] ?? 0) ?>">
      <label>Nama Kelas</label><input name="nama_kelas" required placeholder="Kelas 1" value="<?= e($edit['nama_kelas'] ?? '') ?>">
      <label>Tingkat</label><select name="tingkat"><?= opts(array_combine(range(1, 6), range(1, 6)), $edit['tingkat'] ?? 1) ?></select>
      <p class="note">Wali kelas diatur pada menu Penugasan Kelas.</p>
      <div style="margin-top:12px;display:flex;gap:8px"><button class="btn">Simpan</button><?php if ($edit): ?><a class="btn sec" href="kelas.php">Batal</a><?php endif; ?></div></form></div>
</div>
<?php include 'includes/footer.php'; ?>
