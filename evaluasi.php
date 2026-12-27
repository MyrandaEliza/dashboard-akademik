<?php
require_once 'includes/functions.php';
require_once 'includes/analytics.php';
require_login();
$u = current_user(); $wali = $u['role'] === 'wali_kelas';
$pageTitle = 'Evaluasi Akademik'; $active = 'evaluasi';
$kelasList = array_column(q('SELECT * FROM kelas ORDER BY tingkat'), 'nama_kelas', 'id_kelas');
if ($wali) { $kelas = need_kelas($pageTitle, $active); $kid = (int)$kelas['id_kelas']; }
else { $kid = (int)($_GET['kelas'] ?? 0); if (!isset($kelasList[$kid])) $kid = (int)array_key_first($kelasList); }
$pid = (int)($_GET['periode'] ?? 0) ?: default_periode();
$mid = (int)($_GET['mapel'] ?? 0);
$periods = periode_list();
$periodeOpt = []; foreach ($periods as $pp) $periodeOpt[$pp['id_periode']] = $pp['nama_periode'] . ' ' . $pp['tahun_ajaran'];
$mapelOpt = array_column(q('SELECT * FROM mata_pelajaran ORDER BY id_mapel'), 'nama_mapel', 'id_mapel');
$siswaOpt = array_column(q('SELECT * FROM siswa WHERE id_kelas=? ORDER BY nama_siswa', [$kid]), 'nama_siswa', 'id_siswa');
$sid = (int)($_GET['siswa'] ?? 0); if (!isset($siswaOpt[$sid])) $sid = (int)array_key_first($siswaOpt);
$f = ['kelas' => $kid, 'periode' => $pid, 'mapel' => $mid];
$k = kpi($f); $rk = ranking($f);
$below = $k['avg'] !== null ? count(array_filter($rk, fn($r) => $r['v'] < $k['avg'])) : 0;
$labels = array_column($periods, 'nama_periode');
$fAll = ['kelas' => $kid, 'mapel' => $mid];
$serSiswa = align($periods, avg_by('periode', $fAll + ['siswa' => $sid], ['periode']));
$serKelas = align($periods, avg_by('periode', $fAll, ['periode']));
$am = avg_by('mapel', $f, ['mapel']);
$sum = ringkasan($f, false);
$vals = array_values(array_filter($serSiswa, fn($v) => $v !== null));
if (count($vals) > 1) { $d = round(end($vals) - $vals[0], 1); array_unshift($sum, ($siswaOpt[$sid] ?? 'Siswa') . ($d >= 0 ? ' naik ' : ' turun ') . nf(abs($d)) . ' poin dari periode pertama hingga terakhir.'); }
include 'includes/header.php';
?>
<form class="card filters" method="get">
  <?php if (!$wali): ?><div><label>Kelas</label><select name="kelas"><?= opts($kelasList, $kid) ?></select></div><?php endif; ?>
  <div><label>Mata Pelajaran</label><select name="mapel"><?= opts($mapelOpt, $mid, 'Semua mata pelajaran') ?></select></div>
  <div><label>Periode</label><select name="periode"><?= opts($periodeOpt, $pid) ?></select></div>
  <div><label>Siswa (grafik perkembangan)</label><select name="siswa"><?= opts($siswaOpt, $sid) ?></select></div>
  <button class="btn">Tampilkan</button>
</form>
<div class="grid g4">
  <div class="card kpi"><small>Rata-rata</small><b><?= nf($k['avg']) ?></b></div>
  <div class="card kpi"><small>Tertinggi</small><b><?= nf($k['max'], 0) ?></b></div>
  <div class="card kpi"><small>Terendah</small><b><?= nf($k['min'], 0) ?></b></div>
  <div class="card kpi"><small>Di Bawah Rata-rata</small><b><?= $below ?> siswa</b></div>
</div>
<div class="grid g2">
  <div class="card"><h3>Perkembangan Nilai Siswa vs Rata-rata Kelas</h3><?= chart(['type' => 'line', 'labels' => $labels, 'datasets' => [['label' => $siswaOpt[$sid] ?? 'Siswa', 'data' => $serSiswa], ['label' => 'Rata-rata kelas', 'data' => $serKelas]], 'max' => 100, 'min' => 40], 280) ?></div>
  <div class="card"><h3>Perbandingan Antarmata Pelajaran</h3><?= chart(['type' => 'bar', 'labels' => array_column($am, 'label'), 'datasets' => [['label' => 'Rata-rata', 'data' => array_column($am, 'v')]], 'max' => 100], 280) ?></div>
</div>
<div class="grid g2">
  <div class="card"><h3>Distribusi Nilai</h3><?= chart(['type' => 'bar', 'labels' => ['< 60', '60-69', '70-79', '80-89', '90+'], 'datasets' => [['label' => 'Jumlah nilai', 'data' => distribusi($f)]], 'int' => true], 260) ?></div>
  <div class="card"><h3>Peringkat Siswa</h3>
    <table><tr><th>#</th><th>Nama</th><th>Rata-rata</th></tr>
    <?php foreach (array_slice($rk, 0, 8) as $i => $r) echo '<tr><td>' . ($i + 1) . '</td><td>' . e($r['nama_siswa']) . '</td><td>' . nf($r['v']) . '</td></tr>'; ?>
    </table></div>
</div>
<div class="card sum"><h3>Ringkasan Analisis</h3><ul><?php foreach ($sum as $s) echo '<li>' . e($s) . '</li>'; ?></ul>
<p class="note">Analisis ini dibuat otomatis dari data nilai sebagai bahan pertimbangan; keputusan evaluasi tetap berada pada guru.</p></div>
<?php include 'includes/footer.php'; ?>
