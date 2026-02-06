<aside class="pharmacy-sidebar">
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <a href="medicines.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'medicines.php' ? 'active' : '' ?>">
            <i class="fas fa-pills"></i>
            <span>Medicines & Stock</span>
        </a>
        <a href="staff.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'staff.php' ? 'active' : '' ?>">
            <i class="fas fa-users"></i>
            <span>Staff Management</span>
        </a>
        <a href="invoices.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'invoices.php' ? 'active' : '' ?>">
            <i class="fas fa-file-invoice-dollar"></i>
            <span>Invoices</span>
        </a>
        <?php if($pharmacy_admin['pharmacy_type'] === 'Outside'): ?>
        <a href="delivery_orders.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'delivery_orders.php' ? 'active' : '' ?>">
            <i class="fas fa-truck"></i>
            <span>Delivery Orders</span>
        </a>
        <?php endif; ?>
        <a href="reports.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : '' ?>">
            <i class="fas fa-chart-bar"></i>
            <span>Reports</span>
        </a>
    </nav>
</aside>
