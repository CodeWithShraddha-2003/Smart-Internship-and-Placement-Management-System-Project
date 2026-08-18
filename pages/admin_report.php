<?php
session_start();

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

include "../config/db.php";

$db = (new Database())->connect();

// Get Search Values
$search_type = isset($_GET['search_type']) ? $_GET['search_type'] : '';
$status_type = isset($_GET['status_type']) ? $_GET['status_type'] : '';

$report_data = [];

/* =========================
   COMPANY REPORTS
========================= */

if($search_type == 'company') {

    // Pending Company
    if($status_type == 'pending_company') {

        $sql = "SELECT * FROM companies
                WHERE status='Pending'
                ORDER BY created_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute();

        $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Approved Company
    elseif($status_type == 'approved_company') {

        $sql = "SELECT * FROM companies
                WHERE status='Approved'
                ORDER BY created_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute();

        $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

/* =========================
   STUDENT REPORTS
========================= */

if($search_type == 'student') {

    // Reject Internship
    if($status_type == 'reject_internship') {

        $sql = "SELECT s.name,
                       a.status,
                       a.applied_at,
                       i.title,
                       c.company_name
                FROM applications a
                JOIN students s ON a.student_id = s.id
                JOIN internships i ON a.internship_id = i.id
                JOIN companies c ON i.company_id = c.id
                WHERE a.status='Rejected'
                ORDER BY a.applied_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute();

        $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Reject Placement
    elseif($status_type == 'reject_placement') {

        $sql = "SELECT s.name,
                       'Rejected' as status,
                       pa.applied_at,
                       p.title,
                       c.company_name
                FROM placement_applications pa
                JOIN students s ON pa.student_id = s.id
                JOIN placements p ON pa.placement_id = p.id
                JOIN companies c ON p.company_id = c.id
                ORDER BY pa.applied_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute();

        $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Admin Report</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>

        body{
            background:#f4f6f9;
            font-family:'Segoe UI',sans-serif;
        }

        .main{
            margin-left:250px;
            padding:20px;
        }

        .navbar{
            background:#1e3c72;
            color:white;
            padding:15px 20px;
            border-radius:8px;
            font-size:18px;
            margin-bottom:20px;
        }

        .report-container{
            background:white;
            padding:25px;
            border-radius:12px;
            box-shadow:0 2px 10px rgba(0,0,0,0.1);
        }

        .filter-box{
            background:#f8f9fa;
            padding:20px;
            border-radius:10px;
            margin-bottom:25px;
        }

        .filter-form{
            display:flex;
            gap:15px;
            flex-wrap:wrap;
            align-items:flex-end;
        }

        .filter-group{
            display:flex;
            flex-direction:column;
        }

        .filter-group label{
            font-size:13px;
            font-weight:bold;
            margin-bottom:5px;
            color:#333;
        }

        .filter-group select{
            padding:10px;
            border:1px solid #ccc;
            border-radius:6px;
            min-width:220px;
        }

        .filter-group button{
            background:#2a5298;
            color:white;
            border:none;
            padding:10px 25px;
            border-radius:6px;
            cursor:pointer;
        }

        .filter-group button:hover{
            background:#1e3c72;
        }

        .info-section{
            margin-top:20px;
        }

        .info-title{
            font-size:20px;
            color:#2a5298;
            font-weight:bold;
            margin-bottom:15px;
            border-bottom:2px solid #2a5298;
            padding-bottom:10px;
        }

        .count-badge{
            background:#2a5298;
            color:white;
            padding:4px 12px;
            border-radius:20px;
            font-size:13px;
            margin-left:10px;
        }

        .text-list{
            background:#fafafa;
            border:1px solid #ddd;
            border-radius:8px;
            padding:15px;
        }

        .list-item{
            padding:12px 0;
            border-bottom:1px dashed #ddd;
        }

        .list-item:last-child{
            border-bottom:none;
        }

        .item-sno{
            width:40px;
            display:inline-block;
            font-weight:bold;
            color:#2a5298;
        }

        .item-name{
            width:220px;
            display:inline-block;
            font-weight:bold;
        }

        .item-company{
            width:220px;
            display:inline-block;
            color:#555;
        }

        .item-date{
            color:#777;
            font-size:13px;
        }

        .item-type{
            display:inline-block;
            padding:4px 10px;
            border-radius:12px;
            font-size:11px;
            color:white;
            margin-right:10px;
        }

        .type-pending{
            background:#ffc107;
            color:black;
        }

        .type-approved{
            background:#28a745;
        }

        .type-rejected{
            background:#dc3545;
        }

        .empty-state{
            text-align:center;
            padding:40px;
            color:#999;
        }

        .btn-back{
            background:#6c757d;
            color:white;
            text-decoration:none;
            padding:8px 20px;
            border-radius:5px;
            display:inline-block;
            margin-bottom:20px;
        }

        .btn-back:hover{
            background:#5a6268;
        }

    </style>

</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <a href="admin_dashboard.php">
        <i class="fa fa-home"></i> Dashboard
    </a>

    <a href="company_history.php">
        <i class="fa fa-building"></i> Companies
    </a>

    <a href="student_history.php">
        <i class="fa fa-users"></i> Students
    </a>

    <a href="admin_report.php">
        <i class="fa fa-chart-line"></i> Admin Reports
    </a>

    <a href="logout.php">
        <i class="fa fa-sign-out-alt"></i> Logout
    </a>

</div>

<!-- MAIN -->

<div class="main">

    <div class="navbar">
        <i class="fa fa-chart-bar"></i>
        Admin Report Panel
    </div>

    <a href="admin_dashboard.php" class="btn-back">
        <i class="fa fa-arrow-left"></i> Back Dashboard
    </a>

    <div class="report-container">

        <!-- FILTER SECTION -->

        <div class="filter-box">

            <form method="GET" class="filter-form">

                <!-- SEARCH TYPE -->

                <div class="filter-group">

                    <label>
                        <i class="fa fa-search"></i>
                        Search Type
                    </label>

                    <select name="search_type">

                        <option value="">-- Select --</option>

                       

                        <option value="company"
                        <?= ($search_type == 'company') ? 'selected' : ''; ?>>
                            Company
                        </option>

                    </select>

                </div>

                <!-- STATUS TYPE -->

                <div class="filter-group">

                    <label>
                        <i class="fa fa-filter"></i>
                        Status Type
                    </label>

                    <select name="status_type">

                        <option value="">-- Select --</option>

                        <option value="pending_company"
                        <?= ($status_type == 'pending_company') ? 'selected' : ''; ?>>
                            Pending Company
                        </option>

                        <option value="approved_company"
                        <?= ($status_type == 'approved_company') ? 'selected' : ''; ?>>
                            Approved Company
                        </option>

                      
                    </select>

                </div>

                <!-- BUTTON -->

                <div class="filter-group">

                    <label>&nbsp;</label>

                    <button type="submit">
                        <i class="fa fa-search"></i>
                        Search
                    </button>

                </div>

            </form>

        </div>

        <!-- REPORT RESULT -->

        <div class="info-section">

            <div class="info-title">

                <i class="fa fa-chart-pie"></i>

                 Report

                <span class="count-badge">
                    <?= count($report_data); ?>
                </span>

            </div>

            <div class="text-list">

                <?php if(count($report_data) > 0): ?>

                    <?php $i=1; foreach($report_data as $row): ?>

                        <div class="list-item">

                            <span class="item-sno">
                                <?= $i++; ?>.
                            </span>

                            <!-- COMPANY REPORT -->

                            <?php if($search_type == 'company'): ?>

                                <span class="item-name">
                                    <?= htmlspecialchars($row['company_name']); ?>
                                </span>

                                <span class="item-type
                                <?= ($row['status'] == 'Approved') ? 'type-approved' : 'type-pending'; ?>">

                                    <?= $row['status']; ?>

                                </span>

                                <span class="item-date">

                                    <?= date('d-m-Y',
                                    strtotime($row['created_at'])); ?>

                                </span>

                            <?php endif; ?>

                            <!-- STUDENT REPORT -->

                           <!-- STUDENT REPORT -->

<!-- STUDENT REPORT -->

<?php if($search_type == 'student'): ?>

    <span class="item-name">
        <?= htmlspecialchars($row['name']); ?>
    </span>

    <span class="item-company">
        <?= htmlspecialchars($row['company_name']); ?>
    </span>

    <span class="item-type type-approved">
        <?= htmlspecialchars($row['status']); ?>
    </span>

    <span class="item-date">

        <?= date('d-m-Y',
        strtotime($row['applied_at'])); ?>

    </span>

<?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-state">

                        <i class="fa fa-info-circle"
                        style="font-size:45px;"></i>

                        <p style="margin-top:10px;">
                            No Data Found
                        </p>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>

</body>
</html>