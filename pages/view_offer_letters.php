<?php
session_start();

include "../config/db.php";

if(!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$db = (new Database())->connect();

$student_id = $_SESSION['user']['id'];

// Updated query to join with companies table instead of users
$stmt = $db->prepare("
    SELECT offer_letters.*, companies.company_name
    FROM offer_letters
    JOIN companies ON offer_letters.company_id = companies.id
    WHERE offer_letters.student_id = ?
    ORDER BY offer_letters.id DESC
");

$stmt->execute([$student_id]);
$offers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>

<head>
<title>Offer Letters</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
.card{
    background:#fff;
    padding:40px;
    margin-bottom:20px;
    border-radius:10px;
    box-shadow:0px 0px 10px rgba(0,0,0,0.1);
}
.card h3{
    color:#007bff;
}
.btn{
    padding:10px 18px;
    color:white;
    text-decoration:none;
    border-radius:5px;
    display:inline-block;
    margin-top:15px;
}
.accepted{
    color:green;
    font-weight:bold;
}
.rejected{
    color:red;
    font-weight:bold;
}
.pending{
    color:orange;
    font-weight:bold;
}
</style>

</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <a href="dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="view_internships.php"><i class="fa fa-briefcase"></i> Internships</a>
    <a href="view_placement.php"><i class="fa fa-building"></i> Placements</a>
    <a href="my_applications.php"><i class="fa fa-file"></i> My Applications</a>
    <a href="view_offer_letters.php"><i class="fa fa-envelope"></i> Offer Letters</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<!-- MAIN -->
<div class="main">

<div class="navbar">
    Welcome <?php echo $_SESSION['user']['name']; ?>
</div>

<h2>My Offer Letters</h2>

<?php if(count($offers) > 0): ?>
    <?php foreach($offers as $row): ?>
        <div class="card">
            <h2>OFFER LETTER</h2>
            <h3><?php echo $row['company_name']; ?></h3>
            <hr>
            <p><b>Student:</b> <?php echo $_SESSION['user']['name']; ?></p>
            <p><b>Company:</b> <?php echo $row['company_name']; ?></p>
            <p><b>Message:</b></p>
            <div><?php echo nl2br($row['message']); ?></div>
            <p><b>Status:</b> <?php echo $row['status']; ?></p>
            <p><b>Response:</b>
                <?php if($row['response'] == 'Accepted'): ?>
                    <span class="accepted">✔ Accepted</span>
                <?php elseif($row['response'] == 'Rejected'): ?>
                    <span class="rejected">✖ Rejected</span>
                <?php else: ?>
                    <span class="pending">Pending</span>
                <?php endif; ?>
            </p>
            <p><b>Date:</b> <?php echo $row['created_at']; ?></p>
            <div style="text-align:center;">
                <a href="offer_pdf.php?id=<?php echo $row['id']; ?>" class="btn" style="background:#2a5298;">Open PDF</a>
                <?php if(empty($row['response']) || $row['response'] == 'Pending'): ?>
                    <a href="respond_offer.php?id=<?php echo $row['id']; ?>&action=Accepted" class="btn" style="background:green;">Accept</a>
                    <a href="respond_offer.php?id=<?php echo $row['id']; ?>&action=Rejected" class="btn" style="background:red;">Reject</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="card">
        <h3>No Offer Letters Found</h3>
    </div>
<?php endif; ?>

</div>

</body>
</html>