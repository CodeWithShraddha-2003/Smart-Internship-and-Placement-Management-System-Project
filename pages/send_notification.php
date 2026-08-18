<?php
session_start();
include "../config/db.php";

// Check if user is logged in and is admin or company
if(!isset($_SESSION['user']) || ($_SESSION['user']['role'] != 'admin' && $_SESSION['user']['role'] != 'company')) {
    header("Location: login.php");
    exit;
}

$db = (new Database())->connect();
$user_role = $_SESSION['user']['role'];
$company_id = $_SESSION['user']['id'];
$company_name = $_SESSION['user']['name'];

// Get placements for dropdown
$placements = [];
$internships = [];

if($user_role == 'company') {
    $stmt = $db->prepare("SELECT id, title, qualification, skills, experience FROM placements WHERE company_id = ? ORDER BY id DESC");
    $stmt->execute([$company_id]);
    $placements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->prepare("SELECT id, title, qualification, skills, period FROM internships WHERE company_id = ? ORDER BY id DESC");
    $stmt->execute([$company_id]);
    $internships = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // For admin, get all placements and internships
    $stmt = $db->prepare("SELECT id, title, qualification, skills, experience FROM placements ORDER BY id DESC");
    $stmt->execute();
    $placements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->prepare("SELECT id, title, qualification, skills, period FROM internships ORDER BY id DESC");
    $stmt->execute();
    $internships = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get eligible students based on selection
$eligibleStudents = [];
$selected_placement_id = isset($_GET['placement_id']) ? $_GET['placement_id'] : (isset($_POST['placement_id']) ? $_POST['placement_id'] : null);
$selected_internship_id = isset($_GET['internship_id']) ? $_GET['internship_id'] : (isset($_POST['internship_id']) ? $_POST['internship_id'] : null);
$notify_type = isset($_GET['notify']) ? $_GET['notify'] : (isset($_POST['notify']) ? $_POST['notify'] : null);

/**
 * Function to check if student experience meets placement requirement
 */
function checkExperienceMatch($student_exp, $required_exp) {
    // If both are Fresher
    if(trim($required_exp) == 'Fresher' && trim($student_exp) == 'Fresher') {
        return true;
    }
    
    // If required is Fresher but student has experience
    if(trim($required_exp) == 'Fresher' && trim($student_exp) != 'Fresher') {
        return false;
    }
    
    // If student is Fresher but required experience is not Fresher
    if(trim($student_exp) == 'Fresher' && trim($required_exp) != 'Fresher') {
        return false;
    }
    
    // Extract numbers from experience strings
    preg_match_all('/\d+/', $student_exp, $student_matches);
    preg_match_all('/\d+/', $required_exp, $required_matches);
    
    $student_years = !empty($student_matches[0]) ? (int)$student_matches[0][0] : 0;
    $required_years = !empty($required_matches[0]) ? (int)$required_matches[0][0] : 0;
    
    // Check for "X+ years" pattern
    if(strpos($required_exp, '+') !== false) {
        return $student_years >= $required_years;
    }
    
    // Check for range like "1-3 years"
    if(strpos($required_exp, '-') !== false && count($required_matches[0]) >= 2) {
        $min_years = (int)$required_matches[0][0];
        $max_years = (int)$required_matches[0][1];
        return ($student_years >= $min_years && $student_years <= $max_years);
    }
    
    return $student_years >= $required_years;
}

/**
 * Function to check if student skills match placement requirements (ALL skills required)
 */
function checkSkillsMatchForPlacement($student_skills, $required_skills) {
    if(empty($required_skills)) {
        return true;
    }
    
    $student_skills_array = array_map('trim', explode(',', strtolower($student_skills)));
    $required_skills_array = array_map('trim', explode(',', strtolower($required_skills)));
    
    $missing_skills = [];
    foreach($required_skills_array as $required_skill) {
        if(!empty($required_skill) && !in_array($required_skill, $student_skills_array)) {
            $missing_skills[] = $required_skill;
        }
    }
    
    return count($missing_skills) == 0;
}

// Function to get eligible students for placement (Qualification + Experience + Skills)
function getEligibleStudentsForPlacement($db, $placement_id, $notify_type = null) {
    $stmt = $db->prepare("SELECT * FROM placements WHERE id = ?");
    $stmt->execute([$placement_id]);
    $placement = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$placement) return [];
    
    // Get all active students
    $stmt = $db->prepare("SELECT id, name, email, qualification, skills, experience, location FROM students WHERE status = 'active' ORDER BY name");
    $stmt->execute();
    $all_students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $eligible_students = [];
    
    foreach($all_students as $student) {
        $is_eligible = true;
        $reason = [];
        
        // CRITERIA 1: Qualification Check
        if(strtolower(trim($student['qualification'])) != strtolower(trim($placement['qualification']))) {
            $is_eligible = false;
            $reason[] = "Qualification not matched";
        }
        
        // CRITERIA 2: Experience Check
        if(!checkExperienceMatch($student['experience'], $placement['experience'])) {
            $is_eligible = false;
            $reason[] = "Experience not sufficient";
        }
        
        // CRITERIA 3: Skills Check (ALL required skills must match)
        if(!checkSkillsMatchForPlacement($student['skills'], $placement['skills'])) {
            $is_eligible = false;
            $reason[] = "Skills not matched";
        }
        
        // If notify_type is 'not_matching', we want NOT eligible students
        if($notify_type == 'not_matching') {
            if($is_eligible) {
                continue;
            } else {
                $student['reason'] = implode(', ', $reason);
                $eligible_students[] = $student;
            }
        } else {
            // Normal case - add only eligible students (ALL THREE criteria)
            if($is_eligible) {
                $eligible_students[] = $student;
            }
        }
    }
    
    return $eligible_students;
}

