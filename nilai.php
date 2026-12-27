<?php
require_once 'includes/functions.php';
require_once 'includes/analytics.php';
require_login();
$u = current_user(); $wali = $u['role'] === 'wali_kelas';
$pageTitle = 'Data Nilai'; $active = 'nilai';
$kelas = $wali ? need_kelas($pageTitle, $active) : null;
$mapelOpt = array_column(q('SELECT * FROM mata_pelajaran ORDER BY id_mapel'), 'nama_mapel', 'id_mapel');
$periodeOpt = []; foreach (periode_list() as $pp) $periodeOpt[$pp['id_periode']] = $pp['nama_periode'] . ' ' . $pp['tahun_ajaran'];
$mid = (int)($_GET['mapel'] ?? $_POST['mapel'] ?? 0); $pid = (int)($_GET['periode'] ?? $_POST['periode'] ?? 0);

if ($wali) {
    if (!isset($mapelOpt[$mid])) $mid = (int)array_key_first($mapelOpt);
    if (!isset($periodeOpt[$pid])) $pid = default_periode() ?: (int)array_key_first($periodeOpt);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check(); $in = $_POST['nilai'] ?? []; $ids = array_column(q('SELECT id_siswa FROM siswa WHERE id_kelas=?', [$kelas['id_kelas']]), 'id_siswa');
        $save = []; $err = '';
        foreach ($ids as $sid) {
            $v = trim((string)($in[$sid] ?? '')); if ($v === '') { $save[$sid] = null; continue; }
            $v = str_replace(',', '.', $v);
            if (!is_numeric($v) || $v < 0 || $v > 100) { $err = 'Nilai harus berupa angka 0 sampai 100.'; break; }
            $save[$sid] = round((float)$v, 2);
        }
        if ($err) flash('err', $err);
        else {
            db()->beginTransaction();
            foreach ($save as $sid => $v) {
                if ($v === null) x('DELETE FROM nilai WHERE id_siswa=? AND id_mapel=? AND id_periode=?', [$sid, $mid, $pid]);
                else x('INSERT INTO nilai (id_siswa,id_mapel,id_periode,nilai) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai)', [$sid, $mid, $pid, $v]);
            }
            db()->commit(); flash('ok', 'Nilai berhasil disimpan.');
        }
        redirect("nilai.php?mapel=$mid&periode=$pid");
    }
    $rows = q('SELECT s.id_siswa,s.nama_siswa,n.nilai FROM siswa s LEFT JOIN nilai n ON n.id_siswa=s.id_siswa AND n.id_mapel=? AND n.id_periode=? WHERE s.id_kelas=? ORDER BY s.nama_siswa', [$mid, $pid, $kelas['id_kelas']]);
    $f = ['kelas' => $kelas['id_kelas'], 'mapel' => $mid, 'periode' => $pid]; $k = kpi($f);
    include 'includes/header.php'; ?>
<form class="card filters" method="get">
  <div><label>Mata Pelajaran</label><select name="mapel"><?= opts($mapelOpt, $mid) ?></select></div>
  <div><label>Periode</label><select name="periode"><?= opts($periodeOpt, $pid) ?></select></div>
  <button class="btn">Tampilkan</button>
</form>
<div class="grid g21">
  <div class="card"><h3>Input Nilai <?= e($kelas['nama_kelas']) ?> - <?= e($mapelOpt[$mid] ?? '') ?></h3>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="mapel" value="<?= $mid ?>"><input type="hidden" name="periode" value="<?= $pid ?>">
    <table><tr><th>No</th><th>Nama Siswa</th><th>Nilai (0-100)</th></tr>
    <?php foreach ($rows as $i => $r): ?><tr><td><?= $i + 1 ?></td><td><?= e($r['nama_siswa']) ?></td><td><input class="num" name="nilai[<?= $r['id_siswa'] ?>]" inputmode="decimal" value="<?= $r['nilai'] !== null ? e(rtrim(rtrim($r['nilai'], '0'), '.')) : '' ?>"></td></tr><?php endforeach; ?>
    </table>
    <p class="note">Kosongkan kolom untuk menghapus nilai siswa pada mata pelajaran dan periode ini.</p>
    <div style="margin-top:12px"><button class="btn">Simpan Nilai</button></div></form></div>
  <div class="grid" style="align-content:start">
    <div class="card kpi"><small>Rata-rata Tersimpan</small><b><?= nf($k['avg']) ?></b></div>
    <div class="card"><h3>Distribusi Nilai</h3><?= chart(['type' => 'bar', 'labels' => ['<60', '60s', '70s', '80s', '90+'], 'datasets' => [['label' => 'Jumlah', 'data' => distribusi($f)]], 'int' => true], 200) ?></div>
  </div>
</div>
<?php } else {
    $kf = (int)($_GET['kelas'] ?? 0); $page = max(1, (int)($_GET['page'] ?? 1)); $per = 15;
    $kelasOpt = array_column(q('SELECT * FROM kelas ORDER BY tingkat'), 'nama_kelas', 'id_kelas');
    $w = []; $p = [];
    foreach ([['s.id_kelas', $kf], ['n.id_mapel', $mid], ['n.id_periode', $pid]] as [$c, $v]) if ($v) { $w[] = "$c=?"; $p[] = $v; }
    $W = $w ? ' WHERE ' . implode(' AND ', $w) : '';
    $total = (int)qv('SELECT COUNT(*)' . FROM_N . $W, $p);
    $rows = q('SELECT s.nama_siswa,k.nama_kelas,m.nama_mapel,p.nama_periode,p.tahun_ajaran,n.nilai' . FROM_N . $W . ' ORDER BY k.tingkat,s.nama_siswa,m.id_mapel,p.tanggal_mulai LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $p);
    include 'includes/header.php'; ?>
<form class="card filters" method="get">
  <div><label>Kelas</label><select name="kelas"><?= opts($kelasOpt, $kf, 'Semua kelas') ?></select></div>
  <div><label>Mata Pelajaran</label><select name="mapel"><?= opts($mapelOpt, $mid, 'Semua mata pelajaran') ?></select></div>
  <div><label>Periode</label><select name="periode"><?= opts($periodeOpt, $pid, 'Semua periode') ?></select></div>
  <button class="btn">Tampilkan</button>
</form>
<div class="card"><table><tr><th>No</th><th>Nama Siswa</th><th>Kelas</th><th>Mata Pelajaran</th><th>Periode</th><th>Nilai</th></tr>
  <?php foreach ($rows as $i => $r): ?><tr><td><?= ($page - 1) * $per + $i + 1 ?></td><td><?= e($r['nama_siswa']) ?></td><td><?= e($r['nama_kelas']) ?></td><td><?= e($r['nama_mapel']) ?></td><td><?= e($r['nama_periode'] . ' ' . $r['tahun_ajaran']) ?></td><td><b><?= nf($r['nilai'], 0) ?></b></td></tr><?php endforeach; if (!$rows) echo '<tr><td colspan="6" class="note">Tidak ada data.</td></tr>'; ?>
  </table><?= pager($total, $page, $per) ?></div>
<?php }
include 'includes/footer.php'; ?>
