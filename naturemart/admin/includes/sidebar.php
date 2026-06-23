<?php
$current_page = basename($_SERVER['PHP_SELF']);
$db_pending   = Database::getInstance()->fetch("SELECT COUNT(*) AS n FROM orders WHERE delivery_status='pending'")['n'] ?? 0;
?>
<aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-logo">
        <a href="<?= BASE_URL ?>/admin/" class="logo-text text-decoration-none">Nature<span>Mart</span></a>
        <div class="text-muted small mt-1" style="font-size:.72rem">Admin Panel</div>
    </div>

    <nav class="sidebar-nav">
        <div class="sidebar-section-label">Main</div>
        <a href="<?= BASE_URL ?>/admin/" class="sidebar-link <?= $current_page === 'index.php' ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>

        <div class="sidebar-section-label mt-2">Catalog</div>
        <a href="<?= BASE_URL ?>/admin/products.php" class="sidebar-link <?= in_array($current_page, ['products.php','add-product.php']) ? 'active' : '' ?>">
            <i class="fas fa-box"></i> Products
        </a>
        <a href="<?= BASE_URL ?>/admin/categories.php" class="sidebar-link <?= $current_page === 'categories.php' ? 'active' : '' ?>">
            <i class="fas fa-tags"></i> Categories
        </a>

        <div class="sidebar-section-label mt-2">Sales</div>
        <a href="<?= BASE_URL ?>/admin/orders.php" class="sidebar-link <?= $current_page === 'orders.php' ? 'active' : '' ?>">
            <i class="fas fa-shopping-bag"></i> Orders
            <?php if ($db_pending > 0): ?>
            <span class="badge rounded-pill"><?= $db_pending ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= BASE_URL ?>/admin/customers.php" class="sidebar-link <?= $current_page === 'customers.php' ? 'active' : '' ?>">
            <i class="fas fa-users"></i> Customers
        </a>
        <a href="<?= BASE_URL ?>/admin/coupons.php" class="sidebar-link <?= $current_page === 'coupons.php' ? 'active' : '' ?>">
            <i class="fas fa-ticket-alt"></i> Coupons
        </a>

        <div class="sidebar-section-label mt-2">Reports</div>
        <a href="<?= BASE_URL ?>/admin/reports.php" class="sidebar-link <?= $current_page === 'reports.php' ? 'active' : '' ?>">
            <i class="fas fa-chart-bar"></i> Reports
        </a>
        <a href="<?= BASE_URL ?>/admin/visitors.php" class="sidebar-link <?= $current_page === 'visitors.php' ? 'active' : '' ?>">
            <i class="fas fa-eye"></i> Visitor Analytics
        </a>
        <a href="<?= BASE_URL ?>/admin/settings.php" class="sidebar-link <?= $current_page === 'settings.php' ? 'active' : '' ?>">
            <i class="fas fa-cog"></i> Settings
        </a>

        <div class="sidebar-section-label mt-2">Account</div>
        <a href="<?= BASE_URL ?>" class="sidebar-link" target="_blank">
            <i class="fas fa-external-link-alt"></i> View Store
        </a>
        <a href="<?= BASE_URL ?>/pages/logout.php" class="sidebar-link text-danger">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
</aside>