// Function to get eligible students for internship (Qualification + at least ONE skill)
function getEligibleStudentsForInternship($db, $internship_id, $notify_type = null) {
    $stmt = $db->prepare("SELECT * FROM internships WHERE id = ?");
    $stmt->execute([$internship_id]);
    $internship = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$internship) return [];
    
    // Get all active students
    $stmt = $db->prepare("SELECT id, name, email, qualification, skills, location FROM students WHERE status = 'active' ORDER BY name");
    $stmt->execute();
    $all_students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $eligible_students = [];
    $required_skills = explode(',', strtolower($internship['skills']));
    
    foreach($all_students as $student) {
        $is_eligible = true;
        $reason = [];
        
        // Qualification check
        if(strtolower(trim($student['qualification'])) != strtolower(trim($internship['qualification']))) {
            $is_eligible = false;
            $reason[] = "Qualification not matched";
        }
        
        // Skills check - At least ONE matching skill
        $student_skills = explode(',', strtolower($student['skills']));
        $skill_match = false;
        foreach($required_skills as $skill) {
            if(in_array(trim($skill), array_map('trim', $student_skills))) {
                $skill_match = true;
                break;
            }
        }
        if(!$skill_match) {
            $is_eligible = false;
            $reason[] = "No matching skills found";
        }
        
        // If notify_type is 'not_matching', we want NOT eligible students
        if($notify_type == 'not_matching') {
            if($is_eligible) {
                continue;
            } else {
                $student['reason'] = implode(', ', $reason);
                $eligible_students[] = $student;
            }
        } else {
            // Normal case - add only eligible students
            if($is_eligible) {
                $eligible_students[] = $student;
            }
        }
    }
    
    return $eligible_students;
}

