<?php
// Fungsi analitik untuk chart. Filter $f: kelas, periode, mapel, siswa (id atau 0/null = semua)
const FROM_N = ' FROM nilai n JOIN siswa s ON s.id_siswa=n.id_siswa JOIN kelas k ON k.id_kelas=s.id_kelas JOIN mata_pelajaran m ON m.id_mapel=n.id_mapel JOIN periode_penilaian p ON p.id_periode=n.id_periode';

function nw(array $f, array &$p, array $skip = []): string {
    $map = ['kelas' => 's.id_kelas', 'periode' => 'n.id_periode', 'mapel' => 'n.id_mapel', 'siswa' => 'n.id_siswa'];
    $w = [];
    foreach ($map as $k => $col) {
        if (in_array($k, $skip, true) || empty($f[$k])) continue;
        $w[] = "$col=?"; $p[] = (int)$f[$k];
    }
    return $w ? ' WHERE ' . implode(' AND ', $w) : '';
}
function periode_list(): array { return q('SELECT * FROM periode_penilaian ORDER BY tanggal_mulai'); }
function default_periode(): int {
    return (int)qv('SELECT p.id_periode FROM periode_penilaian p WHERE EXISTS (SELECT 1 FROM nilai n WHERE n.id_periode=p.id_periode) ORDER BY p.tanggal_mulai DESC LIMIT 1');
}
function avg_by(string $by, array $f, array $skip = []): array {
    $cfg = ['mapel' => ['m.id_mapel', 'm.nama_mapel', 'm.id_mapel'], 'periode' => ['p.id_periode', 'p.nama_periode', 'p.tanggal_mulai'], 'kelas' => ['k.id_kelas', 'k.nama_kelas', 'k.tingkat']];
    [$id, $lb, $ord] = $cfg[$by]; $p = []; $w = nw($f, $p, $skip);
    $rows = q("SELECT $id id,$lb label,AVG(n.nilai) v" . FROM_N . "$w GROUP BY $id,$lb,$ord ORDER BY $ord", $p);
    foreach ($rows as &$r) $r['v'] = round((float)$r['v'], 1);
    return $rows;
}
function kpi(array $f): array {
    $p = []; $w = nw($f, $p);
    $r = q1('SELECT AVG(n.nilai) a,MAX(n.nilai) mx,MIN(n.nilai) mn' . FROM_N . $w, $p);
    return ['avg' => $r['a'] !== null ? round((float)$r['a'], 1) : null, 'max' => $r['mx'] !== null ? (float)$r['mx'] : null, 'min' => $r['mn'] !== null ? (float)$r['mn'] : null];
}
function distribusi(array $f): array {
    $p = []; $w = nw($f, $p); $o = [0, 0, 0, 0, 0];
    $rows = q('SELECT CASE WHEN n.nilai<60 THEN 0 WHEN n.nilai<70 THEN 1 WHEN n.nilai<80 THEN 2 WHEN n.nilai<90 THEN 3 ELSE 4 END b,COUNT(*) c' . FROM_N . $w . ' GROUP BY b', $p);
    foreach ($rows as $r) $o[(int)$r['b']] = (int)$r['c'];
    return $o;
}
function kategori(array $f): array {
    $p = []; $w = nw($f, $p); $o = [0, 0, 0];
    $rows = q('SELECT CASE WHEN a>=85 THEN 0 WHEN a>=70 THEN 1 ELSE 2 END c,COUNT(*) j FROM (SELECT n.id_siswa,AVG(n.nilai) a' . FROM_N . $w . ' GROUP BY n.id_siswa) t GROUP BY c', $p);
    foreach ($rows as $r) $o[(int)$r['c']] = (int)$r['j'];
    return $o;
}
function ranking(array $f): array {
    $p = []; $w = nw($f, $p);
    $rows = q('SELECT s.id_siswa,s.nama_siswa,k.nama_kelas,AVG(n.nilai) v' . FROM_N . $w . ' GROUP BY s.id_siswa,s.nama_siswa,k.nama_kelas ORDER BY v DESC,s.nama_siswa', $p);
    foreach ($rows as &$r) $r['v'] = round((float)$r['v'], 1);
    return $rows;
}
function trend_kelas(array $f, array $periods): array {
    $p = []; $w = nw($f, $p, ['kelas', 'periode']);
    $rows = q('SELECT k.id_kelas,k.nama_kelas,p.id_periode,AVG(n.nilai) v' . FROM_N . $w . ' GROUP BY k.id_kelas,k.nama_kelas,k.tingkat,p.id_periode ORDER BY k.tingkat', $p);
    $by = [];
    foreach ($rows as $r) { $by[$r['nama_kelas']][$r['id_periode']] = round((float)$r['v'], 1); }
    $ds = [];
    foreach ($by as $name => $vals) $ds[] = ['label' => $name, 'data' => array_map(fn($pp) => $vals[$pp['id_periode']] ?? null, $periods)];
    return $ds;
}
function align(array $periods, array $rows): array {
    $m = []; foreach ($rows as $r) $m[$r['id']] = $r['v'];
    return array_map(fn($pp) => $m[$pp['id_periode']] ?? null, $periods);
}
function ringkasan(array $f, bool $sekolah): array {
    $t = [];
    $per = avg_by('periode', $f, ['periode']);
    $idx = null; foreach ($per as $i => $r) if ((int)$r['id'] === (int)($f['periode'] ?? 0)) $idx = $i;
    if ($idx !== null && $idx > 0) {
        $d = round($per[$idx]['v'] - $per[$idx - 1]['v'], 1);
        $t[] = 'Rata-rata ' . ($d >= 0 ? 'naik ' : 'turun ') . nf(abs($d)) . ' poin dibanding ' . $per[$idx - 1]['label'] . '.';
    }
    $mp = avg_by('mapel', $f, ['mapel']);
    if (count($mp) > 1) {
        usort($mp, fn($a, $b) => $b['v'] <=> $a['v']);
        $t[] = 'Mata pelajaran tertinggi: ' . $mp[0]['label'] . ' (' . nf($mp[0]['v']) . '), terendah: ' . end($mp)['label'] . ' (' . nf(end($mp)['v']) . ').';
    }
    if ($sekolah) {
        $kl = avg_by('kelas', $f, ['kelas']);
        if (count($kl) > 1) { usort($kl, fn($a, $b) => $b['v'] <=> $a['v']); $t[] = 'Kelas dengan rata-rata tertinggi: ' . $kl[0]['label'] . ' (' . nf($kl[0]['v']) . '), terendah: ' . end($kl)['label'] . ' (' . nf(end($kl)['v']) . ').'; }
    } else {
        $rk = ranking($f); $k = kpi($f);
        if ($rk && $k['avg'] !== null) $t[] = count(array_filter($rk, fn($r) => $r['v'] < $k['avg'])) . ' dari ' . count($rk) . ' siswa berada di bawah rata-rata kelas.';
    }
    if (!$t) $t[] = 'Belum ada data nilai untuk filter yang dipilih.';
    return $t;
}
