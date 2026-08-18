<?php
session_start();
include "../config/db.php";

if(!isset($_SESSION['user']) || ($_SESSION['user']['role'] != 'admin' && $_SESSION['user']['role'] != 'company')) {
    header("Location: login.php");
    exit;
}

$db = (new Database())->connect();

// Get parameters from URL
$student_id = isset($_GET['student_id']) ? $_GET['student_id'] : null;
$placement_id = isset($_GET['placement_id']) ? $_GET['placement_id'] : null;
$internship_id = isset($_GET['internship_id']) ? $_GET['internship_id'] : null;
$from = isset($_GET['from']) ? $_GET['from'] : 'applications';
$company_id = $_SESSION['user']['id'];
$company_name = $_SESSION['user']['name'];

// Get student details
$student = null;
if($student_id) {
    $stmt = $db->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get opportunity details
$opportunity = null;
$opportunity_type = '';
if($placement_id) {
    $stmt = $db->prepare("SELECT * FROM placements WHERE id = ?");
    $stmt->execute([$placement_id]);
    $opportunity = $stmt->fetch(PDO::FETCH_ASSOC);
    $opportunity_type = 'placement';
} elseif($internship_id) {
    $stmt = $db->prepare("SELECT * FROM internships WHERE id = ?");
    $stmt->execute([$internship_id]);
    $opportunity = $stmt->fetch(PDO::FETCH_ASSOC);
    $opportunity_type = 'internship';
}

// Handle form submission
$message = "";
$error = "";

if($_POST) {
    $interview_date = $_POST['interview_date'];
    $interview_time = $_POST['interview_time'];
    $interview_mode = $_POST['interview_mode'];
    $interview_link = isset($_POST['interview_link']) ? $_POST['interview_link'] : '';
    $venue = isset($_POST['venue']) ? $_POST['venue'] : '';
    $custom_message = isset($_POST['message']) ? $_POST['message'] : '';
    
    if(!$student_id) {
        $error = "Student ID is missing!";
    } elseif(!$interview_date) {
        $error = "Please select interview date!";
    } elseif(!$interview_time) {
        $error = "Please select interview time!";
    } elseif(!$interview_mode) {
        $error = "Please select interview mode!";
    } else {
        $stmt = $db->prepare("
            INSERT INTO interview_schedules 
            (student_id, company_id, placement_id, internship_id, interview_date, interview_time, interview_mode, interview_link, venue, message, status, student_response, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'scheduled', 'pending', NOW())
        ");
        
        if($stmt->execute([$student_id, $company_id, $placement_id, $internship_id, $interview_date, $interview_time, $interview_mode, $interview_link, $venue, $custom_message])) {
            
            // Create notification for the student
            $notify_message = "📅 Interview Scheduled!\n\n";
            $notify_message .= "Company: " . $company_name . "\n";
            if($opportunity) {
                $notify_message .= "Position: " . $opportunity['title'] . "\n";
            }
            $notify_message .= "Date: " . date('d-m-Y', strtotime($interview_date)) . "\n";
            $notify_message .= "Time: " . $interview_time . "\n";
            $notify_message .= "Mode: " . ucfirst($interview_mode) . "\n";
            if($interview_link) $notify_message .= "Link: " . $interview_link . "\n";
            if($venue) $notify_message .= "Venue: " . $venue . "\n";
            if($custom_message) $notify_message .= "\nMessage: " . $custom_message;
            
            $notify = $db->prepare("
                INSERT INTO notifications (student_id, company_id, title, message, type, created_at, is_read) 
                VALUES (?, ?, ?, ?, 'interview', NOW(), 0)
            ");
            $notify->execute([$student_id, $company_id, "Interview Scheduled for " . ($opportunity ? $opportunity['title'] : 'Position'), $notify_message]);
            
            $message = "Interview scheduled successfully!";
            echo "<script>alert('$message'); window.location.href='view_applications.php';</script>";
            exit;
        } else {
            $error = "Error scheduling interview!";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Schedule Interview</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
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
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
        }
        input, select, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
        }
        button {
            background: #28a745;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
        }
        button:hover {
            background: #218838;
        }
        h2 {
            color: #2a5298;
            text-align: center;
            margin-bottom: 20px;
        }
        .student-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .student-info h3 {
            margin: 0 0 10px 0;
            color: #2a5298;
        }
        .mode-options {
            display: flex;
            gap: 15px;
            margin: 10px 0;
        }
        .mode-option {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .mode-option input {
            width: auto;
        }
        .online-fields, .offline-fields {
            display: none;
            margin-top: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .online-fields.show, .offline-fields.show {
            display: block;
        }
        .message-success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .message-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #2a5298;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

<div class="sidebar">
    <a href="company_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="add_internship.php"><i class="fa fa-briefcase"></i> Post Internship</a>
    <a href="add_placement.php"><i class="fa fa-briefcase"></i> Post Placement</a>
    <a href="view_applications.php"><i class="fa fa-users"></i> View Applications</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">
    <div class="navbar">
        <i class="fa fa-calendar-plus"></i> Schedule Interview
    </div>

    <div class="form-container">
        <a href="view_applications.php" class="back-link">
            <i class="fa fa-arrow-left"></i> Back to Applications
        </a>
        
        <h2><i class="fa fa-calendar"></i> Schedule Interview</h2>
        
        <?php if($message): ?>
            <div class="message-success"><?= $message; ?></div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="message-error"><?= $error; ?></div>
        <?php endif; ?>
        
        <?php if($student): ?>
            <div class="student-info">
                <h3><i class="fa fa-user-graduate"></i> Student Details</h3>
                <p><strong>Name:</strong> <?= htmlspecialchars($student['name']); ?></p>
                <p><strong>Email:</strong> <?= htmlspecialchars($student['email']); ?></p>
                <p><strong>Qualification:</strong> <?= htmlspecialchars($student['qualification']); ?></p>
                <p><strong>Skills:</strong> <?= htmlspecialchars($student['skills']); ?></p>
            </div>
        <?php else: ?>
            <div class="message-error">Student not found! Please go back and select a valid student.</div>
        <?php endif; ?>
        
        <?php if($opportunity): ?>
            <div class="student-info">
                <h3><i class="fa fa-briefcase"></i> Opportunity Details</h3>
                <p><strong>Position:</strong> <?= htmlspecialchars($opportunity['title']); ?></p>
                <p><strong>Company:</strong> <?= htmlspecialchars($opportunity['company_name']); ?></p>
                <p><strong>Designation:</strong> <?= htmlspecialchars($opportunity['designation']); ?></p>
            </div>
        <?php endif; ?>
        
        <?php if($student): ?>
        <form method="POST">
            <div class="form-group">
                <label>Interview Date *</label>
                <input type="date" name="interview_date" required min="<?= date('Y-m-d'); ?>">
            </div>
            
            <div class="form-group">
                <label>Interview Time *</label>
                <input type="time" name="interview_time" required>
            </div>
            
            <div class="form-group">
                <label>Interview Mode *</label>
                <div class="mode-options">
                    <div class="mode-option">
                        <input type="radio" name="interview_mode" value="online" id="online" onchange="toggleMode()" required>
                        <label for="online">📹 Online (Video Call)</label>
                    </div>
                    <div class="mode-option">
                        <input type="radio" name="interview_mode" value="offline" id="offline" onchange="toggleMode()">
                        <label for="offline">🏢 Offline (In-Person)</label>
                    </div>
                </div>
            </div>
            
            <div id="onlineFields" class="online-fields">
                <div class="form-group">
                    <label>Interview Link (Google Meet/Zoom)</label>
                    <input type="url" name="interview_link" placeholder="https://meet.google.com/...">
                    <small>Share the meeting link for online interview</small>
                </div>
            </div>
            
            <div id="offlineFields" class="offline-fields">
                <div class="form-group">
                    <label>Venue / Office Address</label>
                    <textarea name="venue" rows="3" placeholder="Enter complete office address where interview will be conducted"></textarea>
                    <small>Share the complete address for in-person interview</small>
                </div>
            </div>
            
            <div class="form-group">
                <label>Additional Message (Optional)</label>
                <textarea name="message" rows="4" placeholder="Add any instructions or message for the student..."></textarea>
            </div>
            
            <button type="submit"><i class="fa fa-paper-plane"></i> Schedule Interview</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleMode() {
    const online = document.getElementById('online').checked;
    const offline = document.getElementById('offline').checked;
    
    const onlineFields = document.getElementById('onlineFields');
    const offlineFields = document.getElementById('offlineFields');
    
    if(online) {
        onlineFields.classList.add('show');
        offlineFields.classList.remove('show');
    } else if(offline) {
        onlineFields.classList.remove('show');
        offlineFields.classList.add('show');
    } else {
        onlineFields.classList.remove('show');
        offlineFields.classList.remove('show');
    }
}
</script>

</body>
</html>