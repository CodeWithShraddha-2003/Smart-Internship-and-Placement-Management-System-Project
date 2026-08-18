<?php
session_start();
include "../config/db.php";

if(!isset($_SESSION['user']) || ($_SESSION['user']['role'] != 'admin' && $_SESSION['user']['role'] != 'company')) {
    header("Location: login.php");
    exit;
}
// Check if coming from company history with pre-selected student and opportunity
if(isset($_GET['student_id'])) {
    $pre_selected_student = $_GET['student_id'];
    $pre_selected_placement = isset($_GET['placement_id']) ? $_GET['placement_id'] : null;
    $pre_selected_internship = isset($_GET['internship_id']) ? $_GET['internship_id'] : null;
}

$db = (new Database())->connect();
$user_role = $_SESSION['user']['role'];
$company_id = $_SESSION['user']['id'];
$company_name = $_SESSION['user']['name'];

// Get all students
$stmt = $db->prepare("SELECT id, name, email, qualification FROM students WHERE status = 'active' ORDER BY name");
$stmt->execute();
$allStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get placements and internships
$placements = [];
$internships = [];

if($user_role == 'company') {
    $stmt = $db->prepare("SELECT id, title FROM placements WHERE company_id = ? ORDER BY id DESC");
    $stmt->execute([$company_id]);
    $placements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->prepare("SELECT id, title FROM internships WHERE company_id = ? ORDER BY id DESC");
    $stmt->execute([$company_id]);
    $internships = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$message = "";
$error = "";

if($_POST) {
    $student_id = $_POST['student_id'];
    $assessment_title = trim($_POST['title']);
    $assessment_desc = trim($_POST['description']);
    $placement_id = !empty($_POST['placement_id']) ? $_POST['placement_id'] : null;
    $internship_id = !empty($_POST['internship_id']) ? $_POST['internship_id'] : null;
    $total_marks = 100;
    $passing_marks = 70;
    
    // Insert assessment
    $stmt = $db->prepare("
        INSERT INTO assessments (company_id, student_id, placement_id, internship_id, title, description, total_marks, passing_marks, status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    
    if($stmt->execute([$company_id, $student_id, $placement_id, $internship_id, $assessment_title, $assessment_desc, $total_marks, $passing_marks])) {
        $assessment_id = $db->lastInsertId();
        
        // Create notification for student
        $notify_msg = "📝 New Assessment Assigned!\n\n";
        $notify_msg .= "Company: " . $company_name . "\n";
        $notify_msg .= "Assessment: " . $assessment_title . "\n";
        $notify_msg .= "Total Marks: " . $total_marks . "\n";
        $notify_msg .= "Passing Marks: " . $passing_marks . " (70%)\n\n";
        $notify_msg .= "Please login and complete the assessment.";
        
        $notify = $db->prepare("
            INSERT INTO notifications (student_id, company_id, title, message, type, is_read, created_at) 
            VALUES (?, ?, ?, ?, 'assessment', 0, NOW())
        ");
        $notify->execute([$student_id, $company_id, "New Assessment: " . $assessment_title, $notify_msg]);
        
        $message = "Assessment sent successfully! Now add questions for this assessment.";
        header("Location: add_assessment_questions.php?id=" . $assessment_id);
        exit;
    } else {
        $error = "Failed to send assessment!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Send Assessment</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .main { margin-left: 250px; padding: 20px; }
        .navbar { background: #1e3c72; color: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .form-container { background: white; padding: 30px; border-radius: 12px; max-width: 600px; margin: 0 auto; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: bold; margin-bottom: 8px; }
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        button { background: #28a745; color: white; padding: 12px; border: none; border-radius: 5px; width: 100%; cursor: pointer; font-size: 16px; }
        .message-success { background: #d4edda; color: #155724; padding: 12px; border-radius: 6px; margin-bottom: 20px; }
        .message-error { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 6px; margin-bottom: 20px; }
        .info-text { font-size: 12px; color: #666; margin-top: 5px; }
    </style>
</head>

<body>

<div class="sidebar">
    <a href="company_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="add_internship.php"><i class="fa fa-briefcase"></i> Post Internship</a>
    <a href="add_placement.php"><i class="fa fa-briefcase"></i> Post Placement</a>
    <a href="view_applications.php"><i class="fa fa-users"></i> View Applications</a>
    <a href="send_notification.php"><i class="fa fa-bell"></i> Send Notification</a>
    <a href="send_assessment.php"><i class="fa fa-file-alt"></i> Send Assessment</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">
    <div class="navbar">Send Assessment to Student</div>
    
    <div class="form-container">
        <h2><i class="fa fa-file-alt"></i> Send Assessment</h2>
        
        <?php if($message): ?>
            <div class="message-success"><?= $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="message-error"><?= $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Select Student *</label>
                <select name="student_id" required>
                    <option value="">-- Select Student --</option>
                    <?php foreach($allStudents as $s): ?>
                        <option value="<?= $s['id']; ?>"><?= htmlspecialchars($s['name']); ?> (<?= htmlspecialchars($s['email']); ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Assessment Title *</label>
                <input type="text" name="title" required placeholder="e.g., Technical Skills Assessment">
            </div>
            
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="3" placeholder="Describe the assessment details..."></textarea>
            </div>
            
            <div class="form-group">
                <label>Related Placement (Optional)</label>
                <select name="placement_id">
                    <option value="">-- Select Placement --</option>
                    <?php foreach($placements as $p): ?>
                        <option value="<?= $p['id']; ?>"><?= htmlspecialchars($p['title']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Related Internship (Optional)</label>
                <select name="internship_id">
                    <option value="">-- Select Internship --</option>
                    <?php foreach($internships as $i): ?>
                        <option value="<?= $i['id']; ?>"><?= htmlspecialchars($i['title']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="info-text">Passing marks: 70% (70 out of 100). Students scoring above 70% will automatically receive offer letters.</div>
            
            <button type="submit"><i class="fa fa-paper-plane"></i> Send Assessment</button>
        </form>
    </div>
</div>
</body>
</html>