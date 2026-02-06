<aside class="pharmacy-sidebar">
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <a href="pos.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'pos.php' ? 'active' : '' ?>">
            <i class="fas fa-cash-register"></i>
            <span>Point of Sale</span>
        </a>
        <a href="invoices.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'invoices.php' ? 'active' : '' ?>">
            <i class="fas fa-file-invoice"></i>
            <span>Invoices</span>
        </a>
        <a href="delivery_requests.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'delivery_requests.php' ? 'active' : '' ?>">
            <i class="fas fa-truck"></i>
            <span>Delivery Requests</span>
        </a>
        <a href="medicines.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'medicines.php' ? 'active' : '' ?>">
            <i class="fas fa-search"></i>
            <span>Stock Check</span>
        </a>
        <a href="profile.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : '' ?>">
            <i class="fas fa-user-circle"></i>
            <span>My Profile</span>
        </a>
    </nav>
</aside>
