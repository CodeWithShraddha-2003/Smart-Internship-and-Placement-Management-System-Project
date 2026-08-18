<?php
session_start();

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'student') {
    header("Location: login.php");
    exit;
}

include "../config/db.php";

$db = (new Database())->connect();

// Get filter values
$selected_student_id = isset($_GET['student_id']) ? $_GET['student_id'] : '';
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Get all students for dropdown
$stmt = $db->prepare("SELECT id, name, email, qualification, status FROM students WHERE status = 'active' ORDER BY name");
$stmt->execute();
$allStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize data arrays
$applied_internship = [];
$applied_placement = [];
$received_offer = [];
$received_assessment = [];
$notifications = [];
$rejected_internship = [];
$rejected_placement = [];
$selected_internship = [];
$selected_placement = [];

if(!empty($selected_student_id) && $selected_student_id != '') {
    
    // 1. Applied Internship
    if($report_type == 'applied_internship' || $report_type == '') {
        $sql = "SELECT a.*, i.title as opportunity_title, i.designation, i.qualification, i.period, i.stipend, i.skills, c.company_name
                FROM applications a
                JOIN internships i ON a.internship_id = i.id
                JOIN companies c ON i.company_id = c.id
                WHERE a.student_id = ? AND DATE(a.applied_at) BETWEEN ? AND ?
                ORDER BY a.applied_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$selected_student_id, $start_date, $end_date]);
        $applied_internship = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // 2. Applied Placement
    if($report_type == 'applied_placement' || $report_type == '') {
        $sql = "SELECT pa.*, p.title as opportunity_title, p.designation, p.qualification, p.experience, p.salary, p.skills, c.company_name
                FROM placement_applications pa
                JOIN placements p ON pa.placement_id = p.id
                JOIN companies c ON p.company_id = c.id
                WHERE pa.student_id = ? AND DATE(pa.applied_at) BETWEEN ? AND ?
                ORDER BY pa.applied_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$selected_student_id, $start_date, $end_date]);
        $applied_placement = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // 3. Received Offer
    if($report_type == 'received_offer' || $report_type == '') {
        $sql = "SELECT ol.*, 
                       CASE 
                           WHEN ol.internship_id IS NOT NULL THEN i.title
                           WHEN ol.placement_id IS NOT NULL THEN p.title
                           ELSE 'N/A'
                       END as opportunity_title,
                       c.company_name,
                       ol.response as status
                FROM offer_letters ol
                LEFT JOIN internships i ON ol.internship_id = i.id
                LEFT JOIN placements p ON ol.placement_id = p.id
                JOIN companies c ON ol.company_id = c.id
                WHERE ol.student_id = ? AND DATE(ol.created_at) BETWEEN ? AND ?
                ORDER BY ol.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$selected_student_id, $start_date, $end_date]);
        $received_offer = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // 4. Received Assessment
    if($report_type == 'received_assessment' || $report_type == '') {
        $sql = "SELECT ass.*, 
                       CASE 
                           WHEN ass.internship_id IS NOT NULL THEN i.title
                           WHEN ass.placement_id IS NOT NULL THEN p.title
                           ELSE 'N/A'
                       END as opportunity_title,
                       c.company_name
                FROM assessments ass
                LEFT JOIN internships i ON ass.internship_id = i.id
                LEFT JOIN placements p ON ass.placement_id = p.id
                JOIN companies c ON ass.company_id = c.id
                WHERE ass.student_id = ? AND DATE(ass.created_at) BETWEEN ? AND ?
                ORDER BY ass.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$selected_student_id, $start_date, $end_date]);
        $received_assessment = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // 5. Notifications
    if($report_type == 'notifications' || $report_type == '') {
        $sql = "SELECT * FROM notifications 
                WHERE student_id = ? AND DATE(created_at) BETWEEN ? AND ?
                ORDER BY created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$selected_student_id, $start_date, $end_date]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // 6. Rejected Internship (status = 'Rejected')
    if($report_type == 'rejected_internship' || $report_type == '') {
        $sql = "SELECT a.*, i.title as opportunity_title, i.designation, c.company_name
                FROM applications a
                JOIN internships i ON a.internship_id = i.id
                JOIN companies c ON i.company_id = c.id
                WHERE a.student_id = ? AND a.status = 'Rejected' AND DATE(a.applied_at) BETWEEN ? AND ?
                ORDER BY a.applied_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$selected_student_id, $start_date, $end_date]);
        $rejected_internship = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // 7. Rejected Placement
    if($report_type == 'rejected_placement' || $report_type == '') {
        $sql = "SELECT pa.*, p.title as opportunity_title, p.designation, c.company_name
                FROM placement_applications pa
                JOIN placements p ON pa.placement_id = p.id
                JOIN companies c ON p.company_id = c.id
                WHERE pa.student_id = ? AND DATE(pa.applied_at) BETWEEN ? AND ?
                ORDER BY pa.applied_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$selected_student_id, $start_date, $end_date]);
        $rejected_placement = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // 8. Selected Internship (status = 'Approved')
    if($report_type == 'selected_internship' || $report_type == '') {
        $sql = "SELECT a.*, i.title as opportunity_title, i.designation, i.qualification, i.stipend, c.company_name
                FROM applications a
                JOIN internships i ON a.internship_id = i.id
                JOIN companies c ON i.company_id = c.id
                WHERE a.student_id = ? AND a.status = 'Approved' AND DATE(a.applied_at) BETWEEN ? AND ?
                ORDER BY a.applied_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$selected_student_id, $start_date, $end_date]);
        $selected_internship = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // 9. Selected Placement
    if($report_type == 'selected_placement' || $report_type == '') {
        $sql = "SELECT pa.*, p.title as opportunity_title, p.designation, p.salary, c.company_name
                FROM placement_applications pa
                JOIN placements p ON pa.placement_id = p.id
                JOIN companies c ON p.company_id = c.id
                WHERE pa.student_id = ? AND DATE(pa.applied_at) BETWEEN ? AND ?
                ORDER BY pa.applied_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$selected_student_id, $start_date, $end_date]);
        $selected_placement = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Report - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', sans-serif;
        }
        .main {
            margin-left: 250px;
            padding: 20px;
        }
        .navbar {
            background: #1e3c72;
            color: white;
            padding: 15px 20px;
            font-size: 18px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .report-container {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .filter-box {
            background: #f8f9fa;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
        }
        .filter-form {
            display: flex;
            flex-wrap: nowrap;
            align-items: flex-end;
            gap: 10px;
            overflow-x: auto;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }
        .filter-group label {
            font-weight: bold;
            margin-bottom: 5px;
            color: #333;
            font-size: 11px;
            white-space: nowrap;
        }
        .filter-group select, .filter-group input {
            padding: 8px 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 13px;
            min-width: 160px;
        }
        .filter-group button {
            background: #2a5298;
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            white-space: nowrap;
        }
        .filter-group button:hover {
            background: #1e3c72;
        }
        .reset-btn {
            background: #6c757d !important;
            text-decoration: none;
            padding: 8px 20px;
            border-radius: 6px;
            color: white;
            font-size: 13px;
            white-space: nowrap;
            display: inline-block;
            text-align: center;
        }
        .reset-btn:hover {
            background: #5a6268 !important;
        }
        .info-section {
            margin-bottom: 25px;
        }
        .info-title {
            font-size: 18px;
            font-weight: bold;
            color: #2a5298;
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid #2a5298;
        }
        .count-badge {
            background: #2a5298;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 14px;
            margin-left: 15px;
        }
        .text-list {
            background: #f9f9f9;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px 20px;
        }
        .list-item {
            padding: 8px 0;
            border-bottom: 1px dashed #eee;
        }
        .list-item:last-child {
            border-bottom: none;
        }
        .item-sno {
            display: inline-block;
            width: 40px;
            font-weight: bold;
            color: #2a5298;
        }
        .item-name {
            display: inline-block;
            width: 280px;
            font-weight: bold;
        }
        .item-date {
            display: inline-block;
            color: #666;
            font-size: 13px;
        }
        .item-type {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
            margin-left: 10px;
        }
        .item-company {
            display: inline-block;
            color: #666;
            font-size: 12px;
            margin-left: 15px;
        }
        .type-internship {
            background: #17a2b8;
            color: white;
        }
        .type-placement {
            background: #28a745;
            color: white;
        }
        .type-offer {
            background: #fd7e14;
            color: white;
        }
        .type-accepted {
            background: #28a745;
            color: white;
        }
        .type-rejected {
            background: #dc3545;
            color: white;
        }
        .type-pending {
            background: #ffaa44;
            color: #333;
        }
        .type-assessment {
            background: #6f42c1;
            color: white;
        }
        .type-notification {
            background: #17a2b8;
            color: white;
        }
        .btn-back {
            background: #6c757d;
            color: white;
            padding: 8px 20px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            margin-bottom: 20px;
        }
        .btn-back:hover {
            background: #5a6268;
        }
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        .student-info {
            background: #e8f0fe;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #2a5298;
        }
        .student-info h3 {
            margin: 0 0 10px 0;
            color: #2a5298;
        }
        @media (max-width: 1200px) {
            .filter-form {
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">
  <a href="dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="view_internships.php"><i class="fa fa-briefcase"></i> Internships</a>
    <a href="view_placement.php"><i class="fa fa-building"></i> Placements</a>
    <a href="my_applications.php"><i class="fa fa-file"></i> My Applications</a>
    <a href="my_schedules.php"><i class="fa fa-calendar-alt"></i> My Schedules</a>
    <a href="view_offer_letters.php"><i class="fa fa-envelope"></i> Offer Letters</a>
    <a href="student_report.php"><i class="fa fa-chart-line"></i>  student Reports</a>
    
    
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">
    <div class="navbar">
        <i class="fa fa-chart-pie"></i> Student Report 
    </div>

    <a href="admin_dashboard.php" class="btn-back">
        <i class="fa fa-arrow-left"></i> Back to Dashboard
    </a>

    <div class="report-container">
        <!-- Search Filters -->
        <div class="filter-box">
            <form method="GET" action="" class="filter-form">
                <div class="filter-group">
                    <label><i class="fa fa-user"></i>  Select Student</label>
                    <select name="student_id">
                        <option value="">-- All Students --</option>
                        <?php foreach($allStudents as $student): ?>
                            <option value="<?= $student['id']; ?>" <?= ($selected_student_id == $student['id']) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($student['name']); ?> (<?= htmlspecialchars($student['qualification']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label><i class="fa fa-filter"></i>  Report Type</label>
                    <select name="report_type">
                        <option value="">-- All Reports --</option>
                        <option value="applied_internship" <?= ($report_type == 'applied_internship') ? 'selected' : ''; ?>>Applied Internship</option>
                        <option value="applied_placement" <?= ($report_type == 'applied_placement') ? 'selected' : ''; ?>>Applied Placement</option>
                        <option value="received_offer" <?= ($report_type == 'received_offer') ? 'selected' : ''; ?>>Received Offer</option>
                        <option value="received_assessment" <?= ($report_type == 'received_assessment') ? 'selected' : ''; ?>>Received Assessment</option>
                        <option value="notifications" <?= ($report_type == 'notifications') ? 'selected' : ''; ?>>Notifications</option>
                        <option value="rejected_internship" <?= ($report_type == 'rejected_internship') ? 'selected' : ''; ?>>Rejected Internship</option>
                        <option value="rejected_placement" <?= ($report_type == 'rejected_placement') ? 'selected' : ''; ?>>Rejected Placement</option>
                        <option value="selected_internship" <?= ($report_type == 'selected_internship') ? 'selected' : ''; ?>>Selected Internship</option>
                        <option value="selected_placement" <?= ($report_type == 'selected_placement') ? 'selected' : ''; ?>>Selected Placement</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label><i class="fa fa-calendar"></i> Start Date</label>
                    <input type="date" name="start_date" value="<?= $start_date; ?>">
                </div>

                <div class="filter-group">
                    <label><i class="fa fa-calendar"></i> End Date</label>
                    <input type="date" name="end_date" value="<?= $end_date; ?>">
                </div>

                <div class="filter-group">
                    <label>&nbsp;</label>
                    <button type="submit"><i class="fa fa-search"></i> Search</button>
                </div>

                
            </form>
        </div>

        <?php if(!empty($selected_student_id)): 
            $stmt = $db->prepare("SELECT name, email, qualification, skills, experience, location FROM students WHERE id = ?");
            $stmt->execute([$selected_student_id]);
            $student_info = $stmt->fetch(PDO::FETCH_ASSOC);
        ?>
            <div class="student-info">
                <h3><i class="fa fa-user-graduate"></i> <?= htmlspecialchars($student_info['name']); ?></h3>
                <p><i class="fa fa-envelope"></i> <?= htmlspecialchars($student_info['email']); ?> | 
                   <i class="fa fa-graduation-cap"></i> <?= htmlspecialchars($student_info['qualification']); ?> |
                   <i class="fa fa-calendar"></i> <?= date('d-m-Y', strtotime($start_date)); ?> to <?= date('d-m-Y', strtotime($end_date)); ?></p>
            </div>

            <!-- 1. Applied Internship -->
            <?php if($report_type == '' || $report_type == 'applied_internship'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-briefcase"></i> Applied Internship
                    <span class="count-badge"><?= count($applied_internship); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($applied_internship) > 0): ?>
                        <?php $i = 1; foreach($applied_internship as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['opportunity_title']); ?></span>
                                <span class="item-type <?= ($item['status'] == 'Approved') ? 'type-accepted' : (($item['status'] == 'Rejected') ? 'type-rejected' : 'type-pending'); ?>">
                                    <?= $item['status'] ?? 'Pending'; ?>
                                </span>
                                <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['applied_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- 2. Applied Placement -->
            <?php if($report_type == '' || $report_type == 'applied_placement'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-briefcase"></i> Applied Placement
                    <span class="count-badge"><?= count($applied_placement); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($applied_placement) > 0): ?>
                        <?php $i = 1; foreach($applied_placement as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['opportunity_title']); ?></span>
                                <span class="item-type type-placement">Applied</span>
                                <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['applied_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- 3. Received Offer -->
            <?php if($report_type == '' || $report_type == 'received_offer'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-envelope"></i> Received Offer
                    <span class="count-badge"><?= count($received_offer); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($received_offer) > 0): ?>
                        <?php $i = 1; foreach($received_offer as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['opportunity_title']); ?></span>
                                <span class="item-type <?= ($item['status'] == 'Accepted') ? 'type-accepted' : (($item['status'] == 'Rejected') ? 'type-rejected' : 'type-offer'); ?>">
                                    <?= $item['status'] ?? 'Pending'; ?>
                                </span>
                                <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['created_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- 4. Received Assessment -->
            <?php if($report_type == '' || $report_type == 'received_assessment'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-file-alt"></i> Received Assessment
                    <span class="count-badge"><?= count($received_assessment); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($received_assessment) > 0): ?>
                        <?php $i = 1; foreach($received_assessment as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['opportunity_title']); ?></span>
                                <span class="item-type type-assessment">Assessment</span>
                                <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['created_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- 5. Notifications -->
            <?php if($report_type == '' || $report_type == 'notifications'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-bell"></i> Notifications
                    <span class="count-badge"><?= count($notifications); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($notifications) > 0): ?>
                        <?php $i = 1; foreach($notifications as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['title']); ?></span>
                                <span class="item-type type-notification"><?= ucfirst($item['type']); ?></span>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['created_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- 6. Rejected Internship -->
            <?php if($report_type == '' || $report_type == 'rejected_internship'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-times-circle"></i> Rejected Internship
                    <span class="count-badge"><?= count($rejected_internship); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($rejected_internship) > 0): ?>
                        <?php $i = 1; foreach($rejected_internship as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['opportunity_title']); ?></span>
                                <span class="item-type type-rejected">Rejected</span>
                                <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['applied_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- 7. Rejected Placement -->
            <?php if($report_type == '' || $report_type == 'rejected_placement'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-times-circle"></i> Rejected Placement
                    <span class="count-badge"><?= count($rejected_placement); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($rejected_placement) > 0): ?>
                        <?php $i = 1; foreach($rejected_placement as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['opportunity_title']); ?></span>
                                <span class="item-type type-pending">Applied</span>
                                <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['applied_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- 8. Selected Internship -->
            <?php if($report_type == '' || $report_type == 'selected_internship'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-check-circle"></i> Selected Internship
                    <span class="count-badge"><?= count($selected_internship); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($selected_internship) > 0): ?>
                        <?php $i = 1; foreach($selected_internship as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['opportunity_title']); ?></span>
                                <span class="item-type type-accepted">Selected</span>
                                <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['applied_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- 9. Selected Placement -->
            <?php if($report_type == '' || $report_type == 'selected_placement'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-check-circle"></i> Selected Placement
                    <span class="count-badge"><?= count($selected_placement); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($selected_placement) > 0): ?>
                        <?php $i = 1; foreach($selected_placement as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['opportunity_title']); ?></span>
                                <span class="item-type type-accepted">Selected</span>
                                <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['applied_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

        <?php elseif($selected_student_id == ""): ?>
            <div class="empty-state">
                <i class="fa fa-info-circle" style="font-size: 48px;"></i>
                <p style="margin-top: 15px;">Please select a student from the dropdown above to view the report.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>