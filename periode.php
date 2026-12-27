<?php
require_once 'includes/functions.php';
require_login();
$ks = current_user()['role'] === 'kepala_sekolah';
$pageTitle = 'Periode Penilaian'; $active = 'periode';
if ($ks && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = $_POST['aksi'] ?? '';
    try {
        if ($a === 'simpan') {
            $id = (int)($_POST['id'] ?? 0); $nm = trim($_POST['nama_periode'] ?? ''); $ta = trim($_POST['tahun_ajaran'] ?? ''); $sm = $_POST['semester'] ?? '';
            $m = $_POST['tanggal_mulai'] ?? ''; $s = $_POST['tanggal_selesai'] ?? '';
            if ($nm === '' || $ta === '' || !in_array($sm, ['Ganjil', 'Genap'], true) || $m === '' || $s === '') throw new RuntimeException('Semua kolom wajib diisi.');
            if ($s < $m) throw new RuntimeException('Tanggal selesai tidak boleh sebelum tanggal mulai.');
            if ($id) x('UPDATE periode_penilaian SET nama_periode=?,tahun_ajaran=?,semester=?,tanggal_mulai=?,tanggal_selesai=? WHERE id_periode=?', [$nm, $ta, $sm, $m, $s, $id]);
            else x('INSERT INTO periode_penilaian (nama_periode,tahun_ajaran,semester,tanggal_mulai,tanggal_selesai) VALUES (?,?,?,?,?)', [$nm, $ta, $sm, $m, $s]);
            flash('ok', 'Periode penilaian disimpan.');
        } elseif ($a === 'hapus') { x('DELETE FROM periode_penilaian WHERE id_periode=?', [(int)($_POST['id'] ?? 0)]); flash('ok', 'Periode dihapus.'); }
    } catch (PDOException $ex) { flash('err', $ex->getCode() === '23000' ? 'Periode masih dipakai pada data nilai, tidak dapat dihapus.' : 'Gagal menyimpan data.'); }
    catch (RuntimeException $ex) { flash('err', $ex->getMessage()); }
    redirect('periode.php');
}
$edit = $ks && !empty($_GET['edit']) ? q1('SELECT * FROM periode_penilaian WHERE id_periode=?', [(int)$_GET['edit']]) : null;
$rows = q('SELECT * FROM periode_penilaian ORDER BY tanggal_mulai');
$fmt = fn($d) => date('d-m-Y', strtotime($d));
include 'includes/header.php';
?>
<div class="grid <?= $ks ? 'g21' : '' ?>">
  <div class="card"><table><tr><th>No</th><th>Periode</th><th>Tahun Ajaran</th><th>Semester</th><th>Mulai</th><th>Selesai</th><?php if ($ks): ?><th>Aksi</th><?php endif; ?></tr>
  <?php foreach ($rows as $i => $r): ?><tr><td><?= $i + 1 ?></td><td><?= e($r['nama_periode']) ?></td><td><?= e($r['tahun_ajaran']) ?></td><td><?= e($r['semester']) ?></td><td><?= $fmt($r['tanggal_mulai']) ?></td><td><?= $fmt($r['tanggal_selesai']) ?></td>
    <?php if ($ks): ?><td class="act"><a class="btn sec sm" href="?edit=<?= $r['id_periode'] ?>">Ubah</a>
    <form method="post" data-confirm="Hapus periode ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id_periode'] ?>"><button class="btn danger sm">Hapus</button></form></td><?php endif; ?></tr>
  <?php endforeach; ?></table></div>
  <?php if ($ks): ?><div class="card"><h3><?= $edit ? 'Ubah' : 'Tambah' ?> Periode</h3>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= (int)($edit['id_periode'] ?? 0) ?>">
      <label>Nama Periode</label><input name="nama_periode" required placeholder="UTS Ganjil" value="<?= e($edit['nama_periode'] ?? '') ?>">
      <label>Tahun Ajaran</label><input name="tahun_ajaran" required placeholder="2025/2026" value="<?= e($edit['tahun_ajaran'] ?? '') ?>">
      <label>Semester</label><select name="semester"><?= opts(['Ganjil' => 'Ganjil', 'Genap' => 'Genap'], $edit['semester'] ?? 'Ganjil') ?></select>
      <label>Tanggal Mulai</label><input type="date" name="tanggal_mulai" required value="<?= e($edit['tanggal_mulai'] ?? '') ?>">
      <label>Tanggal Selesai</label><input type="date" name="tanggal_selesai" required value="<?= e($edit['tanggal_selesai'] ?? '') ?>">
      <div style="margin-top:16px;display:flex;gap:8px"><button class="btn">Simpan</button><?php if ($edit): ?><a class="btn sec" href="periode.php">Batal</a><?php endif; ?></div></form></div><?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
