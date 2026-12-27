<?php
// header.php - har protected page me: require 'header.php';
require_once 'db.php';
require_once 'functions.php';
require_login();
$current = basename($_SERVER['PHP_SELF']);

// icon = SVG ke andar ka path
$menu = [
  'dashboard.php'     => ['Dashboard',          '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>'],
  'courses.php'       => ['New Course',         '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>'],
  'register.php'      => ['New Student',        '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/>'],
  'registrations.php' => ['Total Registration', '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
  'certificates.php'  => ['Certificate',        '<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title ?? 'Admin') ?></title>
<link rel="stylesheet" href="assets/style.css">
<link rel="stylesheet" href="assets/pages.css?v=1">
<link rel="stylesheet" href="assets/layout.css?v=1">
</head>
<body>

<!-- Top bar: left = logo, right = Admin (Logout) -->
<header class="app-top">
    <div class="app-left">
        <button class="menu-btn" id="menuBtn" aria-label="Menu">&#9776;</button>
        <a class="logo-link" href="dashboard.php">
            <span class="logo-box">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6l8-4z"/><path d="M9 12l2 2 4-4"/></svg>
            </span>
            MyWebsite
        </a>
    </div>

    <div class="admin-wrap">
        <button class="admin-btn" id="adminBtn">
            <span class="avatar">A</span><span class="admin-name">Admin</span> &#9662;
        </button>
        <div class="dropdown" id="adminDrop">
            <a href="logout.php" class="logout-link">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Logout
            </a>
        </div>
    </div>
</header>

<!-- Left sidebar: Dashboard, uske niche baaki pages -->
<aside class="sidebar" id="sidebar">
    <?php $first = true; foreach ($menu as $file => $m): ?>
        <a href="<?= $file ?>" class="<?= $current === $file ? 'active' : '' ?> <?= $first ? '' : 'sub' ?>">
            <svg viewBox="0 0 24 24"><?= $m[1] ?></svg><?= $m[0] ?>
        </a>
    <?php $first = false; endforeach; ?>
</aside>
<div class="overlay" id="overlay"></div>

<main class="main">
<?php if ($f = flash()): ?><div class="flash <?= e($f[0]) ?>"><?= e($f[1]) ?></div><?php endif; ?>