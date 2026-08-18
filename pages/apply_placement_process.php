<?php
session_start();

include "../config/db.php";

if(!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$db = (new Database())->connect();

/* CHECK POST */
if(!isset($_POST['placement_id'])) {
    die("Placement ID Missing");
}

$placement_id = $_POST['placement_id'];
$student_id = $_SESSION['user']['id'];

/* FETCH STUDENT FROM students TABLE */
$stmt1 = $db->prepare("
    SELECT *
    FROM students
    WHERE id = ?
");
$stmt1->execute([$student_id]);
$student = $stmt1->fetch(PDO::FETCH_ASSOC);

if(!$student){
    die("Student not found");
}

/* FETCH PLACEMENT */
$stmt2 = $db->prepare("
    SELECT *
    FROM placements
    WHERE id = ?
");
$stmt2->execute([$placement_id]);
$placement = $stmt2->fetch(PDO::FETCH_ASSOC);

if(!$placement){
    die("Placement not found");
}

/* CHECK QUALIFICATION */
$studentQualification = strtolower(trim($student['qualification']));
$placementQualification = strtolower(trim($placement['qualification']));

/* NOT ELIGIBLE */
if($studentQualification != $placementQualification){
    echo "
    <!DOCTYPE html>
    <html>
    <head>
        <title>Not Eligible</title>
        <link rel='stylesheet' href='../assets/css/style.css'>
    </head>
    <body>
        <div style='width:400px;margin:100px auto;background:white;padding:30px;border-radius:10px;text-align:center;box-shadow:0px 0px 10px rgba(0,0,0,0.1);'>
            <h2 style='color:red;'>You are not eligible for this placement</h2>
            <p>Your qualification does not match the placement requirements.</p>
            <br>
            <a href='view_placement.php' style='background:#2a5298;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>Back</a>
        </div>
    </body>
    </html>
    ";
    exit;
}

/* CHECK ALREADY APPLIED */
$check = $db->prepare("
    SELECT *
    FROM placement_applications
    WHERE student_id = ?
    AND placement_id = ?
");
$check->execute([$student_id, $placement_id]);

if($check->rowCount() > 0){
    echo "
    <!DOCTYPE html>
    <html>
    <head>
        <title>Already Applied</title>
        <link rel='stylesheet' href='../assets/css/style.css'>
    </head>
    <body>
        <div style='width:400px;margin:100px auto;background:white;padding:30px;border-radius:10px;text-align:center;box-shadow:0px 0px 10px rgba(0,0,0,0.1);'>
            <h2 style='color:orange;'>You already applied for this placement</h2>
            <br>
            <a href='my_applications.php' style='background:#2a5298;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>View Applications</a>
        </div>
    </body>
    </html>
    ";
    exit;
}

/* INSERT APPLICATION */
$stmt3 = $db->prepare("
    INSERT INTO placement_applications
    (student_id, placement_id)
    VALUES (?, ?)
");

$result = $stmt3->execute([$student_id, $placement_id]);

/* SUCCESS */
if($result){
    echo "
    <!DOCTYPE html>
    <html>
    <head>
        <title>Application Submitted</title>
        <link rel='stylesheet' href='../assets/css/style.css'>
    </head>
    <body>
        <div style='width:400px;margin:100px auto;background:white;padding:30px;border-radius:10px;text-align:center;box-shadow:0px 0px 10px rgba(0,0,0,0.1);'>
            <h2 style='color:green;'>Placement Application Submitted Successfully</h2>
            <br>
            <a href='my_applications.php' style='background:#2a5298;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>View Applications</a>
        </div>
    </body>
    </html>
    ";
} else {
    echo "Application Failed";
}
?>