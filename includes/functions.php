<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/../config/database.php';
date_default_timezone_set('Asia/Jakarta');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Koneksi database gagal. Periksa config/database.php dan pastikan database sudah di-import.');
        }
    }
    return $pdo;
}
function q(string $sql, array $p = []): array { $s = db()->prepare($sql); $s->execute($p); return $s->fetchAll(); }
function q1(string $sql, array $p = []): ?array { $r = q($sql, $p); return $r[0] ?? null; }
function qv(string $sql, array $p = []) { $r = q1($sql, $p); return $r ? array_values($r)[0] : null; }
function x(string $sql, array $p = []): int { $s = db()->prepare($sql); $s->execute($p); return $s->rowCount(); }

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function nf($v, int $d = 1): string { return $v === null ? '-' : number_format((float)$v, $d, ',', '.'); }
function redirect(string $to): void { header('Location: ' . $to); exit; }
function flash(?string $type = null, ?string $msg = null): array {
    if ($msg !== null) { $_SESSION['flash'][] = [$type, $msg]; return []; }
    $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f;
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('Sesi tidak valid. Silakan muat ulang halaman.');
    }
}

function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): void { if (!current_user()) redirect('login.php'); }
function require_role(string ...$roles): void {
    require_login();
    if (!in_array(current_user()['role'], $roles, true)) {
        http_response_code(403); exit('Anda tidak memiliki akses ke halaman ini.');
    }
}
function role_label(string $r): string { return $r === 'wali_kelas' ? 'Wali Kelas' : 'Kepala Sekolah'; }
function my_kelas(): ?array {
    static $k = false;
    if ($k === false) $k = q1('SELECT * FROM kelas WHERE id_user=?', [current_user()['id_user'] ?? 0]);
    return $k;
}
function need_kelas(string $title, string $active): array {
    $k = my_kelas();
    if (!$k) {
        $pageTitle = $title; include __DIR__ . '/header.php';
        echo '<div class="card"><p>Akun Anda belum ditugaskan ke kelas mana pun. Hubungi Kepala Sekolah untuk mengatur penugasan kelas.</p></div>';
        include __DIR__ . '/footer.php'; exit;
    }
    return $k;
}

function nav_items(string $role): array {
    $both = ['wali_kelas', 'kepala_sekolah']; $ks = ['kepala_sekolah'];
    $all = [
        ['dashboard', 'Dashboard', 'dashboard.php', '📊', $both],
        ['siswa', 'Data Siswa', 'siswa.php', '🧑‍🎓', $both],
        ['kelas', 'Data Kelas', 'kelas.php', '🏫', $ks],
        ['mapel', 'Mata Pelajaran', 'mapel.php', '📚', $both],
        ['periode', 'Periode Penilaian', 'periode.php', '🗓️', $both],
        ['nilai', 'Data Nilai', 'nilai.php', '📝', $both],
        ['evaluasi', 'Evaluasi Akademik', 'evaluasi.php', '📈', $both],
        ['akun', 'Akun Wali Kelas', 'akun.php', '🔑', $ks],
        ['penugasan', 'Penugasan Kelas', 'penugasan.php', '🔗', $ks],
    ];
    return array_values(array_filter($all, fn($i) => in_array($role, $i[4], true)));
}
function pager(int $total, int $page, int $per): string {
    $pages = max(1, (int)ceil($total / $per)); if ($pages <= 1) return '';
    $qs = $_GET; $h = '<div class="pager">'; $last = 0;
    for ($i = 1; $i <= $pages; $i++) {
        if ($i !== 1 && $i !== $pages && abs($i - $page) > 2) continue;
        if ($last && $i - $last > 1) $h .= '<span>…</span>';
        $qs['page'] = $i;
        $h .= '<a class="' . ($i === $page ? 'on' : '') . '" href="?' . e(http_build_query($qs)) . '">' . $i . '</a>';
        $last = $i;
    }
    return $h . '</div>';
}
function opts(array $items, $sel, ?string $ph = null): string {
    $h = $ph !== null ? '<option value="0">' . e($ph) . '</option>' : '';
    foreach ($items as $id => $label) $h .= '<option value="' . e($id) . '"' . ((string)$id === (string)$sel ? ' selected' : '') . '>' . e($label) . '</option>';
    return $h;
}
function chart(array $cfg, int $h = 250): string {
    return '<div class="chart" style="height:' . $h . 'px"><canvas data-chart="' . e(json_encode($cfg, JSON_UNESCAPED_UNICODE)) . '"></canvas></div>';
}
