<?php
session_start();

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'company') {
    header("Location: login.php");
    exit;
}

include "../config/db.php";

$db = (new Database())->connect();
$message = "";
$company_id = $_SESSION['user']['id'];
$company_name = $_SESSION['user']['name'];

if($_POST) {
    $title = $_POST['title'];
    $qualification = $_POST['qualification'];
    $designation = $_POST['designation'];
    $period = $_POST['period'];
    $stipend = $_POST['stipend'];
    $skills = $_POST['skills'];
    $description = $_POST['description'];

    $stmt = $db->prepare("
        INSERT INTO internships 
        (title, company_id, company_name, qualification, designation, period, stipend, skills, description) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    if($stmt->execute([$title, $company_id, $company_name, $qualification, $designation, $period, $stipend, $skills, $description])) {
        $message = "Internship posted successfully!";
    } else {
        $message = "Error posting internship!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Internship</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>

<div class="sidebar">
    <a href="company_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="add_internship.php"><i class="fa fa-briefcase"></i> Post Internship</a>
    <a href="add_placement.php"><i class="fa fa-check-circle"></i> Post Placement</a>
    <a href="view_application.php"><i class="fa fa-users"></i> View Applications</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">

<div class="navbar">
    Company Panel - <?php echo $_SESSION['user']['name']; ?>
</div>

<h2>Post Internship</h2>

<?php if($message): ?>
    <p style="color:green;"><?php echo $message; ?></p>
<?php endif; ?>

<div class="card" style="width:350px; padding:30px; margin:auto;">

<form method="POST">

<label>Internship Title</label>
<input type="text" name="title" required>

<label>Qualification</label>
<select name="qualification" style="width:105%; padding:10px; height:45px; border:1px solid #ccc; border-radius:5px;">
    <option value="">Select Qualification</option>
    <option value="Bachelor">Bachelor</option>
    <option value="Postgraduate">Postgraduate</option>
</select>

<label>Designation</label>
<input type="text" name="designation" required>

<label>Internship Duration</label>
<input type="text" name="period" required>

<label>Stipend</label>
<input type="text" name="stipend" required>

<label>Required Skill</label>
<input type="text" name="skills" required>

<label>Description</label>
<textarea name="description" required></textarea>

<br><br>
<button type="submit" class="btn">Post Internship</button>

</form>

</div>

</div>

</body>
</html>