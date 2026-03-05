<?php
require_once 'config.php';
require_once 'classes.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    if (User::authenticate($username, $password)) {
        redirect('dashboard.php');
    } else {
        $error = 'Invalid username or password';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Barangay Doña Aurora - Login</title>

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

/* ===== BACKGROUND WITH OFFICIALS PHOTO ===== */
.background {
    position: fixed;
    inset: 0;
    background-image: url('images/backgroundphoto.jpg');
    background-size: auto 95%; /* 95% of viewport height */
    background-position: center center;
    background-repeat: no-repeat;
    background-color: #f5f5f5;
    z-index: -2;
}

.background::after {
    content: '';
    position: absolute;
    inset: 0;
    background: rgba(255, 255, 255, 0.75); /* Semi-transparent white overlay */
    backdrop-filter: blur(2px); /* Slight blur effect */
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
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
}

/* ===== TITLE ===== */
.title-section {
    text-align: center;
    background: transparent;
    backdrop-filter: blur(10px);
    padding: 10px 20px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.title-section h1 {
    font-size: 36px;
    font-weight: 700;
    color: #003366;
}

.subtitle {
    font-size: 18px;
    color: #333;
}

.system-name {
    font-size: 18px;
    font-weight: 600;
    color: #8B0000;
}

/* ===== LOGIN CARD ===== */
.login-box {
    background: transparent;
    backdrop-filter: blur(10px);
    padding: 32px 40px; /* INCREASED from 24px 30px */
    border-radius: 14px;
    box-shadow: 0 8px 32px rgba(0,0,0,0.15);
    width: 480px; /* INCREASED from 380px */
    border: 1px solid rgba(255, 255, 255, 0.3);
}

/* ===== FORM ===== */
.form-group {
    margin-bottom: 18px; /* INCREASED from 14px */
}

label {
    font-size: 14px; /* INCREASED from 12px */
    font-weight: 600;
    margin-bottom: 6px; /* INCREASED from 4px */
    display: block;
    color: #333;
}

input {
    width: 100%;
    padding: 12px 16px; /* INCREASED from 10px 12px */
    border-radius: 7px;
    border: 2px solid #e0e0e0;
    background: rgba(250, 250, 250, 0.9);
    font-size: 15px; /* INCREASED from 13px */
    transition: all 0.3s ease;
}

input:focus {
    outline: none;
    border-color: #003366;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(0, 51, 102, 0.1);
}

/* ===== FORGOT PASSWORD LINK ===== */
.forgot-password {
    text-align: right;
    margin-top: -10px; /* ADJUSTED from -8px */
    margin-bottom: 12px; /* INCREASED from 10px */
}

.forgot-password a {
    font-size: 13px; /* INCREASED from 11px */
    color: #003366;
    text-decoration: none;
    font-weight: 600;
}

.forgot-password a:hover {
    text-decoration: underline;
}

/* ===== BUTTONS ===== */
.btn-login {
    width: 100%;
    padding: 12px; /* INCREASED from 10px */
    background: #87CEEB;
    color: #003366;
    border: none;
    border-radius: 7px;
    font-size: 15px; /* INCREASED from 13px */
    font-weight: 700;
    cursor: pointer;
    margin-top: 8px; /* INCREASED from 6px */
    transition: all 0.3s ease;
}

.btn-login:hover {
    background: #6BB6D9;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.divider {
    display: flex;
    align-items: center;
    margin: 16px 0; /* INCREASED from 12px */
    font-size: 14px; /* INCREASED from 12px */
    color: #999;
}

.divider::before,
.divider::after {
    content: '';
    flex: 1;
    border-bottom: 1px solid #ddd;
}

.divider span {
    padding: 0 12px; /* INCREASED from 10px */
}

.btn-signup {
    width: 100%;
    padding: 11px; /* INCREASED from 9px */
    background: white;
    border: 2px solid #87CEEB;
    border-radius: 7px;
    color: #003366;
    font-size: 15px; /* INCREASED from 13px */
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-signup:hover {
    background: #87CEEB;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

/* ===== ERROR ===== */
.error {
    font-size: 14px; /* INCREASED from 12px */
    padding: 10px; /* INCREASED from 7px */
    border-radius: 6px;
    text-align: center;
    margin-bottom: 8px; /* INCREASED from 6px */
    background: #fee;
    color: #c33;
    border: 1px solid #fcc;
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
    text-shadow: 0 1px 2px rgba(0,0,0,0.3);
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
            <h1>WELCOME</h1>
            <p class="subtitle">Barangay Doña Aurora Quezon City</p>
            <p class="system-name">Barangay Residents Data Management System</p>
        </div>

        <img src="images/barangaylogo.png" alt="Barangay Logo">
    </div>

    <div class="login-box">
        <?php if ($error): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required autofocus>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>

            <div class="forgot-password">
                <a href="forgot_password.php">Forgot Password?</a>
            </div>

            <button class="btn-login">Login</button>

            <div class="divider"><span>OR</span></div>

            <button type="button" class="btn-signup"
                onclick="window.location.href='register.php'">
                SIGN UP
            </button>
        </form>
    </div>
</div>

<div class="wave-bottom"></div>
<div class="footer">©2025 Barangay Request Forms And Records</div>

</body>
</html>