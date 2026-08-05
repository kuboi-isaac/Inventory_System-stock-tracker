<?php
/**
 * Shared page header + sidebar navigation.
 * Assumes the page has already called require_login()/require_permission().
 */
require_once __DIR__ . '/functions.php';
start_session();

$currentUser = current_user();
if ($currentUser === null) {
    redirect(BASE_URL . '/auth/login.php');
}

$can = function (string $p) use ($currentUser) {
    return user_has_permission($currentUser, $p);
};

$navItems = [];
if ($can('dashboard')) {
    $navItems[] = ['dashboard.php', 'Dashboard', 'M20 13V6a1 1 0 00-1-1h-4V3a1 1 0 00-1-1H6a1 1 0 00-1 1v4H3a1 1 0 00-1 1v7a1 1 0 001 1h4v2a1 1 0 001 1h7a1 1 0 001-1v-4h4a1 1 0 001-1zM7 11h2a1 1 0 010 2H7a1 1 0 010-2zm4 0h2a1 1 0 010 2h-2a1 1 0 010-2zm4 0h2a1 1 0 010 2h-2a1 1 0 010-2z'];
}
if ($can('products.view')) {
    $navItems[] = ['products/index.php', 'Products', 'M20 7h-3V4a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h3v3a1 1 0 001 1h12a1 1 0 001-1V8a1 1 0 00-1-1zM6 5v8H4V5h2zm4 10v-3h2v3h-2zm0 2v2h-2v-2h2zm8-2H10v-3h8v3z'];
}
if ($can('categories.manage')) {
    $navItems[] = ['categories/index.php', 'Categories', 'M3 5a2 2 0 012-2h4l2 2h8a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V5z'];
}
if ($can('suppliers.manage')) {
    $navItems[] = ['suppliers/index.php', 'Suppliers', 'M12 12a4 4 0 100-8 4 4 0 000 8zm-6 8a6 6 0 0112 0H6z'];
}
if ($can('stock.manage')) {
    $navItems[] = ['stock-in/index.php', 'Stock In', 'M5 3h14a1 1 0 011 1v3a1 1 0 01-1 1H5a1 1 0 01-1-1V4a1 1 0 011-1zm0 6h14a1 1 0 011 1v10a1 1 0 01-1 1H5a1 1 0 01-1-1V10a1 1 0 011-1zm2 3v2h4v-2H7z'];
    $navItems[] = ['stock-out/index.php', 'Stock Out', 'M5 3h14a1 1 0 011 1v3a1 1 0 01-1 1H5a1 1 0 01-1-1V4a1 1 0 011-1zm0 6h14a1 1 0 011 1v10a1 1 0 01-1 1H5a1 1 0 01-1-1V10a1 1 0 011-1zm9 3H7v2h7v-2z'];
}
if ($can('transactions.view')) {
    $navItems[] = ['reports/transactions.php', 'Transactions', 'M4 4a1 1 0 011-1h1.5a1 1 0 011 1v1.5a1 1 0 01-1 1H5a1 1 0 01-1-1V4zm4 0a1 1 0 011-1h1.5a1 1 0 011 1v1.5a1 1 0 01-1 1H9a1 1 0 01-1-1V4zm4 0a1 1 0 011-1h1.5a1 1 0 011 1v1.5a1 1 0 01-1 1H13a1 1 0 01-1-1V4zm4 0a1 1 0 011-1h1.5a1 1 0 011 1v1.5a1 1 0 01-1 1H17a1 1 0 01-1-1V4zm-1 6.5V9a1 1 0 00-1-1H5a1 1 0 00-1 1v1.5a1 1 0 001 1h11a1 1 0 001-1zM4 13a1 1 0 011-1h11a1 1 0 011 1v1.5a1 1 0 01-1 1H5a1 1 0 01-1-1V13zm0 4a1 1 0 011-1h1.5a1 1 0 011 1v1.5a1 1 0 01-1 1H5a1 1 0 01-1-1V17zm4 0a1 1 0 011-1h1.5a1 1 0 011 1v1.5a1 1 0 01-1 1H9a1 1 0 01-1-1V17zm4 0a1 1 0 011-1h1.5a1 1 0 011 1v1.5a1 1 0 01-1 1H13a1 1 0 01-1-1V17zm4 0a1 1 0 011-1h1.5a1 1 0 011 1v1.5a1 1 0 01-1 1H17a1 1 0 01-1-1V17z'];
}
if ($can('reports.view')) {
    $navItems[] = ['reports/index.php', 'Reports', 'M7 13a1 1 0 011 1v6a1 1 0 01-1 1H3a1 1 0 01-1-1v-6a1 1 0 011-1h4zm6-4a1 1 0 011 1v10a1 1 0 01-1 1H9a1 1 0 01-1-1V10a1 1 0 011-1h4zm6-8a1 1 0 011 1v18a1 1 0 01-1 1h-4a1 1 0 01-1-1V2a1 1 0 011-1h4z'];
}
if ($can('users.manage')) {
    $navItems[] = ['users/index.php', 'Users', 'M16 11a4 4 0 10-4-4 4 4 0 004 4zm-8 0a4 4 0 10-4-4 4 4 0 004 4zm0 2a5 5 0 00-5 5v1a1 1 0 001 1h8a1 1 0 001-1v-1a5 5 0 00-5-5zm8 0a5 5 0 00-5 5v1a1 1 0 001 1h8a1 1 0 001-1v-1a5 5 0 00-5-5z'];
}
$navItems[] = ['auth/change-password.php', 'Change Password', 'M12 15a2 2 0 100-4 2 2 0 000 4zm7-3a7 7 0 01-11.7 5.3L5 20H2v-3l2.7-2.3A7 7 0 1119 12z'];

