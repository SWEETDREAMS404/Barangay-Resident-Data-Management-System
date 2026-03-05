<?php
$secretary = new Secretary($_SESSION['user_id']);

// Auto-cleanup rejected accounts (runs once per day per session)
if (!isset($_SESSION['cleanup_done_today']) || $_SESSION['cleanup_done_today'] !== date('Y-m-d')) {
    $deleted = $secretary->cleanupRejectedAccounts(7); // enter days - change the number as needed
    $_SESSION['cleanup_done_today'] = date('Y-m-d');
}
// Handle AJAX request for complaint details
if (isset($_GET['get_complaint']) && isset($_GET['id'])) {
    try {
        $complaint = $secretary->getComplaintById($_GET['id']);
        header('Content-Type: application/json');
        if ($complaint === false) {
            echo json_encode(['error' => 'Complaint not found']);
        } else {
            // Also attach investigation history
            $complaint['investigation_history'] =
                $secretary->getInvestigationHistory($_GET['id']);
            echo json_encode($complaint);
        }
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}
// Fix for setting payment amounts on approval
if (isset($_POST['process_document']) && $_POST['action'] === 'approve') {
    // The updated processDocumentRequest method will handle this
}
// Get activity logs
$activityLogs = $secretary->getActivityLogs(100);
// Handle actions
$activeTab = '';
// Handle tab reload via GET parameter
if (isset($_GET['tab']) && empty($_POST)) {
    $allowedTabs = ['certificates', 'complaints', 'residents', 'payment', 'household', 'pricing', 'activity-log', 'view-report'];
    if (in_array($_GET['tab'], $allowedTabs)) {
        $activeTab = $_GET['tab'];
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['verify_resident'])) {
        $remarks = $_POST['remarks'] ?? '';
        $secretary->verifyResident($_POST['resident_id'], $_POST['action'], $remarks);
        $message = 'Resident verification updated successfully';
        $activeTab = 'residents';
    } elseif (isset($_POST['process_document'])) {
        $secretary->processDocumentRequest($_POST['request_id'], $_POST['action'], $_POST['remarks'] ?? '');
        $message = 'Document request processed successfully';
        $activeTab = 'certificates';
    } elseif (isset($_POST['release_document'])) {
        $secretary->releaseDocument($_POST['request_id']);
        $message = 'Document released successfully';
        $activeTab = 'certificates';
    } elseif (isset($_POST['record_payment'])) {
        // New Payment Recording
        $request_id = $_POST['request_id'];
        $payment_method = $_POST['payment_method'];
        $payment_amount = $_POST['payment_amount'];

        $secretary->recordPayment($request_id, $payment_amount, $payment_method);
        $message = 'Payment recorded successfully';
        $activeTab = 'payment';
    } elseif (isset($_POST['add_household'])) {
        // Add Household
        $household_head_id = $_POST['household_head_id'];
        $address = $_POST['address'];
        $description = $_POST['description'];

        $result = $secretary->addHousehold($household_head_id, $address, $description);

        if ($result['success']) {
            $message = $result['message'];
        } else {
            $error = $result['message'];
        }

        $activeTab = 'household';
    } elseif (isset($_POST['delete_household'])) {
        // Delete Household
        $household_id = $_POST['household_id'];
        $secretary->deleteHousehold($household_id);
        $message = 'Household deleted successfully';
        $activeTab = 'household';
    } elseif (isset($_POST['process_complaint'])) {
        // Process Complaint
        $complaint_id = $_POST['complaint_id'];
        $action = $_POST['action'];
        $remarks = $_POST['remarks'] ?? '';

        $secretary->processComplaint($complaint_id, $action, $remarks);
        $message = 'Complaint processed successfully';
        $activeTab = 'complaints';
    } elseif (isset($_POST['update_complaint_status'])) {
        $complaint_id = $_POST['complaint_id'];
        $new_status   = $_POST['new_status'];
        $remarks      = $_POST['remarks'] ?? '';

        // Use addInvestigationEntry so history is preserved
        $secretary->addInvestigationEntry($complaint_id, $new_status, $remarks);
        $message   = 'Investigation entry added successfully';
        $activeTab = 'complaints';
    } elseif (isset($_POST['continue_investigation'])) {
        $complaint_id = $_POST['complaint_id'];
        $remarks      = $_POST['remarks'] ?? '';

        // Always stays 'investigating', just adds a new part
        $secretary->addInvestigationEntry($complaint_id, 'investigating', $remarks);
        $message   = 'Investigation continued successfully';
        $activeTab = 'complaints';
    } elseif (isset($_POST['update_price'])) {
        // Update Document Price
        $document_type = $_POST['document_type'];
        $new_price = $_POST['new_price'];

        $secretary->updateDocumentPrice($document_type, $new_price);
        $message = 'Document price updated successfully';
        $activeTab = 'pricing';
    }
}

$filter = $_GET['filter'] ?? 'all';
$residents = $secretary->getAllResidentsWithAge($filter);
$documents = $secretary->getAllDocumentRequests($_GET['doc_filter'] ?? 'all');
$dashboardData = $secretary->getDashboardDataWithAge();
$ageCategoryStats = $secretary->getAgeCategoryStats();

// Get report data
$captain = new Captain($_SESSION['user_id']);
$reportData = $captain->getDashboardData();
$docStats = $captain->getDocumentRequestStats();

// Get complaints
$complaints = $secretary->getAllComplaints($_GET['complaint_filter'] ?? 'all');

// Get approved documents for payment
$approvedDocuments = $secretary->getApprovedDocuments();

// Get households
$households = $secretary->getAllHouseholds();

