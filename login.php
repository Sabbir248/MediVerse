<?php
// Safe session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php"); // Using .php extension
    exit();
}

include_once('includes/db_config.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, password_hash FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['password_hash'])) {
            // Regenerate session ID for security
            session_regenerate_id(true); 
            
            $_SESSION['user_id'] = $user['id'];

            // Redirect to the intended page or dashboard with .php extension
            $redirect_url = $_GET['redirect_url'] ?? 'dashboard.php';
            header("Location: " . $redirect_url);
            exit();
        }
    }
    $error = 'ভুল ইমেইল অথবা পাসওয়ার্ড।';
}

include_once('includes/header.php'); 
?>
<main>
    <div class="auth-container">
        <form action="login.php" method="POST" class="auth-form"> <!-- action updated back to "login.php" -->
            <h2>আপনার অ্যাকাউন্টে লগ-ইন করুন</h2>
            <?php if($error): ?><p class="error-msg"><?= htmlspecialchars($error) ?></p><?php endif; ?>
            <?php if(isset($_GET['registration']) && $_GET['registration'] == 'success'): ?>
                <p class="success-msg">রেজিস্ট্রেশন সফল হয়েছে! অনুগ্রহ করে লগ-ইন করুন।</p>
            <?php endif; ?>
            <div class="form-group"><label for="email">ইমেইল</label><input type="email" name="email" required></div>
            <div class="form-group"><label for="password">পাসওয়ার্ড</label><input type="password" name="password" required></div>
            <button type="submit" class="btn auth-btn">লগ-ইন করুন</button>
            <p class="auth-switch">অ্যাকাউন্ট নেই? <a href="register.php">রেজিস্ট্রেশন করুন</a></p>
        </form>
    </div>
</main>
<?php include_once('includes/footer.php'); ?>
