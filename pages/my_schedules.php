<?php
session_start();
include "../config/db.php";

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'student') {
    header("Location: login.php");
    exit;
}

$db = (new Database())->connect();
$student_id = $_SESSION['user']['id'];

// Get pending assessments
$stmt = $db->prepare("
    SELECT 
        a.*,
        c.company_name,
        (SELECT COUNT(*) FROM assessment_questions WHERE assessment_id = a.id) as total_questions
    FROM assessments a
    JOIN companies c ON a.company_id = c.id
    WHERE a.student_id = ? AND a.status = 'pending'
    ORDER BY a.created_at DESC
");
$stmt->execute([$student_id]);
$pendingAssessments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get completed assessments
$stmt = $db->prepare("
    SELECT 
        a.*,
        c.company_name,
        (SELECT COUNT(*) FROM assessment_questions WHERE assessment_id = a.id) as total_questions
    FROM assessments a
    JOIN companies c ON a.company_id = c.id
    WHERE a.student_id = ? AND a.status = 'completed'
    ORDER BY a.completed_at DESC
");
$stmt->execute([$student_id]);
$completedAssessments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get upcoming interviews
$stmt = $db->prepare("
    SELECT 
        i.*,
        c.company_name,
        CASE 
            WHEN i.placement_id IS NOT NULL THEN p.title
            WHEN i.internship_id IS NOT NULL THEN inr.title
            ELSE 'N/A'
        END as opportunity_title
    FROM interview_schedules i
    JOIN companies c ON i.company_id = c.id
    LEFT JOIN placements p ON i.placement_id = p.id
    LEFT JOIN internships inr ON i.internship_id = inr.id
    WHERE i.student_id = ? AND i.interview_date >= CURDATE() AND i.student_response = 'pending'
    ORDER BY i.interview_date ASC, i.interview_time ASC
");
$stmt->execute([$student_id]);
$upcomingInterviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get past interviews
$stmt = $db->prepare("
    SELECT 
        i.*,
        c.company_name,
        CASE 
            WHEN i.placement_id IS NOT NULL THEN p.title
            WHEN i.internship_id IS NOT NULL THEN inr.title
            ELSE 'N/A'
        END as opportunity_title
    FROM interview_schedules i
    JOIN companies c ON i.company_id = c.id
    LEFT JOIN placements p ON i.placement_id = p.id
    LEFT JOIN internships inr ON i.internship_id = inr.id
    WHERE i.student_id = ? AND (i.interview_date < CURDATE() OR i.student_response != 'pending')
    ORDER BY i.interview_date DESC
");
$stmt->execute([$student_id]);
$pastInterviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle interview response
if(isset($_GET['respond']) && isset($_GET['id']) && isset($_GET['response'])) {
    $id = $_GET['id'];
    $response = $_GET['response'];
    
    $stmt = $db->prepare("UPDATE interview_schedules SET student_response = ? WHERE id = ? AND student_id = ?");
    $stmt->execute([$response, $id, $student_id]);
    
    header("Location: my_schedules.php?msg=" . urlencode("You have " . strtolower($response) . " the interview invitation."));
    exit;
}

$msg = isset($_GET['msg']) ? urldecode($_GET['msg']) : '';
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Assessments & Interviews</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .main { margin-left: 250px; padding: 20px; }
        .navbar { background: #1e3c72; color: white; padding: 15px 20px; font-size: 18px; border-radius: 8px; margin-bottom: 20px; }
        
        .section {
            background: white;
            border-radius: 12px;
            margin-bottom: 25px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .section-header {
            background: #2a5298;
            color: white;
            padding: 15px 20px;
            font-size: 18px;
            font-weight: bold;
        }
        .section-header i { margin-right: 10px; }
        
        .card {
            padding: 20px;
            margin: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 5px solid #2a5298;
            transition: all 0.3s;
        }
        .card:hover { box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .card.assessment-pending { border-left-color: #ffaa44; }
        .card.assessment-completed { border-left-color: #28a745; }
        .card.interview-upcoming { border-left-color: #fd7e14; }
        .card.interview-past { border-left-color: #6c757d; opacity: 0.8; }
        
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-pending { background: #ffaa44; color: #333; }
        .badge-completed { background: #28a745; color: white; }
        .badge-upcoming { background: #fd7e14; color: white; }
        .badge-passed { background: #28a745; color: white; }
        .badge-failed { background: #dc3545; color: white; }
        
        .btn-start {
            background: #28a745;
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-top: 10px;
        }
        .btn-accept {
            background: #28a745;
            color: white;
            padding: 6px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-right: 10px;
        }
        .btn-reject {
            background: #dc3545;
            color: white;
            padding: 6px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-view {
            background: #17a2b8;
            color: white;
            padding: 6px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .company-name { color: #2a5298; font-weight: bold; }
        .score { font-size: 20px; font-weight: bold; }
        .score-pass { color: #28a745; }
        .score-fail { color: #dc3545; }
        .message-success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        .detail-row {
            margin: 8px 0;
        }
        .detail-label {
            font-weight: bold;
            display: inline-block;
            min-width: 120px;
        }
        .sidebar a i { margin-right: 10px; }
        
        @media (max-width: 768px) {
            .main { margin-left: 0; padding: 10px; }
        }
    </style>
</head>

<body>

<div class="sidebar">
    <a href="dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="view_internships.php"><i class="fa fa-briefcase"></i> Internships</a>
    <a href="view_placement.php"><i class="fa fa-building"></i> Placements</a>
    <a href="my_applications.php"><i class="fa fa-file"></i> My Applications</a>
    <a href="view_offer_letters.php"><i class="fa fa-envelope"></i> Offer Letters</a>
    <a href="my_schedules.php"><i class="fa fa-calendar-alt"></i> My Schedules</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">
    <div class="navbar">
        <i class="fa fa-calendar-alt"></i> My Assessments 
    </div>

    <?php if($msg): ?>
        <div class="message-success"><?= $msg; ?></div>
    <?php endif; ?>

    <!-- PENDING ASSESSMENTS SECTION -->
    <div class="section">
        <div class="section-header">
            <i class="fa fa-file-alt"></i> Pending Assessments
            <span style="float: right; font-size: 14px;">Total: <?= count($pendingAssessments); ?></span>
        </div>
        
        <?php if(count($pendingAssessments) > 0): ?>
            <?php foreach($pendingAssessments as $assessment): ?>
                <div class="card assessment-pending">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                        <h3><i class="fa fa-file-alt"></i> <?= htmlspecialchars($assessment['title']); ?></h3>
                        <span class="badge badge-pending"><i class="fa fa-clock"></i> Pending</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Company:</span>
                        <span class="company-name"><?= htmlspecialchars($assessment['company_name']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Description:</span>
                        <?= nl2br(htmlspecialchars($assessment['description'])); ?>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Total Questions:</span>
                        <?= $assessment['total_questions']; ?> questions
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Passing Marks:</span>
                        70% (<?= ceil($assessment['total_questions'] * 0.7); ?> correct answers)
                    </div>
                    <a href="start_assessment.php?id=<?= $assessment['id']; ?>" class="btn-start">
                        <i class="fa fa-play"></i> Start Assessment
                    </a>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fa fa-check-circle" style="font-size: 48px; color: #28a745;"></i>
                <p>No pending assessments.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- UPCOMING INTERVIEWS SECTION -->
   
    <!-- COMPLETED ASSESSMENTS SECTION -->
    <div class="section">
        <div class="section-header">
            <i class="fa fa-history"></i> Completed Assessments
            <span style="float: right; font-size: 14px;">Total: <?= count($completedAssessments); ?></span>
        </div>
        
        <?php if(count($completedAssessments) > 0): ?>
            <?php foreach($completedAssessments as $assessment): 
                $passed = $assessment['percentage'] >= 70;
            ?>
                <div class="card assessment-completed">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                        <h3><i class="fa fa-file-alt"></i> <?= htmlspecialchars($assessment['title']); ?></h3>
                        <span class="badge badge-completed"><i class="fa fa-check"></i> Completed</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Company:</span>
                        <span class="company-name"><?= htmlspecialchars($assessment['company_name']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Completed On:</span>
                        <?= date('d-m-Y H:i', strtotime($assessment['completed_at'])); ?>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Score:</span>
                        <span class="score <?= $passed ? 'score-pass' : 'score-fail'; ?>">
                            <?= $assessment['score']; ?> / <?= $assessment['total_questions']; ?>
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Percentage:</span>
                        <span class="score <?= $passed ? 'score-pass' : 'score-fail'; ?>">
                            <?= $assessment['percentage']; ?>%
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Result:</span>
                        <?php if($passed): ?>
                            <span class="badge badge-passed"><i class="fa fa-trophy"></i> Passed - Offer Letter Generated</span>
                        <?php else: ?>
                            <span class="badge badge-failed"><i class="fa fa-times-circle"></i> Failed (Need 70%)</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fa fa-file-alt" style="font-size: 48px; color: #ccc;"></i>
                <p>No completed assessments.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- PAST INTERVIEWS SECTION -->


</body>
</html>