<?php
require_once 'includes/functions.php';
require_once 'includes/analytics.php';
require_login();
$u = current_user(); $wali = $u['role'] === 'wali_kelas';
$pageTitle = 'Dashboard'; $active = 'dashboard';
$kelas = $wali ? need_kelas('Dashboard', 'dashboard') : null;
$pid = (int)($_GET['periode'] ?? 0) ?: default_periode();
$mid = (int)($_GET['mapel'] ?? 0);
$f = ['kelas' => $wali ? $kelas['id_kelas'] : null, 'periode' => $pid, 'mapel' => $mid];
$periodeOpt = array_column(periode_list(), 'nama_periode', 'id_periode');
foreach (periode_list() as $pp) $periodeOpt[$pp['id_periode']] = $pp['nama_periode'] . ' ' . $pp['tahun_ajaran'];
$mapelOpt = array_column(q('SELECT * FROM mata_pelajaran ORDER BY id_mapel'), 'nama_mapel', 'id_mapel');
$k = kpi($f); $kat = kategori($f); $sum = ringkasan($f, !$wali);
$periods = periode_list();
include 'includes/header.php';
?>
<form class="card filters" method="get">
  <div><label>Periode</label><select name="periode"><?= opts($periodeOpt, $pid) ?></select></div>
  <div><label>Mata Pelajaran</label><select name="mapel"><?= opts($mapelOpt, $mid, 'Semua mata pelajaran') ?></select></div>
  <button class="btn">Tampilkan</button>
</form>

<div class="grid g4">
<?php if ($wali): ?>
  <div class="card kpi"><small>Jumlah Siswa (<?= e($kelas['nama_kelas']) ?>)</small><b><?= (int)qv('SELECT COUNT(*) FROM siswa WHERE id_kelas=?', [$kelas['id_kelas']]) ?></b></div>
  <div class="card kpi"><small>Rata-rata Kelas</small><b><?= nf($k['avg']) ?></b></div>
  <div class="card kpi"><small>Nilai Tertinggi</small><b><?= nf($k['max'], 0) ?></b></div>
  <div class="card kpi"><small>Nilai Terendah</small><b><?= nf($k['min'], 0) ?></b></div>
<?php else: ?>
  <div class="card kpi"><small>Total Siswa</small><b><?= (int)qv('SELECT COUNT(*) FROM siswa') ?></b></div>
  <div class="card kpi"><small>Jumlah Kelas</small><b><?= (int)qv('SELECT COUNT(*) FROM kelas') ?></b></div>
  <div class="card kpi"><small>Rata-rata Sekolah</small><b><?= nf($k['avg']) ?></b></div>
  <div class="card kpi"><small>Mata Pelajaran</small><b><?= (int)qv('SELECT COUNT(*) FROM mata_pelajaran') ?></b></div>
<?php endif; ?>
</div>

<?php if ($wali):
  $am = avg_by('mapel', $f, ['mapel']); $ap = avg_by('periode', $f, ['periode']); $rk = ranking($f);
?>
<div class="grid g2">
  <div class="card"><h3>Rata-rata Nilai per Mata Pelajaran</h3><?= chart(['type' => 'bar', 'labels' => array_column($am, 'label'), 'datasets' => [['label' => 'Rata-rata', 'data' => array_column($am, 'v')]], 'max' => 100]) ?></div>
  <div class="card"><h3>Perkembangan Rata-rata Kelas</h3><?= chart(['type' => 'line', 'labels' => array_column($ap, 'label'), 'datasets' => [['label' => 'Rata-rata kelas', 'data' => array_column($ap, 'v')]], 'max' => 100, 'min' => 50]) ?></div>
</div>
<div class="grid g2">
  <div class="card"><h3>Distribusi Nilai</h3><?= chart(['type' => 'bar', 'labels' => ['< 60', '60-69', '70-79', '80-89', '90+'], 'datasets' => [['label' => 'Jumlah nilai', 'data' => distribusi($f)]], 'int' => true]) ?></div>
  <div class="card"><h3>Kategori Nilai Siswa</h3><?= chart(['type' => 'doughnut', 'labels' => ['Tinggi (≥85)', 'Sedang (70-84)', 'Rendah (<70)'], 'datasets' => [['label' => 'Siswa', 'data' => $kat]]]) ?></div>
</div>
<div class="grid g2">
  <div class="card"><h3>Siswa Nilai Tertinggi &amp; Terendah</h3>
    <table><tr><th>#</th><th>Nama</th><th>Rata-rata</th></tr>
    <?php $top = array_slice($rk, 0, 3); $low = count($rk) > 6 ? array_slice($rk, -3) : [];
      foreach ($top as $i => $r) echo '<tr><td>' . ($i + 1) . '</td><td>' . e($r['nama_siswa']) . '</td><td>' . nf($r['v']) . '</td></tr>';
      if ($low) echo '<tr><td colspan="3" class="note">…</td></tr>';
      foreach ($low as $i => $r) echo '<tr><td>' . (count($rk) - 2 + $i) . '</td><td>' . e($r['nama_siswa']) . '</td><td>' . nf($r['v']) . '</td></tr>'; ?>
    </table></div>
  <div class="card sum"><h3>Ringkasan Analisis</h3><ul><?php foreach ($sum as $s) echo '<li>' . e($s) . '</li>'; ?></ul></div>
</div>
<?php else:
  $ak = avg_by('kelas', $f, ['kelas']); $am = avg_by('mapel', $f, ['mapel']); $tk = trend_kelas($f, $periods);
?>
<div class="grid g2">
  <div class="card"><h3>Perbandingan Rata-rata Antarkelas</h3><?= chart(['type' => 'bar', 'labels' => array_column($ak, 'label'), 'datasets' => [['label' => 'Rata-rata', 'data' => array_column($ak, 'v')]], 'max' => 100]) ?></div>
  <div class="card"><h3>Perbandingan Antarmata Pelajaran</h3><?= chart(['type' => 'bar', 'labels' => array_column($am, 'label'), 'datasets' => [['label' => 'Rata-rata', 'data' => array_column($am, 'v')]], 'max' => 100]) ?></div>
</div>
<div class="grid g2">
  <div class="card"><h3>Perkembangan Nilai per Kelas</h3><?= chart(['type' => 'line', 'labels' => array_column($periods, 'nama_periode'), 'datasets' => $tk, 'max' => 100, 'min' => 60], 280) ?></div>
  <div class="card"><h3>Distribusi Kategori Nilai Siswa</h3><?= chart(['type' => 'doughnut', 'labels' => ['Tinggi (≥85)', 'Sedang (70-84)', 'Rendah (<70)'], 'datasets' => [['label' => 'Siswa', 'data' => $kat]]], 280) ?></div>
</div>
<div class="card sum"><h3>Ringkasan Analisis</h3><ul><?php foreach ($sum as $s) echo '<li>' . e($s) . '</li>'; ?></ul></div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
