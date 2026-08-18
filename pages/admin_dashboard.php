<?php
session_start();
include "../config/db.php";
include "../classes/User.php";

$db = (new Database())->connect();
$user = new User($db);

// Approve company
if(isset($_GET['approve'])) {
    $id = $_GET['approve'];
    $user->approveCompany($id);
    header("Location: admin_dashboard.php");
    exit;
}

// Counts
$pendingCompanies = count($user->getPendingCompanies());
$approvedCompanies = count($user->getApprovedCompanies());
$totalStudents = count($user->getAllStudents());
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        .cards{
            display:flex;
            gap:20px;
            margin-top:20px;
        }
        .card-box{
            flex:1;
            background:white;
            padding:5px;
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
    <a href="company_history.php"><i class="fa fa-users"></i> Companies</a>
    <a href="student_history.php"><i class="fa fa-file"></i> Students</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
    <a href="admin_report.php"><i class="fa fa-chart-line"></i>  admin Reports</a>

</div>

<!-- MAIN -->
<div class="main">

    <div class="navbar">
        Admin Panel - <?php echo $_SESSION['user']['name']; ?>
    </div>

    <h2>Dashboard Overview</h2>

    <!-- STATS CARDS -->
    <div class="cards">
        <div class="card-box">
            <h3>Pending Companies</h3>
            <h2><?= $pendingCompanies; ?></h2>
            <a href="pending_companies.php" class="btn-view">View</a>
        </div>

        <div class="card-box">
            <h3>Approved Companies</h3>
            <h2><?= $approvedCompanies; ?></h2>
            <a href="approved_companies.php" class="btn-view">View</a>
        </div>

        <div class="card-box">
            <h3>Total Students</h3>
            <h2><?= $totalStudents; ?></h2>
            <a href="student_history.php" class="btn-view">View</a>
        </div>
    </div>

</div>

</body>
</html>