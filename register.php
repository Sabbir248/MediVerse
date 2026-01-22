<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    
    if ($password !== $confirm_password) {
        $error = 'পাসওয়ার্ড এবং কনফার্ম পাসওয়ার্ড মিলছে না।';
    } elseif (strlen($password) < 6) {
        $error = 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।';
    } else {
        
        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        
        
        try {
            
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'Patient')");
            $stmt->bind_param("ssss", $full_name, $email, $phone, $password_hash);
            
            
            $stmt->execute();

            
            header("Location: login.php?registration=success");
            exit();

        } catch (mysqli_sql_exception $exception) {
            
            if ($conn->errno === 1062) {
               
                if (strpos($exception->getMessage(), 'email')) {
                    $error = 'এই ইমেইল অ্যাড্রেসটি ইতিমধ্যে ব্যবহৃত হয়েছে। অনুগ্রহ করে অন্য একটি ইমেইল ব্যবহার করুন।';
                } elseif (strpos($exception->getMessage(), 'phone')) {
                    $error = 'এই ফোন নম্বরটি ইতিমধ্যে ব্যবহৃত হয়েছে। অনুগ্রহ করে অন্য একটি ফোন নম্বর ব্যবহার করুন।';
                } else {
                    $error = 'এই তথ্যটি ইতিমধ্যে ব্যবহৃত হয়েছে।';
                }
            } else {
                
                $error = 'রেজিস্ট্রেশন ব্যর্থ হয়েছে। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।';
                
            }
        }
    }
}
?>
<main>
    <div class="auth-container">
        <form action="register.php" method="POST" class="auth-form">
            <h2>নতুন অ্যাকাউন্ট তৈরি করুন</h2>
            
            <?php if($error): ?>
                <p class="error-msg"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <div class="form-group">
                <label for="full_name">পুরো নাম</label>
                <input type="text" name="full_name" required>
            </div>
            <div class="form-group">
                <label for="email">ইমেইল</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="phone">ফোন নম্বর</label>
                <input type="text" name="phone" required>
            </div>
            <div class="form-group">
                <label for="password">পাসওয়ার্ড (কমপক্ষে ৬ অক্ষর)</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">কনফার্ম পাসওয়ার্ড</label>
                <input type="password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn auth-btn">রেজিস্টার করুন</button>
            <p class="auth-switch">Already have an account? <a href="login.php">Log In</a></p>
        </form>
    </div>
</main>
<?php include_once('includes/footer.php'); ?>
