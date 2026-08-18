<?php
session_start();

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'company') {
    header("Location: login.php");
    exit;
}

include "../config/db.php";

$db = (new Database())->connect();

$company_id = $_SESSION['user']['id'];

// Show only logged-in company internships with application count
$stmt = $db->prepare("
    SELECT 
        i.*,
        (SELECT COUNT(*) FROM applications WHERE internship_id = i.id) as total_applications
    FROM internships i
    WHERE i.company_id = ?
    ORDER BY i.id DESC
");

$stmt->execute([$company_id]);
$internships = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Function to calculate days ago
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $current_time = time();
    $diff = $current_time - $timestamp;
    
    $seconds = $diff;
    $minutes = round($diff / 60);
    $hours = round($diff / 3600);
    $days = round($diff / 86400);
    $weeks = round($diff / 604800);
    $months = round($diff / 2419200);
    $years = round($diff / 29030400);
    
    if ($seconds <= 60) {
        return "Just now";
    } else if ($minutes <= 60) {
        return ($minutes == 1) ? "1 minute ago" : "$minutes minutes ago";
    } else if ($hours <= 24) {
        return ($hours == 1) ? "1 hour ago" : "$hours hours ago";
    } else if ($days <= 7) {
        return ($days == 1) ? "Yesterday" : "$days days ago";
    } else if ($weeks <= 4) {
        return ($weeks == 1) ? "1 week ago" : "$weeks weeks ago";
    } else if ($months <= 12) {
        return ($months == 1) ? "1 month ago" : "$months months ago";
    } else {
        return ($years == 1) ? "1 year ago" : "$years years ago";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Company Internships</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        .card{
            margin-bottom:20px;
            padding:15px;
        }
        .btn{
            padding:6px 12px;
            background:#2a5298;
            color:white;
            text-decoration:none;
            border-radius:5px;
            display:inline-block;
            margin-top:10px;
        }
        .posted-date {
            color: #666;
            font-size: 12px;
            margin-bottom: 10px;
        }
        .app-count-badge {
            background: #17a2b8;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            margin-left: 10px;
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <a href="company_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="add_internship.php"><i class="fa fa-briefcase"></i> Post Internship</a>
    <a href="add_placement.php"><i class="fa fa-briefcase"></i> Post Placement</a>
    <a href="view_internship_company.php"><i class="fa fa-eye"></i> View Internships</a>
    <a href="view_applications.php"><i class="fa fa-users"></i> View Applications</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<!-- MAIN -->
<div class="main">

<div class="navbar">
    Welcome <?php echo $_SESSION['user']['name']; ?>
</div>

<h2>My Posted Internships</h2>

<?php if(count($internships) > 0): ?>
    <?php foreach($internships as $row): ?>
        <div class="card">
            <div class="posted-date">
                <i class="fa fa-clock"></i> Posted <?php echo timeAgo($row['created_at']); ?>
                <span class="app-count-badge" style="float: right;">
                    <i class="fa fa-users"></i> <?php echo $row['total_applications']; ?> applied
                </span>
            </div>
            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
            <p><b>Qualification:</b> <?php echo htmlspecialchars($row['qualification']); ?></p>
            <p><b>Designation:</b> <?php echo htmlspecialchars($row['designation']); ?></p>
            <p><b>Duration:</b> <?php echo htmlspecialchars($row['period']); ?></p>
            <p><b>Stipend:</b> <?php echo htmlspecialchars($row['stipend']); ?></p>
            <p><b>Skills:</b> <?php echo htmlspecialchars($row['skills']); ?></p>
            <p><?php echo nl2br(htmlspecialchars($row['description'])); ?></p>
            <a href="edit_internship.php?id=<?php echo $row['id']; ?>" class="btn">Edit Now</a>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="card">
        <h3>No internships posted yet.</h3>
    </div>
<?php endif; ?>

</div>

</body>
</html>