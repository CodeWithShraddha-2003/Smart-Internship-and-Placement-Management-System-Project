<?php
session_start();

if(!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

include "../config/db.php";

$db = (new Database())->connect();
$student_id = $_SESSION['user']['id'];

// Fetch internship applications
$stmt1 = $db->prepare("
    SELECT 
        'Internship' AS type,
        a.id,
        a.student_id,
        a.internship_id,
        a.status,
        a.applied_at,
        i.title,
        i.company_name as company,
        i.designation,
        i.period,
        i.stipend,
        i.skills,
        i.description
    FROM applications a
    JOIN internships i ON a.internship_id = i.id
    WHERE a.student_id = ?
    ORDER BY a.applied_at DESC
");

$stmt1->execute([$student_id]);
$internships = $stmt1->fetchAll(PDO::FETCH_ASSOC);

// Fetch placement applications
$stmt2 = $db->prepare("
    SELECT
        'Placement' AS type,
        pa.id,
        pa.student_id,
        pa.placement_id,
        pa.applied_at,
        p.title,
        p.company_name as company,
        p.qualification,
        p.experience,
        p.designation,
        p.salary,
        p.skills,
        p.description
    FROM placement_applications pa
    JOIN placements p ON pa.placement_id = p.id
    WHERE pa.student_id = ?
    ORDER BY pa.applied_at DESC
");

$stmt2->execute([$student_id]);
$placements = $stmt2->fetchAll(PDO::FETCH_ASSOC);

$applications = array_merge($internships, $placements);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Applications</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        .card{
            background:#fff;
            padding:20px;
            margin-bottom:20px;
            border-radius:10px;
            box-shadow:0px 0px 10px rgba(0,0,0,0.1);
        }
        .card h3{
            color:#2a5298;
        }
        .status-pending{
            color:orange;
            font-weight:bold;
        }
        .status-approved{
            color:green;
            font-weight:bold;
        }
        .status-rejected{
            color:red;
            font-weight:bold;
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <a href="dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="view_internships.php"><i class="fa fa-briefcase"></i> Internships</a>
    <a href="view_placement.php"><i class="fa fa-building"></i> Placements</a>
    <a href="my_applications.php"><i class="fa fa-file"></i> My Applications</a>
    <a href="view_offer_letters.php"><i class="fa fa-envelope"></i> Offer Letters</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<!-- MAIN -->
<div class="main">

    <div class="navbar">
        Welcome <?php echo $_SESSION['user']['name']; ?>
    </div>

    <h2>My Applications</h2>

    <?php if(count($applications) > 0): ?>
        <?php foreach($applications as $row): ?>
        <div class="card">
            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
            <p><b>Type:</b> <?php echo htmlspecialchars($row['type']); ?></p>
            <p><b>Company:</b> <?php echo htmlspecialchars($row['company']); ?></p>
            
            <?php if($row['type'] == 'Internship'): ?>
                <p><b>Designation:</b> <?php echo htmlspecialchars($row['designation']); ?></p>
                <p><b>Duration:</b> <?php echo htmlspecialchars($row['period']); ?></p>
                <p><b>Stipend:</b> <?php echo htmlspecialchars($row['stipend']); ?></p>
                <p><b>Application Status:</b> 
                    <?php if($row['status'] == 'Pending'): ?>
                        <span class="status-pending">⏳ Pending</span>
                    <?php elseif($row['status'] == 'Approved'): ?>
                        <span class="status-approved">✓ Approved</span>
                    <?php elseif($row['status'] == 'Rejected'): ?>
                        <span class="status-rejected">✗ Rejected</span>
                    <?php else: ?>
                        <?php echo $row['status']; ?>
                    <?php endif; ?>
                </p>
            <?php endif; ?>

            <?php if($row['type'] == 'Placement'): ?>
                <p><b>Required Qualification:</b> <?php echo htmlspecialchars($row['qualification']); ?></p>
                <p><b>Experience Required:</b> <?php echo htmlspecialchars($row['experience']); ?></p>
                <p><b>Designation:</b> <?php echo htmlspecialchars($row['designation']); ?></p>
                <p><b>Salary:</b> <?php echo htmlspecialchars($row['salary']); ?></p>
            <?php endif; ?>

            <p><b>Skills Required:</b> <?php echo htmlspecialchars($row['skills']); ?></p>
            <p><b>Description:</b> <?php echo htmlspecialchars($row['description']); ?></p>
            <p><b>Applied On:</b> <?php echo date('d-m-Y H:i:s', strtotime($row['applied_at'])); ?></p>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="card">
            <p>No applications found.</p>
            <p><a href="view_internships.php">Browse Internships</a> | <a href="view_placement.php">Browse Placements</a></p>
        </div>
    <?php endif; ?>

</div>

</body>
</html>