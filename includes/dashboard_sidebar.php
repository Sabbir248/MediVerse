<aside class="dashboard-sidebar">
    <ul>
        <!-- Check which page is active and apply the 'active' class -->
        <li class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
            <a href="dashboard.php">আমার অ্যাপয়েন্টমেন্ট</a>
        </li>
        <li class="<?= basename($_SERVER['PHP_SELF']) == 'medical_records.php' ? 'active' : '' ?>">
            <a href="medical_records.php">মেডিকেল রেকর্ডস</a>
        </li>
                <li class="<?= basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : '' ?>">
            <a href="profile.php">প্রোফাইল এডিট</a>
        </li>

    </ul>
</aside>
