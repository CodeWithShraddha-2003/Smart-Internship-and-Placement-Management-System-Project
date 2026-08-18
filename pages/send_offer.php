<?php
session_start();

include "../config/db.php";

if(!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$db = (new Database())->connect();

/* =========================
   GET DATA
========================= */
$student_id = $_GET['student_id'] ?? null;
$internship_id = $_GET['internship_id'] ?? null;
$placement_id = $_GET['placement_id'] ?? null;

if(!$student_id) {
    die("Invalid Request");
}

/* =========================
   GET COMPANY
========================= */
$company_id = $_SESSION['user']['id'];
$company_name = $_SESSION['user']['name'];

/* =========================
   FETCH STUDENT FROM students TABLE
========================= */
$stmt = $db->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$student) {
    die("Student not found");
}

/* =========================
   FETCH DATA
========================= */
$type = "";
$data = [];

if($internship_id) {
    $type = "Internship";
    $stmt2 = $db->prepare("SELECT * FROM internships WHERE id = ?");
    $stmt2->execute([$internship_id]);
    $data = $stmt2->fetch(PDO::FETCH_ASSOC);
} elseif($placement_id) {
    $type = "Placement";
    $stmt2 = $db->prepare("SELECT * FROM placements WHERE id = ?");
    $stmt2->execute([$placement_id]);
    $data = $stmt2->fetch(PDO::FETCH_ASSOC);
} else {
    die("Invalid Request");
}

/* =========================
   CHECK IF OFFER ALREADY EXISTS
========================= */
$check = $db->prepare("
    SELECT id FROM offer_letters
    WHERE student_id = ?
    AND company_id = ?
    AND (internship_id = ? OR (internship_id IS NULL AND ? IS NULL))
    AND (placement_id = ? OR (placement_id IS NULL AND ? IS NULL))
");

$check->execute([
    $student_id,
    $company_id,
    $internship_id,
    $internship_id,
    $placement_id,
    $placement_id
]);

if($check->rowCount() == 0) {
    $insert = $db->prepare("
        INSERT INTO offer_letters
        (student_id, company_id, internship_id, placement_id, offer_type, message, status, response)
        VALUES (?, ?, ?, ?, ?, ?, 'Pending', 'Pending')
    ");

    $message = "Congrats! You are selected for " . $type;

    $insert->execute([
        $student_id,
        $company_id,
        $internship_id,
        $placement_id,
        $type,
        $message
    ]);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Offer Letter</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .offer-box{
            width:700px;
            margin:30px auto;
            background:#fff;
            padding:30px;
            border-radius:10px;
            box-shadow:0px 0px 10px rgba(0,0,0,0.1);
        }
        .btn{
            padding:10px 20px;
            background:green;
            color:white;
            text-decoration:none;
            border-radius:5px;
        }
    </style>
</head>

<body>

<div class="offer-box">
    <h2 style="text-align:center;"><?php echo $type; ?> Offer Letter</h2>
    <hr><br>
    <p>Dear <b><?php echo $student['name']; ?></b>,</p>
    <p>Congratulations!</p>
    <p>We are pleased to offer you the position of <b><?php echo $data['designation']; ?></b> at <b><?php echo $company_name; ?></b>.</p>
    <p>Title: <b><?php echo $data['title']; ?></b></p>
    <br>
    <p>Regards,</p>
    <p><b><?php echo $company_name; ?></b></p>
    <br>
    <a href="view_application.php" class="btn">Back</a>
</div>

</body>
</html>