<?php
include_once('includes/db_config.php');
include_once('includes/validation.php');
include_once('includes/csrf.php');
include_once('includes/rate_limiter.php');
include_once('includes/ActivityLog.php');
include_once('includes/header.php');

// Add Select2 CSS for searchable district dropdown
if (!isset($select2_included)) {
    echo '<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />';
}

$error = '';
$old_input = [];
$rate_limited = false;

// Fetch districts for the dropdown
$districts_stmt = $conn->prepare("SELECT id, name FROM districts ORDER BY name ASC");
$districts_stmt->execute();
$districts = $districts_stmt->get_result();

// Check if rate limited before processing
if (is_registration_limited()) {
    $rate_limited = true;
    $error = "অনেক বেশি রেজিস্ট্রেশন চেষ্টা করা হয়েছে। অনুগ্রহ করে ১ ঘন্টা পর আবার চেষ্টা করুন।";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$rate_limited) {
    // Verify CSRF token
    if (!csrf_verify()) {
        $error = 'অবৈধ অনুরোধ। অনুগ্রহ করে পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        // Store old input for form repopulation
        $old_input = [
            'full_name' => $_POST['full_name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'phone' => $_POST['phone'] ?? '',
            'district_id' => $_POST['district_id'] ?? ''
        ];
        
        // Validate input
        $validator = new Validator();
        
        $validator->required('full_name', $_POST['full_name'] ?? '', 'পুরো নাম');
        $validator->minLength('full_name', $_POST['full_name'] ?? '', 2, 'পুরো নাম');
        $validator->maxLength('full_name', $_POST['full_name'] ?? '', 100, 'পুরো নাম');
        
        $validator->required('email', $_POST['email'] ?? '', 'ইমেইল');
        $validator->email('email', $_POST['email'] ?? '');
        
        $validator->required('phone', $_POST['phone'] ?? '', 'ফোন নম্বর');
        $validator->phone('phone', $_POST['phone'] ?? '');
        
        $validator->required('district_id', $_POST['district_id'] ?? '', 'জেলা');
        
        $validator->required('password', $_POST['password'] ?? '', 'পাসওয়ার্ড');
        $validator->password('password', $_POST['password'] ?? '', 6);
        
        $validator->confirmPassword('confirm_password', $_POST['password'] ?? '', $_POST['confirm_password'] ?? '');
        
        if ($validator->fails()) {
            $error = $validator->getFirstError();
        } else {
            // Sanitize inputs
            $full_name = sanitize_string($_POST['full_name']);
            $email = sanitize_email($_POST['email']);
            $phone = sanitize_phone($_POST['phone']);
            $district_id = (int)$_POST['district_id'];
            $password_hash = password_hash($_POST['password'], PASSWORD_BCRYPT);
            
            try {
                $stmt = $conn->prepare("INSERT INTO users (full_name, email, phone, district_id, password_hash, role) VALUES (?, ?, ?, ?, ?, 'Patient')");
                $stmt->bind_param("sssis", $full_name, $email, $phone, $district_id, $password_hash);
                $stmt->execute();
                $new_user_id = $stmt->insert_id;

                // Log successful registration
                $activityLog = new ActivityLog($conn, $new_user_id);
                $activityLog->log(ActivityLog::CATEGORY_AUTH, 'REGISTER_SUCCESS', "New user registered: $full_name", 'user', $new_user_id, ActivityLog::STATUS_SUCCESS, ['email' => $email, 'phone' => $phone]);

                // Record registration attempt for rate limiting
                record_registration_attempt();
                
                // Regenerate CSRF token after successful submission
                CSRF::regenerate();
                
                header("Location: login.php?registration=success");
                exit();

            } catch (mysqli_sql_exception $exception) {
                // Log failed registration
                $activityLog = new ActivityLog($conn);
                $activityLog->log(ActivityLog::CATEGORY_AUTH, 'REGISTER_SUCCESS', "Registration failed for email: $email", 'user', null, ActivityLog::STATUS_FAILED, ['reason' => $exception->getMessage()]);
                
                if ($conn->errno === 1062) {
                    if (strpos($exception->getMessage(), 'email')) {
                        $error = 'এই ইমেইল অ্যাড্রেসটি ইতিমধ্যে ব্যবহৃত হয়েছে। অনুগ্রহ করে অন্য একটি ইমেইল ব্যবহার করুন।';
                    } elseif (strpos($exception->getMessage(), 'phone')) {
                        $error = 'এই ফোন নম্বরটি ইতিমধ্যে ব্যবহৃত হয়েছে। অনুগ্রহ করে অন্য একটি ফোন নম্বর ব্যবহার করুন।';
                    } else {
                        $error = 'এই তথ্যটি ইতিমধ্যে ব্যবহৃত হয়েছে।';
                    }
                } else {
                    $error = 'রেজিস্ট্রেশন ব্যর্থ হয়েছে। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।';
                }
            }
        }
    }
}
?>

<style>
/* ===== District Select Section - Clean & Modern ===== */
.form-group.district-dropdown {
    margin-bottom: 20px;
}

.form-group.district-dropdown > label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    margin-bottom: 8px;
    color: var(--secondary-color, #2c3e50);
}

.form-group.district-dropdown > label .label-icon {
    display: inline-block;
    width: 20px;
    height: 20px;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2327ae60' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z'/%3E%3Ccircle cx='12' cy='10' r='3'/%3E%3C/svg%3E") no-repeat center;
    background-size: contain;
    flex-shrink: 0;
    vertical-align: middle;
}

.district-selector {
    position: relative;
}

.district-selector .select2-container {
    width: 100% !important;
}

/* Trigger - matches form inputs, clean white with green accent */
.district-selector .select2-container--default .select2-selection--single {
    height: 46px;
    min-height: 46px;
    border: 1px solid var(--border-color, #e0e0e0);
    border-radius: 8px;
    background: #fff;
    display: flex;
    align-items: center;
    padding: 0 14px 0 40px;
    transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    position: relative;
}

.district-selector .select2-container--default .select2-selection--single:hover {
    border-color: #bdc3c7;
    background: #fafafa;
}

.district-selector .select2-container--default .select2-selection--single:focus,
.district-selector .select2-container--default.select2-container--focus .select2-selection--single {
    border-color: var(--primary-color, #27ae60);
    box-shadow: 0 0 0 3px rgba(39, 174, 96, 0.12);
    outline: none;
    background: #fff;
}

.district-selector .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 44px;
    font-size: 16px;
    color: var(--text-color, #333);
    padding-left: 0;
    font-weight: 500;
    font-family: 'Hind Siliguri', sans-serif;
}

.district-selector .select2-container--default .select2-selection--single .select2-selection__placeholder {
    color: #95a5a6;
}

/* Location icon inside trigger (left) */
.district-selector .select2-selection--single .select2-selection__rendered {
    position: relative;
}

.district-selector .select2-container--default .select2-selection--single::before {
    content: '';
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    width: 18px;
    height: 18px;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2395a5a6' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z'/%3E%3Ccircle cx='12' cy='10' r='3'/%3E%3C/svg%3E") no-repeat center;
    background-size: contain;
    pointer-events: none;
    z-index: 1;
}

.district-selector .select2-container--default.select2-container--open .select2-selection--single::before,
.district-selector .select2-container--default.select2-container--focus .select2-selection--single::before {
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2327ae60' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z'/%3E%3Ccircle cx='12' cy='10' r='3'/%3E%3C/svg%3E");
}

.district-selector .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 44px;
    right: 12px;
    transition: transform 0.25s ease;
}

.district-selector .select2-container--default .select2-selection--single .select2-selection__arrow b {
    border-color: #7f8c8d transparent transparent transparent;
    border-width: 6px 6px 0 6px;
    margin-left: -6px;
    transition: border-color 0.2s ease;
}

.district-selector .select2-container--default.select2-container--open .select2-selection--single .select2-selection__arrow b {
    border-color: var(--primary-color, #27ae60) transparent transparent transparent;
    transform: rotate(180deg);
}

/* ===== Dropdown panel – polished card ===== */
.district-dropdown .select2-dropdown {
    border: none !important;
    border-radius: 14px !important;
    overflow: hidden;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.04), 0 14px 40px rgba(0, 0, 0, 0.12), 0 0 0 1px rgba(39, 174, 96, 0.08);
    margin-top: 8px;
    background: #fff;
}

/* Top accent strip */
.district-dropdown .select2-dropdown::before {
    content: '';
    display: block;
    height: 3px;
    background: linear-gradient(90deg, #27ae60 0%, #2ecc71 50%, #27ae60 100%);
    background-size: 200% 100%;
    animation: dropdownAccent 4s ease infinite;
}

@keyframes dropdownAccent {
    0%, 100% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
}

/* Search area */
.district-dropdown .select2-search--dropdown {
    padding: 14px 14px 12px;
    background: linear-gradient(180deg, #fafbfc 0%, #f5f7f9 100%);
    border-bottom: 1px solid #e8ecef;
}

.district-dropdown .select2-search--dropdown .select2-search__field {
    width: 100%;
    padding: 12px 16px 12px 42px;
    border: 1px solid #e2e6ea;
    border-radius: 10px;
    font-size: 15px;
    font-family: 'Hind Siliguri', sans-serif;
    transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2395a5a6' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='8'/%3E%3Cpath d='m21 21-4.35-4.35'/%3E%3C/svg%3E") no-repeat 14px center;
    background-size: 18px;
}

.district-dropdown .select2-search--dropdown .select2-search__field:hover {
    border-color: #c8cdd2;
}

.district-dropdown .select2-search--dropdown .select2-search__field:focus {
    border-color: #27ae60;
    outline: none;
    box-shadow: 0 0 0 3px rgba(39, 174, 96, 0.15);
    background-color: #fff;
}

.district-dropdown .select2-search--dropdown .select2-search__field::placeholder {
    color: #95a5a6;
}

/* Results list */
.district-dropdown .select2-results__options {
    max-height: 280px;
    padding: 8px 0 10px;
    overflow-y: auto;
}

/* Custom scrollbar for dropdown list */
.district-dropdown .select2-results__options::-webkit-scrollbar {
    width: 8px;
}

.district-dropdown .select2-results__options::-webkit-scrollbar-track {
    background: #f1f3f5;
    border-radius: 4px;
    margin: 4px 0;
}

.district-dropdown .select2-results__options::-webkit-scrollbar-thumb {
    background: #c1c8cd;
    border-radius: 4px;
}

.district-dropdown .select2-results__options::-webkit-scrollbar-thumb:hover {
    background: #27ae60;
}

.district-dropdown .select2-results__option {
    padding: 13px 20px 13px 48px;
    margin: 2px 10px;
    font-size: 15px;
    font-family: 'Hind Siliguri', sans-serif;
    transition: background 0.2s ease, color 0.2s ease, transform 0.15s ease;
    border: none;
    border-radius: 10px;
    position: relative;
}

.district-dropdown .select2-results__option::before {
    content: '📍';
    position: absolute;
    left: 20px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 15px;
    opacity: 0.7;
}

.district-dropdown .select2-results__option:hover {
    background: linear-gradient(90deg, rgba(39, 174, 96, 0.08) 0%, rgba(39, 174, 96, 0.04) 100%);
}

.district-dropdown .select2-results__option--highlighted[aria-selected] {
    background: linear-gradient(90deg, rgba(39, 174, 96, 0.14) 0%, rgba(39, 174, 96, 0.06) 100%);
    color: #1a2520;
    font-weight: 600;
}

.district-dropdown .select2-results__option--highlighted[aria-selected]::before {
    opacity: 1;
}

.district-dropdown .select2-results__option[aria-selected="true"] {
    background: linear-gradient(90deg, #e8f5e9 0%, #dcf0de 100%);
    color: #1e7b4a;
    font-weight: 600;
    border: 1px solid rgba(39, 174, 96, 0.2);
}

.district-dropdown .select2-results__option[aria-selected="true"]::after {
    content: '✓';
    position: absolute;
    right: 20px;
    top: 50%;
    transform: translateY(-50%);
    width: 22px;
    height: 22px;
    line-height: 22px;
    text-align: center;
    background: rgba(39, 174, 96, 0.2);
    color: #27ae60;
    font-weight: bold;
    font-size: 12px;
    border-radius: 50%;
}

.district-dropdown .select2-results__option--no-results {
    color: #7f8c8d;
    font-style: italic;
    padding: 28px 20px;
    text-align: center;
    background: #f8f9fa;
    margin: 2px 10px;
    border-radius: 10px;
}

.district-dropdown .select2-selection__placeholder {
    color: #95a5a6;
    font-family: 'Hind Siliguri', sans-serif;
}

/* Dropdown open animation */
.district-dropdown .select2-dropdown--below,
.district-dropdown .select2-dropdown--above {
    animation: districtDropdownIn 0.28s cubic-bezier(0.34, 1.2, 0.64, 1);
}

@keyframes districtDropdownIn {
    from {
        opacity: 0;
        transform: translateY(-12px) scale(0.98);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

/* Label Icons */
.auth-form .form-group label {
    display: flex !important;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.auth-form .form-group .label-icon {
    flex-shrink: 0;
    width: 20px;
    height: 20px;
    margin-left: auto;
}

.auth-form .form-group .label-icon svg {
    width: 100%;
    height: 100%;
    display: block;
}

/* District selector icon */
.district-dropdown label {
    display: flex !important;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.district-dropdown .label-icon {
    flex-shrink: 0;
    width: 20px;
    height: 20px;
    margin-left: auto;
}

.district-dropdown .label-icon svg {
    width: 100%;
    height: 100%;
    display: block;
}

/* Form Animations */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes slideInLeft {
    from {
        opacity: 0;
        transform: translateX(-30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.02); }
}

.auth-container {
    animation: fadeInUp 0.6s ease-out;
}

.auth-form {
    animation: fadeInUp 0.7s ease-out 0.2s both;
}

.auth-form h2 {
    animation: slideInLeft 0.5s ease-out 0.3s both;
}

.form-group {
    animation: fadeInUp 0.5s ease-out forwards;
    opacity: 0;
}

.form-group:nth-child(2) { animation-delay: 0.2s; }
.form-group:nth-child(3) { animation-delay: 0.3s; }
.form-group:nth-child(4) { animation-delay: 0.4s; }
.form-group:nth-child(5) { animation-delay: 0.5s; }
.form-group:nth-child(6) { animation-delay: 0.6s; }
.form-group:nth-child(7) { animation-delay: 0.7s; }
.form-group:nth-child(8) { animation-delay: 0.8s; }

.form-group input:focus,
.form-group select:focus {
    animation: pulse 0.3s ease-out;
    box-shadow: 0 0 0 3px rgba(39, 174, 96, 0.2);
}

.btn:hover {
    animation: pulse 0.3s ease-out;
    transform: translateY(-2px);
}

.auth-switch {
    animation: fadeInUp 0.5s ease-out 0.9s both;
}
</style>

<main>
    <div class="auth-container">
        <form action="register.php" method="POST" class="auth-form">
            <?= csrf_field() ?>
            <h2>নতুন অ্যাকাউন্ট তৈরি করুন</h2>
            
            <?php if($error): ?>
                <p class="error-msg"><?= e($error) ?></p>
            <?php endif; ?>

            <div class="form-group">
                <label for="full_name">পুরো নাম <span class="label-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span></label>
                <input type="text" name="full_name" value="<?= attr($old_input['full_name'] ?? '') ?>" required <?= $rate_limited ? 'disabled' : '' ?>>
            </div>
            <div class="form-group">
                <label for="email">ইমেইল <span class="label-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg></span></label>
                <input type="email" name="email" value="<?= attr($old_input['email'] ?? '') ?>" required <?= $rate_limited ? 'disabled' : '' ?>>
            </div>
            <div class="form-group">
                <label for="phone">ফোন নম্বর <span class="label-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg></span></label>
                <input type="text" name="phone" value="<?= attr($old_input['phone'] ?? '') ?>" required placeholder="01XXXXXXXXX" <?= $rate_limited ? 'disabled' : '' ?>>
            </div>
            <div class="form-group district-dropdown">
                <label for="district_id"> জেলা <span class="label-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="10" r="3"/><path d="M12 21.7C17.3 17 20 13 20 10a8 8 0 1 0-16 0c0 3 2.7 7 8 11.7z"/></svg></span></label>
                <div class="district-selector">
                    <select name="district_id" id="district_id" class="district-select" required>
                        <option value="" >-- জেলা নির্বাচন করুন --</option>
                        <?php if($districts) { while($dist = $districts->fetch_assoc()): ?>
                            <option value="<?= $dist['id'] ?>" <?= (isset($old_input['district_id']) && $old_input['district_id'] == $dist['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dist['name']) ?>
                            </option>
                        <?php endwhile; } ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="password">পাসওয়ার্ড (কমপক্ষে ৬ অক্ষর) <span class="label-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span></label>
                <input type="password" name="password" required minlength="6" <?= $rate_limited ? 'disabled' : '' ?>>
            </div>
            <div class="form-group">
                <label for="confirm_password">কনফার্ম পাসওয়ার্ড <span class="label-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span></label>
                <input type="password" name="confirm_password" required minlength="6" <?= $rate_limited ? 'disabled' : '' ?>>
            </div>
            <button type="submit" class="btn auth-btn" <?= $rate_limited ? 'disabled' : '' ?>>রেজিস্টার করুন</button>
            <p class="auth-switch">ইতিমধ্যে অ্যাকাউন্ট আছে?? <a href="login.php">লগ-ইন করুন</a></p>
            <p class="auth-switch" style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #e0e0e0;">
                <i class="fas fa-ambulance"></i> অ্যাম্বুলেন্স ড্রাইভার হিসেবে রেজিস্টার করতে চান? 
                <a href="driver/register.php"><i class="fas fa-user-plus"></i> ড্রাইভার রেজিস্ট্রেশন</a>
            </p>
        </form>
    </div>
</main>

<!-- jQuery (required by Select2) -->
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Select2 for district selector with search functionality
    jQuery('#district_id').select2({
        placeholder: '-- জেলা নির্বাচন করুন --',
        allowClear: true,
        minimumInputLength: 0,
        language: {
            inputTooShort: function() {
                return 'জেলার নাম লিখুন...';
            },
            searching: function() {
                return 'খুঁজছি...';
            },
            noResults: function() {
                return 'কোনো জেলা পাওয়া যায়নি';
            },
            loadingMore: function() {
                return 'আরও লোড হচ্ছে...';
            }
        },
        dropdownCssClass: 'district-dropdown',
        escapeMarkup: function(markup) {
            return markup;
        }
    });
});
</script>

<?php include_once('includes/footer.php'); ?>
