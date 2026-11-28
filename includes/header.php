<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$pageTitle = $pageTitle ?? "Tổng quan";
$activePage = $activePage ?? "dashboard";
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | FamilyFinance</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="app-shell">
<aside class="sidebar" id="sidebar">
    <a class="brand" href="index.php"><span class="brand-mark"><i class="bi bi-wallet2"></i></span><span>Family<span class="brand-blue">Finance</span></span></a>
    <div class="sidebar-caption">MENU CHÍNH</div>
    <nav class="nav flex-column">
        <a class="nav-link <?= $activePage==='dashboard'?'active':'' ?>" href="index.php"><i class="bi bi-grid-1x2"></i>Tổng quan</a>
        <a class="nav-link <?= $activePage==='transactions'?'active':'' ?>" href="index.php?page=transactions"><i class="bi bi-arrow-left-right"></i>Giao dịch</a>
        <a class="nav-link <?= $activePage==='wallets'?'active':'' ?>" href="index.php?page=wallets"><i class="bi bi-wallet"></i>Ví tiền</a>
        <a class="nav-link <?= $activePage==='categories'?'active':'' ?>" href="index.php?page=categories"><i class="bi bi-tags"></i>Danh mục thu chi</a>
        <a class="nav-link <?= $activePage==='family'?'active':'' ?>" href="index.php?page=family"><i class="bi bi-people"></i>Gia đình & thành viên</a>
        <a class="nav-link <?= $activePage==='alerts'?'active':'' ?>" href="index.php?page=alerts"><i class="bi bi-bell"></i>Cảnh báo <span class="nav-dot"></span></a>
        <a class="nav-link <?= $activePage==='reports'?'active':'' ?>" href="index.php?page=reports"><i class="bi bi-bar-chart"></i>Thống kê báo cáo</a>
    </nav>
    <div class="sidebar-bottom">
        <div class="help-card"><div class="help-icon"><i class="bi bi-lightbulb"></i></div><strong>Quản lý thông minh</strong><p>Theo dõi thu chi để chủ động kế hoạch tài chính gia đình.</p></div>
        <a class="nav-link" href="auth/logout.php"><i class="bi bi-box-arrow-left"></i>Đăng xuất</a>
    </div>
</aside>
<main class="main-area">
<header class="topbar">
    <button class="btn icon-btn d-lg-none" id="menuToggle"><i class="bi bi-list"></i></button>
    <div class="topbar-title"><span class="eyebrow">FAMILY FINANCE</span><h1><?= e($pageTitle) ?></h1></div>
    <div class="topbar-right">
        <div class="today-label"><i class="bi bi-calendar3"></i> <?= date("d/m/Y") ?></div>
        <a class="notification-btn" href="index.php?page=alerts"><i class="bi bi-bell"></i><span></span></a>
        <div class="user-chip"><div class="avatar"><?= e(mb_substr($_SESSION["ho_ten"] ?? "U",0,1,"UTF-8")) ?></div><div><strong><?= e($_SESSION["ho_ten"] ?? "Người dùng") ?></strong><small>Tài khoản</small></div></div>
    </div>
</header>
<div class="content-wrap">
