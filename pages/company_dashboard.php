<?php
session_start();

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'company') {
    header("Location: login.php");
    exit;
}

include "../config/db.php";

$db = (new Database())->connect();

$company_id = $_SESSION['user']['id'];
$company = null;

// Get company details including post_for preference
$stmt = $db->prepare("SELECT * FROM companies WHERE id = ?");
$stmt->execute([$company_id]);
$company = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$company) {
    header("Location: logout.php");
    exit;
}

$companyName = $company['company_name'];
$postFor = $company['post_for']; // internship, placement, or both

// Total internships posted (only if company posts internships)
$internCount = 0;
if($postFor == 'internship' || $postFor == 'both') {
    $stmt1 = $db->prepare("SELECT COUNT(*) FROM internships WHERE company_id = ?");
    $stmt1->execute([$company_id]);
    $internCount = $stmt1->fetchColumn();
}

// Total placements posted (only if company posts placements)
$placementCount = 0;
if($postFor == 'placement' || $postFor == 'both') {
    $stmt3 = $db->prepare("SELECT COUNT(*) FROM placements WHERE company_id = ?");
    $stmt3->execute([$company_id]);
    $placementCount = $stmt3->fetchColumn();
}

// Total applicants (for internships and placements)
$appCount = 0;
if($postFor == 'internship' || $postFor == 'both') {
    $stmt2 = $db->prepare("
        SELECT COUNT(*) 
        FROM applications a
        JOIN internships i ON a.internship_id = i.id
        WHERE i.company_id = ?
    ");
    $stmt2->execute([$company_id]);
    $appCount += $stmt2->fetchColumn();
}
if($postFor == 'placement' || $postFor == 'both') {
    $stmt4 = $db->prepare("
        SELECT COUNT(*) 
        FROM placement_applications pa
        JOIN placements p ON pa.placement_id = p.id
        WHERE p.company_id = ?
    ");
    $stmt4->execute([$company_id]);
    $appCount += $stmt4->fetchColumn();
}

$userName = $_SESSION['user']['name'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Company Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        .dashboard-cards {
            display: flex;
            gap: 20px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .dashboard-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            flex: 1;
            min-width: 200px;
            transition: transform 0.3s;
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        .dashboard-card i {
            font-size: 40px;
            color: #2a5298;
            margin-bottom: 10px;
        }
        .dashboard-card .number {
            font-size: 32px;
            font-weight: bold;
            color: #2a5298;
        }
        .dashboard-card .label {
            color: #666;
            margin-top: 5px;
        }
        .dashboard-card a {
            display: inline-block;
            margin-top: 15px;
            color: #2a5298;
            text-decoration: none;
        }
        .post-badge {
            background: #28a745;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }
        .warning-message {
            background: #fff3cd;
            color: #856404;
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #ffc107;
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <!-- PROFILE (NEW ADDED) -->
    <div class="profile-side" onclick="toggleProfile()">
    <img src="../uploads/profile_image.jpg ?php echo $user['profile_pic']; ?>width="80" height="80">
        <h3>Profile</h3>
       
    </div>
    <hr>
    <a href="company_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    
    <!-- Show Post Internship only if company allows internships -->
    <?php if($postFor == 'internship' || $postFor == 'both'): ?>
        <a href="add_internship.php"><i class="fa fa-briefcase"></i> Post Internship</a>
       
    <?php endif; ?>
    
    <!-- Show Post Placement only if company allows placements -->
    <?php if($postFor == 'placement' || $postFor == 'both'): ?>
        <a href="add_placement.php"><i class="fa fa-briefcase"></i> Post Placement</a>
       
    <?php endif; ?>
    
    <!-- View Applications - Always show if there are any applications -->
    <a href="view_application.php"><i class="fa fa-users"></i> View Applications</a>
    
       <a href="report.php"><i class="fa fa-chart-line"></i>  Company Reports</a>
 
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<!-- MAIN -->
<div class="main">

    <div class="navbar">
        Welcome <?php echo $_SESSION['user']['name']; ?>
        <span class="post-badge" style="float: right;">
            <?php 
            if($postFor == 'internship') echo '🎯 Posting: Internship Only';
            elseif($postFor == 'placement') echo '💼 Posting: Placement Only';
            else echo '✨ Posting: Both';
            ?>
        </span>
    </div>

    <!-- Warning message if company selected only one type -->
    <?php if($postFor == 'internship'): ?>
        <div class="warning-message">
            <i class="fa fa-info-circle"></i> 
            You have selected <strong>Internship Only</strong> during registration. You can only post and manage internships.
           </div>
    <?php elseif($postFor == 'placement'): ?>
        <div class="warning-message">
            <i class="fa fa-info-circle"></i> 
            You have selected <strong>Placement Only</strong> during registration. You can only post and manage placements.
           </div>
    <?php endif; ?>

    <!-- PROFILE PANEL -->
    <div id="profilePanel" class="profile-panel" style="display:none;">
        <h2>My Company Profile</h2>
        <p><b>Company:</b> <?php echo $company['company_name']; ?></p>
        <p><b>Email:</b> <?php echo $company['email']; ?></p>
        <p><b>HR Name:</b> <?php echo $company['hr_name']; ?></p>
        <p><b>Phone:</b> <?php echo $company['phone']; ?></p>
        <p><b>Location:</b> <?php echo $company['location']; ?></p>
        <p><b>Industry Type:</b> <?php echo $company['industry_type']; ?></p>
        <p><b>Post For:</b> 
            <?php 
            if($company['post_for'] == 'internship') echo '🎯 Internship Only';
            elseif($company['post_for'] == 'placement') echo '💼 Placement Only';
            else echo '✨ Both Internship & Placement';
            ?>
        </p>
        <p><b>Status:</b> 
            <?php 
            if($company['status'] == 'approved') echo '<span style="color:green;">✓ Approved</span>';
            elseif($company['status'] == 'pending') echo '<span style="color:orange;">⏳ Pending Approval</span>';
            else echo $company['status'];
            ?>
        </p>
    </div>

    <h2>Company Dashboard</h2>

    <!-- DASHBOARD CARDS -->
    <div class="dashboard-cards">
        <?php if($postFor == 'internship' || $postFor == 'both'): ?>
            <div class="dashboard-card">
                <i class="fa fa-briefcase"></i>
                <div class="number"><?php echo $internCount; ?></div>
                <div class="label">Internships Posted</div>
                <a href="view_internship_company.php">View Details →</a>
            </div>
        <?php endif; ?>

        <?php if($postFor == 'placement' || $postFor == 'both'): ?>
            <div class="dashboard-card">
                <i class="fa fa-briefcase"></i>
                <div class="number"><?php echo $placementCount; ?></div>
                <div class="label">Placements Posted</div>
                <a href="view_placement_company.php">View Details →</a>
            </div>
        <?php endif; ?>

        <div class="dashboard-card">
            <i class="fa fa-users"></i>
            <div class="number"><?php echo $appCount; ?></div>
            <div class="label">Total Applicants</div>
            <a href="view_application.php">View Details →</a>
        </div>
    </div>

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