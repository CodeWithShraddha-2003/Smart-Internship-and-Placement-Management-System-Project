<?php
session_start();

include "../config/db.php";

if(!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

if(!isset($_GET['id'])) {
    die("Invalid Placement ID");
}

$placement_id = $_GET['id'];
$user = $_SESSION['user'];
$student_id = $user['id'];

// Fetch student details from students table
$db = (new Database())->connect();
$stmt = $db->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Apply Placement</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .container{
            width:400px;
            margin:50px auto;
            background:#fff;
            padding:20px;
            border-radius:10px;
            box-shadow:0px 0px 10px rgba(0,0,0,0.1);
        }
        input, select{
            width:100%;
            padding:10px;
            margin:10px 0;
            border-radius:6px;
            border:1px solid #ccc;
        }
        button{
            width:100%;
            padding:10px;
            background:green;
            color:white;
            border:none;
            border-radius:6px;
            cursor:pointer;
        }
        label{
            font-weight:bold;
        }
    </style>
</head>

<body>

<div class="container">
    <h2>Apply for Placement</h2>

    <form action="apply_placement_process.php" method="POST">
        <input type="hidden" name="placement_id" value="<?php echo $placement_id; ?>">

        <label>Name</label>
        <input type="text" value="<?php echo $student['name']; ?>" readonly>

        <label>Email</label>
        <input type="email" value="<?php echo $student['email']; ?>" readonly>

        <label>Qualification</label>
        <input type="text" value="<?php echo $student['qualification']; ?>" readonly>

        <label>Experience</label>
        <input type="text" value="<?php echo $student['experience']; ?> years" readonly>

        <label>Skills</label>
        <input type="text" value="<?php echo $student['skills']; ?>" readonly>

        <label>Location</label>
        <input type="text" value="<?php echo $student['location']; ?>" readonly>

        <button type="submit">Submit Application</button>
    </form>
</div>

</body>
</html>