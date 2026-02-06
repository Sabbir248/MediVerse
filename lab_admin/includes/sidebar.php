<aside class="admin-sidebar">
    
    <nav>
        <ul>
          
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
                <a href="../lab_admin/index.php">
                    <span class="nav-icon">📊</span>
                    ড্যাশবোর্ড
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'appointments.php' ? 'active' : '' ?>">
                <a href="../lab_admin/appointments.php">
                    <span class="nav-icon">🧪</span>
                    অ্যাপয়েন্টমেন্ট
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'schedules.php' ? 'active' : '' ?>">
                <a href="../lab_admin/schedules.php">
                    <span class="nav-icon">📅</span>
                    ল্যাব শিডিউল
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'technicians.php' ? 'active' : '' ?>">
                <a href="../lab_admin/technicians.php">
                    <span class="nav-icon">👨‍⚕️</span>
                    টেকনিশিয়ান
                </a>
            </li>
        </ul>
    </nav>
  
</aside>
