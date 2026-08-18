<?php
session_start();

include "../config/db.php";

if(!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$db = (new Database())->connect();
$student_id = $_SESSION['user']['id'];

// Get unread internship notifications count
$unread_internship_notifications = 0;
try {
    $check_table = $db->query("SHOW TABLES LIKE 'notifications'");
    if($check_table->rowCount() > 0) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE student_id = ? AND type = 'internship' AND is_read = 0");
        $stmt->execute([$student_id]);
        $unread_internship_notifications = $stmt->fetchColumn();
    }
} catch(PDOException $e) {
    $unread_internship_notifications = 0;
}

// Get ONLY internships that have been notified to this student
$stmt = $db->prepare("
    SELECT DISTINCT i.*, c.company_name as company, n.created_at as notified_date, n.title as notification_title, n.message as notification_message
    FROM internships i
    JOIN companies c ON i.company_id = c.id
    JOIN notifications n ON n.internship_id = i.id
    WHERE n.student_id = ? 
    AND n.type = 'internship'
    AND c.status = 'approved'
    ORDER BY n.created_at DESC
");
$stmt->execute([$student_id]);
$internships = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Notified Internships</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .card {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 5px solid #17a2b8;
        }
        .btn-apply {
            padding: 8px 20px;
            background: #17a2b8;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            margin-top: 10px;
        }
        .btn-apply:hover {
            background: #138496;
        }
        .notification-badge {
            background: #dc3545;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 10px;
            margin-left: 5px;
        }
        .notified-badge {
            background: #28a745;
            color: white;
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 11px;
            display: inline-block;
            margin-bottom: 10px;
        }
        .info-text {
            background: #e8f0fe;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: #2a5298;
        }
        .empty-state {
            text-align: center;
            padding: 50px;
            background: white;
            border-radius: 10px;
        }
        .empty-state i {
            font-size: 60px;
            color: #ccc;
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
    <a href="view_notifications.php">
        <i class="fa fa-bell"></i> Notifications
        <?php if($unread_internship_notifications > 0): ?>
            <span class="notification-badge"><?= $unread_internship_notifications; ?></span>
        <?php endif; ?>
    </a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">
    <div class="navbar">
        Welcome <?php echo $_SESSION['user']['name']; ?>
    </div>

    <h2><i class="fa fa-briefcase"></i> My Notified Internships</h2>
    
    <div class="info-text">
        <i class="fa fa-info-circle"></i> 
        This page shows only those internships that have been specifically notified to you by admin or companies.
        You can apply directly to these opportunities.
    </div>

    <?php if(count($internships) > 0): ?>
        <?php foreach($internships as $row): ?>
            <div class="card">
                <div class="notified-badge">
                    <i class="fa fa-bell"></i> 
                    Notified on: <?php echo date('d-m-Y', strtotime($row['notified_date'])); ?>
                </div>
                
                <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                
                <p><b>Posted By:</b> <?php echo htmlspecialchars($row['company']); ?></p>
                <p><b>Qualification Required:</b> <?php echo htmlspecialchars($row['qualification']); ?></p>
                <p><b>Designation:</b> <?php echo htmlspecialchars($row['designation']); ?></p>
                <p><b>Duration:</b> <?php echo htmlspecialchars($row['period']); ?></p>
                <p><b>Stipend:</b> <?php echo htmlspecialchars($row['stipend']); ?></p>
                <p><b>Skills Required:</b> <?php echo htmlspecialchars($row['skills']); ?></p>
                
                <p><b>Description:</b> <?php echo nl2br(htmlspecialchars($row['description'])); ?></p>
                
                <?php if($row['notification_message']): ?>
                    <div style="background: #e8f0fe; padding: 10px; border-radius: 5px; margin: 10px 0;">
                        <strong><i class="fa fa-envelope"></i> Message from Admin:</strong><br>
                        <?php echo nl2br(htmlspecialchars($row['notification_message'])); ?>
                    </div>
                <?php endif; ?>
                
                <a href="apply.php?id=<?php echo $row['id']; ?>" class="btn-apply">
                    <i class="fa fa-paper-plane"></i> Apply Now
                </a>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fa fa-bell-slash"></i>
            <h3>No Notified Internships</h3>
            <p>You haven't received any internship notifications yet.</p>
            <p>When admin or companies notify you about internships, they will appear here.</p>
            <a href="dashboard.php" style="display: inline-block; margin-top: 15px; color: #2a5298;">← Go to Dashboard</a>
        </div>
    <?php endif; ?>
</div>

</body>
</html>