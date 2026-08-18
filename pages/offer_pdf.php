<?php
session_start();

include "../config/db.php";

if(!isset($_GET['id'])){
    die("Invalid Offer Letter");
}

$db = (new Database())->connect();
$id = $_GET['id'];

$stmt = $db->prepare("
    SELECT 
        offer_letters.*,
        companies.company_name
    FROM offer_letters
    JOIN companies ON offer_letters.company_id = companies.id
    WHERE offer_letters.id = ?
");

$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$row){
    die("Offer Letter Not Found");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Offer Letter PDF</title>
    <style>
        body{
            background:#f4f4f4;
            font-family:Arial;
        }
        .letter{
            width:800px;
            margin:40px auto;
            background:white;
            padding:50px;
            border:2px solid #000;
        }
        h1{
            text-align:center;
            color:#2a5298;
        }
        h2{
            text-align:center;
            color:green;
            margin-bottom:30px;
        }
        p{
            font-size:18px;
            line-height:1.8;
        }
        .btn-area{
            text-align:center;
            margin-top:30px;
        }
        button{
            padding:10px 20px;
            background:#2a5298;
            color:white;
            border:none;
            cursor:pointer;
        }
    </style>
</head>

<body>

<div class="letter">
    <h1><?php echo $row['company_name']; ?></h1>
    <h2>OFFER LETTER</h2>
    <p>Dear Student,</p>
    <p><?php echo nl2br($row['message']); ?></p>
    <p><b>Status:</b> <?php echo $row['status']; ?></p>
    <p><b>Date:</b> <?php echo $row['created_at']; ?></p>
    <br><br>
    <p>Regards,</p>
    <p><b><?php echo $row['company_name']; ?></b></p>
</div>

<div class="btn-area">
    <button onclick="window.print()">Save / Print PDF</button>
</div>

</body>
</html>