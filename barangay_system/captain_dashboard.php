<?php
$captain = new Captain($_SESSION['user_id']);
$dashboardData = $captain->getDashboardDataWithAge();
$residents = $captain->getResidentRecordsWithAge();
$docStats = $captain->getDocumentRequestStats();
$ageCategoryStats = $captain->getAgeCategoryStats();

// Prepare blotter stats for charts
$reportData = null;
if (isset($_GET['generate_report'])) {
    $startDate = $_GET['start_date'] ?? '';
    $endDate = $_GET['end_date'] ?? '';
    $reportType = $_GET['report_type'] ?? 'all';

    if ($startDate && $endDate) {
        $reportData = $captain->generateReport($startDate, $endDate, $reportType);
    }
}

// Pre-process blotter data for chart
$blotterChartData = [];
$docChartData = [];

if ($reportData) {
    foreach ($reportData as $record) {
        // Count by incident type for blotter
        if ($record['type'] === 'blotter') {
            $type = $record['incident_type'];
            if (!isset($blotterChartData[$type])) {
                $blotterChartData[$type] = 0;
            }
            $blotterChartData[$type]++;
        }
        // Count by document type for documents
        if ($record['type'] === 'document') {
            $type = $record['document_type'];
            if (!isset($docChartData[$type])) {
                $docChartData[$type] = 0;
            }
            $docChartData[$type]++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Captain Dashboard</title>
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
            word-wrap: break-word;
            overflow-wrap: break-word;
            hyphens: auto;
        }

        /* Population Card - Top Left */
        .card-population {
            width: 12.3vw;
            height: 16.7vh;
            left: 3.1vw;
            top: 0;
        }

        /* Document Requests Card - Top Center */
        .card-requests {
            width: 12.3vw;
            height: 16.7vh;
            left: 24.3vw;
            top: 0;
        }

        /* Generate Reports Card - Top Right */
        .card-reports {
            width: 12.3vw;
            height: 16.7vh;
            left: 45.6vw;
            top: 0;
        }

        /* Demographics Card - Bottom Left */
        .card-demographics {
            width: 12.3vw;
            height: 16.7vh;
            left: 13.9vw;
            top: 24.4vh;
        }

        /* Document Stats Card - Bottom Right */
        .card-docstats {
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
            background: #28a745;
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
            background: #218838;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.3vw;
            margin-bottom: 2.7vh;
        }

        .stat-box {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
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
            color: #28a745;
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
            color: #28a745;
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

        .form-inline {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(15vw, 1fr));
            gap: 1.3vw;
            align-items: end;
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
            background: #28a745;
            color: white;
        }

        .btn-primary:hover {
            background: #218838;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        /* Report Filter Section */
        .report-filter {
            background: #f8f9fa;
            padding: 2.1vh 1.3vw;
            border-radius: 0.8vh;
            margin-bottom: 2.1vh;
        }

        /* Print Styles */
        @media print {
            @page {
                size: A4 landscape;
                margin: 1cm;
            }

            * {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            .back-btn,
            .report-filter,
            .footer,
            .top-bar,
            .building-left,
            .officials-banner,
            .logo-left,
            .logo-right,
            .header,
            .dashboard-grid,
            .btn,
            .main-background,
            .no-print {
                display: none !important;
            }

            /* Show charts when printing */
            .chart-wrapper {
                page-break-inside: avoid;
                margin-bottom: 15px !important;
                border: 1px solid #ddd !important;
                padding: 10px !important;
            }

            .chart-container-custom {
                height: 250px !important;
            }

            .charts-grid {
                display: grid !important;
                grid-template-columns: 1fr 1fr !important;
                gap: 10px !important;
            }

            .age-stats-grid {
                display: grid !important;
                grid-template-columns: repeat(3, 1fr) !important;
                gap: 10px !important;
                margin-bottom: 15px !important;
            }

            /* Hide the collapsible details arrow but show content */
            details {
                display: none !important;
            }

            .page-content {
                position: static !important;
                width: 100% !important;
                height: auto !important;
                padding: 0 !important;
                overflow: visible !important;
                left: 0 !important;
                top: 0 !important;
                background: white !important;
            }

            body {
                background: white !important;
                margin: 0;
                padding: 0;
            }

            .wrapper {
                background: white !important;
                overflow: visible !important;
            }

            .card {
                box-shadow: none !important;
                page-break-inside: avoid;
                padding: 10px !important;
                margin-bottom: 15px !important;
            }

            .card h2 {
                font-size: 14pt !important;
                margin-bottom: 10px !important;
            }

            .card h3 {
                font-size: 12pt !important;
                margin: 10px 0 5px 0 !important;
            }

            table {
                font-size: 9pt !important;
                width: 100% !important;
                border-collapse: collapse !important;
                page-break-inside: auto;
            }

            thead {
                display: table-header-group;
            }

            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }

            th {
                background: #f0f0f0 !important;
                padding: 6px 4px !important;
                font-size: 9pt !important;
                border: 1px solid #ddd !important;
            }

            td {
                padding: 5px 4px !important;
                font-size: 8pt !important;
                border: 1px solid #ddd !important;
            }

            .report-summary {
                page-break-inside: avoid;
                background: #f0f0f0 !important;
                padding: 10px !important;
                margin-bottom: 15px !important;
                border-left: 3px solid #28a745 !important;
            }

            .report-summary h3 {
                font-size: 11pt !important;
                margin-bottom: 5px !important;
            }

            .report-summary p {
                font-size: 9pt !important;
                margin: 3px 0 !important;
            }
        }

        .print-header {
            display: none;
        }

        @media print {
            .print-header {
                display: block;
                text-align: center;
                margin-bottom: 15px;
                border-bottom: 2px solid #333;
                padding-bottom: 10px;
                page-break-after: avoid;
            }

            .print-header h1 {
                font-size: 16pt;
                margin-bottom: 3px;
                font-weight: bold;
            }

            .print-header p {
                font-size: 10pt;
                color: #666;
                margin: 2px 0;
            }
        }

        .report-summary {
            background: #e7f3ff;
            padding: 1.6vh 1.3vw;
            border-radius: 0.8vh;
            margin-bottom: 2.1vh;
            border-left: 0.3vw solid #28a745;
        }

        .report-summary h3 {
            color: #28a745;
            margin-bottom: 1.1vh;
            font-size: 1.2vw;
        }

        /* Age Category Badge Styles */
        .badge {
            padding: 0.5vh 0.8vw;
            border-radius: 2.1vh;
            font-size: 0.9vw;
            font-weight: 600;
            display: inline-block;
        }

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

        .age-stat-item .icon {
            font-size: 1.5vw;
            margin-bottom: 0.5vh;
        }

        /* Chart Containers */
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

        .charts-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.8vw;
            margin-bottom: 1.5vh;
        }

        /* Make single chart full width if needed */
        .chart-full-width {
            grid-column: 1 / -1;
        }
    </style>
    <script>
        function showPage(pageId) {
            // generate-reports uses its own GET form, don't intercept it
            if (pageId === 'generate-reports') {
                window.location.href = '?tab=generate-reports';
                return;
            }
            window.location.href = '?tab=' + pageId;
        }

        function showDashboard() {
            window.location.href = window.location.pathname;
        }

        function printReport() {
            window.print();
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
                <option>LOGGED AS: CAPTAIN <?php echo strtoupper($_SESSION['username']); ?></option>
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
                <p>Welcome, Captain <?php echo htmlspecialchars($_SESSION['username']); ?> | Account Type: Captain</p>
            </div>
        </div>

        <!-- Dashboard View -->
        <div id="dashboard-view">
            <!-- Dashboard Cards -->
            <div class="dashboard-grid">
                <a href="javascript:void(0)" onclick="showPage('population')" class="dashboard-card card-population">
                    <img src="images/people.png" class="icon" alt="Population">
                    <div class="title">Population</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('requests')" class="dashboard-card card-requests">
                    <img src="images/report.png" class="icon" alt="Document Requests">
                    <div class="title">Document Requests</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('generate-reports')" class="dashboard-card card-reports">
                    <img src="images/certificate.png" class="icon" alt="Generate Reports">
                    <div class="title">Generate Reports</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('demographics')" class="dashboard-card card-demographics">
                    <img src="images/household.png" class="icon" alt="Demographics">
                    <div class="title">Demographics</div>
                </a>

                <a href="javascript:void(0)" onclick="showPage('docstats')" class="dashboard-card card-docstats">
                    <img src="images/activity.png" class="icon" alt="Documents">
                    <div class="title">Document Stats</div>
                </a>
            </div>
        </div>

        <!-- Population Page -->
        <div id="population" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <div class="card">
                <h2>👥 Total Population Statistics</h2>

                <div class="stats-grid">
                    <div class="stat-box">
                        <h3>Total Population</h3>
                        <div class="number"><?php echo $dashboardData['total_population']; ?></div>
                        <p>Verified Residents</p>
                    </div>
                </div>

                <h3 style="font-size: 1.3vw; margin: 2vh 0 1.6vh;">Verified Residents</h3>
                <!-- NEW: Age Category Statistics -->
                <div class="age-stats-box">
                    <h3>👥 Population by Age Category</h3>
                    <div class="age-stats-grid">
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
                </div>
                <!-- NEW: Age Category Donut Chart -->
                <div class="chart-wrapper chart-full-width">
                    <h3>👥 Population by Age Category</h3>
                    <div class="chart-container-custom" style="height: 33vh;">
                        <canvas id="ageCategoryChart"></canvas>
                    </div>
                </div>
                <h3 style="font-size: 1.3vw; margin: 2vh 0 1.6vh;">Verified Residents</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Age</th>
                            <th>Category</th> <!-- NEW COLUMN -->
                            <th>Gender</th>
                            <th>Civil Status</th>
                            <th>Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($residents as $resident): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($resident['first_name'] . ' ' . $resident['last_name']); ?></td>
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
                                <td><?php echo htmlspecialchars($resident['gender']); ?></td>
                                <td><?php echo htmlspecialchars($resident['civil_status']); ?></td>
                                <td><?php echo htmlspecialchars($resident['address']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Document Requests Page (Merged Monthly & Yearly) -->
        <div id="requests" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <div class="card">
                <h2>📊 Document Requests Overview</h2>

                <div class="stats-grid">
                    <div class="stat-box">
                        <h3>Active Months</h3>
                        <div class="number"><?php echo count($dashboardData['monthly_requests']); ?></div>
                        <p>This Year</p>
                    </div>
                    <div class="stat-box">
                        <h3>Years Tracked</h3>
                        <div class="number"><?php echo count($dashboardData['yearly_requests']); ?></div>
                        <p>Total Years</p>
                    </div>
                    <div class="stat-box">
                        <h3>Total Requests</h3>
                        <div class="number">
                            <?php
                            $total = 0;
                            foreach ($dashboardData['yearly_requests'] as $year) {
                                $total += $year['count'];
                            }
                            echo $total;
                            ?>
                        </div>
                        <p>All Time</p>
                    </div>
                </div>

                <div class="chart-container">
                    <div class="chart-box">
                        <h3>📅 Monthly Breakdown (This Year)</h3>
                        <?php if (!empty($dashboardData['monthly_requests'])): ?>
                            <?php
                            $monthNames = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
                            foreach ($dashboardData['monthly_requests'] as $month):
                            ?>
                                <div class="chart-item">
                                    <span class="chart-label"><?php echo $monthNames[$month['month']]; ?></span>
                                    <span class="chart-value"><?php echo $month['count']; ?> requests</span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #999; text-align: center; padding: 2vh;">No data available for this year</p>
                        <?php endif; ?>
                    </div>

                    <div class="chart-box">
                        <h3>📆 Yearly Breakdown</h3>
                        <?php if (!empty($dashboardData['yearly_requests'])): ?>
                            <?php foreach ($dashboardData['yearly_requests'] as $year): ?>
                                <div class="chart-item">
                                    <span class="chart-label">Year <?php echo $year['year']; ?></span>
                                    <span class="chart-value"><?php echo $year['count']; ?> requests</span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #999; text-align: center; padding: 2vh;">No historical data available</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Generate Reports Page -->
        <div id="generate-reports" class="page-content <?php echo isset($_GET['generate_report']) ? 'active' : ''; ?>">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <div class="card">
                <h2>📄 Generate Custom Reports</h2>
                <p class="no-print" style="color: #666; margin-bottom: 2vh;">Select date range and report type to generate a printable PDF report</p>

                <div class="report-filter">
                    <form method="GET" action="">
                        <input type="hidden" name="generate_report" value="1">
                        <div class="form-inline">
                            <div class="form-group">
                                <label>Start Date</label>
                                <input type="date" name="start_date" required value="<?php echo $_GET['start_date'] ?? ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>End Date</label>
                                <input type="date" name="end_date" required value="<?php echo $_GET['end_date'] ?? ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Report Type</label>
                                <select name="report_type">
                                    <option value="all" <?php echo ($_GET['report_type'] ?? '') === 'all' ? 'selected' : ''; ?>>All Records</option>
                                    <option value="residents" <?php echo ($_GET['report_type'] ?? '') === 'residents' ? 'selected' : ''; ?>>Residents Only</option>
                                    <option value="documents" <?php echo ($_GET['report_type'] ?? '') === 'documents' ? 'selected' : ''; ?>>Document Requests</option>
                                    <option value="blotter" <?php echo ($_GET['report_type'] ?? '') === 'blotter' ? 'selected' : ''; ?>>Blotter Records</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary" style="width: 100%;">Generate Report</button>
                            </div>
                        </div>
                    </form>
                </div>

                <?php if ($reportData): ?>
                    <div class="print-header">
                        <h1>Barangay Records Report</h1>
                        <p>Generated on <?php echo date('F d, Y'); ?></p>
                        <p>Period: <?php echo date('M d, Y', strtotime($_GET['start_date'])); ?> to <?php echo date('M d, Y', strtotime($_GET['end_date'])); ?></p>
                    </div>

                    <div class="report-summary">
                        <h3>📊 Report Summary</h3>
                        <p><strong>Date Range:</strong> <?php echo date('M d, Y', strtotime($_GET['start_date'])); ?> to <?php echo date('M d, Y', strtotime($_GET['end_date'])); ?></p>
                        <p><strong>Report Type:</strong> <?php echo ucfirst($_GET['report_type']); ?></p>
                        <p><strong>Total Records:</strong> <?php echo count($reportData); ?></p>
                    </div>

                    <div style="margin-bottom: 2vh;" class="no-print">
                        <button onclick="printReport()" class="btn btn-secondary">🖨️ Print Report</button>
                    </div>

                    <!-- Charts for printing - only show when report is generated -->
                    <!-- Residents Charts -->
                    <?php if ($_GET['report_type'] === 'residents' || $_GET['report_type'] === 'all'): ?>
                        <div class="charts-grid" style="margin-bottom: 2vh;">
                            <div class="chart-wrapper">
                                <h3>👫 Gender Distribution</h3>
                                <div class="chart-container-custom" style="height: 25vh;">
                                    <canvas id="printGenderChart"></canvas>
                                </div>
                            </div>
                            <div class="chart-wrapper">
                                <h3>👶 Age Category Distribution</h3>
                                <div class="chart-container-custom" style="height: 25vh;">
                                    <canvas id="printAgeChart"></canvas>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Document Request Chart -->
                    <?php if ($_GET['report_type'] === 'documents' || $_GET['report_type'] === 'all'): ?>
                        <div class="chart-wrapper chart-full-width" style="margin-bottom: 2vh;">
                            <h3>📄 Document Requests by Type</h3>
                            <div class="chart-container-custom" style="height: 25vh;">
                                <canvas id="printDocumentChart"></canvas>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Blotter Records Chart -->
                    <?php if ($_GET['report_type'] === 'blotter' || $_GET['report_type'] === 'all'): ?>
                        <div class="chart-wrapper chart-full-width" style="margin-bottom: 2vh;">
                            <h3>⚖️ Blotter Records by Incident Type</h3>
                            <div class="chart-container-custom" style="height: 25vh;">
                                <canvas id="printBlotterChart"></canvas>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if ($_GET['report_type'] === 'residents' || $_GET['report_type'] === 'all'): ?>
                        <h3 style="font-size: 1.3vw; margin: 2vh 0 1.6vh; page-break-before: auto;">📋 Residents Registered</h3>
                        <table style="width: 100%; table-layout: fixed;">
                            <thead>
                                <tr>
                                    <th style="width: 18%;">Name</th>
                                    <th style="width: 7%;">Age</th>
                                    <th style="width: 10%;">Category</th> <!-- NEW -->
                                    <th style="width: 9%;">Gender</th>
                                    <th style="width: 11%;">Civil Status</th>
                                    <th style="width: 32%;">Address</th>
                                    <th style="width: 13%;">Registration Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $residentCount = 0;
                                foreach ($reportData as $record):
                                    if ($record['type'] !== 'resident') continue;
                                    $residentCount++;
                                ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></td>
                                        <td><?php echo $record['age'] ?? 'N/A'; ?></td>
                                        <!-- NEW: Display Age Category -->
                                        <td><?php echo $record['age_category'] ?? 'N/A'; ?></td>
                                        <td><?php echo htmlspecialchars($record['gender']); ?></td>
                                        <td><?php echo htmlspecialchars($record['civil_status']); ?></td>
                                        <td style="word-wrap: break-word;"><?php echo htmlspecialchars($record['address']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($record['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if ($residentCount === 0): ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; color: #999;">No residents registered in this period</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <p style="margin-top: 1vh; font-size: 0.9vw;"><strong>Total Residents:</strong> <?php echo $residentCount; ?></p>
                    <?php endif; ?>

                    <?php if ($_GET['report_type'] === 'documents' || $_GET['report_type'] === 'all'): ?>
                        <h3 style="font-size: 1.3vw; margin: 2vh 0 1.6vh; page-break-before: auto;">📄 Document Requests</h3>
                        <table style="width: 100%; table-layout: fixed;">
                            <thead>
                                <tr>
                                    <th style="width: 10%;">Request ID</th>
                                    <th style="width: 20%;">Resident Name</th>
                                    <th style="width: 18%;">Document Type</th>
                                    <th style="width: 30%;">Purpose</th>
                                    <th style="width: 12%;">Request Date</th>
                                    <th style="width: 10%;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $docCount = 0;
                                foreach ($reportData as $record):
                                    if ($record['type'] !== 'document') continue;
                                    $docCount++;
                                ?>
                                    <tr>
                                        <td><strong>#<?php echo str_pad($record['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                                        <td><?php echo htmlspecialchars($record['resident_name']); ?></td>
                                        <td><?php echo htmlspecialchars($record['document_type']); ?></td>
                                        <td style="word-wrap: break-word;"><?php echo htmlspecialchars($record['purpose']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($record['request_date'])); ?></td>
                                        <td><?php echo ucfirst($record['status']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if ($docCount === 0): ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; color: #999;">No document requests in this period</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <p style="margin-top: 1vh; font-size: 0.9vw;"><strong>Total Requests:</strong> <?php echo $docCount; ?></p>
                    <?php endif; ?>

                    <?php if ($_GET['report_type'] === 'blotter' || $_GET['report_type'] === 'all'): ?>
                        <h3 style="font-size: 1.3vw; margin: 2vh 0 1.6vh; page-break-before: auto;">⚖️ Blotter Records</h3>
                        <table style="width: 100%; table-layout: fixed;">
                            <thead>
                                <tr>
                                    <th style="width: 10%;">Blotter No.</th>
                                    <th style="width: 15%;">Complainant</th>
                                    <th style="width: 15%;">Respondent</th>
                                    <th style="width: 15%;">Incident Type</th>
                                    <th style="width: 12%;">Filed Date</th>
                                    <th style="width: 23%;">Location</th>
                                    <th style="width: 10%;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $blotterCount = 0;
                                foreach ($reportData as $record):
                                    if ($record['type'] !== 'blotter') continue;
                                    $blotterCount++;
                                ?>
                                    <tr>
                                        <td><strong>#BL-<?php echo str_pad($record['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                                        <td><?php echo htmlspecialchars($record['complainant_name']); ?></td>
                                        <td><?php echo htmlspecialchars($record['respondent_name']); ?></td>
                                        <td><?php echo htmlspecialchars($record['incident_type']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($record['incident_date'])); ?></td>
                                        <td style="word-wrap: break-word;"><?php echo htmlspecialchars($record['incident_location']); ?></td>
                                        <td><?php echo ucfirst($record['status']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if ($blotterCount === 0): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; color: #999;">No blotter records in this period</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <p style="margin-top: 1vh; font-size: 0.9vw;"><strong>Total Blotter Records:</strong> <?php echo $blotterCount; ?></p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Demographics Page -->
        <div id="demographics" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <div class="card">
                <h2>👥 Demographics Overview</h2>

                <!-- NEW: Charts for Gender and Civil Status -->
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

                <!-- Keep text version below in collapsible details -->
                <details style="margin-top: 2vh;">
                    <summary style="cursor: pointer; font-weight: 600; color: #28a745; font-size: 1vw;">
                        View Detailed Numbers
                    </summary>
                    <div class="demographics-grid" style="margin-top: 1vh;">
                        <div>
                            <h3 style="margin-bottom: 1.1vh; color: #555; font-size: 1.2vw;">Gender Distribution</h3>
                            <?php foreach ($dashboardData['demographics']['gender'] as $item): ?>
                                <div class="demo-box">
                                    <strong><?php echo $item['gender']; ?>:</strong>
                                    <span><?php echo $item['count']; ?> residents</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div>
                            <h3 style="margin-bottom: 1.1vh; color: #555; font-size: 1.2vw;">Civil Status Distribution</h3>
                            <?php foreach ($dashboardData['demographics']['civil_status'] as $item): ?>
                                <div class="demo-box">
                                    <strong><?php echo $item['civil_status']; ?>:</strong>
                                    <span><?php echo $item['count']; ?> residents</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </details>
                <!-- Age Category Donut Chart -->
                <div class="chart-wrapper chart-full-width" style="margin-top: 2vh;">
                    <h3>👶 Age Category Distribution</h3>
                    <div class="chart-container-custom" style="height: 30vh;">
                        <canvas id="ageCategoryDemoChart"></canvas>
                    </div>
                </div>
                <!-- NEW: Age Category Demographics -->
                <h3 style="font-size: 1.3vw; margin: 2vh 0 1.6vh;">Age Distribution</h3>
                <div class="demographics-grid">
                    <div>
                        <h4 style="margin-bottom: 1.1vh; color: #555; font-size: 1.1vw;">By Age Category</h4>
                        <div class="demo-box">
                            <strong>Minors (Below 18):</strong>
                            <span><?php echo $ageCategoryStats['Minor']; ?> residents</span>
                        </div>
                        <div class="demo-box">
                            <strong>Adults (18-59):</strong>
                            <span><?php echo $ageCategoryStats['Adult']; ?> residents</span>
                        </div>
                        <div class="demo-box">
                            <strong>Seniors (60+):</strong>
                            <span><?php echo $ageCategoryStats['Senior']; ?> residents</span>
                        </div>
                    </div>
                    <div>
                        <h4 style="margin-bottom: 1.1vh; color: #555; font-size: 1.1vw;">Age Category Breakdown</h4>
                        <?php
                        $totalPop = $dashboardData['total_population'];
                        if ($totalPop > 0) {
                            $minorPercent = round(($ageCategoryStats['Minor'] / $totalPop) * 100, 1);
                            $adultPercent = round(($ageCategoryStats['Adult'] / $totalPop) * 100, 1);
                            $seniorPercent = round(($ageCategoryStats['Senior'] / $totalPop) * 100, 1);
                        } else {
                            $minorPercent = $adultPercent = $seniorPercent = 0;
                        }
                        ?>
                        <div class="demo-box">
                            <strong>Minors:</strong>
                            <span><?php echo $minorPercent; ?>% of population</span>
                        </div>
                        <div class="demo-box">
                            <strong>Adults:</strong>
                            <span><?php echo $adultPercent; ?>% of population</span>
                        </div>
                        <div class="demo-box">
                            <strong>Seniors:</strong>
                            <span><?php echo $seniorPercent; ?>% of population</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Document Stats Page -->
        <div id="docstats" class="page-content">
            <button class="back-btn" onclick="showDashboard()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5m7-7l-7 7 7 7" />
                </svg>
                Back to Dashboard
            </button>

            <div class="card">
                <h2>📄 Document Type Statistics</h2>

                <!-- NEW: Document Types Bar Chart -->
                <div class="chart-wrapper chart-full-width">
                    <h3>📊 Document Requests by Type</h3>
                    <div class="chart-container-custom" style="height: 35vh;">
                        <canvas id="documentStatsChart"></canvas>
                    </div>
                </div>

                <!-- Keep text version below in collapsible details -->
                <details style="margin-top: 2vh;">
                    <summary style="cursor: pointer; font-weight: 600; color: #28a745; font-size: 1vw;">
                        View Detailed Numbers
                    </summary>
                    <div class="chart-box" style="margin-top: 1vh;">
                        <?php if (!empty($docStats)): ?>
                            <?php foreach ($docStats as $stat): ?>
                                <div class="chart-item">
                                    <span class="chart-label"><?php echo htmlspecialchars($stat['document_type']); ?></span>
                                    <span class="chart-value"><?php echo $stat['count']; ?> requests</span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #999; text-align: center; padding: 2vh;">No document requests recorded yet</p>
                        <?php endif; ?>
                    </div>
                </details>
            </div>
        </div>
        <script src="js/chart.umd.min.js"></script>
        <!-- Footer -->
        <div class="footer">
            <div class="footer-text">@2025 Barangay Request Forms And Records</div>
        </div>
    </div>
    <!-- Chart Initialization Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Open the correct tab from ?tab= or ?generate_report=
            <?php
            $tab = '';
            if (isset($_GET['generate_report'])) {
                $tab = 'generate-reports';
            } elseif (isset($_GET['tab'])) {
                $allowed = ['population', 'requests', 'generate-reports', 'demographics', 'docstats'];
                if (in_array($_GET['tab'], $allowed)) {
                    $tab = $_GET['tab'];
                }
            }
            if ($tab):
            ?>
                document.getElementById('dashboard-view').style.display = 'none';
                document.querySelectorAll('.page-content').forEach(page => {
                    page.classList.remove('active');
                });
                const tabEl = document.getElementById('<?php echo $tab; ?>');
                if (tabEl) tabEl.classList.add('active');
            <?php endif; ?>

            // Initialize charts
            initializeChartsIfPresent();
        });

        function initializeChartsIfPresent() {
            Chart.defaults.font.family = "'Inter', 'Segoe UI', sans-serif";
            Chart.defaults.plugins.legend.display = true;
            Chart.defaults.plugins.legend.position = 'bottom';

            // 1. AGE CATEGORY CHART (Population Page)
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
                                'rgba(255, 193, 7, 0.8)',
                                'rgba(23, 162, 184, 0.8)',
                                'rgba(108, 117, 125, 0.8)'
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
                        cutout: '60%',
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

            // 2. GENDER CHART (Demographics Page)
            const genderCtx = document.getElementById('genderChart');
            if (genderCtx) {
                <?php
                $genderLabels = [];
                $genderData = [];
                foreach ($dashboardData['demographics']['gender'] as $item) {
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
                                'rgba(54, 162, 235, 0.8)',
                                'rgba(255, 99, 132, 0.8)',
                                'rgba(153, 102, 255, 0.8)'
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

            // 3. CIVIL STATUS CHART (Demographics Page)
            const civilCtx = document.getElementById('civilStatusChart');
            if (civilCtx) {
                <?php
                $civilLabels = [];
                $civilData = [];
                foreach ($dashboardData['demographics']['civil_status'] as $item) {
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
                                'rgba(75, 192, 192, 0.8)',
                                'rgba(255, 159, 64, 0.8)',
                                'rgba(153, 102, 255, 0.8)',
                                'rgba(255, 205, 86, 0.8)',
                                'rgba(201, 203, 207, 0.8)'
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
            // 3b. AGE CATEGORY CHART (Demographics Page)
            const ageDemoCtx = document.getElementById('ageCategoryDemoChart');
            if (ageDemoCtx) {
                new Chart(ageDemoCtx, {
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
                                'rgba(255, 193, 7, 0.8)',
                                'rgba(23, 162, 184, 0.8)',
                                'rgba(108, 117, 125, 0.8)'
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
                        cutout: '60%',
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

            // 4. DOCUMENT STATS CHART (Document Stats Page)
            const docStatsCtx = document.getElementById('documentStatsChart');
            if (docStatsCtx) {
                <?php
                $docLabels = [];
                $docData = [];
                if (!empty($docStats)) {
                    foreach ($docStats as $stat) {
                        $docLabels[] = "'" . addslashes($stat['document_type']) . "'";
                        $docData[] = $stat['count'];
                    }
                }
                ?>

                new Chart(docStatsCtx, {
                    type: 'bar',
                    data: {
                        labels: [<?php echo implode(',', $docLabels); ?>],
                        datasets: [{
                            label: 'Number of Requests',
                            data: [<?php echo implode(',', $docData); ?>],
                            backgroundColor: 'rgba(40, 167, 69, 0.8)',
                            borderColor: 'rgba(40, 167, 69, 1)',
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
            // 5. PRINT GENDER CHART (Generate Reports Page)
            const printGenderCtx = document.getElementById('printGenderChart');
            if (printGenderCtx) {
                new Chart(printGenderCtx, {
                    type: 'pie',
                    data: {
                        labels: [<?php echo implode(',', $genderLabels); ?>],
                        datasets: [{
                            data: [<?php echo implode(',', $genderData); ?>],
                            backgroundColor: [
                                'rgba(54, 162, 235, 0.8)',
                                'rgba(255, 99, 132, 0.8)',
                                'rgba(153, 102, 255, 0.8)'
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
                                    font: {
                                        size: 11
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

            // 6. PRINT AGE CHART (Generate Reports Page)
            const printAgeCtx = document.getElementById('printAgeChart');
            if (printAgeCtx) {
                new Chart(printAgeCtx, {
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
                                'rgba(255, 193, 7, 0.8)',
                                'rgba(23, 162, 184, 0.8)',
                                'rgba(108, 117, 125, 0.8)'
                            ],
                            borderWidth: 3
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
                                    font: {
                                        size: 11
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
            // 7. PRINT DOCUMENT REQUEST CHART (Generate Reports Page)
            const printDocCtx = document.getElementById('printDocumentChart');
            if (printDocCtx) {
                <?php
                $printDocLabels = [];
                $printDocData = [];
                foreach ($docChartData as $type => $count) {
                    $printDocLabels[] = "'" . addslashes($type) . "'";
                    $printDocData[] = $count;
                }
                // If no filtered data, fall back to overall docStats
                if (empty($printDocLabels) && !empty($docStats)) {
                    foreach ($docStats as $stat) {
                        $printDocLabels[] = "'" . addslashes($stat['document_type']) . "'";
                        $printDocData[] = $stat['count'];
                    }
                }
                ?>
                new Chart(printDocCtx, {
                    type: 'bar',
                    data: {
                        labels: [<?php echo implode(',', $printDocLabels); ?>],
                        datasets: [{
                            label: 'Number of Requests',
                            data: [<?php echo implode(',', $printDocData); ?>],
                            backgroundColor: [
                                'rgba(40, 167, 69, 0.8)',
                                'rgba(23, 162, 184, 0.8)',
                                'rgba(255, 193, 7, 0.8)',
                                'rgba(102, 126, 234, 0.8)',
                                'rgba(255, 99, 132, 0.8)'
                            ],
                            borderColor: [
                                'rgba(40, 167, 69, 1)',
                                'rgba(23, 162, 184, 1)',
                                'rgba(255, 193, 7, 1)',
                                'rgba(102, 126, 234, 1)',
                                'rgba(255, 99, 132, 1)'
                            ],
                            borderWidth: 2,
                            borderRadius: 6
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
                                    color: 'rgba(0,0,0,0.05)'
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

            // 8. PRINT BLOTTER CHART (Generate Reports Page)
            const printBlotterCtx = document.getElementById('printBlotterChart');
            if (printBlotterCtx) {
                <?php
                $blotterLabels = [];
                $blotterData = [];
                foreach ($blotterChartData as $type => $count) {
                    $blotterLabels[] = "'" . addslashes($type) . "'";
                    $blotterData[] = $count;
                }
                ?>
                new Chart(printBlotterCtx, {
                    type: 'doughnut',
                    data: {
                        labels: [<?php echo !empty($blotterLabels) ? implode(',', $blotterLabels) : "'No Data'"; ?>],
                        datasets: [{
                            data: [<?php echo !empty($blotterData) ? implode(',', $blotterData) : "0"; ?>],
                            backgroundColor: [
                                'rgba(220, 53, 69, 0.8)',
                                'rgba(255, 193, 7, 0.8)',
                                'rgba(23, 162, 184, 0.8)',
                                'rgba(108, 117, 125, 0.8)',
                                'rgba(102, 126, 234, 0.8)',
                                'rgba(40, 167, 69, 0.8)',
                                'rgba(255, 159, 64, 0.8)',
                                'rgba(153, 102, 255, 0.8)'
                            ],
                            borderColor: [
                                'rgba(220, 53, 69, 1)',
                                'rgba(255, 193, 7, 1)',
                                'rgba(23, 162, 184, 1)',
                                'rgba(108, 117, 125, 1)',
                                'rgba(102, 126, 234, 1)',
                                'rgba(40, 167, 69, 1)',
                                'rgba(255, 159, 64, 1)',
                                'rgba(153, 102, 255, 1)'
                            ],
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '50%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 15,
                                    font: {
                                        size: 11
                                    }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = total > 0 ? ((context.parsed / total) * 100).toFixed(1) : 0;
                                        return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                                    }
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