<?php
$resident = new Resident($_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['register_profile'])) {
        $profileData = [
            'first_name'     => sanitize($_POST['first_name']),
            'middle_name'    => sanitize($_POST['middle_name']),
            'last_name'      => sanitize($_POST['last_name']),
            'suffix'         => sanitize($_POST['suffix']),
            'date_of_birth'  => $_POST['date_of_birth'],
            'gender'         => $_POST['gender'],
            'civil_status'   => $_POST['civil_status'],
            'contact_number' => sanitize($_POST['contact_number']),
            'address'        => sanitize($_POST['address'])
        ];

        if ($resident->registerProfile($profileData)) {
            $_SESSION['flash_message'] = 'Profile registered successfully! Awaiting verification from Secretary.';
            $_SESSION['flash_type']    = 'success';
            $_SESSION['flash_tab']     = 'profile-setup';
        } else {
            $_SESSION['flash_message'] = 'Failed to register profile. Please try again.';
            $_SESSION['flash_type']    = 'error';
            $_SESSION['flash_tab']     = 'profile-setup';
        }
        // PRG: redirect so refresh won't resubmit
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } elseif (isset($_POST['request_document'])) {
        $paymentMethod = $_POST['payment_method'] ?? 'Cash';

        if ($resident->requestDocument($_POST['document_type'], sanitize($_POST['purpose']), $paymentMethod)) {
            if ($paymentMethod === 'Cash') {
                $_SESSION['flash_message'] = 'Document request submitted successfully! Please visit the Barangay Hall to pay.';
            } else {
                $_SESSION['flash_message'] = 'Document request submitted successfully! Payment verification pending.';
            }
            $_SESSION['flash_type'] = 'success';
            $_SESSION['flash_tab']  = 'request-document';
        } else {
            $_SESSION['flash_message'] = 'Failed to submit request. Please complete your profile first.';
            $_SESSION['flash_type']    = 'error';
            $_SESSION['flash_tab']     = 'request-document';
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } elseif (isset($_POST['file_complaint'])) {
        if (
            empty($_POST['incident_type'])    || empty($_POST['respondent_name']) ||
            empty($_POST['incident_date'])    || empty($_POST['incident_time'])   ||
            empty($_POST['incident_location']) || empty($_POST['description'])
        ) {
            $_SESSION['flash_message'] = 'Please fill in all required fields.';
            $_SESSION['flash_type']    = 'error';
            $_SESSION['flash_tab']     = 'file-complaint';
        } else {
            $complaintData = [
                'incident_type'     => sanitize($_POST['incident_type']),
                'respondent_name'   => sanitize($_POST['respondent_name']),
                'incident_date'     => $_POST['incident_date'],
                'incident_time'     => $_POST['incident_time'],
                'incident_location' => sanitize($_POST['incident_location']),
                'description'       => sanitize($_POST['description'])
            ];

            if ($resident->fileComplaint($complaintData)) {
                $_SESSION['flash_message'] = 'Complaint/Blotter filed successfully! Reference number will be provided.';
                $_SESSION['flash_type']    = 'success';
                $_SESSION['flash_tab']     = 'file-complaint';
            } else {
                $_SESSION['flash_message'] = 'Failed to file complaint. Please try again.';
                $_SESSION['flash_type']    = 'error';
                $_SESSION['flash_tab']     = 'file-complaint';
            }
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// --- Read and clear flash message (runs on every GET load) ---
$message   = '';
$error     = '';
$activeTab = '';
// Handle tab via GET parameter
if (isset($_GET['tab']) && empty($_POST)) {
    $allowedTabs = ['dashboard', 'request-document', 'file-complaint', 'my-requests', 'my-complaints'];
    if (in_array($_GET['tab'], $allowedTabs)) {
        $activeTab = $_GET['tab'];
    }
}


if (isset($_SESSION['flash_message'])) {
    if ($_SESSION['flash_type'] === 'success') {
        $message = $_SESSION['flash_message'];
    } else {
        $error = $_SESSION['flash_message'];
    }
    $activeTab = $_SESSION['flash_tab'] ?? '';

    // Clear so it doesn't repeat on next refresh
    unset($_SESSION['flash_message'], $_SESSION['flash_type'], $_SESSION['flash_tab']);
}

// Fetch dashboard data initially
$dashboardData = $resident->getDashboardData();
$profile = $dashboardData['profile'];
$requests = $dashboardData['requests'];
$complaints = $dashboardData['complaints'] ?? [];

// If profile was just submitted, refresh the data
if (isset($_POST['register_profile']) && $message) {
    $dashboardData = $resident->getDashboardData();
    $profile = $dashboardData['profile'];
    $requests = $dashboardData['requests'];
    $complaints = $dashboardData['complaints'] ?? [];
    $activeTab = ''; // Clear activeTab to show dashboard
}

// Fetch document prices from database
$db = Database::getInstance()->getConnection();

$pricesQuery = "SELECT document_type, price FROM document_prices ORDER BY document_type";
$stmt = $db->prepare($pricesQuery);
$stmt->execute();

$documentPrices = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $documentPrices[$row['document_type']] = $row['price'];
}

// Default prices if not set in database
$defaultPrices = [
    'Barangay Clearance' => 50.00,
    'Certificate of Residency' => 30.00,
    'Certificate of Indigency' => 0.00,
    'Business Permit' => 200.00,
    'Barangay ID' => 100.00
];

// Merge with defaults
foreach ($defaultPrices as $docType => $defaultPrice) {
    if (!isset($documentPrices[$docType])) {
        $documentPrices[$docType] = $defaultPrice;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resident Dashboard</title>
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
            font-size: 1.5vw;
            line-height: 3.6vh;
            text-align: center;
            color: #000000;
        }

        /* My Profile Card - Top Left */
        .card-profile {
            width: 12.3vw;
            height: 16.7vh;
            left: 3.1vw;
            top: 0;
        }

        /* Request Document Card - Top Center */
        .card-document {
            width: 12.3vw;
            height: 16.7vh;
            left: 24.3vw;
            top: 0;
        }

        /* File Complaint Card - Top Right */
        .card-complaint {
            width: 12.3vw;
            height: 16.7vh;
            left: 45.6vw;
            top: 0;
        }

        /* My Requests Card - Bottom Left */
        .card-requests {
            width: 12.3vw;
            height: 16.7vh;
            left: 13.9vw;
            top: 24.4vh;
        }

        /* My Complaints Card - Bottom Right */
        .card-complaints {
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

        .page-content.active {
            display: block;
        }

        a {
            text-decoration: none;
            color: inherit;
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

        /* Alert Messages */
        .alert {
            padding: 1.6vh 1.3vw;
            border-radius: 0.8vh;
            margin-bottom: 2.1vh;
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

        .alert.warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }

        /* Cards */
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

        /* Form Styles */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(20vw, 1fr));
            gap: 1.3vw;
        }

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
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 1.1vh 1.3vw;
            border: 1px solid #ddd;
            border-radius: 0.5vh;
            font-size: 1vw;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 10vh;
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
            background: #6c757d;
            color: white;
        }

        .btn-primary:hover {
            background: #5a6268;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        /* Document Type Cards */
        .document-types {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(15vw, 1fr));
            gap: 1.3vw;
            margin: 2.1vh 0;
        }

        .doc-type-card {
            padding: 1.6vh 1.3vw;
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 1.1vh;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            position: relative;
        }

        .doc-type-card:hover {
            border-color: #6c757d;
            background: #e9ecef;
            transform: translateY(-0.3vh);
        }

        .doc-type-card.selected {
            border-color: #6c757d;
            background: #e9ecef;
        }

        .doc-type-card input[type="radio"] {
            display: none;
        }

        .doc-type-card .icon-emoji {
            font-size: 3vw;
            margin-bottom: 1.1vh;
        }

        .doc-type-card strong {
            font-size: 1vw;
            display: block;
            margin-bottom: 0.5vh;
        }

        .doc-type-card .price-tag {
            margin-top: 0.8vh;
            padding: 0.5vh 1vw;
            background: #28a745;
            color: white;
            border-radius: 1vh;
            font-weight: 700;
            font-size: 1.1vw;
            display: inline-block;
        }

        .doc-type-card .price-tag.free {
            background: #17a2b8;
        }

        /* Price Summary */
        .price-summary {
            margin-top: 2vh;
            padding: 1.5vh 1.5vw;
            background: #f8f9fa;
            border: 2px solid #28a745;
            border-radius: 1vh;
            display: none;
        }

        .price-summary.show {
            display: block;
        }

        .price-summary h3 {
            font-size: 1.2vw;
            color: #333;
            margin-bottom: 1vh;
        }

        .price-summary .price-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1vh;
        }

        .price-summary .total-price {
            font-size: 1.8vw;
            font-weight: 700;
            color: #28a745;
        }

        /* Tables */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 1vw;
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

        /* Badges */
        .badge {
            padding: 0.5vh 0.8vw;
            border-radius: 2.1vh;
            font-size: 0.9vw;
            font-weight: 600;
            display: inline-block;
        }

        .badge.pending {
            background: #fff3cd;
            color: #856404;
        }

        .badge.verified {
            background: #d4edda;
            color: #155724;
        }

        .badge.approved {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge.rejected {
            background: #f8d7da;
            color: #721c24;
        }

        .badge.released {
            background: #d4edda;
            color: #155724;
        }

        .badge.investigating {
            background: #cce5ff;
            color: #004085;
        }

        .badge.resolved {
            background: #d4edda;
            color: #155724;
        }

        .badge.closed {
            background: #e2e3e5;
            color: #383d41;
        }

        /* Profile Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(20vw, 1fr));
            gap: 1.6vh 1.3vw;
            margin-top: 1.6vh;
        }

        .info-item {
            padding: 1.1vh 1.3vw;
            background: #f8f9fa;
            border-radius: 0.5vh;
        }

        .info-item strong {
            color: #667eea;
            font-size: 0.9vw;
            display: block;
            margin-bottom: 0.5vh;
        }

        .info-item span {
            color: #333;
            font-size: 1vw;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 5.4vh 0;
            color: #999;
        }

        .empty-state p {
            font-size: 1.3vw;
        }

        /* Complaint Types */
        .complaint-types {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(18vw, 1fr));
            gap: 1.3vw;
            margin: 2.1vh 0;
        }

        .complaint-type-card {
            padding: 1.6vh 1.3vw;
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 1.1vh;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }

        .complaint-type-card:hover {
            border-color: #dc3545;
            background: #fff5f5;
            transform: translateY(-0.3vh);
        }

        .complaint-type-card.selected {
            border-color: #dc3545;
            background: #fff5f5;
        }

        .complaint-type-card input[type="radio"] {
            display: none;
        }

        .complaint-type-card .icon-emoji {
            font-size: 2.5vw;
            margin-bottom: 1.1vh;
        }

        .complaint-type-card strong {
            font-size: 1vw;
            display: block;
        }

        .complaint-type-card small {
            font-size: 0.8vw;
            color: #666;
        }

        /* Payment Modal */
        .payment-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
        }

        .payment-modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .payment-modal-content {
            background: white;
            padding: 3vh 2vw;
            border-radius: 1vh;
            width: 50vw;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }

        .payment-modal-header {
            margin-bottom: 2vh;
            padding-bottom: 1vh;
            border-bottom: 2px solid #eee;
        }

        .payment-modal-header h3 {
            font-size: 1.5vw;
            color: #333;
        }

        .payment-options {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5vw;
            margin: 2vh 0;
        }

        .payment-option-card {
            padding: 2vh 1.5vw;
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 1vh;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }

        .payment-option-card:hover {
            border-color: #28a745;
            background: #e8f5e9;
            transform: translateY(-0.3vh);
        }

        .payment-option-card.selected {
            border-color: #28a745;
            background: #e8f5e9;
        }

        .payment-option-card .payment-icon {
            font-size: 3vw;
            margin-bottom: 1vh;
        }

        .payment-option-card strong {
            display: block;
            font-size: 1.2vw;
            margin-bottom: 0.5vh;
        }

        .payment-option-card small {
            font-size: 0.9vw;
            color: #666;
        }

        .payment-details {
            display: none;
            margin-top: 2vh;
            padding: 2vh 1.5vw;
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            border-radius: 0.5vh;
        }

        .payment-details.active {
            display: block;
        }

        .payment-details h4 {
            font-size: 1.1vw;
            margin-bottom: 1vh;
            color: #856404;
        }

        .payment-details p {
            font-size: 1vw;
            color: #856404;
            line-height: 1.6;
            margin-bottom: 0.5vh;
        }

        .gcash-qr {
            text-align: center;
            margin: 2vh 0;
        }

        .gcash-qr img {
            max-width: 250px;
            border: 3px solid #28a745;
            border-radius: 1vh;
            padding: 1vh;
            background: white;
        }

        .gcash-details {
            background: white;
            padding: 1.5vh;
            border-radius: 0.5vh;
            margin-top: 1vh;
        }

        .gcash-details p {
            color: #333;
            margin: 0.5vh 0;
        }

        .gcash-details strong {
            color: #28a745;
        }

        .modal-buttons {
            display: flex;
            gap: 1vw;
            justify-content: flex-end;
            margin-top: 2vh;
            padding-top: 2vh;
            border-top: 2px solid #eee;
        }

        .btn-close {
            background: #6c757d;
            color: white;
        }

        .btn-close:hover {
            background: #5a6268;
        }

        .alert {
            padding: 1.6vh 1.3vw;
            border-radius: 0.8vh;
            margin-bottom: 2.1vh;
            font-size: 1vw;
            scroll-margin-top: 2vh;
            /* For smooth scroll */
        }
    </style>
    <script>
        // Store document prices
        const documentPrices = <?php echo json_encode($documentPrices); ?>;

        function showPage(pageId) {
            window.location.href = '?tab=' + pageId;
        }

        function showDashboard() {
            window.location.href = window.location.pathname;
        }

        window.addEventListener('DOMContentLoaded', function() {
            <?php if (!empty($activeTab)): ?>
                // Open the correct tab (from ?tab= or after POST flash)
                document.getElementById('dashboard-view').style.display = 'none';
                document.querySelectorAll('.page-content').forEach(page => {
                    page.classList.remove('active');
                });
                const tabEl = document.getElementById('<?php echo $activeTab; ?>');
                if (tabEl) tabEl.classList.add('active');

                // Scroll to alert if present
                setTimeout(function() {
                    const alertElement = document.querySelector('.alert');
                    if (alertElement) {
                        alertElement.scrollIntoView({
                            behavior: 'smooth',
                            block: 'nearest'
                        });
                    }
                }, 100);
            <?php endif; ?>

            // Restore and watch form data
            restoreFormData('documentRequestForm', 'residentDocForm');
            watchFormData('documentRequestForm', 'residentDocForm');
            restoreFormData('complaintFormResident', 'residentComplaintForm');
            watchFormData('complaintFormResident', 'residentComplaintForm');

            // Clear saved form data after successful submission
            <?php if (!empty($message) && empty($error)): ?>
                <?php if ($activeTab === 'request-document'): ?>
                    localStorage.removeItem('residentDocForm');
                <?php elseif ($activeTab === 'file-complaint'): ?>
                    localStorage.removeItem('residentComplaintForm');
                    // Also physically reset the form fields
                    const complaintForm = document.getElementById('complaintFormResident');
                    if (complaintForm) complaintForm.reset();
                <?php endif; ?>
            <?php endif; ?>
        });

        function selectDocType(type) {
            document.querySelectorAll('.doc-type-card').forEach(card => {
                card.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            document.querySelector('input[name="document_type"][value="' + type + '"]').checked = true;

            // Show price summary
            const priceSummary = document.getElementById('price-summary');
            const selectedDoc = document.getElementById('selected-document');
            const totalPrice = document.getElementById('total-price');

            const price = documentPrices[type] || 0;
            selectedDoc.textContent = type;
            totalPrice.textContent = '₱' + parseFloat(price).toFixed(2);
            priceSummary.classList.add('show');
        }

        function selectComplaintType(type) {
            document.querySelectorAll('.complaint-type-card').forEach(card => {
                card.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            document.querySelector('input[name="incident_type"][value="' + type + '"]').checked = true;
        }

        function showPaymentModal() {
            const selectedDoc = document.querySelector('input[name="document_type"]:checked');
            if (!selectedDoc) {
                alert('Please select a document type first');
                return;
            }

            const docType = selectedDoc.value;
            const price = documentPrices[docType] || 0;

            // Update modal with selected document info
            document.getElementById('modal-doc-type').textContent = docType;
            document.getElementById('modal-price').textContent = '₱' + parseFloat(price).toFixed(2);

            // Show modal
            document.getElementById('paymentModal').classList.add('active');
        }

        function closePaymentModal() {
            document.getElementById('paymentModal').classList.remove('active');
            // Reset selections
            document.querySelectorAll('.payment-option-card').forEach(card => {
                card.classList.remove('selected');
            });
            document.querySelectorAll('.payment-details').forEach(detail => {
                detail.classList.remove('active');
            });
        }

        function selectPaymentMethod(method) {
            // Remove previous selections
            document.querySelectorAll('.payment-option-card').forEach(card => {
                card.classList.remove('selected');
            });
            document.querySelectorAll('.payment-details').forEach(detail => {
                detail.classList.remove('active');
            });

            // Select current card
            event.currentTarget.classList.add('selected');

            // Show relevant payment details
            if (method === 'cash') {
                document.getElementById('cash-details').classList.add('active');
            } else if (method === 'gcash') {
                document.getElementById('gcash-details').classList.add('active');
            }
        }

        function proceedWithPayment() {
            const selectedCard = document.querySelector('.payment-option-card.selected');
            if (!selectedCard) {
                alert('Please select a payment method');
                return;
            }

            // Get payment method
            const paymentMethod = selectedCard.getAttribute('data-payment-method');

            // Validate form
            const docType = document.querySelector('input[name="document_type"]:checked');
            const purpose = document.getElementById('purpose-textarea').value;

            if (!docType) {
                alert('Please select a document type');
                return;
            }

            if (!purpose.trim()) {
                alert('Please provide a purpose for your request');
                return;
            }

            // Set payment method in hidden input
            document.getElementById('payment_method_input').value = paymentMethod;

            // Add the submit name to the form
            const submitInput = document.createElement('input');
            submitInput.type = 'hidden';
            submitInput.name = 'request_document';
            submitInput.value = '1';
            document.getElementById('documentRequestForm').appendChild(submitInput);

            // Close modal
            closePaymentModal();

            // Submit form
            alert('Your request has been submitted! Please proceed with payment as instructed.');
            document.getElementById('documentRequestForm').submit();
        }

        function viewRequestDetails(requestId, documentType, purpose, requestDate, status, remarks) {
            document.getElementById('requestDetailsModal').classList.add('active');
            document.getElementById('detail_request_id').textContent = '#' + String(requestId).padStart(5, '0');
            document.getElementById('detail_document_type').textContent = documentType;
            document.getElementById('detail_purpose').textContent = purpose;
            document.getElementById('detail_request_date').textContent = requestDate;
            document.getElementById('detail_status').textContent = status.charAt(0).toUpperCase() + status.slice(1);
            document.getElementById('detail_status').className = 'badge ' + status;

            // Show or hide remarks section based on whether there are remarks
            const remarksSection = document.getElementById('remarks_section');
            const remarksText = document.getElementById('detail_remarks');

            if (remarks && remarks.trim() !== '') {
                remarksSection.style.display = 'block';
                remarksText.textContent = remarks;
            } else {
                remarksSection.style.display = 'none';
            }
        }

        function closeRequestDetailsModal() {
            document.getElementById('requestDetailsModal').classList.remove('active');
        }

        function viewComplaintDetails(complaintId, incidentType, respondentName, incidentDate, incidentTime, incidentLocation, description, status, remarks, filedDate) {
            document.getElementById('complaintDetailsModal').classList.add('active');
            document.getElementById('complaint_detail_id').textContent = '#BL-' + String(complaintId).padStart(5, '0');
            document.getElementById('complaint_detail_type').textContent = incidentType;
            document.getElementById('complaint_detail_respondent').textContent = respondentName;
            document.getElementById('complaint_detail_date').textContent = incidentDate;
            document.getElementById('complaint_detail_time').textContent = incidentTime;
            document.getElementById('complaint_detail_location').textContent = incidentLocation;
            document.getElementById('complaint_detail_description').textContent = description;
            document.getElementById('complaint_detail_filed').textContent = filedDate;
            document.getElementById('complaint_detail_status').textContent = status.charAt(0).toUpperCase() + status.slice(1);
            document.getElementById('complaint_detail_status').className = 'badge ' + status;

            // Show or hide remarks section based on whether there are remarks
            const remarksSection = document.getElementById('complaint_remarks_section');
            const remarksText = document.getElementById('complaint_detail_remarks');

            if (remarks && remarks.trim() !== '') {
                remarksSection.style.display = 'block';
                remarksText.textContent = remarks;
            } else {
                remarksSection.style.display = 'none';
            }
        }

        function closeComplaintDetailsModal() {
            document.getElementById('complaintDetailsModal').classList.remove('active');
        }

        // Save all inputs in a form to localStorage
        function watchFormData(formId, storageKey) {
            const form = document.getElementById(formId);
            if (!form) return;

            form.querySelectorAll('input, select, textarea').forEach(function(el) {
                el.addEventListener('input', function() {
                    saveFormData(formId, storageKey);
                });
                el.addEventListener('change', function() {
                    saveFormData(formId, storageKey);
                });
            });
        }

        function saveFormData(formId, storageKey) {
            const form = document.getElementById(formId);
            if (!form) return;

            const data = {};
            form.querySelectorAll('input, select, textarea').forEach(function(el) {
                if (el.name && el.type !== 'hidden') {
                    if (el.type === 'radio') {
                        if (el.checked) data[el.name] = el.value;
                    } else {
                        data[el.name] = el.value;
                    }
                }
            });
            localStorage.setItem(storageKey, JSON.stringify(data));
        }

        function restoreFormData(formId, storageKey) {
            const form = document.getElementById(formId);
            if (!form) return;

            const saved = localStorage.getItem(storageKey);
            if (!saved) return;

            const data = JSON.parse(saved);
            form.querySelectorAll('input, select, textarea').forEach(function(el) {
                if (el.name && el.type !== 'hidden' && data[el.name] !== undefined) {
                    if (el.type === 'radio') {
                        if (el.value === data[el.name]) {
                            el.checked = true;
                            // Also visually select the card
                            const card = el.closest('.complaint-type-card, .doc-type-card');
                            if (card) card.classList.add('selected');
                        }
                    } else {
                        el.value = data[el.name];
                    }
                }
            });

            // Restore price summary if a document type was selected
            const docType = data['document_type'];
            if (docType && typeof documentPrices !== 'undefined') {
                const priceSummary = document.getElementById('price-summary');
                const selectedDoc = document.getElementById('selected-document');
                const totalPrice = document.getElementById('total-price');
                if (priceSummary && selectedDoc && totalPrice) {
                    selectedDoc.textContent = docType;
                    totalPrice.textContent = '₱' + parseFloat(documentPrices[docType] || 0).toFixed(2);
                    priceSummary.classList.add('show');
                }
            }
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
                <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?> | Account Type: Resident</p>
            </div>
        </div>

        <!-- Dashboard View -->
        <div id="dashboard-view">
            <?php if (!$profile): ?>
                <!-- Show complete profile prompt -->
            <?php else: ?>
                <!-- Dashboard Cards -->
                <div class="dashboard-grid">
                    <a href="javascript:void(0)" onclick="showPage('profile')" class="dashboard-card card-profile">
                        <img src="images/people.png" class="icon" alt="My Profile">
                        <div class="title">My Profile</div>
                    </a>

                    <a href="javascript:void(0)" onclick="showPage('request-document')" class="dashboard-card card-document">
                        <img src="images/certificate.png" class="icon" alt="Request Document">
                        <div class="title">Request Document</div>
                    </a>

                    <a href="javascript:void(0)" onclick="showPage('file-complaint')" class="dashboard-card card-complaint">
                        <img src="images/report.png" class="icon" alt="File Complaint">
                        <div class="title">File Complaint</div>
                    </a>

                    <a href="javascript:void(0)" onclick="showPage('my-requests')" class="dashboard-card card-requests">
                        <img src="images/activity.png" class="icon" alt="My Requests">
                        <div class="title">My Requests</div>
                    </a>

                    <a href="javascript:void(0)" onclick="showPage('my-complaints')" class="dashboard-card card-complaints">
                        <img src="images/household.png" class="icon" alt="My Complaints">
                        <div class="title">My Complaints</div>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Profile Setup Page (if no profile) -->
        <?php if (!$profile): ?>
            <div id="profile-setup" class="page-content active">
                <?php if ($message): ?>
                    <div class="alert success"><?php echo $message; ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert error"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="alert warning">
                    <strong>⚠️ Profile Incomplete</strong><br>
                    Please complete your profile information to request documents and access all features.
                </div>

                <div class="card">
                    <h2>Complete Your Profile</h2>
                    <form method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>First Name *</label>
                                <input type="text" name="first_name" required>
                            </div>
                            <div class="form-group">
                                <label>Middle Name</label>
                                <input type="text" name="middle_name">
                            </div>
                            <div class="form-group">
                                <label>Last Name *</label>
                                <input type="text" name="last_name" required>
                            </div>
                            <div class="form-group">
                                <label>Suffix</label>
                                <input type="text" name="suffix" placeholder="Jr., Sr., III, etc.">
                            </div>
                            <div class="form-group">
                                <label>Date of Birth *</label>
                                <input type="date" name="date_of_birth" required>
                            </div>
                            <div class="form-group">
                                <label>Gender *</label>
                                <select name="gender" required>
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Civil Status *</label>
                                <select name="civil_status" required>
                                    <option value="">Select Status</option>
                                    <option value="Single">Single</option>
                                    <option value="Married">Married</option>
                                    <option value="Widowed">Widowed</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Contact Number *</label>
                                <input type="tel" name="contact_number" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Complete Address *</label>
                            <textarea name="address" required></textarea>
                        </div>
                        <button type="submit" name="register_profile" class="btn btn-success">Submit Profile</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- My Profile Page -->
        <div id="profile" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <?php if ($profile): ?>
                <?php if ($profile['is_verified'] === 'pending'): ?>
                    <div class="alert warning">
                        <strong>⏳ Verification Pending</strong><br>
                        Your profile is awaiting verification from the Barangay Secretary.
                    </div>
                <?php elseif ($profile['is_verified'] === 'rejected'): ?>
                    <div class="alert error">
                        <strong>❌ Profile Rejected</strong><br>
                        Your profile verification was rejected by the Barangay Secretary.
                        <?php if (!empty($profile['rejection_reason'])): ?>
                            <br><br>
                            <strong>Reason:</strong><br>
                            <div style="background: rgba(255,255,255,0.2); padding: 1vh 1vw; border-radius: 0.5vh; margin-top: 0.5vh;">
                                <?php echo nl2br(htmlspecialchars($profile['rejection_reason'])); ?>
                            </div>
                        <?php endif; ?>
                        <br><br>
                        <strong>What to do next:</strong><br>
                        Please contact the Barangay office or create a new account with correct information.<strong>This account will be deleted after 7 days.</strong>
                    </div>
                <?php else: ?>
                    <div class="alert success">
                        <strong>✅ Profile Verified</strong><br>
                        Your profile has been verified. Don't forget your email and number! you can use them as your key authentication for resetting your password.
                    </div>
                <?php endif; ?>

                <div class="card">
                    <h2>👤 Profile Information</h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <strong>Full Name</strong>
                            <span><?php echo $profile['first_name'] . ' ' . ($profile['middle_name'] ? $profile['middle_name'] . ' ' : '') . $profile['last_name'] . ($profile['suffix'] ? ' ' . $profile['suffix'] : ''); ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Date of Birth</strong>
                            <span><?php echo date('M d, Y', strtotime($profile['date_of_birth'])); ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Gender</strong>
                            <span><?php echo $profile['gender']; ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Civil Status</strong>
                            <span><?php echo $profile['civil_status']; ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Contact Number</strong>
                            <span><?php echo $profile['contact_number']; ?></span>
                        </div>
                        <?php if ($profile['is_verified'] === 'rejected' && !empty($profile['rejection_reason'])): ?>
                            <div class="info-item" style="grid-column: 1/-1; background: #f8d7da; border-left: 4px solid #dc3545;">
                                <strong style="color: #721c24;">❌ Rejection Reason</strong>
                                <span style="color: #721c24;"><?php echo nl2br(htmlspecialchars($profile['rejection_reason'])); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div style="margin-top: 2.1vh;">
                        <div class="info-item" style="grid-column: 1/-1;">
                            <strong>Complete Address</strong>
                            <span><?php echo $profile['address']; ?></span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Request Document Page -->
        <div id="request-document" class="page-content">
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
                <h2>📄 Request Barangay Document</h2>
                <?php if ($profile && $profile['is_verified'] === 'verified'): ?>
                    <form method="POST" id="documentRequestForm">
                        <h3 style="margin-bottom: 1.6vh; font-size: 1.2vw;">Select Document Type:</h3>
                        <div class="document-types">
                            <label class="doc-type-card" onclick="selectDocType('Barangay Clearance')">
                                <input type="radio" name="document_type" value="Barangay Clearance" required>
                                <div class="icon-emoji">📄</div>
                                <strong>Barangay Clearance</strong>
                                <div class="price-tag">₱<?php echo number_format($documentPrices['Barangay Clearance'], 2); ?></div>
                            </label>
                            <label class="doc-type-card" onclick="selectDocType('Certificate of Residency')">
                                <input type="radio" name="document_type" value="Certificate of Residency" required>
                                <div class="icon-emoji">🏠</div>
                                <strong>Certificate of Residency</strong>
                                <div class="price-tag">₱<?php echo number_format($documentPrices['Certificate of Residency'], 2); ?></div>
                            </label>
                            <label class="doc-type-card" onclick="selectDocType('Certificate of Indigency')">
                                <input type="radio" name="document_type" value="Certificate of Indigency" required>
                                <div class="icon-emoji">📋</div>
                                <strong>Certificate of Indigency</strong>
                                <div class="price-tag free">FREE</div>
                            </label>
                            <label class="doc-type-card" onclick="selectDocType('Business Permit')">
                                <input type="radio" name="document_type" value="Business Permit" required>
                                <div class="icon-emoji">💼</div>
                                <strong>Business Permit</strong>
                                <div class="price-tag">₱<?php echo number_format($documentPrices['Business Permit'], 2); ?></div>
                            </label>
                            <label class="doc-type-card" onclick="selectDocType('Barangay ID')">
                                <input type="radio" name="document_type" value="Barangay ID" required>
                                <div class="icon-emoji">🪪</div>
                                <strong>Barangay ID</strong>
                                <div class="price-tag">₱<?php echo number_format($documentPrices['Barangay ID'], 2); ?></div>
                            </label>
                        </div>

                        <div id="price-summary" class="price-summary">
                            <h3>📊 Request Summary</h3>
                            <div class="price-details">
                                <div>
                                    <strong>Selected Document:</strong><br>
                                    <span id="selected-document">-</span>
                                </div>
                                <div>
                                    <strong>Amount to Pay:</strong><br>
                                    <span id="total-price" class="total-price">₱0.00</span>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Purpose of Request *</label>
                            <textarea name="purpose" id="purpose-textarea" required placeholder="Please IDENTIFY PRECISELY WHICH TYPE OF CERTIFICATE/DOCUMENT YOU ARE REQUESTING and please state the purpose of your document request..."></textarea>
                        </div>

                        <!-- Hidden input for payment method -->
                        <input type="hidden" name="payment_method" id="payment_method_input" value="">

                        <div style="display: flex; gap: 1vw; margin-top: 2vh;">
                            <button type="button" onclick="showPaymentModal()" class="btn btn-success">Review & Select Payment Method</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert warning">
                        <p style="margin: 0;">Your profile must be verified before you can request documents.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- File Complaint Page -->
        <div id="file-complaint" class="page-content">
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
                <h2>⚖️ File Complaint / Blotter Report</h2>
                <?php if ($profile && $profile['is_verified'] === 'verified'): ?>
                    <form method="POST" id="complaintFormResident">
                        <h3 style="margin-bottom: 1.6vh; font-size: 1.2vw;">Select Incident Type:</h3>
                        <div class="complaint-types">
                            <label class="complaint-type-card" onclick="selectComplaintType('Physical Injury')">
                                <input type="radio" name="incident_type" value="Physical Injury" required>
                                <div class="icon-emoji">🤕</div>
                                <strong>Physical Injury</strong>
                                <small>Assault, battery</small>
                            </label>
                            <label class="complaint-type-card" onclick="selectComplaintType('Verbal Abuse')">
                                <input type="radio" name="incident_type" value="Verbal Abuse" required>
                                <div class="icon-emoji">🗣️</div>
                                <strong>Verbal Abuse</strong>
                                <small>Threats, insults</small>
                            </label>
                            <label class="complaint-type-card" onclick="selectComplaintType('Property Damage')">
                                <input type="radio" name="incident_type" value="Property Damage" required>
                                <div class="icon-emoji">🏚️</div>
                                <strong>Property Damage</strong>
                                <small>Vandalism, destruction</small>
                            </label>
                            <label class="complaint-type-card" onclick="selectComplaintType('Noise Complaint')">
                                <input type="radio" name="incident_type" value="Noise Complaint" required>
                                <div class="icon-emoji">🔊</div>
                                <strong>Noise Complaint</strong>
                                <small>Disturbance</small>
                            </label>
                            <label class="complaint-type-card" onclick="selectComplaintType('Theft')">
                                <input type="radio" name="incident_type" value="Theft" required>
                                <div class="icon-emoji">🦹</div>
                                <strong>Theft</strong>
                                <small>Robbery, stealing</small>
                            </label>
                            <label class="complaint-type-card" onclick="selectComplaintType('Boundary Dispute')">
                                <input type="radio" name="incident_type" value="Boundary Dispute" required>
                                <div class="icon-emoji">🚧</div>
                                <strong>Boundary Dispute</strong>
                                <small>Land issues</small>
                            </label>
                            <label class="complaint-type-card" onclick="selectComplaintType('Domestic Issue')">
                                <input type="radio" name="incident_type" value="Domestic Issue" required>
                                <div class="icon-emoji">🏠</div>
                                <strong>Domestic Issue</strong>
                                <small>Family matters</small>
                            </label>
                            <label class="complaint-type-card" onclick="selectComplaintType('Others')">
                                <input type="radio" name="incident_type" value="Others" required>
                                <div class="icon-emoji">📝</div>
                                <strong>Others</strong>
                                <small>Other complaints</small>
                            </label>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label>Respondent Name *</label>
                                <input type="text" name="respondent_name" required placeholder="Name of person being complained about">
                            </div>
                            <div class="form-group">
                                <label>Date of Incident *</label>
                                <input type="date" name="incident_date" required>
                            </div>
                            <div class="form-group">
                                <label>Time of Incident *</label>
                                <input type="time" name="incident_time" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Location of Incident *</label>
                            <input type="text" name="incident_location" required placeholder="Where did the incident happen?">
                        </div>

                        <div class="form-group">
                            <label>Detailed Description *</label>
                            <textarea name="description" required placeholder="Please provide a detailed description of the incident, including what happened, when it happened, and any witnesses..." rows="6"></textarea>
                        </div>

                        <button type="submit" name="file_complaint" class="btn btn-danger" onclick="disableSubmitButton(this, event)">File Complaint</button>
                    </form>
                <?php else: ?>
                    <div class="alert warning">
                        <p style="margin: 0;">Your profile must be verified before you can file complaints.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- My Requests Page -->
        <div id="my-requests" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <div class="card">
                <h2>📋 My Document Requests</h2>
                <?php if (empty($requests)): ?>
                    <div class="empty-state">
                        <p>📭 No document requests yet</p>
                        <p style="font-size: 1vw; margin-top: 1vh;">You haven't submitted any document requests.</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Request ID</th>
                                <th>Document Type</th>
                                <th>Purpose</th>
                                <th>Request Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $req): ?>
                                <tr>
                                    <td><strong>#<?php echo str_pad($req['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                                    <td><?php echo htmlspecialchars($req['document_type']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($req['purpose'], 0, 50)); ?><?php echo strlen($req['purpose']) > 50 ? '...' : ''; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($req['request_date'])); ?></td>
                                    <td><span class="badge <?php echo $req['status']; ?>"><?php echo ucfirst($req['status']); ?></span></td>
                                    <td>
                                        <button
                                            onclick="viewRequestDetails(
                                                <?php echo $req['id']; ?>, 
                                                '<?php echo htmlspecialchars($req['document_type'], ENT_QUOTES); ?>', 
                                                '<?php echo htmlspecialchars($req['purpose'], ENT_QUOTES); ?>', 
                                                '<?php echo date('M d, Y', strtotime($req['request_date'])); ?>', 
                                                '<?php echo $req['status']; ?>', 
                                                '<?php echo htmlspecialchars($req['remarks'] ?? '', ENT_QUOTES); ?>'
                                            )"
                                            class="btn btn-primary"
                                            style="padding: 0.5vh 1vw; font-size: 0.9vw;">
                                            View Details
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- My Complaints Page -->
        <div id="my-complaints" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <div class="card">
                <h2>⚖️ My Complaints / Blotter Reports</h2>
                <?php if (empty($complaints)): ?>
                    <div class="empty-state">
                        <p>📭 No complaints filed yet</p>
                        <p style="font-size: 1vw; margin-top: 1vh;">You haven't filed any complaints or blotter reports.</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Reference No.</th>
                                <th>Incident Type</th>
                                <th>Respondent</th>
                                <th>Incident Date</th>
                                <th>Incident Time</th>
                                <th>Filed Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($complaints as $complaint): ?>
                                <tr>
                                    <td><strong>#BL-<?php echo str_pad($complaint['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                                    <td><?php echo htmlspecialchars($complaint['incident_type']); ?></td>
                                    <td><?php echo htmlspecialchars($complaint['respondent_name']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($complaint['incident_date'])); ?></td>
                                    <td><?php echo date('h:i A', strtotime($complaint['incident_time'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($complaint['created_at'])); ?></td>
                                    <td><span class="badge <?php echo $complaint['status']; ?>"><?php echo ucfirst($complaint['status']); ?></span></td>
                                    <td>
                                        <button
                                            onclick="viewComplaintDetails(
                                                <?php echo $complaint['id']; ?>, 
                                                '<?php echo htmlspecialchars($complaint['incident_type'], ENT_QUOTES); ?>', 
                                                '<?php echo htmlspecialchars($complaint['respondent_name'], ENT_QUOTES); ?>', 
                                                '<?php echo date('M d, Y', strtotime($complaint['incident_date'])); ?>', 
                                                '<?php echo date('h:i A', strtotime($complaint['incident_time'])); ?>', 
                                                '<?php echo htmlspecialchars($complaint['incident_location'], ENT_QUOTES); ?>', 
                                                '<?php echo htmlspecialchars($complaint['description'], ENT_QUOTES); ?>', 
                                                '<?php echo $complaint['status']; ?>', 
                                                '<?php echo htmlspecialchars($complaint['remarks'] ?? '', ENT_QUOTES); ?>', 
                                                '<?php echo date('M d, Y', strtotime($complaint['created_at'])); ?>'
                                            )"
                                            class="btn btn-primary"
                                            style="padding: 0.5vh 1vw; font-size: 0.9vw;">
                                            View Details
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <!-- Payment Method Modal -->
        <div id="paymentModal" class="payment-modal">
            <div class="payment-modal-content">
                <div class="payment-modal-header">
                    <h3>💳 Select Payment Method</h3>
                </div>

                <div style="background: #e3f2fd; padding: 1.5vh; border-radius: 0.5vh; margin-bottom: 2vh;">
                    <p style="margin: 0; font-size: 1vw;"><strong>Selected Document:</strong> <span id="modal-doc-type">-</span></p>
                    <p style="margin: 0.5vh 0 0 0; font-size: 1.2vw; color: #28a745;"><strong>Amount:</strong> <span id="modal-price">₱0.00</span></p>
                </div>

                <h4 style="font-size: 1.1vw; margin-bottom: 1vh;">Choose how you want to pay:</h4>

                <div class="payment-options">
                    <div class="payment-option-card" onclick="selectPaymentMethod('cash')" data-payment-method="Cash">
                        <div class="payment-icon">💵</div>
                        <strong>Cash Payment</strong>
                        <small>Pay at Barangay Hall</small>
                    </div>

                    <div class="payment-option-card" onclick="selectPaymentMethod('gcash')" data-payment-method="GCash">
                        <div class="payment-icon">📱</div>
                        <strong>GCash Payment</strong>
                        <small>Scan QR Code</small>
                    </div>
                </div>

                <!-- Cash Payment Details -->
                <div id="cash-details" class="payment-details">
                    <h4>⚠️ Cash Payment Instructions:</h4>
                    <p><strong>Step 1:</strong> Submit your request now</p>
                    <p><strong>Step 2:</strong> Visit the Barangay Hall during office hours (Mon-Fri, 8AM-5PM)</p>
                    <p><strong>Step 3:</strong> Pay the required amount directly at the Barangay</p>
                    <p><strong>Step 4:</strong> Wait for the secretary to approve and process your request</p>
                    <br>
                    <p style="color: #dc3545;"><strong>⚠️ IMPORTANT:</strong> Failure to pay within 3 days may result in request rejection.</p>
                </div>

                <!-- GCash Payment Details -->
                <div id="gcash-details" class="payment-details">
                    <h4>📱 GCash Payment Instructions:</h4>
                    <p><strong>Step 1:</strong> Scan the QR code below using your GCash app</p>
                    <p><strong>Step 2:</strong> Enter the exact amount shown above</p>
                    <p><strong>Step 3:</strong> Complete the payment</p>
                    <p><strong>Step 4:</strong> Submit your request</p>
                    <p><strong>Step 5:</strong> The secretary will verify your payment and approve your request</p>

                    <div class="gcash-qr">
                        <img src="images/gcash-qr.png" alt="GCash QR Code">
                        <div class="gcash-details">
                            <p><strong>Account Name:</strong> Barangay Doña Aurora</p>
                            <p><strong>GCash Number:</strong> 0917-123-4567</p>
                            <p style="color: #dc3545; margin-top: 1vh;"><strong>Note:</strong> Make sure to send the exact amount</p>
                        </div>
                    </div>
                </div>

                <div class="modal-buttons">
                    <button type="button" class="btn btn-close" onclick="closePaymentModal()">Cancel</button>
                    <button type="button" class="btn btn-success" onclick="proceedWithPayment()">Proceed & Submit Request</button>
                </div>
            </div>
        </div>
        <!-- Request Details Modal -->
        <div id="requestDetailsModal" class="payment-modal">
            <div class="payment-modal-content">
                <div class="payment-modal-header">
                    <h3>📄 Request Details</h3>
                </div>

                <div style="max-height: 50vh; overflow-y: auto;">
                    <div class="form-group">
                        <label style="font-weight: 600; color: #667eea;">Request ID:</label>
                        <p id="detail_request_id" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; color: #667eea;">Document Type:</label>
                        <p id="detail_document_type" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; color: #667eea;">Purpose:</label>
                        <p id="detail_purpose" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; white-space: pre-wrap;"></p>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1vw;">
                        <div class="form-group">
                            <label style="font-weight: 600; color: #667eea;">Request Date:</label>
                            <p id="detail_request_date" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                        </div>

                        <div class="form-group">
                            <label style="font-weight: 600; color: #667eea;">Status:</label>
                            <p style="margin: 0.5vh 0 1.5vh;"><span id="detail_status" class="badge"></span></p>
                        </div>
                    </div>

                    <div class="form-group" id="remarks_section">
                        <label style="font-weight: 600; color: #667eea;">Remarks / Reason:</label>
                        <p id="detail_remarks" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #fff3cd; border-radius: 0.5vh; white-space: pre-wrap; border-left: 4px solid #ffc107;"></p>
                    </div>
                </div>

                <div class="modal-buttons">
                    <button type="button" class="btn btn-close" onclick="closeRequestDetailsModal()">Close</button>
                </div>
            </div>
        </div>
        <!-- Complaint Details Modal -->
        <div id="complaintDetailsModal" class="payment-modal">
            <div class="payment-modal-content">
                <div class="payment-modal-header">
                    <h3>⚖️ Complaint Details</h3>
                </div>

                <div style="max-height: 50vh; overflow-y: auto;">
                    <div class="form-group">
                        <label style="font-weight: 600; color: #dc3545;">Reference Number:</label>
                        <p id="complaint_detail_id" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; color: #dc3545;">Incident Type:</label>
                        <p id="complaint_detail_type" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; color: #dc3545;">Respondent Name:</label>
                        <p id="complaint_detail_respondent" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1vw;">
                        <div class="form-group">
                            <label style="font-weight: 600; color: #dc3545;">Incident Date:</label>
                            <p id="complaint_detail_date" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                        </div>

                        <div class="form-group">
                            <label style="font-weight: 600; color: #dc3545;">Incident Time:</label>
                            <p id="complaint_detail_time" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; color: #dc3545;">Incident Location:</label>
                        <p id="complaint_detail_location" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; color: #dc3545;">Description:</label>
                        <p id="complaint_detail_description" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; white-space: pre-wrap; max-height: 15vh; overflow-y: auto;"></p>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1vw;">
                        <div class="form-group">
                            <label style="font-weight: 600; color: #dc3545;">Filed Date:</label>
                            <p id="complaint_detail_filed" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh;"></p>
                        </div>

                        <div class="form-group">
                            <label style="font-weight: 600; color: #dc3545;">Status:</label>
                            <p style="margin: 0.5vh 0 1.5vh;"><span id="complaint_detail_status" class="badge"></span></p>
                        </div>
                    </div>

                    <div class="form-group" id="complaint_remarks_section">
                        <label style="font-weight: 600; color: #dc3545;">Secretary's Remarks / Notes:</label>
                        <p id="complaint_detail_remarks" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #fff3cd; border-radius: 0.5vh; white-space: pre-wrap; border-left: 4px solid #ffc107;"></p>
                    </div>
                </div>

                <div class="modal-buttons">
                    <button type="button" class="btn btn-close" onclick="closeComplaintDetailsModal()">Close</button>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div class="footer-text">@2025 Barangay Request Forms And Records</div>
        </div>
    </div>

    <script>
        function disableSubmitButton(button, event) {
            // If already disabled, stop the second click
            if (button.disabled) {
                event.preventDefault();
                return false;
            }

            // Let the form validate naturally first
            const form = button.closest('form');
            if (form && !form.checkValidity()) {
                return; // Don't disable — browser will show validation errors
            }

            // Small delay so the form submits BEFORE the button is disabled
            setTimeout(() => {
                button.disabled = true;
                button.style.opacity = '0.6';
                button.style.cursor = 'not-allowed';
                button.textContent = 'Submitting...';
            }, 10);

            // Re-enable after 5 seconds as a safety net
            setTimeout(() => {
                button.disabled = false;
                button.style.opacity = '1';
                button.style.cursor = 'pointer';
                button.textContent = 'File Complaint';
            }, 5000);
        }
    </script>
</body>

</html>