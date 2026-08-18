<?php
session_start();
include "../config/db.php";
include "../classes/User.php";

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$db = (new Database())->connect();
$user = new User($db);

// Get pending companies with details for validation
$stmt = $db->prepare("SELECT * FROM companies WHERE status = 'pending'");
$stmt->execute();
$pendingCompanies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get approved companies
$approvedCompanies = $user->getApprovedCompanies();
$totalStudents = count($user->getAllStudents());

// Validation function to check if company is ready for approval
function isCompanyReadyForApproval($company) {
    $errors = array();
    
    // Check required fields
    if(empty($company['company_name'])) {
        $errors[] = "Company name is missing";
    }
    if(empty($company['email'])) {
        $errors[] = "Email is missing";
    }
    if(empty($company['hr_name'])) {
        $errors[] = "HR/Contact person name is missing";
    }
    if(empty($company['phone'])) {
        $errors[] = "Phone number is missing";
    }
    if(empty($company['location'])) {
        $errors[] = "Location is missing";
    }
    
    // Validate email format
    if(!empty($company['email']) && !filter_var($company['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    // Validate phone number (10 digits)
    if(!empty($company['phone']) && !preg_match('/^[0-9]{10}$/', preg_replace('/[^0-9]/', '', $company['phone']))) {
        $errors[] = "Phone number should be 10 digits";
    }
    
    if(!empty($company['gst_number'])) {
        $gst_pattern = '/^GSTN[0-9]{4}[A-Z][0-9]$/';
        if(!preg_match($gst_pattern, $company['gst_number'])) {
            $errors[] = "Invalid GST Number format. Format should be: GSTN followed by 4 digits, then 1 letter (A-Z), then 1 digit (e.g., GSTN5000H2, GSTN5000J8)";
        }
    }
    
    // Check if post_for is selected
    if(empty($company['post_for'])) {
        $errors[] = "Post preference (Internship/Placement/Both) is not selected";
    }
    
    // Check if industry type is selected
    if(empty($company['industry_type'])) {
        $errors[] = "Industry type is not selected";
    }
    
    return array('is_ready' => count($errors) === 0, 'errors' => $errors);
}

// Handle approval with validation
if(isset($_GET['approve'])) {
    $id = $_GET['approve'];
    
    // Get company details
    $stmt = $db->prepare("SELECT * FROM companies WHERE id = ?");
    $stmt->execute([$id]);
    $company = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($company) {
        $validation = isCompanyReadyForApproval($company);
        
        if($validation['is_ready']) {
            $user->approveCompany($id);
            $approveMessage = "Company approved successfully!";
            $approveType = "success";
        } else {
            $approveError = "Cannot approve this company due to missing information:<br>" . implode("<br>", $validation['errors']);
            $approveType = "error";
        }
    }
    
    header("Location: admin_dashboard.php?msg=" . urlencode($approveMessage ?? $approveError) . "&type=" . ($approveType ?? 'error'));
    exit;
}

// Get message from URL if any
$message = isset($_GET['msg']) ? urldecode($_GET['msg']) : '';
$messageType = isset($_GET['type']) ? $_GET['type'] : '';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        body{font-family:Arial;background:#f4f4f4;}
        table{background:white;margin-top:20px;border-collapse:collapse;width:100%;}
        th{background:#2a5298;color:white;padding:12px;}
        td{padding:12px;text-align:center;}
        .btn{
            background:green;
            color:white;
            padding:6px 12px;
            text-decoration:none;
            border-radius:5px;
        }
        .cards{
            display:flex;
            gap:20px;
            margin-top:20px;
            flex-wrap: wrap;
        }
        .card-box{
            flex:1;
            min-width: 200px;
            background:white;
            padding:20px;
            border-radius:10px;
            box-shadow:0 0 10px rgba(0,0,0,0.1);
            text-align:center;
        }
        .card-box h2{
            font-size:30px;
            color:#2a5298;
        }
        .btn-view{
            display:inline-block;
            margin-top:15px;
            background:#2a5298;
            color:white;
            padding:8px 35px;
            text-decoration:none;
            border-radius:5px;
        }
        .btn-view:hover{
            background:#1e3f73;
        }
        .company-card {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            border-left: 5px solid #ffaa44;
        }
        .company-card.approved {
            border-left-color: green;
        }
        .company-card h3 {
            margin: 0 0 10px 0;
            color: #2a5298;
        }
        .company-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 10px;
            margin: 15px 0;
        }
        .detail-item {
            font-size: 14px;
        }
        .detail-label {
            font-weight: bold;
            color: #555;
        }
        .detail-value {
            color: #333;
        }
        .validation-status {
            margin: 15px 0;
            padding: 10px;
            border-radius: 5px;
            font-size: 14px;
        }
        .validation-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .validation-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .validation-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }
        .btn-approve {
            background: green;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            margin-top: 10px;
            border: none;
            cursor: pointer;
        }
        .btn-approve:hover {
            background: darkgreen;
        }
        .btn-disabled {
            background: #ccc;
            color: #666;
            padding: 10px 20px;
            border-radius: 5px;
            display: inline-block;
            margin-top: 10px;
            cursor: not-allowed;
        }
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .message-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .missing-info-list {
            margin-top: 10px;
            padding-left: 20px;
        }
        .missing-info-list li {
            margin: 5px 0;
        }
        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-pending {
            background: #ffaa44;
            color: #333;
        }
        .status-approved {
            background: green;
            color: white;
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <a href="admin_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="companies.php"><i class="fa fa-users"></i> Companies</a>
    <a href="view_student.php"><i class="fa fa-file"></i> Students</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<!-- MAIN -->
<div class="main">

    <div class="navbar">
        Admin Panel - <?php echo $_SESSION['user']['name']; ?>
    </div>
    

    <?php if($message): ?>
        <div class="message message-<?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <h2>Pending Company Approvals</h2>

        <table border="1">
    <tr>
        <th>Company</th>
        <th>HR Name</th>
        <th>Email</th>
        <th>Phone</th>
        <th>Registration Number</th>
        <th>Industry Type</th>
       <th>Employee Count</th>
       <th>Established Year</th>
        <th>Website</th>
        <th>Location</th>
        <th>Status</th>
        <th>Action</th>
    </tr>

    <?php foreach($pendingCompanies as $row): ?>
    <tr>
        <td><?= $row['company_name']; ?></td>
        <td><?= $row['hr_name']; ?></td>
        <td><?= $row['email']; ?></td>
         <td><?= $row['phone']; ?></td>
          <td><?= $row['gst_number']; ?></td>
           <td><?= $row['industry_type']; ?></td>
             <td><?= $row['employee_count']; ?></td>
         <td><?= $row['year_established']; ?></td>
        <td><?= $row['website']; ?></td>
        <td><?= $row['location']; ?></td>
        <td><?= $row['status']; ?></td>
        <td>
            <a class="btn" href="admin_dashboard.php?approve=<?= $row['id']; ?>">Accept</a>
        </td>
    </tr>
    <?php endforeach; ?>
</table>

    <!-- PENDING COMPANIES SECTION -->
    <h2 id="pending-section" style="margin-top: 40px;">Reason:</h2>
    
    <?php if(count($pendingCompanies) > 0): ?>
        <?php foreach($pendingCompanies as $company): 
            $validation = isCompanyReadyForApproval($company);
        ?>
            <div class="company-card">
                <h3>
                    <?php echo htmlspecialchars($company['company_name']); ?>
                    <span class="status-badge status-pending" style="float: right;">Pending</span>
                </h3>
                
                <div class="company-details">
                    <div class="detail-item">
                        <span class="detail-label">Company Email:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($company['email']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">HR Name:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($company['hr_name']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Phone:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($company['phone']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Location:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($company['location']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Industry:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($company['industry_type']) ?: 'Not specified'; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Post For:</span>
                        <span class="detail-value">
                            <?php 
                            if($company['post_for'] == 'internship') echo 'Internship Only';
                            elseif($company['post_for'] == 'placement') echo 'Placement Only';
                            elseif($company['post_for'] == 'both') echo 'Both';
                            else echo 'Not specified';
                            ?>
                        </span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">GST Number:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($company['gst_number']) ?: 'Not provided'; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Website:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($company['website']) ?: 'Not provided'; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Employee Count:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($company['employee_count']) ?: 'Not specified'; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Year Established:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($company['year_established']) ?: 'Not specified'; ?></span>
                    </div>
                </div>
                
                <?php if($company['description']): ?>
                    <div class="detail-item" style="grid-column: 1/-1;">
                        <span class="detail-label">Description:</span>
                        <p style="margin: 5px 0 0 0;"><?php echo nl2br(htmlspecialchars($company['description'])); ?></p>
                    </div>
                <?php endif; ?>
                
                <!-- Validation Status -->
                <div class="validation-status <?php echo $validation['is_ready'] ? 'validation-success' : 'validation-error'; ?>">
                    <strong>
                        <?php echo $validation['is_ready'] ? '✓ Ready for Approval' : '✗ Missing Information - Cannot Approve Yet'; ?>
                    </strong>
                    <?php if(!$validation['is_ready']): ?>
                        <ul class="missing-info-list">
                            <?php foreach($validation['errors'] as $error): ?>
                                <li>⚠️ <?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                
                <!-- Approval Button -->
                <?php if($validation['is_ready']): ?>
                    <a href="admin_dashboard.php?approve=<?php echo $company['id']; ?>" 
                       class="btn-approve" 
                       onclick="return confirm('Are you sure you want to approve <?php echo addslashes($company['company_name']); ?>?')">
                        ✓ Approve Company
                    </a>
                <?php else: ?>
                    <button class="btn-disabled" disabled>
                        ⚠️ Cannot Approve - Complete Missing Info
                    </button>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="card-box" style="text-align: center;">
            <p>No pending companies at this time.</p>
        </div>
    <?php endif; ?>

</div>

</body>
</html>