<?php
session_start();

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

include "../config/db.php";

$db = (new Database())->connect();

// Get all companies
$stmt = $db->prepare("SELECT * FROM companies ORDER BY id DESC");
$stmt->execute();
$companies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Validation function
function checkCompanyCompleteness($company) {
    $required = ['company_name', 'email', 'hr_name', 'phone', 'location'];
    $missing = [];
    
    foreach($required as $field) {
        if(empty($company[$field])) {
            $missing[] = $field;
        }
    }
    
    // Email validation
    if(!empty($company['email']) && !filter_var($company['email'], FILTER_VALIDATE_EMAIL)) {
        $missing[] = 'valid_email';
    }
    
    // Phone validation
    if(!empty($company['phone']) && !preg_match('/^[0-9]{10}$/', preg_replace('/[^0-9]/', '', $company['phone']))) {
        $missing[] = 'valid_phone';
    }
    
    return count($missing) === 0;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Companies Profile</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        body{
            font-family: Arial;
            background:#f4f4f4;
        }
        .company-card{
            background:white;
            padding:20px;
            margin-bottom:20px;
            border-radius:10px;
            box-shadow:0 0 10px rgba(0,0,0,0.1);
        }
        .profile-row{
            margin:8px 0;
        }
        .label{
            font-weight:bold;
            color:#333;
            display: inline-block;
            width: 150px;
        }
        .value{
            color:#555;
        }
        .title{
            color:#2a5298;
            margin-bottom:10px;
        }
        .status-approved{
            color: green;
            font-weight: bold;
        }
        .status-pending{
            color: orange;
            font-weight: bold;
        }
        .complete-badge{
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
            margin-left: 10px;
        }
        .complete-yes{
            background: #d4edda;
            color: #155724;
        }
        .complete-no{
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <a href="admin_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="company_history.php"><i class="fa fa-building"></i> Companies</a>
    <a href="student_history.php"><i class="fa fa-file"></i> Students</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<!-- MAIN -->
<div class="main">

    <div class="navbar">
        Admin Panel - <?php echo $_SESSION['user']['name']; ?>
    </div>

    <h2>All Company Profiles</h2>

    <?php foreach($companies as $company): 
        $isComplete = checkCompanyCompleteness($company);
    ?>
    <div class="company-card">
        <h2 class="title">
            <?= htmlspecialchars($company['company_name']); ?>
            <span class="complete-badge <?php echo $isComplete ? 'complete-yes' : 'complete-no'; ?>">
                <?php echo $isComplete ? '✓ Complete' : '⚠️ Incomplete'; ?>
            </span>
            <span class="status-<?php echo $company['status']; ?>" style="float: right;">
                <?php echo ucfirst($company['status']); ?>
            </span>
        </h2>
        
        <div class="profile-row">
            <span class="label">HR Name:</span>
            <span class="value"><?= htmlspecialchars($company['hr_name']) ?: '<span style="color:red;">Not provided</span>'; ?></span>
        </div>
        
        <div class="profile-row">
            <span class="label">Email:</span>
            <span class="value"><?= htmlspecialchars($company['email']) ?: '<span style="color:red;">Not provided</span>'; ?></span>
        </div>
        
        <div class="profile-row">
            <span class="label">Phone:</span>
            <span class="value"><?= htmlspecialchars($company['phone']) ?: '<span style="color:red;">Not provided</span>'; ?></span>
        </div>
        
        <div class="profile-row">
            <span class="label">Website:</span>
            <span class="value"><?= htmlspecialchars($company['website']) ?: 'Not provided'; ?></span>
        </div>
        
        <div class="profile-row">
            <span class="label">Location:</span>
            <span class="value"><?= htmlspecialchars($company['location']) ?: '<span style="color:red;">Not provided</span>'; ?></span>
        </div>
        
        <div class="profile-row">
            <span class="label">Industry Type:</span>
            <span class="value"><?= htmlspecialchars($company['industry_type']) ?: 'Not specified'; ?></span>
        </div>
        
        <div class="profile-row">
            <span class="label">Post For:</span>
            <span class="value">
                <?php 
                if($company['post_for'] == 'internship') echo '🎯 Internship Only';
                elseif($company['post_for'] == 'placement') echo '💼 Placement Only';
                elseif($company['post_for'] == 'both') echo '✨ Both';
                else echo 'Not specified';
                ?>
            </span>
        </div>
        
        <div class="profile-row">
            <span class="label">GST Number:</span>
            <span class="value"><?= htmlspecialchars($company['gst_number']) ?: 'Not provided'; ?></span>
        </div>
        
        <div class="profile-row">
            <span class="label">Employee Count:</span>
            <span class="value"><?= htmlspecialchars($company['employee_count']) ?: 'Not specified'; ?></span>
        </div>
        
        <div class="profile-row">
            <span class="label">Year Established:</span>
            <span class="value"><?= htmlspecialchars($company['year_established']) ?: 'Not specified'; ?></span>
        </div>
        
        <?php if($company['description']): ?>
            <div class="profile-row">
                <span class="label">Description:</span>
                <span class="value"><?= nl2br(htmlspecialchars($company['description'])); ?></span>
            </div>
        <?php endif; ?>
        
        <div class="profile-row">
            <span class="label">Registered On:</span>
            <span class="value"><?= date('d-m-Y H:i:s', strtotime($company['created_at'])); ?></span>
        </div>
        
        <?php if(!$isComplete && $company['status'] == 'pending'): ?>
            <div style="margin-top: 15px; padding: 10px; background: #fff3cd; border-radius: 5px;">
                <strong style="color: #856404;">⚠️ Cannot Approve - Missing Information:</strong>
                <ul style="margin: 5px 0 0 20px;">
                    <?php if(empty($company['company_name'])) echo "<li>Company Name</li>"; ?>
                    <?php if(empty($company['email'])) echo "<li>Email</li>"; ?>
                    <?php if(empty($company['hr_name'])) echo "<li>HR Name</li>"; ?>
                    <?php if(empty($company['phone'])) echo "<li>Phone Number</li>"; ?>
                    <?php if(empty($company['location'])) echo "<li>Location</li>"; ?>
                    <?php if(empty($company['post_for'])) echo "<li>Post Preference (Internship/Placement/Both)</li>"; ?>
                    <?php if(empty($company['industry_type'])) echo "<li>Industry Type</li>"; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

</div>

</body>
</html>