$flashes = get_flashes();
$pageTitle = $pageTitle ?? 'Dashboard';

function svg_icon(string $path, string $class = 'nav-icon'): string
{
    return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="' . $path . '"/></svg>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | StockTrack Inventory</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="app">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <svg class="brand-logo" viewBox="0 0 24 24" fill="currentColor"><path d="M3 3h2v14h14v2H5a2 2 0 01-2-2V3zm4 3h2v2H7V6zm4 0h2v2h-2V6zm4 0h2v2h-2V6zM7 10h2v2H7v-2zm4 0h2v2h-2v-2zm4 0h2v2h-2v-2zM7 14h2v2H7v-2zm4 0h2v2h-2v-2z"/></svg>
            <div>
                <div class="brand-name">StockTrack</div>
                <div class="brand-tag">Inventory System</div>
            </div>
        </div>
        <nav class="nav">
            <?php foreach ($navItems as [$href, $label, $icon]) { ?>
                <a href="<?= BASE_URL ?>/<?= $href ?>" class="nav-link <?= (basename($_SERVER['SCRIPT_NAME']) === basename($href)) ? 'active' : '' ?>">
                    <?= svg_icon($icon) ?>
                    <span><?= e($label) ?></span>
                </a>
            <?php } ?>
        </nav>
        <div class="sidebar-footer">
            <span class="sidebar-role"><?= e(role_label($currentUser['role'])) ?></span>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="hamburger" id="sidebarToggle" aria-label="Toggle menu">
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 6h18v2H3V6zm0 5h18v2H3v-2zm0 5h18v2H3v-2z"/></svg>
            </button>
            <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
            <div class="topbar-user">
                <div class="avatar"><?= e(strtoupper(substr($currentUser['full_name'], 0, 1))) ?></div>
                <div class="topbar-user-meta">
                    <span class="topbar-name"><?= e($currentUser['full_name']) ?></span>
                    <span class="topbar-username">@<?= e($currentUser['username']) ?></span>
                </div>
                <a class="btn btn-ghost" href="<?= BASE_URL ?>/auth/logout.php">Logout</a>
            </div>
        </header>

        <?php if (!empty($flashes)) { ?>
            <div class="flash-container">
                <?php foreach ($flashes as $flash) { ?>
                    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
                <?php } ?>
            </div>
        <?php } ?>

        <main class="content">
