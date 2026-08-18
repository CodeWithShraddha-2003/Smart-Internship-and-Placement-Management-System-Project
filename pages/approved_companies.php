<?php
session_start();
include "../config/db.php";
include "../classes/User.php";

$db = (new Database())->connect();
$user = new User($db);

$approvedCompanies = $user->getApprovedCompanies();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Approved Companies</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        body{font-family:Arial;background:#f4f4f4;}
        table{background:white;margin-top:20px;border-collapse:collapse;width:100%;}
        th{background:green;color:white;padding:12px;}
        td{padding:12px;text-align:center;}
    </style>
</head>

<body>

<div class="sidebar">
    <a href="admin_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="companies.php"><i class="fa fa-users"></i> Companies</a>
    <a href="view_student.php"><i class="fa fa-file"></i> Students</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">

<div class="navbar">
    Admin Panel - <?php echo $_SESSION['user']['name']; ?>
</div>

<h2>Approved Companies</h2>

<table border="1">
    <tr>
        <th>Company</th>
        <th>HR Name</th>
        <th>Email</th>
        <th>Website</th>
        <th>Location</th>
        <th>Status</th>
    </tr>

    <?php foreach($approvedCompanies as $row): ?>
    <tr>
        <td><?= $row['company_name']; ?></td>
        <td><?= $row['hr_name']; ?></td>
        <td><?= $row['email']; ?></td>
        <td><?= $row['website']; ?></td>
        <td><?= $row['location']; ?></td>
        <td style="color:green;font-weight:bold;">Approved</td>
    </tr>
    <?php endforeach; ?>
</table>

</div>

</body>
</html>