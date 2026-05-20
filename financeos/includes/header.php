<?php
// ================================================
//  includes/header.php  —  Sidebar + Topbar
//  Included at the TOP of every protected page
// ================================================
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();

$user      = getSessionUser();
$avatarSrc = $user['avatar'] ? UPLOADS_URL . $user['avatar'] : null;
$initial   = strtoupper(substr($user['name'] ?: 'U', 0, 1));
$curPage   = basename($_SERVER['PHP_SELF'], '.php');

function navLink(string $file, string $icon, string $label, string $cur): string {
    $active = ($cur === $file) ? ' active' : '';
    $dot    = ($file === 'bills_page') ? '<span class="notif-dot" id="billDot" style="display:none"></span>' : '';
    $href   = BASE_URL . '/' . $file . '.php';
    return "<a href=\"{$href}\" class=\"nav-item{$active}\">"
         . "<span class=\"nav-icon\">{$icon}</span>{$label}{$dot}</a>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="base-url" content="<?= BASE_URL ?>">
<title><?= APP_NAME ?> — <?= esc($pageTitle ?? 'Dashboard') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Syne:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/app.css">
</head>
<body>
<div class="app-layout">

<!-- ========== SIDEBAR ========== -->
<nav class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-text">Finance<span>OS</span></div>
    <div class="logo-sub">Personal Dashboard</div>
  </div>

  <div class="sidebar-nav">
    <div class="nav-section">Main</div>
    <?= navLink('dashboard',    '⬡', 'Dashboard',    $curPage) ?>
    <?= navLink('transactions', '↕', 'Transactions', $curPage) ?>
    <?= navLink('reports',      '◫', 'Reports',      $curPage) ?>

    <div class="nav-section">Finance</div>
    <?= navLink('budgets',       '◎', 'Budgets',       $curPage) ?>
    <?= navLink('goals',         '◆', 'Goals',         $curPage) ?>
    <?= navLink('subscriptions', '↻', 'Subscriptions', $curPage) ?>
    <a href="<?= BASE_URL ?>/bills.php" class="nav-item<?= $curPage==='bills'?' active':'' ?>">
      <span class="nav-icon">◷</span>Bills
      <span class="notif-dot" id="billDot" style="display:none"></span>
    </a>

    <div class="nav-section">Intelligence</div>
    <?= navLink('ai',      '✦', 'AI Analysis', $curPage) ?>

    <div class="nav-section">Account</div>
    <?= navLink('profile', '◉', 'Profile',     $curPage) ?>
  </div>

  <div class="sidebar-footer">
    <a href="<?= BASE_URL ?>/profile.php" class="user-card">
      <div class="avatar" id="sidebarAvatar">
        <?php if ($avatarSrc): ?>
          <img src="<?= esc($avatarSrc) ?>" alt="avatar">
        <?php else: ?>
          <?= $initial ?>
        <?php endif; ?>
      </div>
      <div>
        <div class="user-uname" id="sidebarName"><?= esc($user['name']) ?></div>
        <div class="user-uemail"><?= esc($user['email']) ?></div>
      </div>
    </a>
  </div>
</nav>
<!-- ========== END SIDEBAR ========== -->

<!-- ========== MAIN WRAPPER ========== -->
<div class="main-wrap">

  <!-- TOPBAR -->
  <header class="topbar">
    <div class="topbar-left">
      <button class="hamburger" onclick="toggleSidebar()" aria-label="Menu">☰</button>
      <h1 class="page-title"><?= esc($pageTitle ?? 'Dashboard') ?></h1>
    </div>
    <div class="topbar-right">
      <button class="btn btn-ghost btn-sm" onclick="printReceipt()">🖨 Print Receipt</button>
      <button class="btn btn-primary btn-sm" onclick="openAddModal()">+ Add Entry</button>
    </div>
  </header>

  <!-- PAGE CONTENT STARTS -->
  <main class="page-content">
