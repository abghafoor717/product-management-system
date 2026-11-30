<?php
require_once 'config.php';
require_login();
$page_title = isset($page_title) ? $page_title : 'Dashboard';
$current_file = basename($_SERVER['PHP_SELF']);
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>
        <?= e($page_title) ?> | Product Management
    </title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <script defer src="app.js"></script>
</head>

<body>
    <div class="app-shell">
        <aside class="sidebar" id="sidebar">
            <a class="brand-logo" href="dashboard.php"><span class="logo-mark">P</span><span>Product<span
                        class="logo-light">Desk</span></span></a>
            <div class="nav-label">WORKSPACE</div>
            <nav class="side-nav">
                <a class="<?= $current_file === 'dashboard.php' ? 'current' : '' ?>" href="dashboard.php"><i
                        class="fa-solid fa-house nav-icon" aria-hidden="true"></i> Dashboard</a>
                <a class="<?= in_array($current_file, array('products.php', 'product_form.php'), true) ? 'current' : '' ?>"
                    href="products.php"><i class="fa-solid fa-box nav-icon" aria-hidden="true"></i> Products</a>
                <a class="<?= $current_file === 'categories.php' ? 'current' : '' ?>" href="categories.php"><i
                        class="fa-solid fa-layer-group nav-icon" aria-hidden="true"></i> Categories</a>
                <a class="<?= $current_file === 'brands.php' ? 'current' : '' ?>" href="brands.php"><i
                        class="fa-solid fa-tags nav-icon" aria-hidden="true"></i> Brands</a>
                <a class="<?= $current_file === 'suppliers.php' ? 'current' : '' ?>" href="suppliers.php"><i
                        class="fa-solid fa-truck nav-icon" aria-hidden="true"></i> Suppliers</a>
            </nav>
            <?php if ($_SESSION['user']['role'] === 'admin'): ?>
            <div class="nav-label nav-label-gap">ADMINISTRATION</div>
            <nav class="side-nav">
                <a class="<?= $current_file === 'users.php' ? 'current' : '' ?>" href="users.php"><i
                        class="fa-solid fa-users nav-icon" aria-hidden="true"></i> Users</a>
            </nav>
            <?php endif; ?>
            <div class="sidebar-bottom">
                <?php if (!empty($_SESSION['user']['profile_image'])): ?>
                <img class="avatar profile-avatar-sidebar" src="<?= e($_SESSION['user']['profile_image']) ?>" alt="Profile image">
                <?php else: ?>
                <div class="avatar">
                    <?= e(strtoupper(substr($_SESSION['user']['name'], 0, 1))) ?>
                </div>
                <?php endif; ?>
                <div class="user-mini"><strong>
                        <?= e($_SESSION['user']['name']) ?>
                    </strong><small>
                        <?= e(ucfirst($_SESSION['user']['role'])) ?>
                    </small></div>
                <a class="logout-icon" href="logout.php" title="Sign out"><i class="fa-solid fa-right-from-bracket"
                        aria-hidden="true"></i></a>
            </div>
        </aside>
        <main class="main-area">
            <div class="topbar">
                <button class="menu-toggle" id="menuToggle" type="button" aria-label="Toggle navigation"><i
                        class="fa-solid fa-bars" aria-hidden="true"></i></button>
                <div class="breadcrumb">Workspace <span>/</span> <strong>
                        <?= e($page_title) ?>
                    </strong></div>
                <div class="top-user"><span class="online-dot"></span>
                    <?= e($_SESSION['user']['name']) ?>
                </div>
            </div>
            <div class="page-content">
                <?php flash_show(); ?>