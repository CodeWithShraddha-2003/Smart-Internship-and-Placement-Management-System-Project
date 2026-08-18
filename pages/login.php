<?php
session_start();
include "../config/db.php";
include "../classes/User.php";

$db = (new Database())->connect();
$user = new User($db);

if($_POST) {
    $data = $user->login($_POST['email'], $_POST['password']);
    
    if($data && $data['role'] == $_POST['role']) {
        
        // Company approval check
        if($data['role'] == 'company' && $data['status'] != 'approved') {
            echo "<script>
            alert('Company approval pending from admin!');
            window.location.href='../index.php';
            </script>";
            exit;
        }
        
        $_SESSION['user'] = $data;
        
        if($data['role'] == 'admin') {
            header("Location: admin_dashboard.php");
            exit;
        } elseif($data['role'] == 'company') {
            header("Location: company_dashboard.php");
            exit;
        } else {
            header("Location: dashboard.php");
            exit;
        }
        
    } else {
        echo "<script>
        alert('Invalid Login Credentials or Role Mismatch!');
        window.location.href='../index.php';
        </script>";
    }
}
?>