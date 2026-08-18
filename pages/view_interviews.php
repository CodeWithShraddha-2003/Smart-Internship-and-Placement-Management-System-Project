<?php
session_start();
include "../config/db.php";

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'student') {
    header("Location: login.php");
    exit;
}

$db = (new Database())->connect();
$student_id = $_SESSION['user']['id'];

// Respond to interview invitation
if(isset($_GET['respond']) && isset($_GET['id']) && isset($_GET['response'])) {
    $id = $_GET['id'];
    $response = $_GET['response'];
    
    $stmt = $db->prepare("UPDATE interview_schedules SET student_response = ? WHERE id = ? AND student_id = ?");
    $stmt->execute([$response, $id, $student_id]);
    
    // Create notification for company
    $company_name = $_SESSION['user']['name'];
    echo "<script>alert('You have " . strtolower($response) . " the interview invitation.'); window.location.href='view_interviews.php';</script>";
}

// Get interviews
$stmt = $db->prepare("
    SELECT i.*, c.company_name, 
           CASE 
               WHEN i.placement_id IS NOT NULL THEN p.title
               WHEN i.internship_id IS NOT NULL THEN inr.title
               ELSE 'N/A'
           END as opportunity_title
    FROM interview_schedules i
    JOIN companies c ON i.company_id = c.id
    LEFT JOIN placements p ON i.placement_id = p.id
    LEFT JOIN internships inr ON i.internship_id = inr.id
    WHERE i.student_id = ?
    ORDER BY i.interview_date DESC, i.interview_time DESC
");
$stmt->execute([$student_id]);
$interviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Interviews</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .interview-card {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            border-left: 5px solid #2a5298;
        }
        .interview-card.upcoming {
            border-left-color: #28a745;
            background: #f0fff4;
        }
        .interview-card.today {
            border-left-color: #fd7e14;
            background: #fff8f0;
        }
        .interview-card.past {
            border-left-color: #6c757d;
            opacity: 0.7;
        }
        .company-name {
            color: #2a5298;
            font-weight: bold;
            font-size: 18px;
        }
        .interview-details {
            margin: 15px 0;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
        }
        .detail-item {
            font-size: 14px;
        }
        .detail-label {
            font-weight: bold;
            color: #555;
        }
        .response-buttons {
            margin-top: 15px;
            display: flex;
            gap: 10px;
        }
        .btn-accept {
            background: #28a745;
            color: white;
            padding: 8px 20px;
            text-decoration: none;
            border-radius: 5px;
        }
        .btn-reject {
            background: #dc3545;
            color: white;
            padding: 8px 20px;
            text-decoration: none;
            border-radius: 5px;
        }
        .response-status {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .response-accepted {
            background: #28a745;
            color: white;
        }
        .response-rejected {
            background: #dc3545;
            color: white;
        }
        .response-pending {
            background: #ffaa44;
            color: #333;
        }
        .sidebar a i {
            margin-right: 10px;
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
    <a href="view_notifications.php"><i class="fa fa-bell"></i> Notifications</a>
    <a href="view_interviews.php"><i class="fa fa-calendar"></i> My Interviews</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">
    <div class="navbar">
        <i class="fa fa-calendar"></i> My Interview Schedules
    </div>

    <h2>Interview Invitations</h2>

    <?php if(count($interviews) > 0): ?>
        <?php foreach($interviews as $interview): 
            $today = date('Y-m-d');
            $interview_date = $interview['interview_date'];
            $is_upcoming = $interview_date >= $today;
            $is_today = $interview_date == $today;
        ?>
            <div class="interview-card <?php echo $is_today ? 'today' : ($is_upcoming ? 'upcoming' : 'past'); ?>">
                <div class="company-name">
                    <i class="fa fa-building"></i> <?= htmlspecialchars($interview['company_name']); ?>
                </div>
                <div class="interview-details">
                    <div class="detail-item">
                        <span class="detail-label">Position:</span>
                        <?= htmlspecialchars($interview['opportunity_title']); ?>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Date:</span>
                        <i class="fa fa-calendar"></i> <?= date('d-m-Y', strtotime($interview['interview_date'])); ?>
                        <?php if($is_today): ?>
                            <span style="color: #fd7e14; font-weight: bold;"> (Today!)</span>
                        <?php endif; ?>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Time:</span>
                        <i class="fa fa-clock"></i> <?= date('h:i A', strtotime($interview['interview_time'])); ?>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Mode:</span>
                        <?php if($interview['interview_mode'] == 'online'): ?>
                            <i class="fa fa-video"></i> Online
                        <?php else: ?>
                            <i class="fa fa-building"></i> Offline
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if($interview['interview_mode'] == 'online' && $interview['interview_link']): ?>
                    <div class="detail-item">
                        <span class="detail-label">Meeting Link:</span>
                        <a href="<?= $interview['interview_link']; ?>" target="_blank"><?= $interview['interview_link']; ?></a>
                    </div>
                <?php endif; ?>
                
                <?php if($interview['venue']): ?>
                    <div class="detail-item">
                        <span class="detail-label">Venue:</span>
                        <?= nl2br(htmlspecialchars($interview['venue'])); ?>
                    </div>
                <?php endif; ?>
                
                <?php if($interview['message']): ?>
                    <div class="detail-item">
                        <span class="detail-label">Message:</span>
                        <?= nl2br(htmlspecialchars($interview['message'])); ?>
                    </div>
                <?php endif; ?>
                
                <div class="detail-item">
                    <span class="detail-label">Your Response:</span>
                    <span class="response-status response-<?= $interview['student_response']; ?>">
                        <?= ucfirst($interview['student_response']); ?>
                    </span>
                </div>
                
                <?php if($interview['student_response'] == 'pending' && $is_upcoming): ?>
                    <div class="response-buttons">
                        <a href="view_interviews.php?respond=1&id=<?= $interview['id']; ?>&response=Accepted" class="btn-accept" onclick="return confirm('Accept this interview invitation?')">
                            <i class="fa fa-check"></i> Accept Interview
                        </a>
                        <a href="view_interviews.php?respond=1&id=<?= $interview['id']; ?>&response=Rejected" class="btn-reject" onclick="return confirm('Reject this interview invitation?')">
                            <i class="fa fa-times"></i> Reject
                        </a>
                    </div>
                <?php elseif($interview['student_response'] == 'accepted'): ?>
                    <p style="color: green; margin-top: 10px;">
                        <i class="fa fa-check-circle"></i> You have accepted this interview invitation.
                    </p>
                <?php elseif($interview['student_response'] == 'rejected'): ?>
                    <p style="color: red; margin-top: 10px;">
                        <i class="fa fa-times-circle"></i> You have declined this interview invitation.
                    </p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div style="background: white; padding: 40px; text-align: center; border-radius: 10px;">
            <i class="fa fa-calendar-times" style="font-size: 48px; color: #999;"></i>
            <p style="margin-top: 15px;">No interview schedules yet.</p>
            <p>When companies schedule interviews with you, they will appear here.</p>
        </div>
    <?php endif; ?>
</div>

</body>
</html>