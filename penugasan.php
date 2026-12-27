<?php
require_once 'includes/functions.php';
require_role('kepala_sekolah');
$pageTitle = 'Penugasan Kelas'; $active = 'penugasan';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $kid = (int)($_POST['id_kelas'] ?? 0); $uid = (int)($_POST['id_user'] ?? 0);
    try {
        if (!q1('SELECT 1 FROM kelas WHERE id_kelas=?', [$kid])) throw new RuntimeException('Kelas tidak ditemukan.');
        db()->beginTransaction();
        if ($uid) {
            if (!q1("SELECT 1 FROM users WHERE id_user=? AND role='wali_kelas' AND status='aktif'", [$uid])) throw new RuntimeException('Wali kelas tidak valid atau nonaktif.');
            x('UPDATE kelas SET id_user=NULL WHERE id_user=?', [$uid]);
            x('UPDATE kelas SET id_user=? WHERE id_kelas=?', [$uid, $kid]);
        } else x('UPDATE kelas SET id_user=NULL WHERE id_kelas=?', [$kid]);
        db()->commit(); flash('ok', 'Penugasan kelas disimpan.');
    } catch (PDOException $ex) { if (db()->inTransaction()) db()->rollBack(); flash('err', 'Gagal menyimpan penugasan.'); }
    catch (RuntimeException $ex) { if (db()->inTransaction()) db()->rollBack(); flash('err', $ex->getMessage()); }
    redirect('penugasan.php');
}
$sel = (int)($_GET['kelas'] ?? 0);
$rows = q('SELECT k.*,u.nama wali FROM kelas k LEFT JOIN users u ON u.id_user=k.id_user ORDER BY k.tingkat');
$kelasOpt = array_column($rows, 'nama_kelas', 'id_kelas');
$cur = $sel ? (int)qv('SELECT id_user FROM kelas WHERE id_kelas=?', [$sel]) : 0;
$waliOpt = array_column(q("SELECT id_user,nama FROM users WHERE role='wali_kelas' AND status='aktif' ORDER BY nama"), 'nama', 'id_user');
include 'includes/header.php';
?>
<div class="grid g21">
  <div class="card"><table><tr><th>No</th><th>Kelas</th><th>Wali Kelas</th><th>Aksi</th></tr>
  <?php foreach ($rows as $i => $r): ?><tr><td><?= $i + 1 ?></td><td><?= e($r['nama_kelas']) ?></td><td><?= e($r['wali'] ?? '- belum ditugaskan -') ?></td><td><a class="btn sec sm" href="?kelas=<?= $r['id_kelas'] ?>"><?= $r['wali'] ? 'Ubah' : 'Atur' ?></a></td></tr><?php endforeach; ?></table></div>
  <div class="card"><h3>Atur Penugasan</h3>
    <form method="post"><?= csrf_field() ?>
      <label>Kelas</label><select name="id_kelas"><?= opts($kelasOpt, $sel) ?></select>
      <label>Wali Kelas</label><select name="id_user"><?= opts($waliOpt, $cur, '- Kosongkan -') ?></select>
      <p class="note">Satu wali kelas hanya dapat memegang satu kelas. Jika dipilih, penugasan lamanya otomatis dipindahkan.</p>
      <div style="margin-top:12px"><button class="btn">Simpan</button></div></form></div>
</div>
<?php include 'includes/footer.php'; ?>
