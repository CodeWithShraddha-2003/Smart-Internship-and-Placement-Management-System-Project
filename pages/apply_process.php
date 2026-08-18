<?php
session_start();
include "../config/db.php";

if(!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

try {
    $db = (new Database())->connect();

    // Student ID
    $student_id = $_SESSION['user']['id'];

    // POST DATA
    $internship_id = isset($_POST['internship_id']) ? $_POST['internship_id'] : null;

    if(empty($internship_id)) {
        die("Invalid internship ID");
    }

    // Check already applied
    $check = $db->prepare("
        SELECT id FROM applications 
        WHERE student_id = ? AND internship_id = ?
    ");
    $check->execute([$student_id, $internship_id]);

    if($check->rowCount() > 0) {
        echo "<script>
            alert('You have already applied for this internship!');
            window.location.href='my_applications.php';
        </script>";
        exit;
    }

    // Insert application WITHOUT location and qualification
    $stmt = $db->prepare("
        INSERT INTO applications 
        (student_id, internship_id, status)
        VALUES (?, ?, 'Pending')
    ");

    $stmt->execute([$student_id, $internship_id]);

    echo "<script>
        alert('Application submitted successfully!');
        window.location.href='my_applications.php';
    </script>";

} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>