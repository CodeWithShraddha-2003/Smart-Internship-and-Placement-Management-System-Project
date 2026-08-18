<?php
session_start();

if(!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

include "../config/db.php";
include "../classes/User.php";

// Initialize database connection FIRST
$db = (new Database())->connect();
$user = new User($db);

$student_id = $_SESSION['user']['id'];
$student = $user->getStudentById($student_id);

// Count unread notifications by type
$unread_notifications = 0;
$unread_placement = 0;
$unread_internship = 0;

try {
    $check_table = $db->query("SHOW TABLES LIKE 'notifications'");
    if($check_table->rowCount() > 0) {
        // All unread
        $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE student_id = ? AND is_read = 0");
        $stmt->execute([$student_id]);
        $unread_notifications = $stmt->fetchColumn();
        
        // Placement unread
        $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE student_id = ? AND type = 'placement' AND is_read = 0");
        $stmt->execute([$student_id]);
        $unread_placement = $stmt->fetchColumn();
        
        // Internship unread
        $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE student_id = ? AND type = 'internship' AND is_read = 0");
        $stmt->execute([$student_id]);
        $unread_internship = $stmt->fetchColumn();
    }
} catch(PDOException $e) {
    // Table doesn't exist yet
}

// Count internships
$internCount = $db->query("SELECT COUNT(*) FROM internships")->fetchColumn();
$placementCount = $db->query("SELECT COUNT(*) FROM placements")->fetchColumn();


// Count applications
$stmt = $db->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ?");
$stmt->execute([$student_id]);
$appCount = $stmt->fetchColumn();

$userName = $_SESSION['user']['name'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .notification-badge {
            background: #dc3545;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 10px;
            margin-left: 5px;
        }
        .sidebar a i { margin-right: 10px; }
        .nav-notification {
            background: #dc3545;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            text-decoration: none;
            margin-left: 15px;
        }
        .nav-notification:hover { background: #c82333; color: white; }
    </style>
</head>

<body>

<div class="sidebar">
    <div class="profile-side" onclick="toggleProfile()">
            <img src="../uploads/profile_image.jpg ?php echo $user['profile_pic']; ?>width="80" height="80">

        <h3>Profile</h3>
    </div>
    <hr>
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
        Welcome <?php echo $_SESSION['user']['name']; ?>
        <?php if($unread_notifications > 0): ?>
            <a href="view_notifications.php?filter=all" class="nav-notification">
                <i class="fa fa-bell"></i> <?= $unread_notifications; ?> New Notification<?= $unread_notifications > 1 ? 's' : ''; ?>
            </a>
        <?php endif; ?>
    </div>

    <div id="profilePanel" class="profile-panel" style="display:none;">
        <h2>My Profile</h2>
        <p><b>Email:</b> <?php echo $student['email']; ?></p>
        <p><b>Qualification:</b> <?php echo $student['qualification']; ?></p>
        <p><b>University:</b> <?php echo $student['university_name']; ?></p>
        <p><b>Passout Year:</b> <?php echo $student['passout_year']; ?></p>
        <p><b>Apply For:</b> <?php echo ucfirst($student['apply_for']); ?></p>
        <p><b>Experience:</b> <?php echo $student['experience']; ?> years</p>
        <p><b>Skills:</b> <?php echo $student['skills']; ?></p>
        <p><b>Expected Salary:</b> <?php echo $student['expected_salary']; ?></p>
        <p><b>Location:</b> <?php echo $student['location']; ?></p>
        <p><b>Resume:</b> <a href="../uploads/<?php echo $student['resume']; ?>" target="_blank">Download</a></p>
    </div>

    <h2>Dashboard Overview</h2>

    <div class="card">
        <i class="fa fa-briefcase" style="font-size: 30px;"></i><br><br>
        Total Internships and Placement<br><br>
        <?php echo $internCount; ?>
    </div>

    <div class="card">
        <i class="fa fa-file" style="font-size: 30px;"></i><br><br>
        My Applications<br><br>
        <?php echo $appCount; ?>
    </div>

    <div class="card">
        <i class="fa fa-user" style="font-size: 30px;"></i><br><br>
        Welcome<br><br>
        <?php echo $userName; ?>
    </div>
    
    <?php if($unread_notifications > 0): ?>
    <div class="card" style="background: #fff3cd; border: 1px solid #ffc107;">
        <i class="fa fa-bell" style="font-size: 30px; color: #ffc107;"></i><br><br>
        New Notifications<br><br>
        <span style="font-size: 24px; font-weight: bold;"><?= $unread_notifications; ?></span><br>
        <a href="view_notifications.php?filter=all" style="color: #2a5298;">View All →</a>
    </div>
    <?php endif; ?>
</div>

<script>
function toggleProfile() {
    var panel = document.getElementById("profilePanel");
    if(panel.style.display === "none") {
        panel.style.display = "block";
    } else {
        panel.style.display = "none";
    }
}
</script>

</body>
</html>