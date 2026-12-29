<?php
/** @var array $admin */
/** @var string $page */
$page = $page ?? 'home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admissions dashboard — Elewa University</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin_sections/admin.css">
</head>
<body>
<div class="shell">
  <header class="topbar">
    <div class="brand">
      <span class="crest">EU</span>
      <div>
        <strong>Elewa University</strong>
        <small><?= h($admin['full_name']) ?> · 2026/2027 admissions</small>
      </div>
    </div>
    <nav class="nav">
      <a class="btn btn-ghost<?= $page === 'home' ? ' is-active' : '' ?>" href="admin_dashboard.php">Overview</a>
      <a class="btn btn-ghost<?= in_array($page, ['candidates', 'view'], true) ? ' is-active' : '' ?>" href="admin_dashboard.php?page=candidates">Candidates</a>
      <a class="btn btn-ghost" href="index.php">Application form</a>
      <a class="btn btn-ghost" href="admin_logout.php">Sign out</a>
    </nav>
  </header>