<aside class="admin-sidebar">
    <nav>
        <ul>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                <a href="dashboard.php">ড্যাশবোর্ড</a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'beds.php' ? 'active' : '' ?>">
                <a href="beds.php">বেড স্ট্যাটাস</a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'bed_requests.php' ? 'active' : '' ?>">
                <a href="bed_requests.php">বেড বুকিং রিকুয়েস্ট</a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'booking_history.php' ? 'active' : '' ?>">
                <a href="booking_history.php">বুকিং ইতিহাস</a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'schedules.php' ? 'active' : '' ?>">
                <a href="schedules.php">ডাক্তার শিডিউল</a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'ambulances.php' ? 'active' : '' ?>">
                <a href="ambulances.php">অ্যাম্বুলেন্স ম্যানেজ</a>
            </li>
            <!-- <li class="<?= basename($_SERVER['PHP_SELF']) == 'staff.php' ? 'active' : '' ?>">
                <a href="staff.php">স্টাফ ম্যানেজমেন্ট</a>
            </li> -->
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'ambulance_requests.php' ? 'active' : '' ?>">
                <a href="ambulance_requests.php">অ্যাম্বুলেন্স রিকুয়েস্ট</a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'ambulance_history.php' ? 'active' : '' ?>">
                <a href="ambulance_history.php">অ্যাম্বুলেন্স ইতিহাস</a>
            </li>
            <!-- <li class="<?= basename($_SERVER['PHP_SELF']) == 'pharmacy.php' ? 'active' : '' ?>">
                <a href="pharmacy.php">ফার্মেসি স্টক</a>
            </li> -->
            
            <?php if ($_SESSION['admin_user_role'] === 'SuperHospitalAdmin'): ?>
                <li class="<?= basename($_SERVER['PHP_SELF']) == 'manage_lab_tests.php' ? 'active' : '' ?>">
                    <a href="manage_lab_tests.php">ল্যাব টেস্ট ম্যানেজ</a>
                </li>
                <li class="<?= basename($_SERVER['PHP_SELF']) == 'manage_technicians.php' ? 'active' : '' ?>">
                    <a href="manage_technicians.php">টেকনিশিয়ান ম্যানেজমেন্ট</a>
                </li>
                <li class="<?= basename($_SERVER['PHP_SELF']) == 'manage_doctors.php' ? 'active' : '' ?>">
                    <a href="manage_doctors.php">ডাক্তার ম্যানেজমেন্ট</a>
                </li>
                  <li class="<?= basename($_SERVER['PHP_SELF']) == 'technician_requests.php' ? 'active' : '' ?>">
                    <a href="technician_requests.php">টেকনিশিয়ান রিকুয়েস্ট</a>
                </li>
                 <li class="<?= basename($_SERVER['PHP_SELF']) == 'branches.php' ? 'active' : '' ?>"><a href="branches.php">শাখা ম্যানেজমেন্ট</a></li>
                <li class="<?= basename($_SERVER['PHP_SELF']) == 'manage_admins.php' ? 'active' : '' ?>">
                   
                <a href="manage_admins.php">সাব-অ্যাডমিন ম্যানেজ</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</aside>
