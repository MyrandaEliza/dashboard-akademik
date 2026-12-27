<?php
require_once 'includes/functions.php';
require_login();
$ks = current_user()['role'] === 'kepala_sekolah';
$pageTitle = 'Mata Pelajaran'; $active = 'mapel';
if ($ks && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = $_POST['aksi'] ?? '';
    try {
        if ($a === 'simpan') {
            $id = (int)($_POST['id'] ?? 0); $nm = trim($_POST['nama_mapel'] ?? '');
            if ($nm === '') throw new RuntimeException('Nama mata pelajaran wajib diisi.');
            if ($id) x('UPDATE mata_pelajaran SET nama_mapel=? WHERE id_mapel=?', [$nm, $id]); else x('INSERT INTO mata_pelajaran (nama_mapel) VALUES (?)', [$nm]);
            flash('ok', 'Mata pelajaran disimpan.');
        } elseif ($a === 'hapus') { x('DELETE FROM mata_pelajaran WHERE id_mapel=?', [(int)($_POST['id'] ?? 0)]); flash('ok', 'Mata pelajaran dihapus.'); }
    } catch (PDOException $ex) { flash('err', $ex->getCode() === '23000' ? 'Mata pelajaran masih dipakai pada data nilai, tidak dapat dihapus.' : 'Gagal menyimpan data.'); }
    catch (RuntimeException $ex) { flash('err', $ex->getMessage()); }
    redirect('mapel.php');
}
$edit = $ks && !empty($_GET['edit']) ? q1('SELECT * FROM mata_pelajaran WHERE id_mapel=?', [(int)$_GET['edit']]) : null;
$rows = q('SELECT * FROM mata_pelajaran ORDER BY id_mapel');
include 'includes/header.php';
?>
<div class="grid <?= $ks ? 'g21' : '' ?>">
  <div class="card"><table><tr><th>No</th><th>Nama Mata Pelajaran</th><?php if ($ks): ?><th>Aksi</th><?php endif; ?></tr>
  <?php foreach ($rows as $i => $r): ?><tr><td><?= $i + 1 ?></td><td><?= e($r['nama_mapel']) ?></td>
    <?php if ($ks): ?><td class="act"><a class="btn sec sm" href="?edit=<?= $r['id_mapel'] ?>">Ubah</a>
    <form method="post" data-confirm="Hapus mata pelajaran ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id_mapel'] ?>"><button class="btn danger sm">Hapus</button></form></td><?php endif; ?></tr>
  <?php endforeach; ?></table></div>
  <?php if ($ks): ?><div class="card"><h3><?= $edit ? 'Ubah' : 'Tambah' ?> Mata Pelajaran</h3>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= (int)($edit['id_mapel'] ?? 0) ?>">
      <label>Nama Mata Pelajaran</label><input name="nama_mapel" required value="<?= e($edit['nama_mapel'] ?? '') ?>">
      <div style="margin-top:16px;display:flex;gap:8px"><button class="btn">Simpan</button><?php if ($edit): ?><a class="btn sec" href="mapel.php">Batal</a><?php endif; ?></div></form></div><?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