// Load eligible students based on selection
if($selected_placement_id) {
    $eligibleStudents = getEligibleStudentsForPlacement($db, $selected_placement_id, $notify_type);
} elseif($selected_internship_id) {
    $eligibleStudents = getEligibleStudentsForInternship($db, $selected_internship_id, $notify_type);
} else {
    // No selection, show all students
    $stmt = $db->prepare("SELECT id, name, email, qualification, location FROM students WHERE status = 'active' ORDER BY name");
    $stmt->execute();
    $eligibleStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle form submission
$message_sent = "";
$error = "";

if($_POST) {
    $notification_type = $_POST['notification_type'];
    $student_ids = isset($_POST['student_ids']) ? $_POST['student_ids'] : [];
    $title = trim($_POST['title']);
    $message = trim($_POST['message']);
    $placement_id = !empty($_POST['placement_id']) ? $_POST['placement_id'] : null;
    $internship_id = !empty($_POST['internship_id']) ? $_POST['internship_id'] : null;
    
    if(empty($student_ids)) {
        $error = "Please select at least one student!";
    } elseif(empty($title)) {
        $error = "Please enter a notification title!";
    } elseif(empty($message)) {
        $error = "Please enter a notification message!";
    } else {
        $success_count = 0;
        
        foreach($student_ids as $student_id) {
            try {
                $insert = $db->prepare("
                    INSERT INTO notifications 
                    (student_id, company_id, placement_id, internship_id, title, message, type, is_read, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 0, NOW())
                ");
                
                if($insert->execute([$student_id, $company_id, $placement_id, $internship_id, $title, $message, $notification_type])) {
                    $success_count++;
                }
            } catch(PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
        
        if($success_count > 0) {
            $message_sent = "✅ Notification sent successfully to " . $success_count . " student(s)!";
            $_POST = array();
        } elseif(empty($error)) {
            $error = "Failed to send notifications! Please check database connection.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Send Notification</title>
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
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 800px;
            margin: 0 auto;
        }
        h2 {
            color: #2a5298;
            margin-bottom: 20px;
            text-align: center;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            color: #333;
        }
        input[type="text"],
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
        }
        textarea {
            resize: vertical;
            min-height: 120px;
        }
        .student-list {
            max-height: 400px;
            overflow-y: auto;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 10px;
            background: #f9f9f9;
        }
        .student-item {
            padding: 10px;
            margin: 5px 0;
            background: white;
            border-radius: 5px;
            border: 1px solid #eee;
        }
        .student-item:hover {
            background: #e8f0fe;
        }
        .student-item input {
            margin-right: 10px;
            width: auto;
        }
        .student-item label {
            display: inline;
            font-weight: normal;
            cursor: pointer;
        }
        .student-name {
            font-weight: bold;
            color: #2a5298;
        }
        .student-details {
            font-size: 12px;
            color: #666;
            margin-left: 25px;
        }
        .select-all {
            margin-bottom: 10px;
            padding: 10px;
            background: #e9ecef;
            border-radius: 5px;
        }
        .select-all input {
            margin-right: 10px;
        }
        button {
            background: #28a745;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            width: 100%;
        }
        button:hover {
            background: #218838;
        }
        .message-success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        .message-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        .info-text {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        .required:after {
            content: " *";
            color: red;
        }
        .back-btn {
            display: inline-block;
            margin-bottom: 20px;
            background: #6c757d;
            color: white;
            padding: 8px 20px;
            text-decoration: none;
            border-radius: 5px;
        }
        .back-btn:hover {
            background: #5a6268;
        }
        .row-2cols {
            display: flex;
            gap: 15px;
        }
        .row-2cols .form-group {
            flex: 1;
        }
        .eligibility-badge {
            display: inline-block;
            background: #28a745;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            margin-left: 10px;
        }
        .not-eligible-badge {
            background: #dc3545;
        }
        .student-count {
            font-size: 13px;
            color: #666;
            margin-left: 15px;
        }
        @media (max-width: 768px) {
            .main {
                margin-left: 0;
                padding: 10px;
            }
            .row-2cols {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <?php if($user_role == 'admin'): ?>
        <a href="admin_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
        <a href="companies.php"><i class="fa fa-building"></i> Companies</a>
        <a href="view_student.php"><i class="fa fa-users"></i> Students</a>
        <a href="send_notification.php"><i class="fa fa-bell"></i> Send Notification</a>
        <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
    <?php else: ?>
        <a href="company_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
        <a href="add_internship.php"><i class="fa fa-briefcase"></i> Post Internship</a>
        <a href="add_placement.php"><i class="fa fa-briefcase"></i> Post Placement</a>
        <a href="view_applications.php"><i class="fa fa-users"></i> View Applications</a>
        <a href="send_notification.php"><i class="fa fa-bell"></i> Send Notification</a>
        <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
    <?php endif; ?>
</div>

<!-- MAIN -->
<div class="main">

    <div class="navbar">
        <i class="fa fa-bell"></i> Send Notification to Students
    </div>

    <a href="<?php echo $user_role == 'admin' ? 'admin_dashboard.php' : 'company_dashboard.php'; ?>" class="back-btn">
        <i class="fa fa-arrow-left"></i> Back to Dashboard
    </a>

    <div class="form-container">
        <h2><i class="fa fa-paper-plane"></i> Send Notification</h2>
        
        <?php if($message_sent): ?>
            <div class="message-success">
                <i class="fa fa-check-circle"></i> <?php echo $message_sent; ?>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="message-error">
                <i class="fa fa-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="notificationForm">
            
            <!-- Notification Type -->
            <div class="form-group">
                <label class="required">Notification Type</label>
                <select name="notification_type" id="notification_type" required>
                    <option value="">Select Type</option>
                    <option value="placement">💼 Placement Opportunity</option>
                    <option value="internship">🎓 Internship Opportunity</option>
                    <option value="interview">📅 Interview Schedule</option>
                    <option value="general">📢 General Announcement</option>
                    <option value="selection">✅ Selection Notification</option>
                </select>
                <div class="info-text">Select the type of notification you want to send</div>
            </div>

            <!-- Related Opportunity -->
            <div class="row-2cols" id="opportunity_row" style="display: none;">
                <div class="form-group">
                    <label>Related Placement</label>
                    <select name="placement_id" id="placement_id" onchange="loadEligibleStudents()">
                        <option value="">-- Select Placement --</option>
                        <?php foreach($placements as $placement): ?>
                            <option value="<?= $placement['id']; ?>" <?= ($selected_placement_id == $placement['id']) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($placement['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Related Internship</label>
                    <select name="internship_id" id="internship_id" onchange="loadEligibleStudents()">
                        <option value="">-- Select Internship --</option>
                        <?php foreach($internships as $internship): ?>
                            <option value="<?= $internship['id']; ?>" <?= ($selected_internship_id == $internship['id']) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($internship['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Title -->
            <div class="form-group">
                <label class="required">Notification Title</label>
                <input type="text" name="title" id="title" required placeholder="e.g., New Placement Opportunity" value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
            </div>

            <!-- Message -->
            <div class="form-group">
                <label class="required">Notification Message</label>
                <textarea name="message" id="message" required placeholder="Enter your notification message here..."><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                <div class="info-text">Students will see this message in their notifications panel</div>
            </div>

            <!-- Select Students -->
            <div class="form-group">
                <label class="required">Select Students to Notify</label>
                <div class="select-all">
                    <input type="checkbox" id="select_all" onclick="toggleSelectAll()">
                    <label for="select_all"><strong>Select All Students</strong></label>
                    <span class="student-count" id="student_count">Total: <?= count($eligibleStudents); ?> eligible students</span>
                </div>
                <div class="student-list" id="studentList">
                    <?php if(count($eligibleStudents) > 0): ?>
                        <?php foreach($eligibleStudents as $student): ?>
                            <div class="student-item">
                                <input type="checkbox" name="student_ids[]" value="<?= $student['id']; ?>" id="student_<?= $student['id']; ?>">
                                <label for="student_<?= $student['id']; ?>">
                                    <span class="student-name">
                                        <?= htmlspecialchars($student['name']); ?>
                                        <?php if(isset($student['reason'])): ?>
                                            <span class="eligibility-badge not-eligible-badge">⚠️ Not Eligible</span>
                                        <?php else: ?>
                                            <span class="eligibility-badge">✓ Eligible</span>
                                        <?php endif; ?>
                                    </span>
                                    <div class="student-details">
                                        📧 <?= htmlspecialchars($student['email']); ?> | 
                                        🎓 <?= htmlspecialchars($student['qualification']); ?> | 
                                        📍 <?= htmlspecialchars($student['location']); ?>
                                        <?php if(isset($student['reason'])): ?>
                                            <br>❌ Reason: <?= htmlspecialchars($student['reason']); ?>
                                        <?php endif; ?>
                                    </div>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 40px; color: #999;">
                            <i class="fa fa-users" style="font-size: 48px;"></i>
                            <p style="margin-top: 10px;">No eligible students found for this opportunity.</p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="info-text">
                    <?php if($selected_placement_id): ?>
                        Showing students who match Qualification + Experience + Skills requirements.
                    <?php elseif($selected_internship_id): ?>
                        Showing students who match Qualification + at least one Skill requirement.
                    <?php else: ?>
                        Select a placement or internship to filter eligible students.
                    <?php endif; ?>
                </div>
            </div>

            <button type="submit">
                <i class="fa fa-paper-plane"></i> Send Notification
            </button>
        </form>
    </div>
</div>

<script>
function toggleSelectAll() {
    const selectAll = document.getElementById('select_all');
    const checkboxes = document.querySelectorAll('input[name="student_ids[]"]');
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAll.checked;
    });
}

function toggleOpportunityField() {
    const type = document.getElementById('notification_type').value;
    const opportunityRow = document.getElementById('opportunity_row');
    
    if(type === 'placement' || type === 'internship' || type === 'selection') {
        opportunityRow.style.display = 'flex';
    } else {
        opportunityRow.style.display = 'none';
    }
}

function loadEligibleStudents() {
    const placementId = document.getElementById('placement_id').value;
    const internshipId = document.getElementById('internship_id').value;
    const notifyType = '<?= $notify_type ?>';
    
    if(placementId) {
        window.location.href = 'send_notification.php?placement_id=' + placementId + (notifyType ? '&notify=' + notifyType : '');
    } else if(internshipId) {
        window.location.href = 'send_notification.php?internship_id=' + internshipId + (notifyType ? '&notify=' + notifyType : '');
    } else {
        window.location.href = 'send_notification.php';
    }
}

document.getElementById('notification_type').addEventListener('change', toggleOpportunityField);

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    toggleOpportunityField();
    
    // Pre-check students if coming from "Notify Not Matching" button
    const urlParams = new URLSearchParams(window.location.search);
    const notifyParam = urlParams.get('notify');
    
    if(notifyParam === 'not_matching') {
        // Auto-select all students for not matching notification
        const checkboxes = document.querySelectorAll('input[name="student_ids[]"]');
        checkboxes.forEach(checkbox => {
            checkbox.checked = true;
        });
        const selectAll = document.getElementById('select_all');
        if(selectAll) selectAll.checked = true;
        
        // Auto-set notification type and title
        const notifType = document.getElementById('notification_type');
        const placementId = document.getElementById('placement_id')?.value;
        if(notifType && placementId) {
            notifType.value = 'general';
            const titleField = document.getElementById('title');
            if(titleField && !titleField.value) {
                titleField.value = 'Application Status Update';
            }
            const messageField = document.getElementById('message');
            if(messageField && !messageField.value) {
                messageField.value = 'Dear Student,\n\nAfter reviewing your application, we regret to inform you that you do not meet the eligibility criteria for this position.\n\nWe encourage you to check our future opportunities that match your qualifications and skills.\n\nThank you for your interest.\n\nBest regards,\nHR Team';
            }
        }
    }
});
</script>

</body>
</html>