<?php
session_start();

include "../config/db.php";

if(!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$db = (new Database())->connect();

if(!isset($_GET['id'])) {
    die("Invalid Internship ID");
}

$internship_id = $_GET['id'];
$student_id = $_SESSION['user']['id'];

// Fetch internship details
$stmt = $db->prepare("SELECT * FROM internships WHERE id = ?");
$stmt->execute([$internship_id]);
$internship = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Apply for Internship</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .container{
            width:500px;
            margin:50px auto;
            background:#fff;
            padding:30px;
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
            background:#2a5298;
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
    <h2>Apply for Internship</h2>
    <h3><?php echo htmlspecialchars($internship['title']); ?></h3>
    <p><b>Company:</b> <?php echo htmlspecialchars($internship['company_name']); ?></p>
    <hr>

    <form action="apply_process.php" method="POST">
        <input type="hidden" name="internship_id" value="<?php echo $internship_id; ?>">

        <label>Your Name</label>
        <input type="text" value="<?php echo $_SESSION['user']['name']; ?>" readonly>

        <label>Your Email</label>
        <input type="email" value="<?php echo $_SESSION['user']['email']; ?>" readonly>

        <button type="submit">Submit Application</button>
    </form>
</div>

</body>
</html>