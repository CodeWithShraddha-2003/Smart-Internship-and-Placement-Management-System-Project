<?php
session_start();

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

include "../config/db.php";
include "../classes/User.php";

$db = (new Database())->connect();
$user = new User($db);

$students = $user->getAllStudents();
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Students</title>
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
            color:#007bff;
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <a href="admin_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="companies.php"><i class="fa fa-building"></i> Companies</a>
    <a href="view_student.php"><i class="fa fa-file"></i> Student</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<!-- MAIN -->
<div class="main">

    <div class="navbar">
        Admin Panel - <?php echo $_SESSION['user']['name']; ?>
    </div>

    <h2>Student Profiles</h2>

    <?php if(count($students) > 0): ?>
        <?php foreach($students as $student): ?>
            <div class="card">
                <h3><?php echo $student['name']; ?></h3>
                <p><b>Email:</b> <?php echo $student['email']; ?></p>
                <p><b>Qualification:</b> <?php echo $student['qualification']; ?></p>
                <p><b>Passout Year:</b> <?php echo $student['passout_year']; ?></p>
                 <p><b>University Name:</b> <?php echo $student['university_name']; ?></p>

                <p><b>Skills:</b> <?php echo $student['skills']; ?></p>
                <p><b>Experience:</b> <?php echo $student['experience']; ?> years</p>
                <p><b>Location:</b> <?php echo $student['location']; ?></p>
                <p><b>Expected Salary:</b> <?php echo $student['expected_salary']; ?></p>
              <p><b>Apply For:</b> <?php echo $student['apply_for']; ?></p>

                <?php if($student['resume']): ?>
                <p><b>Resume:</b> <a href="../uploads/<?php echo $student['resume']; ?>" target="_blank">Download</a></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="card">
            <p>No students found.</p>
        </div>
    <?php endif; ?>

</div>

</body>
</html>