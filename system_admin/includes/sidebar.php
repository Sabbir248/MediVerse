<aside class="admin-sidebar">
   
    <nav>
        <ul>
            
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                <a href="../system_admin/dashboard.php">
                    <span class="nav-icon">📊</span>
                    ড্যাশবোর্ড
                </a>
            </li>
            
           
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'hospitals.php' ? 'active' : '' ?>">
                <a href="../system_admin/hospitals.php">
                    <span class="nav-icon">🏥</span>
                    হাসপাতাল ম্যানেজমেন্ট
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'branch_requests.php' ? 'active' : '' ?>">
                <a href="../system_admin/branch_requests.php">
                    <span class="nav-icon">📝</span>
                    শাখার আবেদন
                </a>
            </li>
            
           
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'doctor_verification.php' ? 'active' : '' ?>">
                <a href="../system_admin/doctor_verification.php">
                    <span class="nav-icon">👨‍⚕️</span>
                    ডাক্তার ভেরিফিকেশন
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'technician_verification.php' ? 'active' : '' ?>">
                <a href="../system_admin/technician_verification.php">
                    <span class="nav-icon">👨‍🔬</span>
                    টেকনিশিয়ান ভেরিফিকেশন
                </a>
            </li>
           
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'driver_verification.php' ? 'active' : '' ?>">
                <a href="../system_admin/driver_verification.php">
                    <span class="nav-icon">🚑</span>
                    ড্রাইভার ভেরিফিকেশন
                </a>
            </li>
             <li class="<?= basename($_SERVER['PHP_SELF']) == 'pharmacies.php' ? 'active' : '' ?>">
                <a href="pharmacies.php">
                    <span class="nav-icon">💊</span>
                    ফার্মেসী তালিকা
                </a>
            </li>
             <li class="<?= basename($_SERVER['PHP_SELF']) == 'pharmacy_applications.php' ? 'active' : '' ?>">
                <a href="pharmacy_applications.php">
                    <span class="nav-icon">📝</span>
                    ফার্মেসী রিকুয়েস্ট
                </a>
            </li>
            
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>">
                <a href="../system_admin/users.php">
                    <span class="nav-icon">👥</span>
                    ব্যবহারকারী ম্যানেজমেন্ট
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'activity_logs.php' ? 'active' : '' ?>">
                <a href="../system_admin/activity_logs.php">
                    <span class="nav-icon">📈</span>
                    Activity Logs
                </a>
            </li>
        </ul>
    </nav>
   
</aside>
