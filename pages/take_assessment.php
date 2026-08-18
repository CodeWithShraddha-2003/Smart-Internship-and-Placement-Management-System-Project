<?php
session_start();
include "../config/db.php";

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'student') {
    header("Location: login.php");
    exit;
}

$db = (new Database())->connect();
$student_id = $_SESSION['user']['id'];

// Get pending assessments for this student
$stmt = $db->prepare("
    SELECT a.*, c.company_name 
    FROM assessments a
    JOIN companies c ON a.company_id = c.id
    WHERE a.student_id = ? AND a.status = 'pending'
    ORDER BY a.created_at DESC
");
$stmt->execute([$student_id]);
$assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get completed assessments
$stmt = $db->prepare("
    SELECT a.*, c.company_name 
    FROM assessments a
    JOIN companies c ON a.company_id = c.id
    WHERE a.student_id = ? AND a.status = 'completed'
    ORDER BY a.completed_at DESC
");
$stmt->execute([$student_id]);
$completedAssessments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$msg = isset($_GET['msg']) ? urldecode($_GET['msg']) : '';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Take Assessment</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .main { margin-left: 250px; padding: 20px; }
        .navbar { background: #1e3c72; color: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .assessment-card { background: white; padding: 20px; margin-bottom: 20px; border-radius: 10px; border-left: 5px solid #17a2b8; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .completed-card { border-left-color: #28a745; background: #f8fff8; }
        .btn-start { background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-view { background: #17a2b8; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; }
        .score-badge { background: #28a745; color: white; padding: 5px 10px; border-radius: 20px; font-size: 12px; display: inline-block; }
        .fail-badge { background: #dc3545; color: white; padding: 5px 10px; border-radius: 20px; font-size: 12px; display: inline-block; }
        .message-success { background: #d4edda; color: #155724; padding: 12px; border-radius: 6px; margin-bottom: 20px; }
        .sidebar a i { margin-right: 10px; }
        .tab-buttons { display: flex; gap: 10px; margin-bottom: 20px; }
        .tab-btn { padding: 10px 20px; background: white; border: 2px solid #2a5298; border-radius: 5px; cursor: pointer; }
        .tab-btn.active { background: #2a5298; color: white; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
    </style>
</head>

<body>

<div class="sidebar">
    <a href="dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="view_internships.php"><i class="fa fa-briefcase"></i> Internships</a>
    <a href="view_placement.php"><i class="fa fa-building"></i> Placements</a>
    <a href="my_applications.php"><i class="fa fa-file"></i> My Applications</a>
    <a href="view_offer_letters.php"><i class="fa fa-envelope"></i> Offer Letters</a>
    <a href="take_assessment.php"><i class="fa fa-file-alt"></i> Assessments</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">
    <div class="navbar"><i class="fa fa-file-alt"></i> My Assessments</div>
    
    <?php if($msg): ?>
        <div class="message-success"><?= $msg; ?></div>
    <?php endif; ?>
    
    <div class="tab-buttons">
        <button class="tab-btn active" onclick="showTab('pending')">Pending Assessments (<?= count($assessments); ?>)</button>
        <button class="tab-btn" onclick="showTab('completed')">Completed Assessments (<?= count($completedAssessments); ?>)</button>
    </div>
    
    <!-- Pending Assessments Tab -->
    <div id="pendingTab" class="tab-content active">
        <?php if(count($assessments) > 0): ?>
            <?php foreach($assessments as $assessment): ?>
                <div class="assessment-card">
                    <h3><i class="fa fa-file-alt"></i> <?= htmlspecialchars($assessment['title']); ?></h3>
                    <p><b>Company:</b> <?= htmlspecialchars($assessment['company_name']); ?></p>
                    <p><b>Description:</b> <?= nl2br(htmlspecialchars($assessment['description'])); ?></p>
                    <p><b>Total Questions:</b> To be answered | <b>Passing Marks:</b> 70%</p>
                    <a href="start_assessment.php?id=<?= $assessment['id']; ?>" class="btn-start"><i class="fa fa-play"></i> Start Assessment</a>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="background: white; padding: 40px; text-align: center; border-radius: 10px;">
                <i class="fa fa-check-circle" style="font-size: 48px; color: #28a745;"></i>
                <p style="margin-top: 15px;">No pending assessments.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Completed Assessments Tab -->
    <div id="completedTab" class="tab-content">
        <?php if(count($completedAssessments) > 0): ?>
            <?php foreach($completedAssessments as $assessment): ?>
                <div class="assessment-card completed-card">
                    <h3><i class="fa fa-check-circle"></i> <?= htmlspecialchars($assessment['title']); ?></h3>
                    <p><b>Company:</b> <?= htmlspecialchars($assessment['company_name']); ?></p>
                    <p><b>Completed On:</b> <?= date('d-m-Y H:i', strtotime($assessment['completed_at'])); ?></p>
                    <p><b>Score:</b> <?= $assessment['score']; ?> / Total Questions</p>
                    <p><b>Percentage:</b> <?= $assessment['percentage']; ?>%</p>
                    <?php if($assessment['percentage'] >= 70): ?>
                        <span class="score-badge"><i class="fa fa-trophy"></i> Passed - Offer Letter Generated</span>
                    <?php else: ?>
                        <span class="fail-badge"><i class="fa fa-times-circle"></i> Failed - Need 70% to pass</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="background: white; padding: 40px; text-align: center; border-radius: 10px;">
                <i class="fa fa-clock" style="font-size: 48px; color: #999;"></i>
                <p style="margin-top: 15px;">No completed assessments yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function showTab(tab) {
    document.getElementById('pendingTab').classList.remove('active');
    document.getElementById('completedTab').classList.remove('active');
    
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    
    if(tab == 'pending') {
        document.getElementById('pendingTab').classList.add('active');
        document.querySelectorAll('.tab-btn')[0].classList.add('active');
    } else {
        document.getElementById('completedTab').classList.add('active');
        document.querySelectorAll('.tab-btn')[1].classList.add('active');
    }
}
</script>

</body>
</html>