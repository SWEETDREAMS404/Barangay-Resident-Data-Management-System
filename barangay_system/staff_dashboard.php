<?php
// Handle tab via GET parameter
if (isset($_GET['tab']) && !isset($_GET['get_complaint'])) {
    $allowedTabs = ['pricing', 'all-requests', 'complaints', 'information'];
    if (!in_array($_GET['tab'], $allowedTabs)) {
        unset($_GET['tab']);
    }
}
// Handle AJAX request for complaint details
if (isset($_GET['get_complaint']) && isset($_GET['id'])) {
    try {
        $staff = new Staff($_SESSION['user_id']);
        $complaint = $staff->getComplaintById($_GET['id']);

        header('Content-Type: application/json');

        if ($complaint === false) {
            echo json_encode(['error' => 'Complaint not found']);
        } else {
            echo json_encode($complaint);
        }
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

$staff = new Staff($_SESSION['user_id']);
$dashboardData = $staff->getDashboardData();
$filter = $_GET['filter'] ?? 'all';

// Filter requests
if ($filter !== 'all') {
    $dashboardData['all_requests'] = array_filter($dashboardData['all_requests'], function ($req) use ($filter) {
        return $req['status'] === $filter;
    });
}

// Calculate stats
$allRequests = $staff->getAllDocumentRequests();
$statuses = ['pending' => 0, 'processing' => 0, 'approved' => 0, 'rejected' => 0, 'released' => 0];
foreach ($allRequests as $req) {
    $statuses[$req['status']]++;
}
// Get complaints
$complaints = $staff->getAllComplaints($_GET['complaint_filter'] ?? 'all');
// Get document prices
$documentPrices = $staff->getAllDocumentPrices();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard</title>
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

        /* Statistics Card - Top Left */
        .card-statistics {
            width: 12.3vw;
            height: 16.7vh;
            left: 8.8vw;
            top: 3vh;
        }

        /* All Requests Card - Top Right */
        .card-requests {
            width: 12.3vw;
            height: 16.7vh;
            left: 38.8vw;
            top: 3vh;
        }

        /* Complaints Card - Bottom Left */
        .card-info {
            width: 12.3vw;
            height: 16.7vh;
            left: 8.8vw;
            top: 24.4vh;
        }

        /* Information Card - Bottom Right */
        .card-information {
            width: 12.3vw;
            height: 16.7vh;
            left: 38.8vw;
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

        /* Page Content (hidden by default) */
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

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.3vw;
            margin-bottom: 2.7vh;
        }

        .stat-box {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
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

        .stat-box.red {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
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

        .badge.processing {
            background: #cce5ff;
            color: #004085;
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

        .info-box {
            background: #e7f3ff;
            padding: 2.1vh 1.3vw;
            border-radius: 0.8vh;
            border-left: 0.3vw solid #17a2b8;
        }

        .info-box ul {
            margin-left: 1.7vw;
            color: #555;
        }

        .info-box li {
            margin: 1.1vh 0;
        }

        .empty-state {
            text-align: center;
            padding: 5.4vh 0;
            color: #999;
        }

        .empty-state p {
            font-size: 1.3vw;
        }
    </style>
    <script>
        function showPage(pageId) {
            window.location.href = '?tab=' + pageId;
        }

        function showDashboard() {
            window.location.href = window.location.pathname;
        }

        // Search and Filter Requests
        function searchRequests() {
            const searchTerm = document.getElementById('requestSearch').value.toLowerCase();
            const filterStatus = document.getElementById('requestStatusFilter').value;
            const filterType = document.getElementById('requestTypeFilter').value;
            const rows = document.querySelectorAll('#requestsTable tbody tr');

            rows.forEach(row => {
                const resident = row.cells[1].textContent.toLowerCase();
                const docType = row.cells[2].textContent.toLowerCase();
                const purpose = row.cells[3].textContent.toLowerCase();
                const status = row.querySelector('.badge').textContent.toLowerCase();

                const matchesSearch = resident.includes(searchTerm) || purpose.includes(searchTerm);
                const matchesStatusFilter = filterStatus === 'all' || status === filterStatus;
                const matchesTypeFilter = filterType === 'all' || docType.includes(filterType.toLowerCase());

                row.style.display = (matchesSearch && matchesStatusFilter && matchesTypeFilter) ? '' : 'none';
            });
        }

        function clearRequestsFilter() {
            document.getElementById('requestSearch').value = '';
            document.getElementById('requestStatusFilter').value = 'all';
            document.getElementById('requestTypeFilter').value = 'all';
            searchRequests();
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
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Received data:', data);

                    if (data.error) {
                        alert('Error: ' + data.error);
                        return;
                    }

                    if (!data) {
                        alert('No complaint data found');
                        return;
                    }

                    // Populate modal with data
                    document.getElementById('view_complainant').textContent = data.complainant_name || 'N/A';
                    document.getElementById('view_respondent').textContent = data.respondent_name || 'N/A';
                    document.getElementById('view_incident_type').textContent = data.incident_type || 'N/A';
                    document.getElementById('view_incident_date').textContent = data.incident_date ? new Date(data.incident_date).toLocaleDateString('en-US', {
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric'
                    }) : 'N/A';
                    document.getElementById('view_incident_location').textContent = data.incident_location || 'N/A';
                    document.getElementById('view_description').textContent = data.description || 'No description provided';
                    document.getElementById('view_status').textContent = data.status ? data.status.charAt(0).toUpperCase() + data.status.slice(1) : 'N/A';
                    document.getElementById('view_status').className = 'badge ' + (data.status || '');
                    document.getElementById('view_remarks').textContent = data.remarks || 'No remarks';
                    document.getElementById('view_filed_date').textContent = data.created_at ? new Date(data.created_at).toLocaleDateString('en-US', {
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    }) : 'N/A';
                    document.getElementById('view_processed_by').textContent = data.processed_by_name || 'Not yet processed';
                    document.getElementById('view_processed_date').textContent = data.updated_at ? new Date(data.updated_at).toLocaleDateString('en-US', {
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    }) : 'N/A';

                    // Show modal
                    document.getElementById('viewComplaintModal').classList.add('active');
                })
                .catch(error => {
                    console.error('Error fetching complaint details:', error);
                    alert('Failed to load complaint details: ' + error.message);
                });
        }

        function closeViewComplaintModal() {
            document.getElementById('viewComplaintModal').classList.remove('active');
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
                <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?> | Account Type: Staff</p>
            </div>
        </div>

        <!-- Dashboard View -->
        <div id="dashboard-view">
            <!-- Dashboard Cards -->
            <div class="dashboard-grid">
                <a href="javascript:void(0)" onclick="showPage('pricing')" class="dashboard-card card-statistics">
                    <img src="images/pricing.png" class="icon" alt="Pricing">
                    <div class="title">Pricing</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('all-requests')" class="dashboard-card card-requests">
                    <img src="images/certificate.png" class="icon" alt="All Requests">
                    <div class="title">All Requests</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('complaints')" class="dashboard-card card-info">
                    <img src="images/complaint.png" class="icon" alt="Complaints">
                    <div class="title">Complaints</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('information')" class="dashboard-card card-information">
                    <img src="images/activity.png" class="icon" alt="Information">
                    <div class="title">Information</div>
                </a>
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

            <div class="card">
                <h2>💰 Document Pricing Information</h2>

                <p style="margin-bottom: 2vh; color: #666; font-size: 1.1vw;">View the current prices for each type of document. These prices are set by the Secretary.</p>

                <table id="pricingTable">
                    <thead>
                        <tr>
                            <th>Document Type</th>
                            <th>Current Price</th>
                            <th>Last Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($documentPrices)): ?>
                            <?php foreach ($documentPrices as $price): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($price['document_type']); ?></td>
                                    <td style="font-weight: 600; color: #28a745; font-size: 1.2vw;">₱<?php echo number_format($price['price'], 2); ?></td>
                                    <td><?php echo date('M d, Y h:i A', strtotime($price['updated_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" style="text-align: center; padding: 3vh; color: #999;">No pricing information available</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div style="margin-top: 2.7vh; padding: 2.1vh 1.3vw; background: #e7f3ff; border-radius: 0.8vh; border-left: 0.3vw solid #17a2b8;">
                    <p style="margin-bottom: 1.1vh; font-weight: 600; color: #17a2b8; font-size: 1.1vw;">ℹ️ Note for Staff:</p>
                    <ul style="margin-left: 1.7vw; color: #555;">
                        <li style="margin: 1.1vh 0;">These prices are view-only for your reference</li>
                        <li style="margin: 1.1vh 0;">Only the Secretary can update document prices</li>
                        <li style="margin: 1.1vh 0;">Prices shown here apply to all new document requests</li>
                        <li style="margin: 1.1vh 0;">For price change requests, please contact the Secretary</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- All Requests Page -->
        <div id="all-requests" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <div class="card">
                <h2>📄 All Document Requests</h2>

                <!-- Search and Filter -->
                <div class="search-filter-section">
                    <div class="search-box">
                        <input type="text" id="requestSearch" placeholder="🔍 Search by resident name or purpose..." onkeyup="searchRequests()">
                    </div>
                    <div class="filter-group">
                        <label>Status:</label>
                        <select id="requestStatusFilter" onchange="searchRequests()">
                            <option value="all">All Status</option>
                            <option value="pending">Pending</option>
                            <option value="processing">Processing</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                            <option value="released">Released</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Type:</label>
                        <select id="requestTypeFilter" onchange="searchRequests()">
                            <option value="all">All Types</option>
                            <option value="clearance">Clearance</option>
                            <option value="residency">Residency</option>
                            <option value="indigency">Indigency</option>
                            <option value="business">Business</option>
                            <option value="id">ID</option>
                        </select>
                    </div>
                    <button class="clear-btn" onclick="clearRequestsFilter()">Clear</button>
                </div>

                <?php if (empty($dashboardData['all_requests'])): ?>
                    <div class="empty-state">
                        <p style="font-size: 1.5vw; margin-bottom: 1vh;">📋 No requests found</p>
                        <p style="font-size: 1vw; color: #666;">There are no document requests matching your filter</p>
                    </div>
                <?php else: ?>
                    <table id="requestsTable">
                        <thead>
                            <tr>
                                <th>Request ID</th>
                                <th>Resident Name</th>
                                <th>Document Type</th>
                                <th>Purpose</th>
                                <th>Request Date</th>
                                <th>Status</th>
                                <th>Last Updated</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dashboardData['all_requests'] as $request): ?>
                                <tr>
                                    <td><strong>#<?php echo str_pad($request['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                                    <td><?php echo htmlspecialchars($request['resident_name']); ?></td>
                                    <td><?php echo htmlspecialchars($request['document_type']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($request['purpose'], 0, 40)); ?><?php echo strlen($request['purpose']) > 40 ? '...' : ''; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($request['request_date'])); ?></td>
                                    <td>
                                        <span class="badge <?php echo $request['status']; ?>">
                                            <?php echo ucfirst($request['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        if ($request['released_at']) {
                                            echo date('M d, Y h:i A', strtotime($request['released_at']));
                                        } elseif ($request['processed_at']) {
                                            echo date('M d, Y h:i A', strtotime($request['processed_at']));
                                        } else {
                                            echo '<span style="color: #999;">Not yet processed</span>';
                                        }
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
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

            <div class="card">
                <h2>📢 Complaint Records</h2>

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

                <?php if (empty($complaints)): ?>
                    <div class="empty-state">
                        <p style="font-size: 1.5vw; margin-bottom: 1vh;">📋 No complaints found</p>
                        <p style="font-size: 1vw; color: #666;">There are no complaint records in the system</p>
                    </div>
                <?php else: ?>
                    <table id="complaintsTable">
                        <thead>
                            <tr>
                                <th>Complainant</th>
                                <th>Incident Type</th>
                                <th>Respondent</th>
                                <th>Incident Date</th>
                                <th>Filed Date</th>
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
                                    <td><?php echo date('M d, Y h:i A', strtotime($complaint['created_at'])); ?></td>
                                    <td>
                                        <span class="badge <?php echo $complaint['status']; ?>">
                                            <?php echo ucfirst($complaint['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button onclick="viewComplaintDetails(<?php echo $complaint['id']; ?>)"
                                            class="btn btn-info"
                                            style="background: #17a2b8; color: white; padding: 0.7vh 1.1vw; border: none; border-radius: 0.5vh; cursor: pointer; font-size: 0.9vw;">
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

        <!-- Information Page -->
        <div id="information" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <div class="card">
                <h2>ℹ️ Staff Role Information</h2>

                <div class="info-box">
                    <p style="margin-bottom: 1.6vh; font-weight: 600; font-size: 1.1vw;">Your Role as Staff:</p>
                    <ul>
                        <li>View all document requests and their current status</li>
                        <li>Monitor which documents are pending, approved, or released</li>
                        <li>Track the progress of resident requests through the system</li>
                        <li>Filter and search requests for easy monitoring and reference</li>
                        <li>View comprehensive statistics about document processing</li>
                    </ul>
                    <p style="margin-top: 2.1vh; font-size: 0.9vw; color: #666;">
                        <strong>Note:</strong> Document processing, approval, and release is handled by the Secretary. Your role is to monitor and track the status of all requests.
                    </p>
                </div>

                <div style="margin-top: 2.7vh; padding: 2.1vh 1.3vw; background: #f8f9fa; border-radius: 0.8vh;">
                    <h3 style="font-size: 1.2vw; margin-bottom: 1.1vh; color: #333;">📝 Quick Access Guide</h3>
                    <ul style="margin-left: 1.7vw; color: #555;">
                        <li style="margin: 1.1vh 0;"><strong>Statistics:</strong> View overall request statistics and completion rates</li>
                        <li style="margin: 1.1vh 0;"><strong>All Requests:</strong> Browse and search all document requests with filters</li>
                        <li style="margin: 1.1vh 0;"><strong>Search Function:</strong> Quickly find specific requests by resident name or purpose</li>
                        <li style="margin: 1.1vh 0;"><strong>Status Filters:</strong> Filter requests by their current processing status</li>
                    </ul>
                </div>
            </div>
        </div>
        <!-- View Complaint Details Modal -->
        <div id="viewComplaintModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5);">
            <div class="modal-content" style="background: white; margin: 5% auto; padding: 3vh 2vw; border-radius: 1vh; width: 50vw; max-width: 600px; max-height: 80vh; overflow-y: auto;">
                <div class="modal-header" style="margin-bottom: 2vh; padding-bottom: 1vh; border-bottom: 2px solid #eee;">
                    <h3 style="font-size: 1.5vw; color: #333;">📋 Complaint Details</h3>
                </div>

                <div style="max-height: 60vh; overflow-y: auto;">
                    <div class="form-group" style="margin-bottom: 2vh;">
                        <label style="display: block; margin-bottom: 0.5vh; font-weight: 600; color: #667eea; font-size: 1vw;">Complainant:</label>
                        <p id="view_complainant" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; font-size: 1vw;"></p>
                    </div>

                    <div class="form-group" style="margin-bottom: 2vh;">
                        <label style="display: block; margin-bottom: 0.5vh; font-weight: 600; color: #667eea; font-size: 1vw;">Respondent:</label>
                        <p id="view_respondent" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; font-size: 1vw;"></p>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1vw;">
                        <div class="form-group" style="margin-bottom: 2vh;">
                            <label style="display: block; margin-bottom: 0.5vh; font-weight: 600; color: #667eea; font-size: 1vw;">Incident Type:</label>
                            <p id="view_incident_type" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; font-size: 1vw;"></p>
                        </div>

                        <div class="form-group" style="margin-bottom: 2vh;">
                            <label style="display: block; margin-bottom: 0.5vh; font-weight: 600; color: #667eea; font-size: 1vw;">Incident Date:</label>
                            <p id="view_incident_date" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; font-size: 1vw;"></p>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 2vh;">
                        <label style="display: block; margin-bottom: 0.5vh; font-weight: 600; color: #667eea; font-size: 1vw;">Incident Location:</label>
                        <p id="view_incident_location" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; font-size: 1vw;"></p>
                    </div>

                    <div class="form-group" style="margin-bottom: 2vh;">
                        <label style="display: block; margin-bottom: 0.5vh; font-weight: 600; color: #667eea; font-size: 1vw;">Description:</label>
                        <p id="view_description" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; white-space: pre-wrap; font-size: 1vw;"></p>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1vw;">
                        <div class="form-group" style="margin-bottom: 2vh;">
                            <label style="display: block; margin-bottom: 0.5vh; font-weight: 600; color: #667eea; font-size: 1vw;">Status:</label>
                            <p style="margin: 0.5vh 0 1.5vh;"><span id="view_status" class="badge"></span></p>
                        </div>

                        <div class="form-group" style="margin-bottom: 2vh;">
                            <label style="display: block; margin-bottom: 0.5vh; font-weight: 600; color: #667eea; font-size: 1vw;">Filed Date:</label>
                            <p id="view_filed_date" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; font-size: 0.9vw;"></p>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 2vh;">
                        <label style="display: block; margin-bottom: 0.5vh; font-weight: 600; color: #667eea; font-size: 1vw;">Remarks / Actions Taken:</label>
                        <p id="view_remarks" style="margin: 0.5vh 0 1.5vh; padding: 1vh 1vw; background: #fff3cd; border-radius: 0.5vh; white-space: pre-wrap; border-left: 4px solid #ffc107; font-size: 1vw;"></p>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1vw; margin-top: 2vh; padding-top: 2vh; border-top: 2px solid #eee;">
                        <div class="form-group" style="margin-bottom: 2vh;">
                            <label style="display: block; margin-bottom: 0.5vh; font-weight: 600; color: #667eea; font-size: 1vw;">Processed By:</label>
                            <p id="view_processed_by" style="margin: 0.5vh 0; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; font-size: 0.9vw;"></p>
                        </div>

                        <div class="form-group" style="margin-bottom: 2vh;">
                            <label style="display: block; margin-bottom: 0.5vh; font-weight: 600; color: #667eea; font-size: 1vw;">Processed Date:</label>
                            <p id="view_processed_date" style="margin: 0.5vh 0; padding: 1vh 1vw; background: #f8f9fa; border-radius: 0.5vh; font-size: 0.9vw;"></p>
                        </div>
                    </div>
                </div>

                <div class="modal-buttons" style="margin-top: 2vh; padding-top: 2vh; border-top: 2px solid #eee; display: flex; gap: 1vw; justify-content: flex-end;">
                    <button type="button" class="btn btn-close" onclick="closeViewComplaintModal()" style="padding: 1.1vh 1.7vw; background: #6c757d; color: white; border: none; border-radius: 0.5vh; cursor: pointer; font-size: 1vw;">Close</button>
                </div>
            </div>
        </div>

        <style>
            .modal.active {
                display: flex !important;
                align-items: center;
                justify-content: center;
            }
        </style>

        <!-- Footer -->
        <div class="footer">
            <div class="footer-text">@2025 Barangay Request Forms And Records</div>
        </div>
    </div>
    <script>
        window.addEventListener('DOMContentLoaded', function() {
            <?php
            $tab = $_GET['tab'] ?? '';
            $allowed = ['pricing', 'all-requests', 'complaints', 'information'];
            if (in_array($tab, $allowed)):
            ?>
                document.getElementById('dashboard-view').style.display = 'none';
                document.querySelectorAll('.page-content').forEach(page => {
                    page.classList.remove('active');
                });
                const tabEl = document.getElementById('<?php echo $tab; ?>');
                if (tabEl) tabEl.classList.add('active');
            <?php endif; ?>
        });
    </script>
</body>

</html>