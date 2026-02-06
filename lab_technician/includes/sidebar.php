<aside class="admin-sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-flask"></i> Lab Panel</h3>
        <p>Lab Technician</p>
    </div>
    
    <nav>
        <ul>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
                <a href="index.php">
                    <span class="nav-icon"><i class="fas fa-home"></i></span>
                    ড্যাশবোর্ড
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                <a href="dashboard.php">
                    <span class="nav-icon"><i class="fas fa-list"></i></span>
                    সকল অ্যাপয়েন্টমেন্ট
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'join_hospital.php' ? 'active' : '' ?>">
                <a href="join_hospital.php">
                    <span class="nav-icon"><i class="fas fa-hospital"></i></span>
                    হাসপাতালে যোগদান
                </a>
            </li>
        </ul>
    </nav>
</aside>