// Get verified residents for household dropdown
$verifiedResidents = $secretary->getVerifiedResidents();
// Get document prices
$documentPrices = $secretary->getAllDocumentPrices();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secretary Dashboard</title>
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

        /* Dashboard Grid - Updated to 2x3 */
        .dashboard-grid {
            position: absolute;
            width: 66vw;
            height: 38vh;
            left: 25.5vw;
            top: 48vh;
            z-index: 3;
            display: flex;
            justify-content: center;
            align-items: center;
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
            font-size: 1.5vw;
            line-height: 3.6vh;
            text-align: center;
            color: #000000;
        }

        /* Add this right after the above */
        .dashboard-card {
            text-decoration: none;
        }

        .dashboard-card:hover {
            text-decoration: none;
        }

        a.dashboard-card {
            text-decoration: none !important;
        }

        /* Row 1: 4 cards */
        .card-view-report {
            width: 12.3vw;
            height: 16.7vh;
            left: 3.5vw;
            top: 0;
        }

        .card-residents {
            width: 12.3vw;
            height: 16.7vh;
            left: 19vw;
            top: 0;
        }

        .card-certificates {
            width: 12.3vw;
            height: 16.7vh;
            left: 34.5vw;
            top: 0;
        }

        .card-payment {
            width: 12.3vw;
            height: 16.7vh;
            left: 50vw;
            top: 0;
        }

        /* Row 2: 4 cards */
        .card-household {
            width: 12.3vw;
            height: 16.7vh;
            left: 3.5vw;
            top: 19vh;
        }

        .card-complaints {
            width: 12.3vw;
            height: 16.7vh;
            left: 19vw;
            top: 19vh;
        }

        .card-pricing {
            width: 12.3vw;
            height: 16.7vh;
            left: 34.5vw;
            top: 19vh;
        }

        .card-activity {
            width: 12.3vw;
            height: 16.7vh;
            left: 50vw;
            top: 19vh;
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

        .page-content.active {
            display: block;
        }

        /* Back Button */
        .back-btn {
            background: #667eea;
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
            background: #5568d3;
        }

        /* Search and Filter Section */
        .search-filter-section {
            background: #f8f9fa;
            padding: 1.6vh 1.3vw;
            border-radius: 0.8vh;
            margin-bottom: 2.1vh;
            display: flex;
            gap: 1.3vw;
            align-items: center;
            flex-wrap: wrap;
        }

        .search-box {
            flex: 1;
            min-width: 20vw;
        }

        .search-box input {
            width: 100%;
            padding: 1.1vh 1.3vw;
            border: 1px solid #ddd;
            border-radius: 0.5vh;
            font-size: 1vw;
        }

        .filter-group {
            display: flex;
            gap: 0.8vw;
            align-items: center;
        }

        .filter-group label {
            font-size: 1vw;
            font-weight: 600;
            color: #555;
        }

        .filter-group select {
            padding: 1.1vh 1.3vw;
            border: 1px solid #ddd;
            border-radius: 0.5vh;
            font-size: 1vw;
            cursor: pointer;
        }

        .clear-btn {
            padding: 1.1vh 1.7vw;
            background: #6c757d;
            color: white;
            border: none;
            border-radius: 0.5vh;
            cursor: pointer;
            font-size: 1vw;
        }

        .clear-btn:hover {
            background: #5a6268;
        }

        /* Report Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.3vw;
            margin-bottom: 2.7vh;
        }

        .stat-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2.1vh 1.3vw;
            border-radius: 1.1vh;
            text-align: center;
        }

        .stat-box.green {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }

        .stat-box.blue {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
        }

        .stat-box.orange {
            background: linear-gradient(135deg, #fd7e14 0%, #e8590c 100%);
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
        .chart-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.3vw;
            margin-bottom: 2.1vh;
        }

        .chart-box {
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 1.1vh;
            padding: 2.1vh 1.3vw;
        }

        .chart-box h3 {
            font-size: 1.3vw;
            margin-bottom: 1.6vh;
            color: #333;
        }

        .chart-item {
            display: flex;
            justify-content: space-between;
            padding: 1.1vh 0;
            border-bottom: 1px solid #eee;
        }

        .chart-item:last-child {
            border-bottom: none;
        }

        .chart-label {
            color: #666;
            font-size: 1vw;
        }

        .chart-value {
            font-weight: bold;
            color: #333;
            font-size: 1vw;
        }

        /* Demographics */
        .demographics-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.3vw;
        }

        .demo-box {
            background: #f8f9fa;
            padding: 1.6vh 1.3vw;
            border-radius: 0.8vh;
            margin-bottom: 1.1vh;
        }

        .demo-box strong {
            color: #667eea;
            font-size: 1.1vw;
        }

        .demo-box span {
            color: #333;
            font-size: 1vw;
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
            font-size: 1.1vw;
        }

        th,
        td {
            padding: 1.3vh 0.8vw;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #555;
        }

        .badge {
            padding: 0.5vh 0.8vw;
            border-radius: 2.1vh;
            font-size: 0.9vw;
            font-weight: 600;
        }

        .badge.pending {
            background: #fff3cd;
            color: #856404;
        }

        .badge.verified {
            background: #d4edda;
            color: #155724;
        }

        .badge.rejected {
            background: #f8d7da;
            color: #721c24;
        }

        .badge.approved {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge.released {
            background: #d4edda;
            color: #155724;
        }

        .badge.paid {
            background: #d4edda;
            color: #155724;
        }

        .badge.unpaid {
            background: #f8d7da;
            color: #721c24;
        }

        .badge.investigating {
            background: #fff3cd;
            color: #856404;
        }

        .badge.resolved {
            background: #d4edda;
            color: #155724;
        }

        .badge.dismissed {
            background: #d1ecf1;
            color: #0c5460;
        }

        /* Age Category Badge Styles */
        .badge.minor {
            background: #fff3cd;
            color: #856404;
        }

        .badge.adult {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge.senior {
            background: #e2e3e5;
            color: #383d41;
        }

        /* Age Stats Box */
        .age-stats-box {
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 1.1vh;
            padding: 2.1vh 1.3vw;
            margin-bottom: 2.1vh;
        }

        .age-stats-box h3 {
            font-size: 1.3vw;
            margin-bottom: 1.6vh;
            color: #333;
        }

        .age-stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.3vw;
        }

        .age-stat-item {
            text-align: center;
            padding: 1.6vh 1.3vw;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 0.8vh;
            color: white;
        }

        .age-stat-item.minor-stat {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
        }

        .age-stat-item.adult-stat {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
        }

        .age-stat-item.senior-stat {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
        }

        .age-stat-item .label {
            font-size: 1vw;
            opacity: 0.9;
            margin-bottom: 0.5vh;
        }

        .age-stat-item .count {
            font-size: 2.2vw;
            font-weight: bold;
        }

        .age-stat-item .icon {
            font-size: 1.5vw;
            margin-bottom: 0.5vh;
        }

        .btn {
            padding: 0.7vh 1.1vw;
            border: none;
            border-radius: 0.5vh;
            cursor: pointer;
            font-size: 0.9vw;
            transition: all 0.3s;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-warning {
            background: #ffc107;
            color: #333;
        }

        .btn:hover {
            opacity: 0.9;
            transform: translateY(-0.1vh);
        }

        .message {
            background: #d4edda;
            color: #155724;
            padding: 1.6vh 1.3vw;
            border-radius: 0.5vh;
            margin-bottom: 2.1vh;
            font-size: 1.1vw;
        }

        /* Payment Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
        }

        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            padding: 3vh 2vw;
            border-radius: 1vh;
            width: 40vw;
            max-width: 500px;
        }

        .modal-header {
            margin-bottom: 2vh;
            padding-bottom: 1vh;
            border-bottom: 2px solid #eee;
        }

        .modal-header h3 {
            font-size: 1.5vw;
            color: #333;
        }

        .form-group {
            margin-bottom: 2vh;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5vh;
            font-weight: 600;
            color: #555;
            font-size: 1vw;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 1vh 1vw;
            border: 1px solid #ddd;
            border-radius: 0.5vh;
            font-size: 1vw;
        }

        .modal-buttons {
            display: flex;
            gap: 1vw;
            justify-content: flex-end;
            margin-top: 2vh;
        }

        .btn-close {
            background: #6c757d;
            color: white;
        }

        .btn-info {
            background: #17a2b8;
            color: white;
        }

        /* Add Household Button */
        .add-household-btn {
            background: #667eea;
            color: white;
            padding: 1.1vh 1.7vw;
            border: none;
            border-radius: 0.5vh;
            cursor: pointer;
            font-size: 1vw;
            margin-bottom: 2vh;
            display: inline-flex;
            align-items: center;
            gap: 0.5vw;
        }

        .add-household-btn:hover {
            background: #5568d3;
        }

        /* Chart Containers */
        .chart-wrapper {
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 1.1vh;
            padding: 1.5vh 1vw;
            /* ← Reduced padding */
            margin-bottom: 1.6vh;
            /* ← Reduced margin */
            box-shadow: 0 0.3vh 1.1vh rgba(0, 0, 0, 0.05);
        }

        .chart-wrapper h3 {
            font-size: 1.3vw;
            margin-bottom: 1.6vh;
            color: #333;
            text-align: center;
        }

        .chart-container-custom {
            position: relative;
            height: 28vh;
            width: 100%;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1vw;
            margin-bottom: 1.6vh;
        }

        /* Make single chart full width if needed */
        .chart-full-width {
            grid-column: 1 / -1;
        }

        /* Chart legends */
        .chart-legend {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 1vw;
            margin-top: 1.6vh;
            font-size: 0.9vw;
        }

        .chart-legend-item {
            display: flex;
            align-items: center;
            gap: 0.5vw;
        }

        .chart-legend-color {
            width: 1.2vw;
            height: 1.2vw;
            border-radius: 0.2vh;
        }
    </style>
    <script>
        // Pages that should auto-reload to show fresh data
        function showPage(pageId) {
            window.location.href = '?tab=' + pageId;
        }

        function showDashboard() {
            window.location.href = window.location.pathname;
        }

        function showDashboard() {
            document.querySelectorAll('.page-content').forEach(page => {
                page.classList.remove('active');
            });
            document.getElementById('dashboard-view').style.display = 'block';
        }

        function showDashboard() {
            document.querySelectorAll('.page-content').forEach(page => {
                page.classList.remove('active');
            });
            document.getElementById('dashboard-view').style.display = 'block';
        }
        // Search Residents
        function searchResidents() {
            const searchTerm = document.getElementById('residentSearch').value.toLowerCase();
            const filterStatus = document.getElementById('residentFilter').value;
            const categoryFilter = document.getElementById('ageCategoryFilter').value;
            const rows = document.querySelectorAll('#residentsTable tbody tr');

            rows.forEach(row => {
                const name = row.cells[0].textContent.toLowerCase();
                const address = row.cells[3].textContent.toLowerCase();
                const status = row.querySelector('.badge.pending, .badge.verified, .badge.rejected')?.textContent.toLowerCase() || '';
                const ageCategory = row.getAttribute('data-age-category');

                const matchesSearch = name.includes(searchTerm) || address.includes(searchTerm);
                const matchesStatus = filterStatus === 'all' || status === filterStatus;
                const matchesCategory = categoryFilter === 'all' || categoryFilter === ageCategory;

                row.style.display = (matchesSearch && matchesStatus && matchesCategory) ? '' : 'none';
            });
        }

        function clearResidentsFilter() {
            document.getElementById('residentSearch').value = '';
            document.getElementById('residentFilter').value = 'all';
            document.getElementById('ageCategoryFilter').value = 'all';
            searchResidents();
        }

        // Search Certificates
        function searchCertificates() {
            const searchTerm = document.getElementById('certificateSearch').value.toLowerCase();
            const filterStatus = document.getElementById('certificateStatusFilter').value;
            const filterType = document.getElementById('certificateTypeFilter').value;
            const rows = document.querySelectorAll('#certificatesTable tbody tr');

            rows.forEach(row => {
                const resident = row.cells[0].textContent.toLowerCase();
                const docType = row.cells[1].textContent.toLowerCase();
                const purpose = row.cells[2].textContent.toLowerCase();
                const status = row.querySelector('.badge').textContent.toLowerCase();

                const matchesSearch = resident.includes(searchTerm) || purpose.includes(searchTerm);
                const matchesStatusFilter = filterStatus === 'all' || status === filterStatus;
                const matchesTypeFilter = filterType === 'all' || docType.includes(filterType.toLowerCase());

                row.style.display = (matchesSearch && matchesStatusFilter && matchesTypeFilter) ? '' : 'none';
            });
        }

        function clearCertificatesFilter() {
            document.getElementById('certificateSearch').value = '';
            document.getElementById('certificateStatusFilter').value = 'all';
            document.getElementById('certificateTypeFilter').value = 'all';
            searchCertificates();
        }

        // Payment Modal Functions
        function showPaymentModal(requestId, residentName, documentType, amount) {
            document.getElementById('paymentModal').classList.add('active');
            document.getElementById('payment_request_id').value = requestId;
            document.getElementById('payment_amount').value = amount;
            document.getElementById('modal_resident_name').value = residentName;
            document.getElementById('modal_document_type').value = documentType;
        }

        function closePaymentModal() {
            document.getElementById('paymentModal').classList.remove('active');
        }

        // Search Payments
        function searchPayments() {
            const searchTerm = document.getElementById('paymentSearch').value.toLowerCase();
            const filterStatus = document.getElementById('paymentStatusFilter').value;
            const rows = document.querySelectorAll('#paymentsTable tbody tr');

            rows.forEach(row => {
                const resident = row.cells[0].textContent.toLowerCase();
                const docType = row.cells[1].textContent.toLowerCase();
                const status = row.querySelector('.badge').textContent.toLowerCase();

                const matchesSearch = resident.includes(searchTerm) || docType.includes(searchTerm);
                const matchesFilter = filterStatus === 'all' || status === filterStatus;

                row.style.display = (matchesSearch && matchesFilter) ? '' : 'none';
            });
        }

        function clearPaymentsFilter() {
            document.getElementById('paymentSearch').value = '';
            document.getElementById('paymentStatusFilter').value = 'all';
            searchPayments();
        }

        // Household Modal Functions
        function showHouseholdModal() {
            document.getElementById('householdModal').classList.add('active');
        }

        function closeHouseholdModal() {
            document.getElementById('householdModal').classList.remove('active');
            document.getElementById('householdForm').reset();
        }

        // Search Households
        function searchHouseholds() {
            const searchTerm = document.getElementById('householdSearch').value.toLowerCase();
            const rows = document.querySelectorAll('#householdsTable tbody tr');

            rows.forEach(row => {
                const headName = row.cells[0].textContent.toLowerCase();
                const address = row.cells[1].textContent.toLowerCase();

                const matchesSearch = headName.includes(searchTerm) || address.includes(searchTerm);

                row.style.display = matchesSearch ? '' : 'none';
            });
        }

        function clearHouseholdsFilter() {
            document.getElementById('householdSearch').value = '';
            searchHouseholds();
        }

        // Confirm delete household
        function confirmDeleteHousehold(householdId, headName) {
            if (confirm('Are you sure you want to delete the household headed by ' + headName + '?')) {
                document.getElementById('delete_household_id').value = householdId;
                document.getElementById('deleteHouseholdForm').submit();
            }
        }

        // Complaint Modal Functions
        function showComplaintModal(complaintId, complainantName, incidentType) {
            document.getElementById('complaintModal').classList.add('active');
            document.getElementById('complaint_id').value = complaintId;
            document.getElementById('modal_complainant_name').value = complainantName;
            document.getElementById('modal_incident_type').value = incidentType;
        }

        function closeComplaintModal() {
            document.getElementById('complaintModal').classList.remove('active');
            document.getElementById('complaintForm').reset();
        }
        // Update Status Modal Functions
        function showUpdateStatusModal(complaintId, complainantName, incidentType, currentStatus) {
            document.getElementById('updateStatusModal').classList.add('active');
            document.getElementById('update_complaint_id').value = complaintId;
            document.getElementById('update_complainant_name').value = complainantName;
            document.getElementById('update_incident_type').value = incidentType;
            document.getElementById('current_status').value = currentStatus;
        }

        function closeUpdateStatusModal() {
            document.getElementById('updateStatusModal').classList.remove('active');
            document.getElementById('updateStatusForm').reset();
        }

        // Search Complaints
        function searchComplaints() {
            const searchTerm = document.getElementById('complaintSearch').value.toLowerCase();
            const filterStatus = document.getElementById('complaintStatusFilter').value;
            const filterType = document.getElementById('complaintTypeFilter').value;
            const rows = document.querySelectorAll('#complaintsTable tbody tr');

            rows.forEach(row => {
                const complainant = row.cells[0].textContent.toLowerCase();
                const incidentType = row.cells[1].textContent.toLowerCase();
                const respondent = row.cells[2].textContent.toLowerCase();
                const status = row.querySelector('.badge').textContent.toLowerCase();

                const matchesSearch = complainant.includes(searchTerm) ||
                    incidentType.includes(searchTerm) ||
                    respondent.includes(searchTerm);
                const matchesStatusFilter = filterStatus === 'all' || status === filterStatus;
                const matchesTypeFilter = filterType === 'all' || incidentType.includes(filterType.toLowerCase());

                row.style.display = (matchesSearch && matchesStatusFilter && matchesTypeFilter) ? '' : 'none';
            });
        }

        function clearComplaintsFilter() {
            document.getElementById('complaintSearch').value = '';
            document.getElementById('complaintStatusFilter').value = 'all';
            document.getElementById('complaintTypeFilter').value = 'all';
            searchComplaints();
        }

        function viewComplaintDetails(complaintId) {
            fetch(`?get_complaint=1&id=${complaintId}`)
                .then(r => r.json())
                .then(data => {
                    if (data.error) {
                        alert('Error: ' + data.error);
                        return;
                    }

                    document.getElementById('view_complainant').textContent = data.complainant_name || 'N/A';
                    document.getElementById('view_respondent').textContent = data.respondent_name || 'N/A';
                    document.getElementById('view_incident_type').textContent = data.incident_type || 'N/A';
                    document.getElementById('view_incident_location').textContent = data.incident_location || 'N/A';
                    document.getElementById('view_description').textContent = data.description || 'N/A';
                    document.getElementById('view_remarks').textContent = data.remarks || 'No remarks';
                    document.getElementById('view_filed_date').textContent = data.created_at ?
                        new Date(data.created_at).toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        }) :
                        'N/A';
                    document.getElementById('view_incident_date').textContent = data.incident_date ?
                        new Date(data.incident_date).toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric'
                        }) :
                        'N/A';
                    document.getElementById('view_processed_by').textContent = data.processed_by_name || 'Not yet processed';
                    document.getElementById('view_processed_date').textContent = data.updated_at ?
                        new Date(data.updated_at).toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        }) :
                        'N/A';

                    const statusEl = document.getElementById('view_status');
                    statusEl.textContent = data.status ?
                        data.status.charAt(0).toUpperCase() + data.status.slice(1) :
                        'N/A';
                    statusEl.className = 'badge ' + (data.status || '');

                    // ── Investigation History ──────────────────────────
                    const historyContainer = document.getElementById('investigation_history');
                    historyContainer.innerHTML = '';

                    if (data.investigation_history && data.investigation_history.length > 0) {
                        data.investigation_history.forEach(function(entry) {
                            const entryDiv = document.createElement('div');
                            entryDiv.style.cssText = `
                        background: #f8f9fa;
                        border-left: 4px solid #667eea;
                        padding: 1.2vh 1vw;
                        margin-bottom: 1vh;
                        border-radius: 0 0.5vh 0.5vh 0;
                    `;
                            const entryDate = entry.created_at ?
                                new Date(entry.created_at).toLocaleDateString('en-US', {
                                    year: 'numeric',
                                    month: 'short',
                                    day: 'numeric',
                                    hour: '2-digit',
                                    minute: '2-digit'
                                }) :
                                'N/A';

                            entryDiv.innerHTML = `
                        <div style="display:flex;justify-content:space-between;
                                    align-items:center;margin-bottom:0.5vh;">
                            <strong style="color:#667eea;font-size:1vw;">
                                Part ${entry.part_number}
                            </strong>
                            <span class="badge ${entry.status}"
                                  style="font-size:0.85vw;">
                                ${entry.status.charAt(0).toUpperCase() + entry.status.slice(1)}
                            </span>
                        </div>
                        <p style="font-size:0.95vw;color:#333;
                                  margin-bottom:0.5vh;white-space:pre-wrap;">
                            ${entry.remarks || 'No notes'}
                        </p>
                        <small style="color:#888;font-size:0.85vw;">
                            By: ${entry.recorded_by_name || 'Unknown'} — ${entryDate}
                        </small>
                    `;
                            historyContainer.appendChild(entryDiv);
                        });

                        document.getElementById('history_section').style.display = 'block';
                    } else {
                        document.getElementById('history_section').style.display = 'none';
                    }

                    document.getElementById('viewComplaintModal').classList.add('active');
                })
                .catch(err => {
                    console.error('Error:', err);
                    alert('Failed to load complaint details.');
                });
        }

        function closeViewComplaintModal() {
            document.getElementById('viewComplaintModal').classList.remove('active');
        }

        // Continue Investigation modal
        function showContinueInvestigationModal(complaintId, complainantName, incidentType) {
            document.getElementById('continueInvestigationModal').classList.add('active');
            document.getElementById('continue_complaint_id').value = complaintId;
            document.getElementById('continue_complainant_name').value = complainantName;
            document.getElementById('continue_incident_type').value = incidentType;
        }

        function closeContinueInvestigationModal() {
            document.getElementById('continueInvestigationModal').classList.remove('active');
            document.getElementById('continueInvestigationForm').reset();
        }

        // Pricing Modal Functions
        function showPricingModal(documentType, currentPrice) {
            document.getElementById('pricingModal').classList.add('active');
            document.getElementById('pricing_document_type').value = documentType;
            document.getElementById('modal_document_type_display').value = documentType;
            document.getElementById('new_price').value = currentPrice;
        }

        function closePricingModal() {
            document.getElementById('pricingModal').classList.remove('active');
            document.getElementById('pricingForm').reset();
        }
        // Document Details Modal Functions
        function viewDocumentDetails(requestId, residentName, documentType, purpose, status, requestDate, remarks) {
            document.getElementById('documentDetailsModal').classList.add('active');
            document.getElementById('view_doc_resident').textContent = residentName;
            document.getElementById('view_doc_type').textContent = documentType;
            document.getElementById('view_doc_purpose').textContent = purpose;
            document.getElementById('view_doc_status').textContent = status.charAt(0).toUpperCase() + status.slice(1);
            document.getElementById('view_doc_status').className = 'badge ' + status;
            document.getElementById('view_doc_request_date').textContent = requestDate;
            document.getElementById('view_doc_remarks').textContent = remarks || 'No remarks';
        }

        function closeDocumentDetailsModal() {
            document.getElementById('documentDetailsModal').classList.remove('active');
        }
        // Reject Document Modal Functions
        function showRejectModal(requestId, residentName, documentType) {
            document.getElementById('rejectModal').classList.add('active');
            document.getElementById('reject_request_id').value = requestId;
            document.getElementById('reject_resident_name').value = residentName;
            document.getElementById('reject_document_type').value = documentType;
        }

        function closeRejectModal() {
            document.getElementById('rejectModal').classList.remove('active');
            document.getElementById('rejectForm').reset();
        }
        // Activity Log Filter
        function filterActivityLog() {
            const filterValue = document.getElementById('activityUserFilter').value;
            const rows = document.querySelectorAll('#activityLogTable tbody tr');

            rows.forEach(row => {
                const role = row.getAttribute('data-role');

                if (filterValue === 'all') {
                    row.style.display = '';
                } else if (filterValue === role) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function clearActivityFilter() {
            document.getElementById('activityUserFilter').value = 'all';
            filterActivityLog();
        }

        function initializeCharts() {
            // Chart.js default settings for beautiful appearance
            Chart.defaults.font.family = "'Inter', 'Segoe UI', sans-serif";
            Chart.defaults.plugins.legend.display = true;
            Chart.defaults.plugins.legend.position = 'bottom';

            // 1. POPULATION OVERVIEW CHART (Doughnut)
            const populationCtx = document.getElementById('populationChart');
            if (populationCtx) {
                new Chart(populationCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Total Population', 'Pending Residents', 'Pending Requests'],
                        datasets: [{
                            data: [
                                <?php echo $reportData['total_population']; ?>,
                                <?php echo $dashboardData['pending_residents']; ?>,
                                <?php echo $dashboardData['pending_requests']; ?>
                            ],
                            backgroundColor: [
                                'rgba(40, 167, 69, 0.8)', // Green
                                'rgba(255, 193, 7, 0.8)', // Yellow
                                'rgba(255, 99, 132, 0.8)' // Red
                            ],
                            borderColor: [
                                'rgba(40, 167, 69, 1)',
                                'rgba(255, 193, 7, 1)',
                                'rgba(255, 99, 132, 1)'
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
                                    padding: 20,
                                    font: {
                                        size: 12
                                    }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.label + ': ' + context.parsed + ' residents';
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // 2. MONTHLY REQUESTS CHART (Bar Chart)
            const monthlyCtx = document.getElementById('monthlyRequestsChart');
            if (monthlyCtx) {
                const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

                <?php
                // Prepare monthly data
                $monthlyData = array_fill(1, 12, 0);
                foreach ($reportData['monthly_requests'] as $month) {
                    $monthlyData[$month['month']] = $month['count'];
                }
                ?>

                new Chart(monthlyCtx, {
                    type: 'bar',
                    data: {
                        labels: monthNames,
                        datasets: [{
                            label: 'Document Requests',
                            data: [
                                <?php echo implode(',', array_values($monthlyData)); ?>
                            ],
                            backgroundColor: 'rgba(102, 126, 234, 0.8)',
                            borderColor: 'rgba(102, 126, 234, 1)',
                            borderWidth: 2,
                            borderRadius: 8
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
                                        return 'Requests: ' + context.parsed.y;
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

            // 3. AGE CATEGORY CHART (Beautiful Donut)
            const ageCtx = document.getElementById('ageCategoryChart');
            if (ageCtx) {
                new Chart(ageCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['👶 Minors (Below 18)', '👤 Adults (18-59)', '👴 Seniors (60+)'],
                        datasets: [{
                            data: [
                                <?php echo $ageCategoryStats['Minor']; ?>,
                                <?php echo $ageCategoryStats['Adult']; ?>,
                                <?php echo $ageCategoryStats['Senior']; ?>
                            ],
                            backgroundColor: [
                                'rgba(255, 193, 7, 0.8)', // Yellow for Minors
                                'rgba(23, 162, 184, 0.8)', // Blue for Adults
                                'rgba(108, 117, 125, 0.8)' // Gray for Seniors
                            ],
                            borderColor: [
                                'rgba(255, 193, 7, 1)',
                                'rgba(23, 162, 184, 1)',
                                'rgba(108, 117, 125, 1)'
                            ],
                            borderWidth: 3
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '60%', // Makes it a donut
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 20,
                                    font: {
                                        size: 14
                                    }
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

            // 4. GENDER DISTRIBUTION CHART (Pie)
            const genderCtx = document.getElementById('genderChart');
            if (genderCtx) {
                <?php
                $genderLabels = [];
                $genderData = [];
                foreach ($reportData['demographics']['gender'] as $item) {
                    $genderLabels[] = "'" . $item['gender'] . "'";
                    $genderData[] = $item['count'];
                }
                ?>

                new Chart(genderCtx, {
                    type: 'pie',
                    data: {
                        labels: [<?php echo implode(',', $genderLabels); ?>],
                        datasets: [{
                            data: [<?php echo implode(',', $genderData); ?>],
                            backgroundColor: [
                                'rgba(54, 162, 235, 0.8)', // Blue
                                'rgba(255, 99, 132, 0.8)', // Pink
                                'rgba(153, 102, 255, 0.8)' // Purple (for Other if exists)
                            ],
                            borderColor: [
                                'rgba(54, 162, 235, 1)',
                                'rgba(255, 99, 132, 1)',
                                'rgba(153, 102, 255, 1)'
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
                                    font: {
                                        size: 12
                                    }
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

            // 5. CIVIL STATUS DISTRIBUTION CHART (Pie)
            const civilCtx = document.getElementById('civilStatusChart');
            if (civilCtx) {
                <?php
                $civilLabels = [];
                $civilData = [];
                foreach ($reportData['demographics']['civil_status'] as $item) {
                    $civilLabels[] = "'" . $item['civil_status'] . "'";
                    $civilData[] = $item['count'];
                }
                ?>

                new Chart(civilCtx, {
                    type: 'pie',
                    data: {
                        labels: [<?php echo implode(',', $civilLabels); ?>],
                        datasets: [{
                            data: [<?php echo implode(',', $civilData); ?>],
                            backgroundColor: [
                                'rgba(75, 192, 192, 0.8)', // Teal
                                'rgba(255, 159, 64, 0.8)', // Orange
                                'rgba(153, 102, 255, 0.8)', // Purple
                                'rgba(255, 205, 86, 0.8)', // Yellow
                                'rgba(201, 203, 207, 0.8)' // Gray
                            ],
                            borderColor: [
                                'rgba(75, 192, 192, 1)',
                                'rgba(255, 159, 64, 1)',
                                'rgba(153, 102, 255, 1)',
                                'rgba(255, 205, 86, 1)',
                                'rgba(201, 203, 207, 1)'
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
                                    font: {
                                        size: 12
                                    }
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
        }
        // Reject Resident Modal Functions
        function showRejectResidentModal(residentId, residentName) {
            document.getElementById('rejectResidentModal').classList.add('active');
            document.getElementById('reject_resident_id').value = residentId;
            document.getElementById('reject_resident_fullname').value = residentName;
        }

        function closeRejectResidentModal() {
            document.getElementById('rejectResidentModal').classList.remove('active');
            document.getElementById('rejectResidentForm').reset();
        }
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
                <option>LOGGED AS: <?php echo strtoupper($_SESSION['username']); ?></option>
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
                <h1>Barangay Residents Data Management System</h1>
                <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?> | Account Type: Secretary</p>
            </div>
        </div>

        <!-- Dashboard View -->
        <div id="dashboard-view">
            <!-- Dashboard Cards -->
            <div class="dashboard-grid">
                <a href="javascript:void(0)" onclick="showPage('view-report')" class="dashboard-card card-view-report">
                    <img src="images/report.png" class="icon" alt="View Report">
                    <div class="title">View Report</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('residents')" class="dashboard-card card-residents">
                    <img src="images/people.png" class="icon" alt="Residents">
                    <div class="title">Residents</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('certificates')" class="dashboard-card card-certificates">
                    <img src="images/certificate.png" class="icon" alt="Certificates">
                    <div class="title">Certificates</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('payment')" class="dashboard-card card-payment">
                    <img src="images/payment.png" class="icon" alt="Payment">
                    <div class="title">Payment</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('household')" class="dashboard-card card-household">
                    <img src="images/household.png" class="icon" alt="HouseHold">
                    <div class="title">HouseHold</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('complaints')" class="dashboard-card card-complaints">
                    <img src="images/complaint.png" class="icon" alt="Complaints">
                    <div class="title">Complaints</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('pricing')" class="dashboard-card card-pricing">
                    <img src="images/pricing.png" class="icon" alt="Pricing">
                    <div class="title">Pricing</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('activity-log')" class="dashboard-card card-activity">
                    <img src="images/activity.png" class="icon" alt="Activity Log">
                    <div class="title">Activity Log</div>
                </a>

            </div>
        </div>

        <!-- View Report Page -->
        <div id="view-report" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <div class="card">
                <h2>📊 Reports and Statistics</h2>

                <!-- Statistics Overview -->
                <div class="stats-grid">
                    <div class="stat-box green">
                        <h3>Total Population</h3>
                        <div class="number"><?php echo $reportData['total_population']; ?></div>
                        <p>Verified Residents</p>
                    </div>
                    <div class="stat-box blue">
                        <h3>Pending Residents</h3>
                        <div class="number"><?php echo $dashboardData['pending_residents']; ?></div>
                        <p>Awaiting Verification</p>
                    </div>
                    <div class="stat-box orange">
                        <h3>Pending Requests</h3>
                        <div class="number"><?php echo $dashboardData['pending_requests']; ?></div>
                        <p>Documents to Process</p>
                    </div>
                    <div class="stat-box">
                        <h3>Total Residents</h3>
                        <div class="number"><?php echo count($residents); ?></div>
                        <p>All Status</p>
                    </div>
                </div>
                <!-- Charts Section -->
                <div class="charts-grid">
                    <!-- Population Statistics Chart -->
                    <div class="chart-wrapper">
                        <h3>📊 Population Overview</h3>
                        <div class="chart-container-custom">
                            <canvas id="populationChart"></canvas>
                        </div>
                    </div>

                    <!-- Document Requests Trend Chart -->
                    <div class="chart-wrapper">
                        <h3>📈 Monthly Document Requests</h3>
                        <div class="chart-container-custom">
                            <canvas id="monthlyRequestsChart"></canvas>
                        </div>
                    </div>
                </div>
                <!-- Age Category Statistics - Beautiful Donut Chart -->
                <div class="chart-wrapper chart-full-width">
                    <h3>👥 Population by Age Category</h3>
                    <div class="chart-container-custom" style="height: 28vh;">
                        <canvas id="ageCategoryChart"></canvas>
                    </div>
                </div>

                <!-- Keep the numeric stats below for reference -->
                <div class="age-stats-grid" style="margin-top: 2vh;">
                    <div class="age-stat-item minor-stat">
                        <div class="icon">👶</div>
                        <div class="label">Minors (Below 18)</div>
                        <div class="count"><?php echo $ageCategoryStats['Minor']; ?></div>
                    </div>
                    <div class="age-stat-item adult-stat">
                        <div class="icon">👤</div>
                        <div class="label">Adults (18-59)</div>
                        <div class="count"><?php echo $ageCategoryStats['Adult']; ?></div>
                    </div>
                    <div class="age-stat-item senior-stat">
                        <div class="icon">👴</div>
                        <div class="label">Seniors (60+)</div>
                        <div class="count"><?php echo $ageCategoryStats['Senior']; ?></div>
                    </div>
                </div>

                <!-- Charts Section -->
                <div class="chart-container">
                    <div class="chart-box">
                        <h3>📅 Monthly Requests (This Year)</h3>
                        <?php if (!empty($reportData['monthly_requests'])): ?>
                            <?php
                            $monthNames = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
                            foreach ($reportData['monthly_requests'] as $month):
                            ?>
                                <div class="chart-item">
                                    <span class="chart-label"><?php echo $monthNames[$month['month']]; ?></span>
                                    <span class="chart-value"><?php echo $month['count']; ?> requests</span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #999; text-align: center; padding: 2vh;">No data for this year</p>
                        <?php endif; ?>
                    </div>

                    <div class="chart-box">
                        <h3>📆 Yearly Requests</h3>
                        <?php if (!empty($reportData['yearly_requests'])): ?>
                            <?php foreach ($reportData['yearly_requests'] as $year): ?>
                                <div class="chart-item">
                                    <span class="chart-label">Year <?php echo $year['year']; ?></span>
                                    <span class="chart-value"><?php echo $year['count']; ?> requests</span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #999; text-align: center; padding: 2vh;">No historical data</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Demographics -->
                <!-- Demographics with Beautiful Charts -->
                <h3 style="font-size: 1.3vw; margin: 2vh 0 1.6vh;">👥 Demographics Overview</h3>

                <div class="charts-grid">
                    <!-- Gender Distribution Chart -->
                    <div class="chart-wrapper">
                        <h3>👫 Gender Distribution</h3>
                        <div class="chart-container-custom">
                            <canvas id="genderChart"></canvas>
                        </div>
                    </div>

                    <!-- Civil Status Distribution Chart -->
                    <div class="chart-wrapper">
                        <h3>💑 Civil Status Distribution</h3>
                        <div class="chart-container-custom">
                            <canvas id="civilStatusChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Keep text version below for accessibility -->
                <details style="margin-top: 2vh;">
                    <summary style="cursor: pointer; font-weight: 600; color: #667eea; font-size: 1vw;">
                        View Detailed Numbers
                    </summary>
                    <div class="demographics-grid" style="margin-top: 1vh;">
                        <div>
                            <h4 style="margin-bottom: 1.1vh; color: #555; font-size: 1.1vw;">Gender Distribution</h4>
                            <?php foreach ($reportData['demographics']['gender'] as $item): ?>
                                <div class="demo-box">
                                    <strong><?php echo $item['gender']; ?>:</strong>
                                    <span><?php echo $item['count']; ?> residents</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div>
                            <h4 style="margin-bottom: 1.1vh; color: #555; font-size: 1.1vw;">Civil Status Distribution</h4>
                            <?php foreach ($reportData['demographics']['civil_status'] as $item): ?>
                                <div class="demo-box">
                                    <strong><?php echo $item['civil_status']; ?>:</strong>
                                    <span><?php echo $item['count']; ?> residents</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </details>

                <!-- Document Statistics -->
                <div class="chart-box" style="margin-top: 2vh;">
                    <h3>📄 Document Type Statistics</h3>
                    <?php if (!empty($docStats)): ?>
                        <?php foreach ($docStats as $stat): ?>
                            <div class="chart-item">
                                <span class="chart-label"><?php echo $stat['document_type']; ?></span>
                                <span class="chart-value"><?php echo $stat['count']; ?> requests</span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #999; text-align: center; padding: 2vh;">No data yet</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Residents Page -->
        <div id="residents" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <?php if (isset($message)): ?>
                <div class="message"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="card">
                <h2>👥 Resident Verification</h2>

                <!-- Search and Filter -->
                <div class="search-filter-section">
                    <div class="search-box">
                        <input type="text" id="residentSearch" placeholder="🔍 Search by name or address..." onkeyup="searchResidents()">
                    </div>
                    <div class="filter-group">
                        <label>Status:</label>
                        <select id="residentFilter" onchange="searchResidents()">
                            <option value="all">All Status</option>
                            <option value="pending">Pending</option>
                            <option value="verified">Verified</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <!-- NEW: Age Category Filter -->
                    <div class="filter-group">
                        <label>Age Category:</label>
                        <select id="ageCategoryFilter" onchange="searchResidents()">
                            <option value="all">All Ages</option>
                            <option value="Minor">Minors (Below 18)</option>
                            <option value="Adult">Adults (18-59)</option>
                            <option value="Senior">Seniors (60+)</option>
                        </select>
                    </div>
                    <button class="clear-btn" onclick="clearResidentsFilter()">Clear</button>
                </div>

                <table id="residentsTable">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Date of Birth</th>
                            <th>Age</th> <!-- NEW -->
                            <th>Category</th> <!-- NEW -->
                            <th>Address</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($residents as $resident): ?>
                            <tr data-age-category="<?php echo htmlspecialchars($resident['age_category'] ?? ''); ?>">
                                <td><?php echo htmlspecialchars($resident['first_name'] . ' ' . $resident['last_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($resident['date_of_birth'])); ?></td>
                                <!-- NEW: Display Age -->
                                <td><?php echo $resident['age'] ?? 'N/A'; ?> years</td>
                                <!-- NEW: Display Age Category -->
                                <td>
                                    <?php if ($resident['age_category']): ?>
                                        <span class="badge <?php echo strtolower($resident['age_category']); ?>">
                                            <?php
                                            echo $resident['age_category'];
                                            if ($resident['age_category'] === 'Minor') echo ' 👶';
                                            elseif ($resident['age_category'] === 'Adult') echo ' 👤';
                                            elseif ($resident['age_category'] === 'Senior') echo ' 👴';
                                            ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge" style="background: #f8d7da; color: #721c24;">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($resident['address']); ?></td>
                                <td><span class="badge <?php echo $resident['is_verified']; ?>"><?php echo ucfirst($resident['is_verified']); ?></span></td>
                                <td>
                                    <?php if ($resident['is_verified'] === 'pending'): ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="resident_id" value="<?php echo $resident['id']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" name="verify_resident" class="btn btn-success">Approve</button>
                                        </form>
                                        <button
                                            onclick="showRejectResidentModal(<?php echo $resident['id']; ?>, '<?php echo htmlspecialchars($resident['first_name'] . ' ' . $resident['last_name'], ENT_QUOTES); ?>')"
                                            class="btn btn-danger">
                                            Reject
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Certificates Page -->
        <div id="certificates" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <div class="card">
                <h2>📄 Document Requests</h2>

                <!-- Search and Filter -->
                <div class="search-filter-section">
                    <div class="search-box">
                        <input type="text" id="certificateSearch" placeholder="🔍 Search by resident or purpose..." onkeyup="searchCertificates()">
                    </div>
                    <div class="filter-group">
                        <label>Status:</label>
                        <select id="certificateStatusFilter" onchange="searchCertificates()">
                            <option value="all">All Status</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                            <option value="released">Released</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Type:</label>
                        <select id="certificateTypeFilter" onchange="searchCertificates()">
                            <option value="all">All Types</option>
                            <option value="clearance">Clearance</option>
                            <option value="residency">Residency</option>
                            <option value="indigency">Indigency</option>
                            <option value="business">Business</option>
                            <option value="id">ID</option>
                        </select>
                    </div>
                    <button class="clear-btn" onclick="clearCertificatesFilter()">Clear</button>
                </div>

                <table id="certificatesTable">
                    <thead>
                        <tr>
                            <th>Resident</th>
                            <th>Document Type</th>
                            <th>Purpose</th>
                            <th>Request Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documents as $doc): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($doc['resident_name']); ?></td>
                                <td><?php echo htmlspecialchars($doc['document_type']); ?></td>
                                <td><?php echo htmlspecialchars(substr($doc['purpose'], 0, 50)); ?>...</td>
                                <td><?php echo date('M d, Y', strtotime($doc['request_date'])); ?></td>
                                <td><span class="badge <?php echo $doc['status']; ?>"><?php echo ucfirst($doc['status']); ?></span></td>
                                <td>
                                    <button onclick="viewDocumentDetails(<?php echo $doc['id']; ?>, '<?php echo htmlspecialchars($doc['resident_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($doc['document_type'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($doc['purpose'], ENT_QUOTES); ?>', '<?php echo $doc['status']; ?>', '<?php echo date('M d, Y', strtotime($doc['request_date'])); ?>', '<?php echo htmlspecialchars($doc['remarks'] ?? '', ENT_QUOTES); ?>')" class="btn btn-info" style="margin-right: 5px;">View</button>

                                    <?php if ($doc['status'] === 'pending'): ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="request_id" value="<?php echo $doc['id']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" name="process_document" class="btn btn-success">Approve</button>
                                        </form>
                                        <button
                                            onclick="showRejectModal(<?php echo $doc['id']; ?>, '<?php echo htmlspecialchars($doc['resident_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($doc['document_type'], ENT_QUOTES); ?>')"
                                            class="btn btn-danger">
                                            Reject
                                        </button>
                                    <?php elseif ($doc['status'] === 'approved'): ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="request_id" value="<?php echo $doc['id']; ?>">
                                            <button type="submit" name="release_document" class="btn btn-primary">Mark as Released</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Payment Page -->
        <div id="payment" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <?php if (isset($message) && $activeTab === 'payment'): ?>
                <div class="message"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="card">
                <h2>💰 Payment Management</h2>

                <!-- Search and Filter -->
                <div class="search-filter-section">
                    <div class="search-box">
                        <input type="text" id="paymentSearch" placeholder="🔍 Search by resident or document type..." onkeyup="searchPayments()">
                    </div>
                    <div class="filter-group">
                        <label>Payment Status:</label>
                        <select id="paymentStatusFilter" onchange="searchPayments()">
                            <option value="all">All Status</option>
                            <option value="unpaid">Unpaid</option>
                            <option value="paid">Paid</option>
                        </select>
                    </div>
                    <button class="clear-btn" onclick="clearPaymentsFilter()">Clear</button>
                </div>

                <table id="paymentsTable">
                    <thead>
                        <tr>
                            <th>Resident</th>
                            <th>Document Type</th>
                            <th>Amount</th>
                            <th>Payment Status</th>
                            <th>Payment Method</th>
                            <th>Payment Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($approvedDocuments as $doc): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($doc['resident_name']); ?></td>
                                <td><?php echo htmlspecialchars($doc['document_type']); ?></td>
                                <td>₱<?php echo number_format($doc['price'], 2); ?></td>
                                <td><span class="badge <?php echo $doc['payment_status']; ?>"><?php echo ucfirst($doc['payment_status']); ?></span></td>
                                <td><?php echo $doc['payment_method'] ? htmlspecialchars($doc['payment_method']) : '-'; ?></td>
                                <td><?php echo $doc['payment_date'] ? date('M d, Y h:i A', strtotime($doc['payment_date'])) : '-'; ?></td>
                                <td>
                                    <?php if ($doc['payment_status'] === 'unpaid'): ?>
                                        <button
                                            onclick="showPaymentModal(<?php echo $doc['id']; ?>, '<?php echo htmlspecialchars($doc['resident_name']); ?>', '<?php echo htmlspecialchars($doc['document_type']); ?>', <?php echo $doc['price']; ?>)"
                                            class="btn btn-warning">
                                            Record Payment
                                        </button>
                                    <?php else: ?>
                                        <span style="color: #28a745; font-weight: 600;">✓ Paid</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Household Page -->
        <div id="household" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>
            <?php if (isset($message) && $activeTab === 'household'): ?>
                <div style="background:#d4edda;color:#155724;padding:10px;">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <?php if (isset($error) && $activeTab === 'household'): ?>
                <div style="background:#f8d7da;color:#721c24;padding:10px;">
                    <?= $error ?>
                </div>
            <?php endif; ?>
            <div class="card">
                <h2>🏠 Household Management</h2>

                <button class="add-household-btn" onclick="showHouseholdModal()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 5v14m-7-7h14" />
                    </svg>
                    Add New Household
                </button>

                <!-- Search and Filter -->
                <div class="search-filter-section">
                    <div class="search-box">
                        <input type="text" id="householdSearch" placeholder="🔍 Search by household head or address..." onkeyup="searchHouseholds()">
                    </div>
                    <button class="clear-btn" onclick="clearHouseholdsFilter()">Clear</button>
                </div>

                <table id="householdsTable">
                    <thead>
                        <tr>
                            <th>Household Head</th>
                            <th>Address</th>
                            <th>Description</th>
                            <th>Date Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($households)): ?>
                            <?php foreach ($households as $household): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($household['head_name']); ?></td>
                                    <td><?php echo htmlspecialchars($household['address']); ?></td>
                                    <td><?php echo htmlspecialchars($household['description'] ?: '-'); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($household['created_at'])); ?></td>
                                    <td>
                                        <button
                                            onclick="confirmDeleteHousehold(<?php echo $household['id']; ?>, '<?php echo htmlspecialchars($household['head_name']); ?>')"
                                            class="btn btn-danger">
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 3vh; color: #999;">No households registered yet</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Complaints Page -->
        <div id="complaints" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <?php if (isset($message) && $activeTab === 'complaints'): ?>
                <div class="message"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="card">
                <h2>📢 Complaint Management</h2>

                <!-- Search and Filter -->
                <div class="search-filter-section">
                    <div class="search-box">
                        <input type="text" id="complaintSearch" placeholder="🔍 Search by complainant or incident..." onkeyup="searchComplaints()">
                    </div>
                    <div class="filter-group">
                        <label>Status:</label>
                        <select id="complaintStatusFilter" onchange="searchComplaints()">
                            <option value="all">All Status</option>
                            <option value="pending">Pending</option>
                            <option value="investigating">Investigating</option>
                            <option value="resolved">Resolved</option>
                            <option value="dismissed">Dismissed</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Type:</label>
                        <select id="complaintTypeFilter" onchange="searchComplaints()">
                            <option value="all">All Types</option>
                            <option value="Noise Complaint">Noise</option>
                            <option value="Physical Assault">Physical Assault</option>
                            <option value="Theft">Theft</option>
                            <option value="Property Dispute">Property Dispute</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>
                    <button class="clear-btn" onclick="clearComplaintsFilter()">Clear</button>
                </div>

                <table id="complaintsTable">
                    <thead>
                        <tr>
                            <th>Complainant</th>
                            <th>Incident Type</th>
                            <th>Respondent</th>
                            <th>Incident Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($complaints as $complaint): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($complaint['complainant_name']); ?></td>
                                <td><?php echo htmlspecialchars($complaint['incident_type']); ?></td>
                                <td><?php echo htmlspecialchars($complaint['respondent_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($complaint['incident_date'])); ?></td>
                                <td><span class="badge <?php echo $complaint['status']; ?>"><?php echo ucfirst($complaint['status']); ?></span></td>
                                <td>
                                    <?php if ($complaint['status'] === 'pending'): ?>
                                        <button onclick="showComplaintModal(<?php echo $complaint['id']; ?>, '<?php echo htmlspecialchars($complaint['complainant_name']); ?>', '<?php echo htmlspecialchars($complaint['incident_type']); ?>')" class="btn btn-primary">Process</button>
                                    <?php elseif ($complaint['status'] === 'investigating'): ?>
                                        <button onclick="showContinueInvestigationModal(
                                            <?php echo $complaint['id']; ?>,
                                            '<?php echo htmlspecialchars($complaint['complainant_name'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($complaint['incident_type'], ENT_QUOTES); ?>'
                                        )" class="btn btn-warning">+ Continue Investigation</button>
                                        <button onclick="showUpdateStatusModal(
                                            <?php echo $complaint['id']; ?>,
                                            '<?php echo htmlspecialchars($complaint['complainant_name'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($complaint['incident_type'], ENT_QUOTES); ?>',
                                            'investigating'
                                        )" class="btn btn-primary">Resolve / Dismiss</button>
                                        <button onclick="viewComplaintDetails(
                                            <?php echo $complaint['id']; ?>
                                        )" class="btn btn-info">View</button>
                                    <?php else: ?>
                                        <button onclick="viewComplaintDetails(<?php echo $complaint['id']; ?>)" class="btn btn-info">View</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pricing Page -->
        <div id="pricing" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <?php if (isset($message) && $activeTab === 'pricing'): ?>
                <div class="message"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="card">
                <h2>💰 Document Pricing Management</h2>

                <p style="margin-bottom: 2vh; color: #666;">Set the prices for each type of document. Changes will take effect immediately for new requests.</p>

                <table id="pricingTable">
                    <thead>
                        <tr>
                            <th>Document Type</th>
                            <th>Current Price</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documentPrices as $price): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($price['document_type']); ?></td>
                                <td>₱<?php echo number_format($price['price'], 2); ?></td>
                                <td>
                                    <button
                                        onclick="showPricingModal('<?php echo htmlspecialchars($price['document_type']); ?>', <?php echo $price['price']; ?>)"
                                        class="btn btn-primary">
                                        Update Price
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Activity Log Page -->
        <div id="activity-log" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <div class="card">
                <h2>📋 Activity Log</h2>

                <!-- Filter Section -->
                <div class="search-filter-section">
                    <div class="filter-group">
                        <label>Filter by User:</label>
                        <select id="activityUserFilter" onchange="filterActivityLog()">
                            <option value="all">All Users</option>
                            <option value="secretary">Secretary Only</option>
                            <option value="captain">Captain Only</option>
                        </select>
                    </div>
                    <button class="clear-btn" onclick="clearActivityFilter()">Clear</button>
                </div>

                <table id="activityLogTable">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>User</th>
                            <th>Role</th>
                            <th>Action</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        foreach ($activityLogs as $log):
                        ?>
                            <tr data-role="<?php echo htmlspecialchars($log['role']); ?>">
                                <td><?php echo date('M d, Y h:i A', strtotime($log['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($log['username']); ?></td>
                                <td><span class="badge" style="background: #e3f2fd; color: #1976d2;"><?php echo ucfirst($log['role']); ?></span></td>
                                <td><?php echo htmlspecialchars($log['action']); ?></td>
                                <td><?php echo htmlspecialchars($log['details']); ?></td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($activityLogs)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 3vh; color: #999;">No activity logs found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Payment Modal -->
        <div id="paymentModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>💳 Record Payment</h3>
                </div>
                <form method="POST" id="paymentForm">
                    <input type="hidden" name="request_id" id="payment_request_id">

                    <div class="form-group">
                        <label>Resident:</label>
                        <input type="text" id="modal_resident_name" readonly style="background: #f5f5f5;">
                    </div>

                    <div class="form-group">
                        <label>Document Type:</label>
                        <input type="text" id="modal_document_type" readonly style="background: #f5f5f5;">
                    </div>

                    <div class="form-group">
                        <label>Amount:</label>
                        <input type="number" name="payment_amount" id="payment_amount" step="0.01" readonly style="background: #f5f5f5;">
                    </div>

                    <div class="form-group">
                        <label>Payment Method: <span style="color: red;">*</span></label>
                        <select name="payment_method" required>
                            <option value="">-- Select Payment Method --</option>
                            <option value="Cash">Cash</option>
                            <option value="GCash">GCash</option>
                        </select>
                    </div>

                    <div class="modal-buttons">
                        <button type="button" class="btn btn-close" onclick="closePaymentModal()">Cancel</button>
                        <button type="submit" name="record_payment" class="btn btn-success">Confirm Payment</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Household Modal -->
        <div id="householdModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>🏠 Add New Household</h3>
                </div>
                <form method="POST" id="householdForm">
                    <div class="form-group">
                        <label>Household Head: <span style="color: red;">*</span></label>
                        <select name="household_head_id" required>
                            <option value="">-- Select Household Head --</option>
                            <?php foreach ($verifiedResidents as $resident): ?>
                                <option value="<?php echo $resident['id']; ?>">
                                    <?php echo htmlspecialchars($resident['first_name'] . ' ' . $resident['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Address: <span style="color: red;">*</span></label>
                        <input type="text" name="address" required placeholder="Enter household address">
                    </div>

                    <div class="form-group">
                        <label>Description:</label>
                        <textarea name="description" rows="3" style="width: 100%; padding: 1vh 1vw; border: 1px solid #ddd; border-radius: 0.5vh; font-size: 1vw; font-family: inherit;" placeholder="Additional information (optional)"></textarea>
                    </div>

                    <div class="modal-buttons">
                        <button type="button" class="btn btn-close" onclick="closeHouseholdModal()">Cancel</button>
                        <button type="submit" name="add_household" class="btn btn-success">Add Household</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Hidden Delete Form -->
        <form method="POST" id="deleteHouseholdForm" style="display: none;">
            <input type="hidden" name="household_id" id="delete_household_id">
            <input type="hidden" name="delete_household" value="1">
        </form>

        <!-- Complaint Processing Modal -->
        <div id="complaintModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>📢 Process Complaint</h3>
                </div>
                <form method="POST" id="complaintForm">
                    <input type="hidden" name="complaint_id" id="complaint_id">

                    <div class="form-group">
                        <label>Complainant:</label>
                        <input type="text" id="modal_complainant_name" readonly style="background: #f5f5f5;">
                    </div>

                    <div class="form-group">
                        <label>Incident Type:</label>
                        <input type="text" id="modal_incident_type" readonly style="background: #f5f5f5;">
                    </div>

                    <div class="form-group">
                        <label>Action: <span style="color: red;">*</span></label>
                        <select name="action" required>
                            <option value="">-- Select Action --</option>
                            <option value="investigating">Mark as Investigating</option>
                            <option value="resolved">Mark as Resolved</option>
                            <option value="dismissed">Dismiss</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Remarks:</label>
                        <textarea name="remarks" rows="3" style="width: 100%; padding: 1vh 1vw; border: 1px solid #ddd; border-radius: 0.5vh; font-size: 1vw; font-family: inherit;" placeholder="Add remarks or notes..."></textarea>
                    </div>

                    <div class="modal-buttons">
                        <button type="button" class="btn btn-close" onclick="closeComplaintModal()">Cancel</button>
                        <button type="submit" name="process_complaint" class="btn btn-success">Submit</button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Update Complaint Status Modal -->
        <div id="updateStatusModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>🔄 Update Complaint Status</h3>
                </div>
                <form method="POST" id="updateStatusForm">
                    <input type="hidden" name="complaint_id" id="update_complaint_id">

                    <div class="form-group">
                        <label>Complainant:</label>
                        <input type="text" id="update_complainant_name" readonly style="background: #f5f5f5;">
                    </div>

                    <div class="form-group">
                        <label>Incident Type:</label>
                        <input type="text" id="update_incident_type" readonly style="background: #f5f5f5;">
                    </div>

                    <div class="form-group">
                        <label>Current Status:</label>
                        <input type="text" id="current_status" readonly style="background: #f5f5f5; text-transform: capitalize;">
                    </div>

                    <div class="form-group">
                        <label>New Status: <span style="color: red;">*</span></label>
                        <select name="new_status" required>
                            <option value="">-- Select New Status --</option>
                            <option value="resolved">Mark as Resolved</option>
                            <option value="dismissed">Dismiss</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Remarks:</label>
                        <textarea name="remarks" rows="3" style="width: 100%; padding: 1vh 1vw; border: 1px solid #ddd; border-radius: 0.5vh; font-size: 1vw; font-family: inherit;" placeholder="Add remarks or notes..."></textarea>
                    </div>

                    <div class="modal-buttons">
                        <button type="button" class="btn btn-close" onclick="closeUpdateStatusModal()">Cancel</button>
                        <button type="submit" name="update_complaint_status" class="btn btn-success">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Continue Investigation Modal -->
        <div id="continueInvestigationModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>🔍 Continue Investigation</h3>
                </div>
                <form method="POST" id="continueInvestigationForm">
                    <input type="hidden" name="complaint_id" id="continue_complaint_id">

                    <div class="form-group">
                        <label>Complainant:</label>
                        <input type="text" id="continue_complainant_name"
                            readonly style="background:#f5f5f5;">
                    </div>

                    <div class="form-group">
                        <label>Incident Type:</label>
                        <input type="text" id="continue_incident_type"
                            readonly style="background:#f5f5f5;">
                    </div>

                    <div class="form-group">
                        <label>Investigation Notes / Update: <span style="color:red;">*</span></label>
                        <textarea name="remarks" rows="5" required
                            style="width:100%;padding:1vh 1vw;border:1px solid #ddd;
                           border-radius:0.5vh;font-size:1vw;font-family:inherit;"
                            placeholder="Describe what happened in this investigation session,
                            what was found, what actions were taken, and why continuation is needed...">
                </textarea>
                    </div>

                    <div style="background:#fff3cd;padding:1.2vh 1vw;border-radius:0.5vh;
                        border-left:4px solid #ffc107;margin-bottom:1.5vh;
                        font-size:0.95vw;color:#856404;">
                        ⚠️ This will add a new investigation entry while keeping
                        the status as <strong>Investigating</strong>.
                        Use <em>Resolve / Dismiss</em> to close the complaint.
                    </div>

                    <div class="modal-buttons">
                        <button type="button" class="btn btn-close"
                            onclick="closeContinueInvestigationModal()">Cancel</button>
                        <button type="submit" name="continue_investigation"
                            class="btn btn-warning">Add Investigation Entry</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- View Complaint Details Modal -->
        <div id="viewComplaintModal" class="modal">
            <div class="modal-content" style="max-width: 600px; width: 50vw;">
                <div class="modal-header">
                    <h3>📋 Complaint Details</h3>
                </div>

                <div style="max-height: 60vh; overflow-y: auto;">
                    <div class="form-group">
                        <label style="font-weight: 600; color: #667eea;">Complainant:</label>
                        <p id="view_complainant" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; color: #667eea;">Respondent:</label>
                        <p id="view_respondent" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1vw;">
                        <div class="form-group">
                            <label style="font-weight: 600; color: #667eea;">Incident Type:</label>
                            <p id="view_incident_type" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                        </div>

                        <div class="form-group">
                            <label style="font-weight: 600; color: #667eea;">Incident Date:</label>
                            <p id="view_incident_date" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; color: #667eea;">Incident Location:</label>
                        <p id="view_incident_location" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; color: #667eea;">Description:</label>
                        <p id="view_description" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; white-space: pre-wrap;"></p>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1vw;">
                        <div class="form-group">
                            <label style="font-weight: 600; color: #667eea;">Status:</label>
                            <p style="margin: 0.5vh 0 1.5vh;"><span id="view_status" class="badge"></span></p>
                        </div>

                        <div class="form-group">
                            <label style="font-weight: 600; color: #667eea;">Filed Date:</label>
                            <p id="view_filed_date" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; font-size: 0.9vw;"></p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; color: #667eea;">Remarks / Actions Taken:</label>
                        <p id="view_remarks" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #fff3cd; border-radius: 0.5vh; white-space: pre-wrap; border-left: 4px solid #ffc107;"></p>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1vw; margin-top: 2vh; padding-top: 2vh; border-top: 2px solid #eee;">
                        <div class="form-group">
                            <label style="font-weight: 600; color: #667eea;">Processed By:</label>
                            <p id="view_processed_by" style="margin: 0.5vh 0; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; font-size: 0.9vw;"></p>
                        </div>

                        <div class="form-group">
                            <label style="font-weight: 600; color: #667eea;">Processed Date:</label>
                            <p id="view_processed_date" style="margin: 0.5vh 0; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; font-size: 0.9vw;"></p>
                        </div>
                    </div>
                </div>
                <!-- Investigation History Timeline -->
                <div id="history_section" style="margin-top:2vh;padding-top:2vh;
                                  border-top:2px solid #eee;">
                    <label style="font-weight:600;color:#667eea;font-size:1vw;">
                        🔍 Investigation History:
                    </label>
                    <div id="investigation_history"
                        style="margin-top:1vh;max-height:25vh;overflow-y:auto;">
                    </div>
                </div>

                <div class="modal-buttons" style="margin-top: 2vh; padding-top: 2vh; border-top: 2px solid #eee;">
                    <button type="button" class="btn btn-close" onclick="closeViewComplaintModal()">Close</button>
                </div>
            </div>
        </div>

        <!-- Pricing Modal -->
        <div id="pricingModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>💰 Update Document Price</h3>
                </div>
                <form method="POST" id="pricingForm">
                    <input type="hidden" name="document_type" id="pricing_document_type">

                    <div class="form-group">
                        <label>Document Type:</label>
                        <input type="text" id="modal_document_type_display" readonly style="background: #f5f5f5;">
                    </div>

                    <div class="form-group">
                        <label>New Price (₱): <span style="color: red;">*</span></label>
                        <input type="number" name="new_price" id="new_price" step="0.01" min="0" required placeholder="Enter new price">
                    </div>

                    <div class="modal-buttons">
                        <button type="button" class="btn btn-close" onclick="closePricingModal()">Cancel</button>
                        <button type="submit" name="update_price" class="btn btn-success">Update Price</button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Document Details Modal -->
        <div id="documentDetailsModal" class="modal">
            <div class="modal-content" style="max-width: 600px; width: 50vw;">
                <div class="modal-header">
                    <h3>📄 Document Request Details</h3>
                </div>

                <div style="max-height: 60vh; overflow-y: auto;">
                    <div class="form-group">
                        <label style="font-weight: 600; color: #667eea;">Resident Name:</label>
                        <p id="view_doc_resident" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; color: #667eea;">Document Type:</label>
                        <p id="view_doc_type" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; color: #667eea;">Purpose:</label>
                        <p id="view_doc_purpose" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #fff3cd; border-radius: 0.5vh; white-space: pre-wrap; border-left: 4px solid #ffc107;"></p>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1vw;">
                        <div class="form-group">
                            <label style="font-weight: 600; color: #667eea;">Status:</label>
                            <p style="margin: 0.5vh 0 1.5vh;"><span id="view_doc_status" class="badge"></span></p>
                        </div>

                        <div class="form-group">
                            <label style="font-weight: 600; color: #667eea;">Request Date:</label>
                            <p id="view_doc_request_date" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; font-size: 0.9vw;"></p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; color: #667eea;">Remarks:</label>
                        <p id="view_doc_remarks" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; white-space: pre-wrap;"></p>
                    </div>
                </div>

                <div class="modal-buttons" style="margin-top: 2vh; padding-top: 2vh; border-top: 2px solid #eee;">
                    <button type="button" class="btn btn-close" onclick="closeDocumentDetailsModal()">Close</button>
                </div>
            </div>
        </div>
        <!-- Reject Document Modal -->
        <div id="rejectModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>❌ Reject Document Request</h3>
                </div>
                <form method="POST" id="rejectForm">
                    <input type="hidden" name="request_id" id="reject_request_id">
                    <input type="hidden" name="action" value="reject">

                    <div class="form-group">
                        <label>Resident:</label>
                        <input type="text" id="reject_resident_name" readonly style="background: #f5f5f5;">
                    </div>

                    <div class="form-group">
                        <label>Document Type:</label>
                        <input type="text" id="reject_document_type" readonly style="background: #f5f5f5;">
                    </div>

                    <div class="form-group">
                        <label>Reason for Rejection: <span style="color: red;">*</span></label>
                        <textarea
                            name="remarks"
                            rows="4"
                            required
                            style="width: 100%; padding: 1vh 1vw; border: 1px solid #ddd; border-radius: 0.5vh; font-size: 1vw; font-family: inherit;"
                            placeholder="Please provide a reason for rejecting this document request..."></textarea>
                    </div>

                    <div class="modal-buttons">
                        <button type="button" class="btn btn-close" onclick="closeRejectModal()">Cancel</button>
                        <button type="submit" name="process_document" class="btn btn-danger">Confirm Rejection</button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Reject Resident Modal -->
        <div id="rejectResidentModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>❌ Reject Resident Verification</h3>
                </div>
                <form method="POST" id="rejectResidentForm">
                    <input type="hidden" name="resident_id" id="reject_resident_id">
                    <input type="hidden" name="action" value="reject">

                    <div class="form-group">
                        <label>Resident Name:</label>
                        <input type="text" id="reject_resident_fullname" readonly style="background: #f5f5f5;">
                    </div>

                    <div class="form-group">
                        <label>Reason for Rejection: <span style="color: red;">*</span></label>
                        <textarea
                            name="remarks"
                            rows="4"
                            required
                            style="width: 100%; padding: 1vh 1vw; border: 1px solid #ddd; border-radius: 0.5vh; font-size: 1vw; font-family: inherit;"
                            placeholder="Please provide a reason for rejecting this resident verification..."></textarea>
                    </div>

                    <div class="modal-buttons">
                        <button type="button" class="btn btn-close" onclick="closeRejectResidentModal()">Cancel</button>
                        <button type="submit" name="verify_resident" class="btn btn-danger">Confirm Rejection</button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Footer -->
        <div class="footer">
            <div class="footer-text">@2025 Barangay Request Forms And Records</div>
        </div>
    </div>
    <!-- Add Chart.js Library -->
    <script src="js/chart.umd.min.js"></script>
    <script>
        // ── Real-time update system ──────────────────────────────────────
        let lastCheckTime = new Date().toISOString().slice(0, 19).replace('T', ' ');
        let isPolling = false;
        let pendingCounts = {
            documents: 0,
            complaints: 0
        };

        function startRealtimeUpdates() {
            if (isPolling) return;
            isPolling = true;
            setInterval(checkForUpdates, 5000);
        }

        async function checkForUpdates() {
            try {
                const response = await fetch(
                    `ajax_check_updates.php?last_check=${encodeURIComponent(lastCheckTime)}`
                );
                const data = await response.json();

                if (!data.success) return;

                lastCheckTime = data.timestamp;

                if (data.new_documents > 0) {
                    pendingCounts.documents += data.new_documents;
                    updateBadge('certificates', pendingCounts.documents);
                    injectNewDocumentRows(data.documents);
                    showToast(
                        `📄 ${data.new_documents} new document request${data.new_documents > 1 ? 's' : ''}`,
                        'document'
                    );
                }

                if (data.new_complaints > 0) {
                    pendingCounts.complaints += data.new_complaints;
                    updateBadge('complaints', pendingCounts.complaints);
                    injectNewComplaintRows(data.complaints);
                    showToast(
                        `📢 ${data.new_complaints} new complaint${data.new_complaints > 1 ? 's' : ''}`,
                        'complaint'
                    );
                }
            } catch (err) {
                console.error('Polling error:', err);
            }
        }

        // ── Badge on dashboard card ──────────────────────────────────────
        function updateBadge(cardType, count) {
            // Find the dashboard card link that opens the page
            const card = document.querySelector(`[onclick*="showPage('${cardType}')"]`);
            if (!card) return;

            let badge = card.querySelector('.realtime-badge');
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'realtime-badge';
                badge.style.cssText = `
            position: absolute;
            top: 8px;
            right: 8px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            font-size: 0.75vw;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.3);
        `;
                // The card needs position:relative — add it
                card.style.position = 'relative';
                card.appendChild(badge);
            }
            badge.textContent = count;
            badge.style.display = count > 0 ? 'flex' : 'none';
        }

        // Clear badge when user opens the tab
        function clearBadge(cardType) {
            pendingCounts[cardType === 'certificates' ? 'documents' : 'complaints'] = 0;
            const card = document.querySelector(`[onclick*="showPage('${cardType}')"]`);
            if (!card) return;
            const badge = card.querySelector('.realtime-badge');
            if (badge) badge.style.display = 'none';
        }

        // ── Inject new document rows at top of table ─────────────────────
        function injectNewDocumentRows(docs) {
            const tbody = document.querySelector('#certificatesTable tbody');
            if (!tbody) return;

            docs.forEach(doc => {
                // Avoid duplicate rows
                if (document.querySelector(`[data-doc-id="${doc.id}"]`)) return;

                const requestDate = new Date(doc.request_date).toLocaleDateString(
                    'en-US', {
                        year: 'numeric',
                        month: 'short',
                        day: 'numeric'
                    }
                );
                const purposeShort = doc.purpose ?
                    doc.purpose.substring(0, 50) + (doc.purpose.length > 50 ? '...' : '') :
                    '';

                const tr = document.createElement('tr');
                tr.setAttribute('data-doc-id', doc.id);
                tr.style.animation = 'highlightRow 2s ease-out';
                tr.innerHTML = `
            <td>${escapeHtml(doc.resident_name)}</td>
            <td>${escapeHtml(doc.document_type)}</td>
            <td>${escapeHtml(purposeShort)}</td>
            <td>${requestDate}</td>
            <td><span class="badge pending">Pending</span></td>
            <td>
                <button onclick="viewDocumentDetails(
                    ${doc.id},
                    '${escapeJs(doc.resident_name)}',
                    '${escapeJs(doc.document_type)}',
                    '${escapeJs(doc.purpose)}',
                    'pending',
                    '${requestDate}',
                    ''
                )" class="btn btn-info" style="margin-right:5px;">View</button>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="request_id" value="${doc.id}">
                    <input type="hidden" name="action" value="approve">
                    <button type="submit" name="process_document" class="btn btn-success">Approve</button>
                </form>
                <button onclick="showRejectModal(
                    ${doc.id},
                    '${escapeJs(doc.resident_name)}',
                    '${escapeJs(doc.document_type)}'
                )" class="btn btn-danger">Reject</button>
            </td>
        `;
                // Insert at the top
                tbody.insertBefore(tr, tbody.firstChild);
            });
        }

        // ── Inject new complaint rows at top of table ────────────────────
        function injectNewComplaintRows(complaints) {
            const tbody = document.querySelector('#complaintsTable tbody');
            if (!tbody) return;

            complaints.forEach(c => {
                if (document.querySelector(`[data-complaint-id="${c.id}"]`)) return;

                const incidentDate = new Date(c.incident_date).toLocaleDateString(
                    'en-US', {
                        year: 'numeric',
                        month: 'short',
                        day: 'numeric'
                    }
                );

                const tr = document.createElement('tr');
                tr.setAttribute('data-complaint-id', c.id);
                tr.style.animation = 'highlightRow 2s ease-out';
                tr.innerHTML = `
            <td>${escapeHtml(c.complainant_name)}</td>
            <td>${escapeHtml(c.incident_type)}</td>
            <td>${escapeHtml(c.respondent_name)}</td>
            <td>${incidentDate}</td>
            <td><span class="badge pending">Pending</span></td>
            <td>
                <button onclick="showComplaintModal(
                    ${c.id},
                    '${escapeJs(c.complainant_name)}',
                    '${escapeJs(c.incident_type)}'
                )" class="btn btn-primary">Process</button>
            </td>
        `;
                tbody.insertBefore(tr, tbody.firstChild);
            });
        }

        // ── Toast notification ───────────────────────────────────────────
        function showToast(message, type) {
            const existing = document.getElementById('realtimeToast');
            if (existing) existing.remove();

            const toast = document.createElement('div');
            toast.id = 'realtimeToast';
            toast.style.cssText = `
        position: fixed;
        top: 6vh;
        right: 2vw;
        background: ${type === 'document' ? '#17a2b8' : '#dc3545'};
        color: white;
        padding: 1.5vh 2vw;
        border-radius: 0.8vh;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        z-index: 9999;
        font-size: 1vw;
        font-weight: 600;
        cursor: pointer;
        animation: slideIn 0.3s ease-out forwards;
        max-width: 30vw;
    `;
            toast.textContent = message;
            toast.onclick = () => toast.remove();
            document.body.appendChild(toast);

            setTimeout(() => {
                toast.style.animation = 'slideOut 0.3s ease-out forwards';
                setTimeout(() => toast.remove(), 300);
            }, 8000);
        }

        // ── Helpers ──────────────────────────────────────────────────────
        function escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function escapeJs(str) {
            if (!str) return '';
            return String(str)
                .replace(/\\/g, '\\\\')
                .replace(/'/g, "\\'")
                .replace(/"/g, '\\"')
                .replace(/\n/g, '\\n')
                .replace(/\r/g, '\\r');
        }

        // ── CSS for row highlight and animations ─────────────────────────
        const realtimeStyle = document.createElement('style');
        realtimeStyle.textContent = `
    @keyframes highlightRow {
        0%   { background-color: rgba(23, 162, 184, 0.35); }
        100% { background-color: transparent; }
    }
    @keyframes slideIn {
        from { transform: translateX(120%); opacity: 0; }
        to   { transform: translateX(0);    opacity: 1; }
    }
    @keyframes slideOut {
        from { transform: translateX(0);    opacity: 1; }
        to   { transform: translateX(120%); opacity: 0; }
    }
`;
        document.head.appendChild(realtimeStyle);

        // ── Clear badges when tabs are opened ────────────────────────────
        const _originalShowPage = showPage;
        window.showPage = function(pageId) {
            _originalShowPage(pageId);
            if (pageId === 'certificates') clearBadge('certificates');
            if (pageId === 'complaints') clearBadge('complaints');
        };

        // ── Single DOMContentLoaded for everything ───────────────────────
        window.addEventListener('DOMContentLoaded', function() {
            // Restore active tab (from POST action OR from ?tab= GET parameter)
            <?php if (!empty($activeTab)): ?>
                document.getElementById('dashboard-view').style.display = 'none';
                document.querySelectorAll('.page-content').forEach(page => {
                    page.classList.remove('active');
                });
                const tabEl = document.getElementById('<?php echo $activeTab; ?>');
                if (tabEl) tabEl.classList.add('active');
            <?php endif; ?>

            // Initialize charts if on report page
            if (document.getElementById('populationChart')) {
                initializeCharts();
            }

            // Keep polling running for the badge notifications only
            startRealtimeUpdates();
        });
    </script>
</body>

</html>