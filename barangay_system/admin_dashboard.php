<?php
require_once 'config.php';
require_once 'classes.php';

requireRole(['admin']);

$db = Database::getInstance()->getConnection();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* ================= REGISTER ================= */
    if (isset($_POST['register_employee'])) {

        $username   = sanitize($_POST['username']);
        $password   = $_POST['password'];
        $email      = sanitize($_POST['email']);
        $role       = $_POST['role'];
        $position   = sanitize($_POST['position']);
        $first_name = sanitize($_POST['first_name']);
        $last_name  = sanitize($_POST['last_name']);

        // 1️⃣ Check if username already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);

        if ($stmt->fetch()) {
            $error = 'Username already exists';
        } else {
            try {
                $db->beginTransaction();

                // 2️⃣ Hash password BEFORE insert
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                // 3️⃣ Insert into users
                $stmt = $db->prepare("
                INSERT INTO users 
                (username, password, email, role, status, first_name, last_name)
                VALUES (?, ?, ?, ?, 'active', ?, ?)
            ");
                $stmt->execute([
                    $username,
                    $hashedPassword,
                    $email,
                    $role,
                    $first_name,
                    $last_name
                ]);

                $userId = $db->lastInsertId();

                // 4️⃣ Insert into officials table if applicable
                if (in_array($role, ['secretary', 'captain', 'staff'])) {
                    $stmt = $db->prepare("
                    INSERT INTO officials 
                    (user_id, position, term_start, status)
                    VALUES (?, ?, CURDATE(), 'active')
                ");
                    $stmt->execute([$userId, $position]);
                }

                // 5️⃣ Commit transaction
                $db->commit();

                logActivity($_SESSION['user_id'], 'Register Employee', $username);
                $message = "Employee registered successfully!";
            } catch (Exception $e) {
                $db->rollBack();
                $error = $e->getMessage();
            }
        }
    }


    /* ================= DEACTIVATE ================= */
    if (isset($_POST['deactivate_user'])) {

        $userId = $_POST['user_id'];

        $db->beginTransaction();

        $db->prepare("
            UPDATE users 
            SET status = 'inactive' 
            WHERE id = ? AND status = 'active'
        ")->execute([$userId]);

        $db->prepare("
            UPDATE officials 
            SET status = 'inactive', term_end = CURDATE()
            WHERE user_id = ? AND status = 'active'
        ")->execute([$userId]);

        $db->commit();

        $message = "Account deactivated.";
    }

    /* ================= REACTIVATE (STRICT) ================= */
    if (isset($_POST['reactivate_user'])) {

        $userId = $_POST['user_id'];

        $stmt = $db->prepare("
            UPDATE users 
            SET status = 'active'
            WHERE id = ? AND status = 'inactive' AND deleted_at IS NULL
        ");
        $stmt->execute([$userId]);

        if ($stmt->rowCount() === 0) {
            $error = "Deleted accounts cannot be reactivated.";
        } else {
            $db->prepare("
                UPDATE officials 
                SET status = 'active'
                WHERE user_id = ?
            ")->execute([$userId]);

            $message = "Account reactivated.";
        }
    }

    /* ================= DELETE (FINAL) ================= */
    if (isset($_POST['delete_user'])) {

        $userId = $_POST['user_id'];

        $db->beginTransaction();

        $db->prepare("
            UPDATE users 
            SET status = 'deleted', deleted_at = NOW()
            WHERE id = ? AND role != 'admin'
        ")->execute([$userId]);

        $db->prepare("
            UPDATE officials
            SET status = 'deleted', deleted_at = NOW(), term_end = CURDATE()
            WHERE user_id = ?
        ")->execute([$userId]);

        $db->commit();

        $message = "Account permanently deleted.";
    }
}

/* ================= DATA ================= */

$employees = $db->query("
    SELECT u.*, o.position, o.term_start
    FROM users u
    LEFT JOIN officials o ON u.id = o.user_id
    WHERE u.role != 'resident' AND u.status != 'deleted'
    ORDER BY u.created_at DESC
")->fetchAll();

$activeOfficials = $db->query("
    SELECT COUNT(*) FROM officials WHERE status = 'active'
")->fetchColumn();

// Get activity logs
$filterAction = $_GET['filter_action'] ?? '';
$filterDate = $_GET['filter_date'] ?? '';

$logsQuery = "
    SELECT al.*, u.username, u.role
    FROM activity_logs al
    LEFT JOIN users u ON al.user_id = u.id
    WHERE 1=1
";

$params = [];

if ($filterAction) {
    $logsQuery .= " AND al.action = ?";
    $params[] = $filterAction;
}

if ($filterDate) {
    $logsQuery .= " AND DATE(al.created_at) = ?";
    $params[] = $filterDate;
}

$logsQuery .= " ORDER BY al.created_at DESC LIMIT 100";

$stmt = $db->prepare($logsQuery);
$stmt->execute($params);
$activityLogs = $stmt->fetchAll();

// Get unique actions for filter dropdown
$uniqueActions = $db->query("SELECT DISTINCT action FROM activity_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);

// Prepare data for charts

// 1. Status Distribution
$statusCounts = [
    'active' => 0,
    'inactive' => 0
];
foreach ($employees as $emp) {
    if (isset($statusCounts[$emp['status']])) {
        $statusCounts[$emp['status']]++;
    }
}

// 2. Role Distribution
$roleCounts = [];
foreach ($employees as $emp) {
    $role = $emp['role'];
    if (!isset($roleCounts[$role])) {
        $roleCounts[$role] = 0;
    }
    $roleCounts[$role]++;
}

// 3. Monthly Registration Trend (Last 12 months)
$monthlyRegistrations = array_fill(0, 12, 0);
$monthNames = [];
$currentMonth = date('n');
$currentYear = date('Y');

for ($i = 11; $i >= 0; $i--) {
    $month = $currentMonth - $i;
    $year = $currentYear;
    
    if ($month <= 0) {
        $month += 12;
        $year--;
    }
    
    $monthNames[] = date('M', mktime(0, 0, 0, $month, 1, $year));
}

foreach ($employees as $emp) {
    if ($emp['created_at']) {
        $empMonth = date('n', strtotime($emp['created_at']));
        $empYear = date('Y', strtotime($emp['created_at']));
        
        for ($i = 11; $i >= 0; $i--) {
            $month = $currentMonth - $i;
            $year = $currentYear;
            
            if ($month <= 0) {
                $month += 12;
                $year--;
            }
            
            if ($empMonth == $month && $empYear == $year) {
                $monthlyRegistrations[11 - $i]++;
                break;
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
    <title>Admin Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: #f0f0f0;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        .wrapper {
            width: 100vw;
            height: 100vh;
            margin: 0;
            position: relative;
            background: #FFFFFF;
            overflow: hidden;
        }

        /* Building Left */
        .building-left {
            position: absolute;
            width: 12.8vw;
            height: 85.9vh;
            left: 0;
            top: 15.1vh;
            z-index: 1;
        }

        .building-left img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Top Bar */
        .top-bar {
            position: absolute;
            width: 100%;
            height: 4.8vh;
            left: 0;
            top: 0;
            background: #820104;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            padding: 0 2vw;
            z-index: 10;
        }

        .user-dropdown {
            background: #FFFFFF;
            border: 1px solid #000000;
            color: #22206A;
            padding: 0.8vh 1.3vw;
            border-radius: 0;
            cursor: pointer;
            font-family: 'Inter';
            font-weight: 300;
            font-size: 1.1vw;
            line-height: 2.1vh;
        }

        /* Officials Banner */
        .officials-banner {
            position: absolute;
            width: 87.2vw;
            height: 30vh;
            left: 12.8vw;
            top: 4.8vh;
            border: 1px solid #000000;
            z-index: 2;
            overflow: hidden;
        }

        .officials-banner img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Main White Background */
        .main-background {
            position: absolute;
            width: 87.2vw;
            height: 59.6vh;
            left: 12.8vw;
            top: 34.8vh;
            background: #FFFFFF;
            z-index: 1;
        }

        /* Logos */
        .logo-left {
            position: absolute;
            width: 100px;
            height: 100px;
            left: 15.2vw;
            top: 36vh;
            z-index: 3;
        }

        .logo-left img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .logo-right {
            position: absolute;
            width: 100px;
            height: 100px;
            left: 93.3vw;
            top: 36vh;
            z-index: 3;
        }

        .logo-right img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        /* Header Section */
        .header {
            position: absolute;
            width: 68.3vw;
            left: 21.9vw;
            top: 37.5vh;
            z-index: 3;
        }

        .header-title h1 {
            font-family: 'Inter';
            font-style: normal;
            font-weight: 600;
            font-size: 2.2vw;
            line-height: 4.3vh;
            color: #000000;
            margin-bottom: 0.8vh;
            text-align: center;
        }

        .header-title p {
            font-family: 'Inter';
            font-style: normal;
            font-weight: 400;
            font-size: 1.3vw;
            line-height: 2.7vh;
            color: #000000;
            text-align: center;
        }

        /* Dashboard Grid */
        .dashboard-grid {
            position: absolute;
            width: 63.9vw;
            height: 46.7vh;
            left: 23.6vw;
            top: 48vh;
            z-index: 3;
        }

        /* Card Base Styles */
        .dashboard-card {
            position: absolute;
            background: #F5F5F5;
            box-shadow: 0px 4px 4px rgba(0, 0, 0, 0.25);
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0px 8px 8px rgba(0, 0, 0, 0.3);
        }

        .dashboard-card .icon {
            width: 4.8vw;
            height: 7.7vh;
            margin-bottom: 1.1vh;
            object-fit: contain;
        }

        .dashboard-card .title {
            font-family: 'Judson', serif;
            font-style: normal;
            font-weight: 400;
            font-size: 1.3vw;
            line-height: 2.8vh;
            text-align: center;
            color: #000000;
            padding: 0 0.5vw;
        }

        /* Register Employee Card - Top Left */
        .card-register {
            width: 12.3vw;
            height: 16.7vh;
            left: 3.1vw;
            top: 0;
        }

        /* Employee Management Card - Top Center */
        .card-manage {
            width: 12.3vw;
            height: 16.7vh;
            left: 24.3vw;
            top: 0;
        }

        /* Statistics Card - Top Right */
        .card-statistics {
            width: 12.3vw;
            height: 16.7vh;
            left: 45.6vw;
            top: 0;
        }

        /* Analytics Card - Bottom Left */
        .card-analytics {
            width: 12.3vw;
            height: 16.7vh;
            left: 13.9vw;
            top: 24.4vh;
        }

        /* System Logs Card - Bottom Right */
        .card-logs {
            width: 12.3vw;
            height: 16.7vh;
            left: 34.8vw;
            top: 24.4vh;
        }

        /* Footer */
        .footer {
            position: absolute;
            width: 87.2vw;
            height: 5.6vh;
            left: 12.8vw;
            top: 94.4vh;
            background: #012C82;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10;
        }

        .footer-text {
            font-family: 'Inter';
            font-style: normal;
            font-weight: 400;
            font-size: 1.3vw;
            line-height: 2.7vh;
            text-align: center;
            color: #FFFFFF;
        }

        /* Page Content */
        .page-content {
            display: none;
            position: absolute;
            width: 86.5vw;
            height: 58.1vh;
            left: 13.5vw;
            top: 36vh;
            z-index: 4;
            background: white;
            padding: 2.1vh 1.3vw;
            border-radius: 0;
            overflow-y: auto;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .page-content.active {
            display: block;
        }

        /* Back Button */
        .back-btn {
            background: #e74c3c;
            color: white;
            padding: 1.1vh 1.3vw;
            border: none;
            border-radius: 0.8vh;
            cursor: pointer;
            font-size: 1vw;
            margin-bottom: 2.1vh;
            display: inline-flex;
            align-items: center;
            gap: 0.5vw;
        }

        .back-btn:hover {
            background: #c0392b;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.3vw;
            margin-bottom: 2.7vh;
        }

        .stat-box {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 2.1vh 1.3vw;
            border-radius: 1.1vh;
            text-align: center;
        }

        .stat-box h3 {
            font-size: 0.9vw;
            opacity: 0.9;
            margin-bottom: 1.1vh;
            text-transform: uppercase;
        }

        .stat-box .number {
            font-size: 2.5vw;
            font-weight: bold;
            margin-bottom: 0.5vh;
        }

        .stat-box p {
            font-size: 0.8vw;
            opacity: 0.9;
        }

        /* Charts */
        .charts-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.8vw;
            margin-bottom: 1.5vh;
        }

        .chart-wrapper {
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 1.1vh;
            padding: 1.5vh 1vw;
            margin-bottom: 1.5vh;
            box-shadow: 0 0.3vh 1.1vh rgba(0, 0, 0, 0.05);
        }

        .chart-wrapper h3 {
            font-size: 1.2vw;
            margin-bottom: 1.2vh;
            color: #333;
            text-align: center;
        }

        .chart-container-custom {
            position: relative;
            height: 28vh;
            width: 100%;
        }

        .chart-full-width {
            grid-column: 1 / -1;
        }

        /* Content Cards */
        .card {
            background: white;
            padding: 2.7vh 1.7vw;
            border-radius: 1.1vh;
            box-shadow: 0 0.3vh 1.1vh rgba(0, 0, 0, 0.05);
            margin-bottom: 2.1vh;
        }

        .card h2 {
            margin-bottom: 2.1vh;
            color: #333;
            font-size: 1.5vw;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.95vw;
        }

        th,
        td {
            padding: 1.1vh 0.8vw;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #555;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.6vh;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.8vh;
            color: #555;
            font-weight: 600;
            font-size: 1vw;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 1.1vh 1.3vw;
            border: 1px solid #ddd;
            border-radius: 0.5vh;
            font-size: 1vw;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(15vw, 1fr));
            gap: 1.3vw;
        }

        /* Buttons */
        .btn {
            padding: 1.3vh 2vw;
            border: none;
            border-radius: 0.8vh;
            cursor: pointer;
            font-size: 1vw;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #e74c3c;
            color: white;
        }

        .btn-primary:hover {
            background: #c0392b;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-warning {
            background: #ffc107;
            color: #333;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-sm {
            padding: 0.6vh 1vw;
            font-size: 0.85vw;
        }

        /* Badges */
        .badge {
            padding: 0.5vh 0.8vw;
            border-radius: 2.1vh;
            font-size: 0.85vw;
            font-weight: 600;
            display: inline-block;
        }

        .badge.active {
            background: #d4edda;
            color: #155724;
        }

        .badge.inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .badge.admin {
            background: #e74c3c;
            color: white;
        }

        .badge.secretary {
            background: #667eea;
            color: white;
        }

        .badge.captain {
            background: #28a745;
            color: white;
        }

        .badge.staff {
            background: #17a2b8;
            color: white;
        }

        /* Activity Log Action Badges */
        .action-badge {
            padding: 0.4vh 0.7vw;
            border-radius: 0.4vh;
            font-size: 0.8vw;
            font-weight: 600;
            display: inline-block;
        }

        .action-badge.login {
            background: #d1ecf1;
            color: #0c5460;
        }

        .action-badge.logout {
            background: #f8d7da;
            color: #721c24;
        }

        .action-badge.register {
            background: #d4edda;
            color: #155724;
        }

        .action-badge.verify {
            background: #d1ecf1;
            color: #0c5460;
        }

        .action-badge.default {
            background: #e2e3e5;
            color: #383d41;
        }

        /* Filter Section */
        .filter-section {
            background: #f8f9fa;
            padding: 1.5vh 1.3vw;
            border-radius: 0.8vh;
            margin-bottom: 2vh;
        }

        .filter-inline {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(12vw, 1fr));
            gap: 1vw;
            align-items: end;
        }

        /* Alerts */
        .alert {
            padding: 1.5vh 1.3vw;
            border-radius: 0.8vh;
            margin-bottom: 2vh;
            font-size: 1vw;
        }

        .alert.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .info-box {
            background: #fff3cd;
            border-left: 0.3vw solid #ffc107;
            padding: 1.5vh 1.3vw;
            margin-bottom: 2vh;
            border-radius: 0.5vh;
            font-size: 0.95vw;
        }
    </style>
    <script>
        function showPage(pageId) {
            document.getElementById('dashboard-view').style.display = 'none';
            document.querySelectorAll('.page-content').forEach(page => {
                page.classList.remove('active');
            });
            document.getElementById(pageId).classList.add('active');

            // Update URL without reloading
            if (history.pushState) {
                const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
                window.history.pushState({path: newUrl}, '', newUrl);
            }
        }

        function showDashboard() {
            document.querySelectorAll('.page-content').forEach(page => {
                page.classList.remove('active');
            });
            document.getElementById('dashboard-view').style.display = 'block';

            // Update URL without reloading
            if (history.pushState) {
                const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
                window.history.pushState({path: newUrl}, '', newUrl);
            }
        }

        function confirmDelete(username) {
            return confirm(`Are you sure you want to permanently delete ${username}? This action cannot be undone.`);
        }

        function confirmDeactivate(username) {
            return confirm(`Are you sure you want to deactivate ${username}? They will no longer be able to access the system.`);
        }

        // Handle URL parameters for filters
        window.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            
            // Check if we're filtering logs
            if (urlParams.has('filter_action') || urlParams.has('filter_date')) {
                showPage('logs');
            }
        });
    </script>
</head>

<body>
    <div class="wrapper">
        <!-- Building Left Image -->
        <div class="building-left">
            <img src="images/building.png" alt="Building">
        </div>

        <!-- Top Bar -->
        <div class="top-bar">
            <select class="user-dropdown" onchange="if(this.value) window.location.href=this.value">
                <option>LOGGED AS: ADMIN <?php echo strtoupper($_SESSION['username']); ?></option>
                <option value="?action=logout">Logout</option>
            </select>
        </div>

        <!-- Officials Banner -->
        <div class="officials-banner">
            <img src="images/officials.jpeg" alt="Officials Banner">
        </div>

        <!-- Main White Background -->
        <div class="main-background"></div>

        <!-- Left Logo -->
        <div class="logo-left">
            <img src="images/Quezonlogo.png" alt="Philippines Logo">
        </div>

        <!-- Right Logo -->
        <div class="logo-right">
            <img src="images/barangaylogo.png" alt="Barangay Logo">
        </div>

        <!-- Header Text -->
        <div class="header">
            <div class="header-title">
                <h1>Barangay Employees Management System</h1>
                <p>Welcome, Admin <?php echo htmlspecialchars($_SESSION['username']); ?> | Account Type: Administrator</p>
            </div>
        </div>

        <!-- Dashboard View -->
        <div id="dashboard-view">
            <!-- Dashboard Cards -->
            <div class="dashboard-grid">
                <a href="javascript:void(0)" onclick="showPage('register')" class="dashboard-card card-register">
                    <img src="images/people.png" class="icon" alt="Register">
                    <div class="title">Register Employee</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('manage')" class="dashboard-card card-manage">
                    <img src="images/household.png" class="icon" alt="Manage">
                    <div class="title">Manage Employees</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('statistics')" class="dashboard-card card-statistics">
                    <img src="images/report.png" class="icon" alt="Statistics">
                    <div class="title">Statistics</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('analytics')" class="dashboard-card card-analytics">
                    <img src="images/activity.png" class="icon" alt="Analytics">
                    <div class="title">Analytics</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('logs')" class="dashboard-card card-logs">
                    <img src="images/certificate.png" class="icon" alt="Logs">
                    <div class="title">System Logs</div>
                </a>
            </div>
        </div>

        <!-- Register Employee Page -->
        <div id="register" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <?php if ($message): ?>
                <div class="alert success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert error"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card">
                <h2>👤 Register New Employee</h2>
                <div class="info-box">
                    <strong>ℹ️ Information:</strong> Use this form to register new employees (Secretary, Captain, Staff).
                    When an official changes, deactivate the old account and create a new one for the incoming official.
                </div>

                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>First Name *</label>
                            <input type="text" name="first_name" required>
                        </div>
                        <div class="form-group">
                            <label>Last Name *</label>
                            <input type="text" name="last_name" required>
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
                            <input type="password" name="password" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label>Role *</label>
                            <select name="role" required>
                                <option value="">Select Role</option>
                                <option value="secretary">Secretary</option>
                                <option value="captain">Captain</option>
                                <option value="staff">Staff</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Position/Title *</label>
                            <input type="text" name="position" required placeholder="e.g., Barangay Secretary">
                        </div>
                    </div>

                    <button type="submit" name="register_employee" class="btn btn-primary">Register Employee</button>
                </form>
            </div>
        </div>

        <!-- Manage Employees Page -->
        <div id="manage" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <?php if ($message): ?>
                <div class="alert success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert error"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card">
                <h2>👥 Employee Management</h2>

                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Position</th>
                            <th>Term Start</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $emp): ?>
                            <tr>
                                <td><strong><?php echo $emp['username']; ?></strong></td>
                                <td><?php echo $emp['email'] ?? 'N/A'; ?></td>
                                <td><span class="badge <?php echo $emp['role']; ?>"><?php echo ucfirst($emp['role']); ?></span></td>
                                <td><?php echo $emp['position'] ?? 'N/A'; ?></td>
                                <td><?php echo $emp['term_start'] ? date('M d, Y', strtotime($emp['term_start'])) : 'N/A'; ?></td>
                                <td><span class="badge <?php echo $emp['status']; ?>"><?php echo ucfirst($emp['status']); ?></span></td>
                                <td>
                                    <?php if ($emp['role'] !== 'admin'): ?>
                                        <?php if ($emp['status'] === 'active'): ?>
                                            <form method="POST" style="display:inline;" onsubmit="return confirmDeactivate('<?php echo $emp['username']; ?>')">
                                                <input type="hidden" name="user_id" value="<?php echo $emp['id']; ?>">
                                                <button type="submit" name="deactivate_user" class="btn btn-warning btn-sm">Deactivate</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="user_id" value="<?php echo $emp['id']; ?>">
                                                <button type="submit" name="reactivate_user" class="btn btn-success btn-sm">Reactivate</button>
                                            </form>
                                        <?php endif; ?>

                                        <form method="POST" style="display:inline;" onsubmit="return confirmDelete('<?php echo $emp['username']; ?>')">
                                            <input type="hidden" name="user_id" value="<?php echo $emp['id']; ?>">
                                            <button type="submit" name="delete_user" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color: #999;">Protected</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Statistics Page -->
        <div id="statistics" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <div class="card">
                <h2>📊 Employee Statistics Overview</h2>

                <div class="stats-grid">
                    <div class="stat-box">
                        <h3>Total Employees</h3>
                        <div class="number"><?php echo count($employees); ?></div>
                        <p>Registered Accounts</p>
                    </div>
                    <div class="stat-box">
                        <h3>Active Officials</h3>
                        <div class="number"><?php echo $activeOfficials; ?></div>
                        <p>Current Term</p>
                    </div>
                    <div class="stat-box">
                        <h3>Active Accounts</h3>
                        <div class="number">
                            <?php echo count(array_filter($employees, function($e) {
                                return $e['status'] === 'active';
                            })); ?>
                        </div>
                        <p>Verified Users</p>
                    </div>
                </div>

                <div class="charts-grid">
                    <div class="chart-wrapper">
                        <h3>📊 Employee Status Distribution</h3>
                        <div class="chart-container-custom">
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>

                    <div class="chart-wrapper">
                        <h3>👥 Employee Roles Distribution</h3>
                        <div class="chart-container-custom">
                            <canvas id="rolesChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Analytics Page -->
        <div id="analytics" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <div class="card">
                <h2>📈 Employee Analytics</h2>

                <div class="chart-wrapper chart-full-width">
                    <h3>Employee Registration Trend (Last 12 Months)</h3>
                    <div class="chart-container-custom" style="height: 35vh;">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Logs Page -->
        <div id="logs" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <div class="card">
                <h2>📋 System Activity Logs</h2>
                <p style="color: #666; margin-bottom: 2vh;">Recent system activities and employee actions</p>
                
                <!-- Filter Section -->
                <div class="filter-section">
                    <form method="GET" action="" id="logFilterForm">
                        <div class="filter-inline">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label>Filter by Action</label>
                                <select name="filter_action" onchange="document.getElementById('logFilterForm').submit();">
                                    <option value="">All Actions</option>
                                    <?php foreach ($uniqueActions as $action): ?>
                                        <option value="<?php echo htmlspecialchars($action); ?>" 
                                            <?php echo ($filterAction === $action) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($action); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label>Filter by Date</label>
                                <input type="date" name="filter_date" 
                                    value="<?php echo htmlspecialchars($filterDate); ?>"
                                    onchange="document.getElementById('logFilterForm').submit();">
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <a href="?action=logs" class="btn btn-secondary" style="display: block; text-align: center; text-decoration: none;">Clear Filters</a>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="stats-grid" style="margin-bottom: 2vh;">
                    <div class="stat-box">
                        <h3>Total Logs</h3>
                        <div class="number"><?php echo count($activityLogs); ?></div>
                        <p>Filtered Results</p>
                    </div>
                    <div class="stat-box">
                        <h3>Today's Activities</h3>
                        <div class="number">
                            <?php 
                            echo count(array_filter($activityLogs, function($log) {
                                return date('Y-m-d', strtotime($log['created_at'])) === date('Y-m-d');
                            }));
                            ?>
                        </div>
                        <p>Current Date</p>
                    </div>
                    <div class="stat-box">
                        <h3>Active Users</h3>
                        <div class="number">
                            <?php 
                            $uniqueUsers = array_unique(array_column($activityLogs, 'user_id'));
                            echo count($uniqueUsers);
                            ?>
                        </div>
                        <p>Recent Activity</p>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th style="width: 5%;">ID</th>
                            <th style="width: 12%;">User</th>
                            <th style="width: 10%;">Role</th>
                            <th style="width: 12%;">Action</th>
                            <th style="width: 28%;">Details</th>
                            <th style="width: 11%;">IP Address</th>
                            <th style="width: 15%;">Date & Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($activityLogs)): ?>
                            <?php foreach ($activityLogs as $log): 
                                // Determine action badge class
                                $actionLower = strtolower($log['action']);
                                $badgeClass = 'default';
                                if (strpos($actionLower, 'login') !== false) {
                                    $badgeClass = 'login';
                                } elseif (strpos($actionLower, 'logout') !== false) {
                                    $badgeClass = 'logout';
                                } elseif (strpos($actionLower, 'register') !== false) {
                                    $badgeClass = 'register';
                                } elseif (strpos($actionLower, 'verify') !== false) {
                                    $badgeClass = 'verify';
                                }
                            ?>
                                <tr>
                                    <td><strong>#<?php echo $log['id']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($log['username'] ?? 'Unknown'); ?></td>
                                    <td>
                                        <span class="badge <?php echo strtolower($log['role'] ?? 'staff'); ?>">
                                            <?php echo ucfirst($log['role'] ?? 'N/A'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="action-badge <?php echo $badgeClass; ?>">
                                            <?php echo htmlspecialchars($log['action']); ?>
                                        </span>
                                    </td>
                                    <td style="max-width: 20vw; word-wrap: break-word;">
                                        <?php echo htmlspecialchars($log['details'] ?? 'N/A'); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($log['ip_address'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('M d, Y h:i A', strtotime($log['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: #999; padding: 3vh;">
                                    No activity logs found
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div class="footer-text">@2025 Barangay Request Forms And Records - Admin Panel</div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            initializeAdminCharts();
        });

        function initializeAdminCharts() {
            Chart.defaults.font.family = "'Inter', 'Segoe UI', sans-serif";
            Chart.defaults.plugins.legend.display = true;
            Chart.defaults.plugins.legend.position = 'bottom';

            // 1. STATUS DISTRIBUTION CHART
            const statusCtx = document.getElementById('statusChart');
            if (statusCtx) {
                new Chart(statusCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Active', 'Inactive'],
                        datasets: [{
                            data: [
                                <?php echo $statusCounts['active']; ?>,
                                <?php echo $statusCounts['inactive']; ?>
                            ],
                            backgroundColor: [
                                'rgba(40, 167, 69, 0.8)',
                                'rgba(220, 53, 69, 0.8)'
                            ],
                            borderColor: [
                                'rgba(40, 167, 69, 1)',
                                'rgba(220, 53, 69, 1)'
                            ],
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '60%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 15,
                                    font: { size: 12 }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = ((context.parsed / total) * 100).toFixed(1);
                                        return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // 2. ROLES DISTRIBUTION CHART
            const rolesCtx = document.getElementById('rolesChart');
            if (rolesCtx) {
                <?php
                $roleLabels = [];
                $roleData = [];
                foreach ($roleCounts as $role => $count) {
                    $roleLabels[] = "'" . ucfirst($role) . "'";
                    $roleData[] = $count;
                }
                ?>

                new Chart(rolesCtx, {
                    type: 'pie',
                    data: {
                        labels: [<?php echo implode(',', $roleLabels); ?>],
                        datasets: [{
                            data: [<?php echo implode(',', $roleData); ?>],
                            backgroundColor: [
                                'rgba(231, 76, 60, 0.8)',
                                'rgba(102, 126, 234, 0.8)',
                                'rgba(40, 167, 69, 0.8)',
                                'rgba(23, 162, 184, 0.8)'
                            ],
                            borderColor: [
                                'rgba(231, 76, 60, 1)',
                                'rgba(102, 126, 234, 1)',
                                'rgba(40, 167, 69, 1)',
                                'rgba(23, 162, 184, 1)'
                            ],
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 15,
                                    font: { size: 12 }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = ((context.parsed / total) * 100).toFixed(1);
                                        return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // 3. MONTHLY REGISTRATION TREND CHART
            const trendCtx = document.getElementById('trendChart');
            if (trendCtx) {
                new Chart(trendCtx, {
                    type: 'line',
                    data: {
                        labels: [<?php echo "'" . implode("','", $monthNames) . "'"; ?>],
                        datasets: [{
                            label: 'New Employees',
                            data: [<?php echo implode(',', $monthlyRegistrations); ?>],
                            backgroundColor: 'rgba(231, 76, 60, 0.1)',
                            borderColor: 'rgba(231, 76, 60, 1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            pointBackgroundColor: 'rgba(231, 76, 60, 1)',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 5,
                            pointHoverRadius: 7
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return 'Employees: ' + context.parsed.y;
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1
                                },
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.05)'
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }
                });
            }
        }
    </script>
</body>

</html>