<aside class="admin-sidebar">
    <nav>
        <ul>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                <a href="dashboard.php">ড্যাশবোর্ড</a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'hospitals.php' ? 'active' : '' ?>">
                <a href="hospitals.php">হাসপাতাল ম্যানেজমেন্ট</a>
            </li>
             <li class="<?= basename($_SERVER['PHP_SELF']) == 'branch_requests.php' ? 'active' : '' ?>"><a href="branch_requests.php">শাখার আবেদন</a></li>
             
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'doctor_verification.php' ? 'active' : '' ?>">
                <a href="doctor_verification.php">ডাক্তার ভেরিফিকেশন</a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'technician_verification.php' ? 'active' : '' ?>">
                <a href="technician_verification.php">টেকনিশিয়ান ভেরিফিকেশন</a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>">
                <a href="users.php">ব্যবহারকারী ম্যানেজমেন্ট</a>
            </li>
        </ul>
    </nav>
</aside>
