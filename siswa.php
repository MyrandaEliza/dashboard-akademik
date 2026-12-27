<?php
require_once 'includes/functions.php';
require_login();
$u = current_user(); $wali = $u['role'] === 'wali_kelas';
$pageTitle = 'Data Siswa'; $active = 'siswa';
$kelas = $wali ? need_kelas($pageTitle, $active) : null;

if ($wali && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = $_POST['aksi'] ?? '';
    try {
        if ($a === 'simpan') {
            $id = (int)($_POST['id'] ?? 0); $nis = trim($_POST['nis'] ?? ''); $nama = trim($_POST['nama_siswa'] ?? ''); $jk = $_POST['jenis_kelamin'] ?? '';
            if ($nis === '' || $nama === '' || !in_array($jk, ['L', 'P'], true)) throw new RuntimeException('Semua kolom wajib diisi.');
            if ($id) { x('UPDATE siswa SET nis=?,nama_siswa=?,jenis_kelamin=? WHERE id_siswa=? AND id_kelas=?', [$nis, $nama, $jk, $id, $kelas['id_kelas']]); flash('ok', 'Data siswa diperbarui.'); }
            else { x('INSERT INTO siswa (nis,nama_siswa,jenis_kelamin,id_kelas) VALUES (?,?,?,?)', [$nis, $nama, $jk, $kelas['id_kelas']]); flash('ok', 'Siswa berhasil ditambahkan.'); }
        } elseif ($a === 'hapus') {
            if (x('DELETE FROM siswa WHERE id_siswa=? AND id_kelas=?', [(int)($_POST['id'] ?? 0), $kelas['id_kelas']])) flash('ok', 'Data siswa dihapus.'); else flash('err', 'Data siswa tidak ditemukan di kelas Anda.');
        }
    } catch (PDOException $ex) { flash('err', $ex->getCode() === '23000' ? 'NIS sudah digunakan siswa lain.' : 'Gagal menyimpan data.'); }
    catch (RuntimeException $ex) { flash('err', $ex->getMessage()); }
    redirect('siswa.php');
}
$edit = $wali && !empty($_GET['edit']) ? q1('SELECT * FROM siswa WHERE id_siswa=? AND id_kelas=?', [(int)$_GET['edit'], $kelas['id_kelas']]) : null;
$qs = trim($_GET['q'] ?? ''); $kf = (int)($_GET['kelas'] ?? 0); $page = max(1, (int)($_GET['page'] ?? 1)); $per = 10;
$w = []; $p = [];
if ($wali) { $w[] = 's.id_kelas=?'; $p[] = $kelas['id_kelas']; } elseif ($kf) { $w[] = 's.id_kelas=?'; $p[] = $kf; }
if ($qs !== '') { $w[] = '(s.nama_siswa LIKE ? OR s.nis LIKE ?)'; $p[] = "%$qs%"; $p[] = "%$qs%"; }
$W = $w ? ' WHERE ' . implode(' AND ', $w) : '';
$total = (int)qv("SELECT COUNT(*) FROM siswa s$W", $p);
$rows = q("SELECT s.*,k.nama_kelas FROM siswa s JOIN kelas k ON k.id_kelas=s.id_kelas$W ORDER BY k.tingkat,s.nama_siswa LIMIT $per OFFSET " . (($page - 1) * $per), $p);
$kelasOpt = array_column(q('SELECT * FROM kelas ORDER BY tingkat'), 'nama_kelas', 'id_kelas');
include 'includes/header.php';
?>
<div class="grid <?= $wali ? 'g21' : '' ?>">
  <div class="card">
    <div class="tools"><form method="get">
      <input name="q" placeholder="Cari nama atau NIS..." value="<?= e($qs) ?>">
      <?php if (!$wali): ?><select name="kelas" style="max-width:200px"><?= opts($kelasOpt, $kf, 'Semua kelas') ?></select><?php endif; ?>
      <button class="btn sec">Cari</button></form></div>
    <table><tr><th>No</th><th>NIS</th><th>Nama Siswa</th><th>JK</th><?php if (!$wali): ?><th>Kelas</th><?php endif; ?><?php if ($wali): ?><th>Aksi</th><?php endif; ?></tr>
    <?php foreach ($rows as $i => $r): ?>
      <tr><td><?= ($page - 1) * $per + $i + 1 ?></td><td><?= e($r['nis']) ?></td><td><?= e($r['nama_siswa']) ?></td><td><?= e($r['jenis_kelamin']) ?></td>
      <?php if (!$wali): ?><td><?= e($r['nama_kelas']) ?></td><?php else: ?>
      <td class="act"><a class="btn sec sm" href="?edit=<?= $r['id_siswa'] ?>">Ubah</a>
        <form method="post" data-confirm="Hapus siswa ini beserta seluruh nilainya?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id_siswa'] ?>"><button class="btn danger sm">Hapus</button></form></td><?php endif; ?></tr>
    <?php endforeach; if (!$rows) echo '<tr><td colspan="6" class="note">Tidak ada data.</td></tr>'; ?>
    </table><?= pager($total, $page, $per) ?>
  </div>
  <?php if ($wali): ?>
  <div class="card"><h3><?= $edit ? 'Ubah' : 'Tambah' ?> Siswa (<?= e($kelas['nama_kelas']) ?>)</h3>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= (int)($edit['id_siswa'] ?? 0) ?>">
      <label>NIS</label><input name="nis" required value="<?= e($edit['nis'] ?? '') ?>">
      <label>Nama Siswa</label><input name="nama_siswa" required value="<?= e($edit['nama_siswa'] ?? '') ?>">
      <label>Jenis Kelamin</label><select name="jenis_kelamin" required><option value="">Pilih</option><?= opts(['L' => 'Laki-laki', 'P' => 'Perempuan'], $edit['jenis_kelamin'] ?? '') ?></select>
      <div style="margin-top:16px;display:flex;gap:8px"><button class="btn">Simpan</button><?php if ($edit): ?><a class="btn sec" href="siswa.php">Batal</a><?php endif; ?></div>
    </form></div>
  <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
