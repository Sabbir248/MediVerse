<aside class="admin-sidebar">
    <nav>
        <ul>
            <!-- Check if the current page is 'dashboard.php' -->
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                <a href="dashboard.php">ড্যাশবোর্ড</a>
            </li>

            <!-- THIS IS THE KEY FIX -->
            <!-- Check if the current page is 'appointments.php' -->
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'appointments.php' ? 'active' : '' ?>">
                <a href="appointments.php">অ্যাপয়েন্টমেন্টসমূহ</a>
            </li>

            <!-- Check if the current page is 'schedules.php' -->
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'schedules.php' ? 'active' : '' ?>">
                <a href="schedules.php">আমার শিডিউল</a>
            </li>
        </ul>
    </nav>
</aside>
