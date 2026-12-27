<?php
$u = current_user();
$pageTitle = $pageTitle ?? 'Dashboard';
$active = $active ?? '';
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> - Dashboard Evaluasi Akademik</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<aside class="sidebar" id="sidebar">
  <div class="brand"><div class="logo">SD</div><div><b>SD N Bulakrejo 01</b><small>Evaluasi Akademik</small></div></div>
  <nav>
    <?php foreach (nav_items($u['role']) as $n): ?>
      <a href="<?= $n[2] ?>" class="<?= $active === $n[0] ? 'active' : '' ?>"><span><?= $n[3] ?></span><?= e($n[1]) ?></a>
    <?php endforeach; ?>
  </nav>
  <a class="logout" href="logout.php"><span>🚪</span>Logout</a>
</aside>
<main>
  <header class="topbar">
    <button class="menu-btn" id="menuBtn" aria-label="Menu">☰</button>
    <h1><?= e($pageTitle) ?></h1>
    <div class="user"><div><b><?= e($u['nama']) ?></b><small><?= e(role_label($u['role'])) ?></small></div><div class="avatar"><?= e(strtoupper(substr($u['nama'], 0, 1))) ?></div></div>
  </header>
  <div class="content">
  <?php foreach (flash() as [$t, $m]): ?><div class="alert <?= $t === 'ok' ? 'ok' : 'err' ?>"><?= e($m) ?></div><?php endforeach; ?>
