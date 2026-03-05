<?php
require_once 'config.php';
require_once 'classes.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $contact_number = sanitize($_POST['contact_number']);
    
    try {
        // Get database connection
        $db = Database::getInstance()->getConnection();
        
        // Check if user exists with matching email and join with residents table for contact_number
        $stmt = $db->prepare("
            SELECT u.id, u.username 
            FROM users u
            INNER JOIN residents r ON u.id = r.user_id
            WHERE u.email = ? AND r.contact_number = ?
        ");
        $stmt->execute([$email, $contact_number]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Store user ID in session for password reset
            $_SESSION['reset_user_id'] = $user['id'];
            redirect('reset_password.php');
        } else {
            $error = 'No account found with that email and contact number combination';
        }
    } catch (PDOException $e) {
        $error = 'Database error occurred. Please try again.';
        error_log("Forgot password error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Barangay Doña Aurora - Forgot Password</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html, body {
    height: 100%;
    overflow: hidden;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

/* ===== BACKGROUND ===== */
.background {
    position: fixed;
    inset: 0;
    background: #f0f0f0;
    z-index: -2;
}

.background::after {
    content: '';
    position: absolute;
    inset: 0;
    background: rgba(255,255,255,0.85);
}

/* ===== HEADER BAR ===== */
.header-bar {
    height: 34px;
    background: #8B0000;
    z-index: 3;
}

/* ===== BUILDING ===== */
.building-left {
    position: fixed;
    left: -239px;
    bottom: -5px;
    width: 750px;
    height: 650px;
    background-image: url('images/building.png');
    background-size: contain;
    background-repeat: no-repeat;
    background-position: bottom center;
    opacity: 0.9;
    z-index: 1;         
    pointer-events: none;
}

/* ===== MAIN CONTAINER ===== */
.container {
    height: calc(100vh - 34px - 80px);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 14px;
    position: relative;
    z-index: 3;
}

/* ===== HEADER ROW (LOGOS ON SIDES) ===== */
.header-row {
    display: grid;
    grid-template-columns: auto 1fr auto;
    align-items: center;
    gap: 20px;
    max-width: 720px;
    width: 100%;
}

.header-row img {
    width: 120px;
    height: 90px;
    object-fit: contain;
}

/* ===== TITLE ===== */
.title-section {
    text-align: center;
}

.title-section h1 {
    font-size: 22px;
    font-weight: 700;
}

.subtitle {
    font-size: 13px;
    color: #333;
}

.system-name {
    font-size: 14px;
    font-weight: 600;
}

/* ===== LOGIN CARD ===== */
.login-box {
    background: white;
    padding: 24px 30px;
    border-radius: 14px;
    box-shadow: 0 6px 24px rgba(0,0,0,0.12);
    width: 380px;
}

.page-title {
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 8px;
    color: #003366;
    text-align: center;
}

.page-description {
    font-size: 12px;
    color: #666;
    text-align: center;
    margin-bottom: 18px;
}

/* ===== FORM ===== */
.form-group {
    margin-bottom: 14px;
}

label {
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 4px;
    display: block;
}

input {
    width: 100%;
    padding: 10px 12px;
    border-radius: 7px;
    border: 2px solid #e0e0e0;
    background: #fafafa;
    font-size: 13px;
}

input:focus {
    outline: none;
    border-color: #003366;
    background: #fff;
}

/* ===== BUTTONS ===== */
.btn-login {
    width: 100%;
    padding: 10px;
    background: #87CEEB;
    color: #003366;
    border: none;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    margin-top: 6px;
}

.btn-login:hover {
    background: #6fb8d8;
}

.divider {
    display: flex;
    align-items: center;
    margin: 12px 0;
    font-size: 12px;
    color: #999;
}

.divider::before,
.divider::after {
    content: '';
    flex: 1;
    border-bottom: 1px solid #ddd;
}

.divider span {
    padding: 0 10px;
}

.btn-signup {
    width: 100%;
    padding: 9px;
    background: white;
    border: 2px solid #87CEEB;
    border-radius: 7px;
    color: #003366;
    font-weight: 700;
    cursor: pointer;
    font-size: 13px;
}

.btn-signup:hover {
    background: #f5f5f5;
}

/* ===== ERROR & SUCCESS ===== */
.error {
    font-size: 12px;
    padding: 7px;
    border-radius: 6px;
    text-align: center;
    margin-bottom: 12px;
    background: #fee;
    color: #c33;
}

.success {
    font-size: 12px;
    padding: 7px;
    border-radius: 6px;
    text-align: center;
    margin-bottom: 12px;
    background: #efe;
    color: #3c3;
}

/* ===== WAVE + FOOTER ===== */
.wave-bottom {
    position: fixed;
    bottom: 0;
    width: 100%;
    height: 80px;
    background: #003366;
    clip-path: ellipse(100% 100% at 50% 100%);
    z-index: -1;
}

.footer {
    position: fixed;
    bottom: 8px;
    width: 100%;
    text-align: center;
    color: white;
    font-size: 11px;
    z-index: 2;
}
</style>
</head>

<body>

<div class="header-bar"></div>
<div class="background"></div>
<div class="building-left"></div>

<div class="container">

    <!-- LOGOS ON BOTH SIDES -->
    <div class="header-row">
        <img src="images/Quezonlogo.png" alt="Quezon Logo">

        <div class="title-section">
            <h1>PASSWORD RECOVERY</h1>
            <p class="subtitle">Barangay Doña Aurora Quezon City</p>
            <p class="system-name">Barangay Residents Data Management System</p>
        </div>

        <img src="images/barangaylogo.png" alt="Barangay Logo">
    </div>

    <div class="login-box">
        <h2 class="page-title">Forgot Password</h2>
        <p class="page-description">Enter your email and contact number to verify your identity</p>

        <?php if ($error): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success"><?= $success ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required autofocus placeholder="Enter your email">
            </div>

            <div class="form-group">
                <label>Contact Number</label>
                <input type="text" name="contact_number" required placeholder="Enter your contact number">
            </div>

            <button class="btn-login">Verify Account</button>

            <div class="divider"><span>OR</span></div>

            <button type="button" class="btn-signup"
                onclick="window.location.href='login.php'">
                BACK TO LOGIN
            </button>
        </form>
    </div>
</div>

<div class="wave-bottom"></div>
<div class="footer">©2025 Barangay Request Forms And Records</div>

</body>
</html>