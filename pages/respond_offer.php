<?php
session_start();
include "../config/db.php";

if(!isset($_GET['id']) || !isset($_GET['action'])) {
    die("Invalid Request");
}

$db = (new Database())->connect();

$id = $_GET['id'];
$action = $_GET['action'];

if($action != "Accepted" && $action != "Rejected") {
    die("Invalid Action");
}

// UPDATE RESPONSE
$stmt = $db->prepare("UPDATE offer_letters SET response = ? WHERE id = ?");
$stmt->execute([$action, $id]);

header("Location: view_offer_letters.php");
exit;
?>