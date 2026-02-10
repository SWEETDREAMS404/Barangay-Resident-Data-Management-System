<?php
require_once 'config.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $email = sanitize($_POST['email']);
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);

        if ($stmt->fetch()) {
            $error = 'Username already exists';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare(
                "INSERT INTO users (username, password, email, role, first_name, last_name)
                 VALUES (?, ?, ?, 'resident', ?, ?)"
            );

            if ($stmt->execute([$username, $hashedPassword, $email, $first_name, $last_name])) {
                $success = 'Registration successful! You may now login.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Barangay Doña Aurora - Register</title>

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

/* ===== BUILDING (FIXED) ===== */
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
    gap: 12px;

    position: relative;
    z-index: 3;
    overflow-y: auto;
    padding: 20px 0;
}

/* ===== HEADER ROW ===== */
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

/* ===== CARD ===== */
.register-box {
    background: white;
    padding: 20px 26px;
    border-radius: 14px;
    box-shadow: 0 6px 24px rgba(0,0,0,0.12);
    width: 380px;
}

/* ===== FORM ===== */
.form-group {
    margin-bottom: 10px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

label {
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 4px;
    display: block;
}

input {
    width: 100%;
    padding: 9px 11px;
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
.btn-primary {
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

.divider {
    display: flex;
    align-items: center;
    margin: 10px 0;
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

.btn-secondary {
    width: 100%;
    padding: 9px;
    background: white;
    border: 2px solid #87CEEB;
    border-radius: 7px;
    color: #003366;
    font-weight: 700;
    cursor: pointer;
}

/* ===== ALERTS ===== */
.error, .success {
    font-size: 12px;
    padding: 7px;
    border-radius: 6px;
    text-align: center;
    margin-bottom: 6px;
}

.error {
    background: #fee;
    color: #c33;
}

.success {
    background: #e9fbe9;
    color: #2e7d32;
}

/* ===== WAVE + FOOTER (FIXED) ===== */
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

    <div class="header-row">
        <img src="images/Quezonlogo.png" alt="Quezon Logo">

        <div class="title-section">
            <h1>CREATE ACCOUNT AS RESIDENT</h1>
            <p class="subtitle">Barangay Doña Aurora Quezon City</p>
            <p class="system-name">Barangay Residents Data Management System</p>
        </div>

        <img src="images/barangaylogo.png" alt="Barangay Logo">
    </div>

    <div class="register-box">

        <?php if ($error): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success"><?= $success ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" required>
                </div>

                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" required>
                </div>
            </div>

            <div class="form-group">
                <label>Username *</label>
                <input type="text" name="username" required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email">
            </div>

            <div class="form-group">
                <label>Password *</label>
                <input type="password" name="password" required>
            </div>

            <div class="form-group">
                <label>Confirm Password *</label>
                <input type="password" name="confirm_password" required>
            </div>

            <button class="btn-primary">Register</button>

            <div class="divider"><span>OR</span></div>

            <button type="button" class="btn-secondary"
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