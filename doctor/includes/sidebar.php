<aside class="admin-sidebar">
    
    <nav>
        <ul>
            
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                <a href="dashboard.php">
                    <i class="fas fa-chart-line"></i>
                    ড্যাশবোর্ড
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'appointments.php' ? 'active' : '' ?>">
                <a href="appointments.php">
                    <i class="fas fa-calendar-check"></i>
                    অ্যাপয়েন্টমেন্টসমূহ
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'schedules.php' ? 'active' : '' ?>">
                <a href="schedules.php">
                    <i class="fas fa-clock"></i>
                    আমার শিডিউল
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'patient_history.php' ? 'active' : '' ?>">
                <a href="patient_history.php">
                    <i class="fas fa-history"></i>
                    রোগীর ইতিহাস
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'manage_signature.php' ? 'active' : '' ?>">
                <a href="manage_signature.php">
                    <i class="fas fa-signature"></i>
                    স্বাক্ষর ম্যানেজমেন্ট
                </a>
            </li>
        </ul>
    </nav>
   
</aside>
