<?php
session_start();
include "../config/db.php";

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'student') {
    header("Location: login.php");
    exit;
}

$db = (new Database())->connect();
$student_id = $_SESSION['user']['id'];

// Mark notification as read
if(isset($_GET['read_id'])) {
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND student_id = ?");
    $stmt->execute([$_GET['read_id'], $student_id]);
    header("Location: view_notifications.php");
    exit;
}

// Mark all as read
if(isset($_GET['read_all'])) {
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE student_id = ?");
    $stmt->execute([$student_id]);
    header("Location: view_notifications.php");
    exit;
}

// Get notifications
$stmt = $db->prepare("
    SELECT n.*, c.company_name 
    FROM notifications n
    LEFT JOIN companies c ON n.company_id = c.id
    WHERE n.student_id = ?
    ORDER BY n.created_at DESC
");
$stmt->execute([$student_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

$unread_count = 0;
foreach($notifications as $n) {
    if($n['is_read'] == 0) $unread_count++;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Notifications</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .main { margin-left: 250px; padding: 20px; }
        .navbar { background: #1e3c72; color: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .notification-card {
            background: white;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            border-left: 5px solid #2a5298;
            position: relative;
        }
        .notification-card.unread { border-left-color: #dc3545; background: #fff9f9; }
        .notification-title { font-weight: bold; color: #2a5298; margin-bottom: 10px; font-size: 16px; }
        .notification-message { color: #333; margin: 10px 0; line-height: 1.5; background: #f8f9fa; padding: 10px; border-radius: 5px; }
        .notification-date { font-size: 12px; color: #999; margin-top: 10px; }
        .company-name { color: #28a745; font-weight: bold; }
        .badge { background: #dc3545; color: white; padding: 2px 10px; border-radius: 20px; font-size: 12px; margin-left: 10px; }
        .read-badge { position: absolute; top: 15px; right: 15px; background: #28a745; color: white; padding: 2px 8px; border-radius: 20px; font-size: 10px; }
        .empty-state { background: white; padding: 50px; text-align: center; border-radius: 10px; color: #999; }
        .btn-mark-read { background: #6c757d; color: white; padding: 5px 15px; border-radius: 5px; text-decoration: none; font-size: 12px; display: inline-block; margin-top: 10px; margin-right: 10px; }
        .btn-mark-all { background: #17a2b8; color: white; padding: 8px 15px; border-radius: 5px; text-decoration: none; font-size: 13px; }
        .type-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 10px;
            margin-left: 10px;
        }
        .type-placement { background: #28a745; color: white; }
        .type-internship { background: #17a2b8; color: white; }
        .type-interview { background: #fd7e14; color: white; }
        .type-general { background: #6c757d; color: white; }
        .type-selection { background: #28a745; color: white; }
    </style>
</head>

<body>

<div class="sidebar">
    <a href="dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="view_internships.php"><i class="fa fa-briefcase"></i> Internships</a>
    <a href="view_placement.php"><i class="fa fa-building"></i> Placements</a>
    <a href="my_applications.php"><i class="fa fa-file"></i> My Applications</a>
    <a href="view_offer_letters.php"><i class="fa fa-envelope"></i> Offer Letters</a>
    <a href="view_notifications.php"><i class="fa fa-bell"></i> Notifications 
        <?php if($unread_count > 0): ?>
            <span class="badge"><?= $unread_count; ?></span>
        <?php endif; ?>
    </a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">
    <div class="navbar">
        <div>
            <i class="fa fa-bell"></i> My Notifications
            <?php if($unread_count > 0): ?>
                <span class="badge" style="background: #ffaa44; color: #333;"><?= $unread_count; ?> unread</span>
            <?php endif; ?>
        </div>
        <?php if($unread_count > 0): ?>
            <a href="view_notifications.php?read_all=1" class="btn-mark-all" onclick="return confirm('Mark all notifications as read?')">
                <i class="fa fa-check-double"></i> Mark All as Read
            </a>
        <?php endif; ?>
    </div>

    <?php if(count($notifications) > 0): ?>
        <?php foreach($notifications as $notif): ?>
            <div class="notification-card <?php echo $notif['is_read'] == 0 ? 'unread' : ''; ?>">
                <?php if($notif['is_read'] == 0): ?>
                    <div class="read-badge">New</div>
                <?php endif; ?>
                
                <div class="notification-title">
                    <i class="fa fa-bell"></i> 
                    <?php echo htmlspecialchars($notif['title']); ?>
                    <?php if($notif['company_name']): ?>
                        from <span class="company-name"><?php  ?></span>
                    <?php endif; ?>
                    <span class="type-badge type-<?php echo $notif['type']; ?>">
                        <?php 
                        if($notif['type'] == 'placement') echo 'Placement';
                        elseif($notif['type'] == 'internship') echo 'Internship';
                        elseif($notif['type'] == 'interview') echo 'Interview';
                        elseif($notif['type'] == 'selection') echo 'Selection';
                        else echo 'General';
                        ?>
                    </span>
                </div>
                
                <div class="notification-message">
                    <?php echo nl2br(htmlspecialchars($notif['message'])); ?>
                </div>
                
                <div class="notification-date">
                    <i class="fa fa-calendar"></i> Received: <?php echo date('d-m-Y h:i A', strtotime($notif['created_at'])); ?>
                </div>
                
                <?php if($notif['is_read'] == 0): ?>
                    <a href="view_notifications.php?read_id=<?= $notif['id']; ?>" class="btn-mark-read">
                        <i class="fa fa-check"></i> Mark as Read
                    </a>
                <?php endif; ?>
                
                <?php if($notif['placement_id']): ?>
                    <a href="view_placement.php" class="btn-mark-read" style="background: #28a745;">
                        <i class="fa fa-arrow-right"></i> View Placement
                    </a>
                <?php endif; ?>
                
                <?php if($notif['internship_id']): ?>
                    <a href="view_internships.php" class="btn-mark-read" style="background: #17a2b8;">
                        <i class="fa fa-arrow-right"></i> View Internship
                    </a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fa fa-bell-slash" style="font-size: 60px; color: #ccc;"></i>
            <p style="margin-top: 20px;">No notifications yet.</p>
            <p>When companies send notifications, they will appear here.</p>
        </div>
    <?php endif; ?>
</div>

</body>
</html>