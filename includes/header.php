<?php
$pageTitle = $pageTitle ?? 'Dashboard';
$isLoginPage = !empty($loginPage);
$flash = hms_take_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= hms_escape($pageTitle) ?> | Hospital Management System</title>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="<?= $isLoginPage ? 'login-body' : 'app-body' ?>">
<?php if (!$isLoginPage): ?>
<header class="topbar">
    <a class="brand" href="index.php"><span class="brand-mark">H</span><span>Hospital Management System<small>Pharmacy</small></span></a>
    <?php if (!empty($_SESSION['hms_admin_id'])): ?>
        <nav class="main-nav" aria-label="Main navigation">
            <a href="index.php">Overview</a>
            <a href="medicines.php">Medicines</a>
            <a href="stock.php">Stock</a>
            <a href="dispense.php">Dispensing</a>
            <a href="reports.php">Reports</a>
        </nav>
        <div class="topbar-user">
            <span><?= hms_escape((string) ($_SESSION['hms_admin_name'] ?? 'Staff')) ?></span>
            <a class="button button-quiet" href="logout.php">Sign out</a>
        </div>
    <?php endif; ?>
</header>
<?php endif; ?>
<main class="container<?= $isLoginPage ? ' login-container' : '' ?>">
    <?php if ($flash): ?>
        <div class="notice notice-<?= hms_escape($flash['type']) ?>" role="status"><?= hms_escape($flash['message']) ?></div>
    <?php endif; ?>
