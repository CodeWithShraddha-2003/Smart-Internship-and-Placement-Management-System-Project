<?php
session_start();

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'company') {
    header("Location: login.php");
    exit;
}

include "../config/db.php";

$db = (new Database())->connect();

// Get filter values
$selected_company_id = isset($_GET['company_id']) ? $_GET['company_id'] : '';
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Get all companies for dropdown
$stmt = $db->prepare("SELECT id, company_name, status FROM companies ORDER BY company_name");
$stmt->execute();
$allCompanies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize data arrays
$internship_list = [];
$placement_list = [];
$offer_letter_list = [];
$accepted_offer_list = [];
$rejected_offer_list = [];
$internship_applicants = [];
$placement_applicants = [];
$rejected_internship_applicants = [];
$rejected_placement_applicants = [];
$latest_posts = [];
$assessment_list = [];

// Build company condition for queries
$company_condition = "";
$params = [];

if(!empty($selected_company_id) && $selected_company_id != 'all') {
    $company_condition = " AND i.company_id = ?";
    $params[] = $selected_company_id;
}

// Get data based on report type
if($selected_company_id != '' && $selected_company_id != 'all') {
    // Get Latest Posts (combining internships and placements)
    if($report_type == 'latest' || $report_type == '') {
        $sql = "SELECT id, title, 'Internship' as type, created_at, company_id 
                FROM internships 
                WHERE DATE(created_at) BETWEEN ? AND ? $company_condition 
                ORDER BY created_at DESC LIMIT 20";
        $stmt = $db->prepare($sql);
        $stmt->execute(array_merge([$start_date, $end_date], $params));
        $latest_internships = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $sql = "SELECT id, title, 'Placement' as type, created_at, company_id 
                FROM placements 
                WHERE DATE(created_at) BETWEEN ? AND ? $company_condition 
                ORDER BY created_at DESC LIMIT 20";
        $stmt = $db->prepare($sql);
        $stmt->execute(array_merge([$start_date, $end_date], $params));
        $latest_placements = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $latest_posts = array_merge($latest_internships, $latest_placements);
        usort($latest_posts, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
    }
    
    // Get Internship Posts
    if($report_type == 'internship' || $report_type == '') {
        $sql = "SELECT id, title, created_at FROM internships WHERE DATE(created_at) BETWEEN ? AND ? AND company_id = ? ORDER BY created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date, $selected_company_id]);
        $internship_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get Placement Posts
    if($report_type == 'placement' || $report_type == '') {
        $sql = "SELECT id, title, created_at FROM placements WHERE DATE(created_at) BETWEEN ? AND ? AND company_id = ? ORDER BY created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date, $selected_company_id]);
        $placement_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get All Offer Letters
    if($report_type == 'offer' || $report_type == '') {
        $sql = "SELECT ol.id, s.name as student_name, ol.created_at, ol.response
                FROM offer_letters ol
                JOIN students s ON ol.student_id = s.id
                WHERE DATE(ol.created_at) BETWEEN ? AND ? AND ol.company_id = ?
                ORDER BY ol.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date, $selected_company_id]);
        $offer_letter_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get Accepted Offer Letters
    if($report_type == 'accepted_offer' || $report_type == '') {
        $sql = "SELECT ol.id, s.name as student_name, ol.created_at, ol.response
                FROM offer_letters ol
                JOIN students s ON ol.student_id = s.id
                WHERE ol.response = 'Accepted' AND DATE(ol.created_at) BETWEEN ? AND ? AND ol.company_id = ?
                ORDER BY ol.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date, $selected_company_id]);
        $accepted_offer_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get Rejected Offer Letters
    if($report_type == 'rejected_offer' || $report_type == '') {
        $sql = "SELECT ol.id, s.name as student_name, ol.created_at, ol.response
                FROM offer_letters ol
                JOIN students s ON ol.student_id = s.id
                WHERE ol.response = 'Rejected' AND DATE(ol.created_at) BETWEEN ? AND ? AND ol.company_id = ?
                ORDER BY ol.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date, $selected_company_id]);
        $rejected_offer_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get Internship Applicants
    if($report_type == 'internship_applicant' || $report_type == '') {
        $sql = "SELECT DISTINCT s.id, s.name, a.applied_at, a.status
                FROM applications a
                JOIN students s ON a.student_id = s.id
                JOIN internships i ON a.internship_id = i.id
                WHERE DATE(a.applied_at) BETWEEN ? AND ? AND i.company_id = ?
                ORDER BY a.applied_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date, $selected_company_id]);
        $internship_applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get Rejected Internship Applicants (status = 'Rejected')
    if($report_type == 'rejected_internship_applicant' || $report_type == '') {
        $sql = "SELECT DISTINCT s.id, s.name, a.applied_at, a.status
                FROM applications a
                JOIN students s ON a.student_id = s.id
                JOIN internships i ON a.internship_id = i.id
                WHERE a.status = 'Rejected' AND DATE(a.applied_at) BETWEEN ? AND ? AND i.company_id = ?
                ORDER BY a.applied_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date, $selected_company_id]);
        $rejected_internship_applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get Placement Applicants
    if($report_type == 'placement_applicant' || $report_type == '') {
        $sql = "SELECT DISTINCT s.id, s.name, pa.applied_at
                FROM placement_applications pa
                JOIN students s ON pa.student_id = s.id
                JOIN placements p ON pa.placement_id = p.id
                WHERE DATE(pa.applied_at) BETWEEN ? AND ? AND p.company_id = ?
                ORDER BY pa.applied_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date, $selected_company_id]);
        $placement_applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get Rejected Placement Applicants (status column doesn't exist, so show all as pending)
    if($report_type == 'rejected_placement_applicant' || $report_type == '') {
        $sql = "SELECT DISTINCT s.id, s.name, pa.applied_at, 'Applied' as status
                FROM placement_applications pa
                JOIN students s ON pa.student_id = s.id
                JOIN placements p ON pa.placement_id = p.id
                WHERE DATE(pa.applied_at) BETWEEN ? AND ? AND p.company_id = ?
                ORDER BY pa.applied_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date, $selected_company_id]);
        $rejected_placement_applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get Assessment Tests
    if($report_type == 'assessment' || $report_type == '') {
        $sql = "SELECT ass.*, s.name as student_name, 
                       CASE 
                           WHEN ass.internship_id IS NOT NULL THEN i.title
                           WHEN ass.placement_id IS NOT NULL THEN p.title
                           ELSE 'N/A'
                       END as opportunity_title
                FROM assessments ass
                JOIN students s ON ass.student_id = s.id
                LEFT JOIN internships i ON ass.internship_id = i.id
                LEFT JOIN placements p ON ass.placement_id = p.id
                WHERE DATE(ass.created_at) BETWEEN ? AND ? AND ass.company_id = ?
                ORDER BY ass.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date, $selected_company_id]);
        $assessment_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} elseif($selected_company_id == 'all') {
    // Get Latest Posts for ALL companies
    if($report_type == 'latest' || $report_type == '') {
        $sql = "SELECT i.id, i.title, 'Internship' as type, i.created_at, c.company_name 
                FROM internships i
                JOIN companies c ON i.company_id = c.id
                WHERE DATE(i.created_at) BETWEEN ? AND ? 
                ORDER BY i.created_at DESC LIMIT 20";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date]);
        $latest_internships = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $sql = "SELECT p.id, p.title, 'Placement' as type, p.created_at, c.company_name 
                FROM placements p
                JOIN companies c ON p.company_id = c.id
                WHERE DATE(p.created_at) BETWEEN ? AND ? 
                ORDER BY p.created_at DESC LIMIT 20";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date]);
        $latest_placements = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $latest_posts = array_merge($latest_internships, $latest_placements);
        usort($latest_posts, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
    }
    
    // Get Internship Posts for ALL companies
    if($report_type == 'internship' || $report_type == '') {
        $sql = "SELECT i.id, i.title, i.created_at, c.company_name 
                FROM internships i
                JOIN companies c ON i.company_id = c.id
                WHERE DATE(i.created_at) BETWEEN ? AND ? 
                ORDER BY i.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date]);
        $internship_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get Placement Posts for ALL companies
    if($report_type == 'placement' || $report_type == '') {
        $sql = "SELECT p.id, p.title, p.created_at, c.company_name 
                FROM placements p
                JOIN companies c ON p.company_id = c.id
                WHERE DATE(p.created_at) BETWEEN ? AND ? 
                ORDER BY p.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date]);
        $placement_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get All Offer Letters for ALL companies
    if($report_type == 'offer' || $report_type == '') {
        $sql = "SELECT ol.id, s.name as student_name, ol.created_at, ol.response, c.company_name 
                FROM offer_letters ol
                JOIN students s ON ol.student_id = s.id
                JOIN companies c ON ol.company_id = c.id
                WHERE DATE(ol.created_at) BETWEEN ? AND ? 
                ORDER BY ol.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date]);
        $offer_letter_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get Accepted Offer Letters for ALL companies
    if($report_type == 'accepted_offer' || $report_type == '') {
        $sql = "SELECT ol.id, s.name as student_name, ol.created_at, ol.response, c.company_name 
                FROM offer_letters ol
                JOIN students s ON ol.student_id = s.id
                JOIN companies c ON ol.company_id = c.id
                WHERE ol.response = 'Accepted' AND DATE(ol.created_at) BETWEEN ? AND ? 
                ORDER BY ol.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date]);
        $accepted_offer_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get Rejected Offer Letters for ALL companies
    if($report_type == 'rejected_offer' || $report_type == '') {
        $sql = "SELECT ol.id, s.name as student_name, ol.created_at, ol.response, c.company_name 
                FROM offer_letters ol
                JOIN students s ON ol.student_id = s.id
                JOIN companies c ON ol.company_id = c.id
                WHERE ol.response = 'Rejected' AND DATE(ol.created_at) BETWEEN ? AND ? 
                ORDER BY ol.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date]);
        $rejected_offer_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get Internship Applicants for ALL companies
    if($report_type == 'internship_applicant' || $report_type == '') {
        $sql = "SELECT DISTINCT s.id, s.name, a.applied_at, c.company_name, a.status
                FROM applications a
                JOIN students s ON a.student_id = s.id
                JOIN internships i ON a.internship_id = i.id
                JOIN companies c ON i.company_id = c.id
                WHERE DATE(a.applied_at) BETWEEN ? AND ? 
                ORDER BY a.applied_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date]);
        $internship_applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get Rejected Internship Applicants for ALL companies
    if($report_type == 'rejected_internship_applicant' || $report_type == '') {
        $sql = "SELECT DISTINCT s.id, s.name, a.applied_at, c.company_name, a.status
                FROM applications a
                JOIN students s ON a.student_id = s.id
                JOIN internships i ON a.internship_id = i.id
                JOIN companies c ON i.company_id = c.id
                WHERE a.status = 'Rejected' AND DATE(a.applied_at) BETWEEN ? AND ? 
                ORDER BY a.applied_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date]);
        $rejected_internship_applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get Placement Applicants for ALL companies
    if($report_type == 'placement_applicant' || $report_type == '') {
        $sql = "SELECT DISTINCT s.id, s.name, pa.applied_at, c.company_name
                FROM placement_applications pa
                JOIN students s ON pa.student_id = s.id
                JOIN placements p ON pa.placement_id = p.id
                JOIN companies c ON p.company_id = c.id
                WHERE DATE(pa.applied_at) BETWEEN ? AND ? 
                ORDER BY pa.applied_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date]);
        $placement_applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get Rejected Placement Applicants for ALL companies
    if($report_type == 'rejected_placement_applicant' || $report_type == '') {
        $sql = "SELECT DISTINCT s.id, s.name, pa.applied_at, c.company_name, 'Applied' as status
                FROM placement_applications pa
                JOIN students s ON pa.student_id = s.id
                JOIN placements p ON pa.placement_id = p.id
                JOIN companies c ON p.company_id = c.id
                WHERE DATE(pa.applied_at) BETWEEN ? AND ? 
                ORDER BY pa.applied_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date]);
        $rejected_placement_applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get Assessment Tests for ALL companies
    if($report_type == 'assessment' || $report_type == '') {
        $sql = "SELECT ass.*, s.name as student_name, c.company_name,
                       CASE 
                           WHEN ass.internship_id IS NOT NULL THEN i.title
                           WHEN ass.placement_id IS NOT NULL THEN p.title
                           ELSE 'N/A'
                       END as opportunity_title
                FROM assessments ass
                JOIN students s ON ass.student_id = s.id
                JOIN companies c ON ass.company_id = c.id
                LEFT JOIN internships i ON ass.internship_id = i.id
                LEFT JOIN placements p ON ass.placement_id = p.id
                WHERE DATE(ass.created_at) BETWEEN ? AND ? 
                ORDER BY ass.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$start_date, $end_date]);
        $assessment_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard Report - Admin</title>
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
            min-width: 130px;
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
            width: 250px;
            font-weight: bold;
        }
        .item-date {
            display: inline-block;
            color: #666;
            font-size: 13px;
        }
        .item-type {
            display: inline-block;
            padding: 2px 8px;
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
        .type-assessment {
            background: #6f42c1;
            color: white;
        }
        .type-pending {
            background: #ffaa44;
            color: #333;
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
        .company-info {
            background: #e8f0fe;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #2a5298;
        }
        .company-info h3 {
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
    <a href="company_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
   
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
    <a href="report.php"><i class="fa fa-chart-line"></i>  Company Reports</a>
</div>

<div class="main">
    <div class="navbar">
        <i class="fa fa-chart-pie"></i> company Report 
    </div>

    <a href="admin_dashboard.php" class="btn-back">
        <i class="fa fa-arrow-left"></i> Back to Dashboard
    </a>

    <div class="report-container">
        <!-- Search Filters - One Single Line -->
        <div class="filter-box">
            <form method="GET" action="" class="filter-form">
                <div class="filter-group">
                    <label><i class="fa fa-building"></i> Company</label>
                    <select name="company_id">
                        <option value="">-- Select --</option>
                        <option value="all" <?= ($selected_company_id == 'all') ? 'selected' : ''; ?>>All Companies</option>
                        <?php foreach($allCompanies as $company): ?>
                            <option value="<?= $company['id']; ?>" <?= ($selected_company_id == $company['id']) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($company['company_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label><i class="fa fa-filter"></i> Report Type</label>
                    <select name="report_type">
                        <option value="">-- All --</option>
                        <option value="latest" <?= ($report_type == 'latest') ? 'selected' : ''; ?>>Latest Posts</option>
                        <option value="internship" <?= ($report_type == 'internship') ? 'selected' : ''; ?>>Internships</option>
                        <option value="placement" <?= ($report_type == 'placement') ? 'selected' : ''; ?>>Placements</option>
                        <option value="accepted_offer" <?= ($report_type == 'accepted_offer') ? 'selected' : ''; ?>>Accepted Offers</option>
                        <option value="rejected_offer" <?= ($report_type == 'rejected_offer') ? 'selected' : ''; ?>>Rejected Offers</option>
                        <option value="internship_applicant" <?= ($report_type == 'internship_applicant') ? 'selected' : ''; ?>>Internship Applicants</option>
                        <option value="placement_applicant" <?= ($report_type == 'placement_applicant') ? 'selected' : ''; ?>>Placement Applicants</option>
                        <option value="rejected_placement_applicant" <?= ($report_type == 'rejected_placement_applicant') ? 'selected' : ''; ?>>Rejected Placement Applicants</option>
                         <option value="rejected_internship_applicant" <?= ($report_type == 'rejected_internship_applicant') ? 'selected' : ''; ?>>Rejected internship Applicants</option>

                        <option value="assessment" <?= ($report_type == 'assessment') ? 'selected' : ''; ?>>Assessments</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label><i class="fa fa-calendar"></i> Start</label>
                    <input type="date" name="start_date" value="<?= $start_date; ?>">
                </div>

                <div class="filter-group">
                    <label><i class="fa fa-calendar"></i> End</label>
                    <input type="date" name="end_date" value="<?= $end_date; ?>">
                </div>

                <div class="filter-group">
                    <label>&nbsp;</label>
                    <button type="submit"><i class="fa fa-search"></i> Search</button>
                </div>

                
            </form>
        </div>

        <?php if(!empty($selected_company_id) && $selected_company_id != ''): 
            $company_display_name = ($selected_company_id == 'all') ? 'All Companies' : '';
            if($selected_company_id != 'all' && $selected_company_id != '') {
                $stmt = $db->prepare("SELECT company_name FROM companies WHERE id = ?");
                $stmt->execute([$selected_company_id]);
                $company_display_name = $stmt->fetchColumn();
            }
        ?>
            <div class="company-info">
                <h3><i class="fa fa-building"></i> <?= htmlspecialchars($company_display_name ?: 'Selected Company'); ?></h3>
                <p><i class="fa fa-calendar"></i> <?= date('d-m-Y', strtotime($start_date)); ?> to <?= date('d-m-Y', strtotime($end_date)); ?></p>
            </div>

            <!-- Latest Posts Section -->
            <?php if($report_type == '' || $report_type == 'latest'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-clock"></i> Latest Posts
                    <span class="count-badge"><?= count($latest_posts); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($latest_posts) > 0): ?>
                        <?php $i = 1; foreach($latest_posts as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['title']); ?></span>
                                <span class="item-type <?= ($item['type'] == 'Internship') ? 'type-internship' : 'type-placement'; ?>">
                                    <?= $item['type']; ?>
                                </span>
                                <?php if(isset($item['company_name'])): ?>
                                    <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <?php endif; ?>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['created_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state" style="padding: 20px;">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Posted Internships -->
            <?php if($report_type == '' || $report_type == 'internship'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-briefcase"></i> Internships
                    <span class="count-badge"><?= count($internship_list); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($internship_list) > 0): ?>
                        <?php $i = 1; foreach($internship_list as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['title']); ?></span>
                                <?php if(isset($item['company_name'])): ?>
                                    <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <?php endif; ?>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['created_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state" style="padding: 20px;">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Posted Placements -->
            <?php if($report_type == '' || $report_type == 'placement'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-briefcase"></i> Placements
                    <span class="count-badge"><?= count($placement_list); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($placement_list) > 0): ?>
                        <?php $i = 1; foreach($placement_list as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['title']); ?></span>
                                <?php if(isset($item['company_name'])): ?>
                                    <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <?php endif; ?>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['created_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state" style="padding: 20px;">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- All Offer Letters -->
            <?php if($report_type == '' || $report_type == 'offer'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-envelope"></i> Offer Letters
                    <span class="count-badge"><?= count($offer_letter_list); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($offer_letter_list) > 0): ?>
                        <?php $i = 1; foreach($offer_letter_list as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['student_name']); ?></span>
                                <span class="item-type <?= ($item['response'] == 'Accepted') ? 'type-accepted' : (($item['response'] == 'Rejected') ? 'type-rejected' : 'type-offer'); ?>">
                                    <?= $item['response'] ?: 'Pending'; ?>
                                </span>
                                <?php if(isset($item['company_name'])): ?>
                                    <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <?php endif; ?>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['created_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state" style="padding: 20px;">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Accepted Offer Letters -->
            <?php if($report_type == '' || $report_type == 'accepted_offer'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-check-circle"></i> Accepted Offers
                    <span class="count-badge"><?= count($accepted_offer_list); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($accepted_offer_list) > 0): ?>
                        <?php $i = 1; foreach($accepted_offer_list as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['student_name']); ?></span>
                                <span class="item-type type-accepted">Accepted</span>
                                <?php if(isset($item['company_name'])): ?>
                                    <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <?php endif; ?>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['created_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state" style="padding: 20px;">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Rejected Offer Letters -->
            <?php if($report_type == '' || $report_type == 'rejected_offer'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-times-circle"></i> Rejected Offers
                    <span class="count-badge"><?= count($rejected_offer_list); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($rejected_offer_list) > 0): ?>
                        <?php $i = 1; foreach($rejected_offer_list as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['student_name']); ?></span>
                                <span class="item-type type-rejected">Rejected</span>
                                <?php if(isset($item['company_name'])): ?>
                                    <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <?php endif; ?>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['created_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state" style="padding: 20px;">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Internship Applicants -->
            <?php if($report_type == '' || $report_type == 'internship_applicant'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-users"></i> Internship Applicants
                    <span class="count-badge"><?= count($internship_applicants); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($internship_applicants) > 0): ?>
                        <?php $i = 1; foreach($internship_applicants as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['name']); ?></span>
                                <span class="item-type <?= ($item['status'] == 'Approved') ? 'type-accepted' : (($item['status'] == 'Rejected') ? 'type-rejected' : 'type-pending'); ?>">
                                    <?= $item['status'] ?? 'Pending'; ?>
                                </span>
                                <?php if(isset($item['company_name'])): ?>
                                    <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <?php endif; ?>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['applied_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state" style="padding: 20px;">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Rejected Internship Applicants -->
            <?php if($report_type == '' || $report_type == 'rejected_internship_applicant'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-times-circle"></i> Rejected Internship Applicants
                    <span class="count-badge"><?= count($rejected_internship_applicants); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($rejected_internship_applicants) > 0): ?>
                        <?php $i = 1; foreach($rejected_internship_applicants as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['name']); ?></span>
                                <span class="item-type type-rejected">Rejected</span>
                                <?php if(isset($item['company_name'])): ?>
                                    <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <?php endif; ?>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['applied_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state" style="padding: 20px;">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Placement Applicants -->
            <?php if($report_type == '' || $report_type == 'placement_applicant'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-users"></i> Placement Applicants
                    <span class="count-badge"><?= count($placement_applicants); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($placement_applicants) > 0): ?>
                        <?php $i = 1; foreach($placement_applicants as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['name']); ?></span>
                                <span class="item-type type-pending">Applied</span>
                                <?php if(isset($item['company_name'])): ?>
                                    <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <?php endif; ?>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['applied_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state" style="padding: 20px;">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Rejected Placement Applicants -->
            <?php if($report_type == '' || $report_type == 'rejected_placement_applicant'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-times-circle"></i> Rejected Placement Applicants
                    <span class="count-badge"><?= count($rejected_placement_applicants); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($rejected_placement_applicants) > 0): ?>
                        <?php $i = 1; foreach($rejected_placement_applicants as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['name']); ?></span>
                                <span class="item-type type-pending">Applied</span>
                                <?php if(isset($item['company_name'])): ?>
                                    <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <?php endif; ?>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['applied_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state" style="padding: 20px;">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Assessment Tests -->
            <?php if($report_type == '' || $report_type == 'assessment'): ?>
            <div class="info-section">
                <div class="info-title">
                    <i class="fa fa-file-alt"></i> Assessments
                    <span class="count-badge"><?= count($assessment_list); ?></span>
                </div>
                <div class="text-list">
                    <?php if(count($assessment_list) > 0): ?>
                        <?php $i = 1; foreach($assessment_list as $item): ?>
                            <div class="list-item">
                                <span class="item-sno"><?= $i++; ?>.</span>
                                <span class="item-name"><?= htmlspecialchars($item['student_name']); ?></span>
                                <span class="item-type type-assessment">Assessment</span>
                                <?php if(isset($item['company_name'])): ?>
                                    <span class="item-company"><i class="fa fa-building"></i> <?= htmlspecialchars($item['company_name']); ?></span>
                                <?php endif; ?>
                                <span class="item-date"><?= date('d-m-Y', strtotime($item['created_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state" style="padding: 20px;">No data found</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

        <?php elseif($selected_company_id == ""): ?>
            <div class="empty-state">
                <i class="fa fa-info-circle" style="font-size: 48px;"></i>
                <p style="margin-top: 15px;">Please select a company from the dropdown above to view the report.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>