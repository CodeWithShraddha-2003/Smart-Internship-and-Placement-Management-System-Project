<?php

include "../config/db.php";

$db = (new Database())->connect();

/* APPROVE COMPANY */

if(isset($_GET['id'])) {

    $id = $_GET['id'];

    $query = "UPDATE users 
              SET status='approved' 
              WHERE id=?";

    $stmt = $db->prepare($query);

    $stmt->execute([$id]);

    header("Location: approve_companies.php");
    exit;
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Approve Companies</title>

    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

<div class="container">

<h2>Pending Companies</h2>

<?php

$query = "SELECT * FROM users
          WHERE role='company'
          AND status='pending'";

$stmt = $db->prepare($query);

$stmt->execute();

while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

    echo "<div style='border:1px solid #ccc;
                        padding:15px;
                        margin:15px;
                        border-radius:10px;
                        background:#fff;'>";

    echo "<h3>".$row['company_name']."</h3>";

    echo "<p><b>HR Name:</b> ".$row['hr_name']."</p>";

    echo "<p><b>Email:</b> ".$row['email']."</p>";

    echo "<p><b>Website:</b> ".$row['website']."</p>";

    echo "<p><b>Location:</b> ".$row['location']."</p>";

    echo "<p><b>Phone:</b> ".$row['phone']."</p>";

    echo "<p><b>Registration ID:</b> ".$row['gst_number']."</p>";

    echo "<p><b>Description:</b> ".$row['description']."</p>";

    echo "<a href='approve_companies.php?id=".$row['id']."' 
             style='background:green;
                    color:white;
                    padding:8px 15px;
                    text-decoration:none;
                    border-radius:5px;'>
             Approve
          </a>";

    echo "</div>";
}

?>

</div>

</body>
</html>