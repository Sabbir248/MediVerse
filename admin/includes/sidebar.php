<aside class="admin-sidebar">
    
    <nav>
        <ul>
            
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                <a href="dashboard.php">
                    <span class="nav-icon">📊</span>
                    ড্যাশবোর্ড
                </a>
            </li>
            
            
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'beds.php' ? 'active' : '' ?>">
                <a href="beds.php">
                    <span class="nav-icon">🛏️</span>
                    বেড ম্যানেজমেন্ট
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'bed_requests.php' ? 'active' : '' ?>">
                <a href="bed_requests.php">
                    <span class="nav-icon">📋</span>
                    বেড বুকিং রিকুয়েস্ট
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'admitted_patients.php' ? 'active' : '' ?>">
                <a href="admitted_patients.php">
                    <span class="nav-icon">🏥</span>
                    ভর্তিকৃত রোগী ও রিলিজ
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'booking_history.php' ? 'active' : '' ?>">
                <a href="booking_history.php">
                    <span class="nav-icon">📜</span>
                    বুকিং ইতিহাস
                </a>
            </li>
            
           
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'schedules.php' ? 'active' : '' ?>">
                <a href="schedules.php">
                    <span class="nav-icon">📅</span>
                    ডাক্তার শিডিউল ম্যানেজমেন্ট
                </a>
            </li>
            
            
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'ambulances.php' ? 'active' : '' ?>">
                <a href="ambulances.php">
                    <span class="nav-icon">🚑</span>
                    অ্যাম্বুলেন্স ম্যানেজমেন্ট
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'ambulance_requests.php' ? 'active' : '' ?>">
                <a href="ambulance_requests.php">
                    <span class="nav-icon">📞</span>
                    অ্যাম্বুলেন্স রিকুয়েস্ট
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'ambulance_history.php' ? 'active' : '' ?>">
                <a href="ambulance_history.php">
                    <span class="nav-icon">📋</span>
                    অ্যাম্বুলেন্স ইতিহাস
                </a>
            </li>
            
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'blood_bank.php' ? 'active' : '' ?>">
                <a href="blood_bank.php">
                    <span class="nav-icon">🩸</span>
                    ব্লাড ব্যাংক ম্যানেজমেন্ট
                </a>
            </li>
            
            <?php if ($_SESSION['admin_user_role'] === 'SuperHospitalAdmin'): ?>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'pharmacy_management.php' ? 'active' : '' ?>">
                <a href="pharmacy_management.php">
                    <span class="nav-icon">💊</span>
                    ফার্মেসী ম্যানেজমেন্ট
                </a>
            </li>
           
            <?php endif; ?>
            
            <?php if ($_SESSION['admin_user_role'] === 'SuperHospitalAdmin'): ?>
                <div class="nav-divider"></div>
                
                <li class="<?= basename($_SERVER['PHP_SELF']) == 'manage_lab_tests.php' ? 'active' : '' ?>">
                    <a href="manage_lab_tests.php">
                        <span class="nav-icon">🔬</span>
                        ল্যাব টেস্ট ম্যানেজ
                    </a>
                </li>
                <li class="<?= basename($_SERVER['PHP_SELF']) == 'manage_technicians.php' ? 'active' : '' ?>">
                    <a href="manage_technicians.php">
                        <span class="nav-icon">👨‍🔬</span>
                        টেকনিশিয়ান ম্যানেজমেন্ট
                    </a>
                </li>
                <li class="<?= basename($_SERVER['PHP_SELF']) == 'manage_doctors.php' ? 'active' : '' ?>">
                    <a href="manage_doctors.php">
                        <span class="nav-icon">👨‍⚕️</span>
                        ডাক্তার ম্যানেজমেন্ট
                    </a>
                </li>
                <li class="<?= basename($_SERVER['PHP_SELF']) == 'technician_requests.php' ? 'active' : '' ?>">
                    <a href="technician_requests.php">
                        <span class="nav-icon">📝</span>
                        টেকনিশিয়ান রিকুয়েস্ট
                    </a>
                </li>
                <li class="<?= basename($_SERVER['PHP_SELF']) == 'branches.php' ? 'active' : '' ?>">
                    <a href="branches.php">
                        <span class="nav-icon">🏢</span>
                        শাখা ম্যানেজমেন্ট
                    </a>
                </li>
                <li class="<?= basename($_SERVER['PHP_SELF']) == 'services.php' ? 'active' : '' ?>">
                    <a href="services.php">
                        <span class="nav-icon">⚙️</span>
                        পরিষেবা ও সময়সূচী
                    </a>
                </li>

                <li class="<?= basename($_SERVER['PHP_SELF']) == 'manage_admins.php' ? 'active' : '' ?>">
                    <a href="manage_admins.php">
                        <span class="nav-icon">👥</span>
                        সাব-অ্যাডমিন ম্যানেজ
                    </a>
                </li>
                <!-- <li class="<?= basename($_SERVER['PHP_SELF']) == 'migrations.php' ? 'active' : '' ?>">
                    <a href="migrations.php">
                        <span class="nav-icon">🔄</span>
                        মাইগ্রেশন
                    </a>
                </li> -->
            <?php endif; ?>
        </ul>
    </nav>
  
</aside>
