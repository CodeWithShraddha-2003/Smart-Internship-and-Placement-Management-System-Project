<?php
session_start();

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'company') {
    header("Location: login.php");
    exit;
}

include "../config/db.php";

$db = (new Database())->connect();

/* CHECK ID */
if(!isset($_GET['id'])) {
    die("Invalid Internship ID");
}

$id = $_GET['id'];

/* FETCH DATA */
$stmt = $db->prepare("SELECT * FROM internships WHERE id = ?");
$stmt->execute([$id]);
$internship = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$internship) {
    die("Internship not found");
}

/* UPDATE */
if(isset($_POST['update'])) {
    try {
        $stmt = $db->prepare("
            UPDATE internships SET
                title=?,
                qualification=?,
                designation=?,
                period=?,
                stipend=?,
                skills=?,
                description=?
            WHERE id=?
        ");

        $result = $stmt->execute([
            $_POST['title'],
            $_POST['qualification'],
            $_POST['designation'],
            $_POST['period'],
            $_POST['stipend'],
            $_POST['skills'],
            $_POST['description'],
            $id
        ]);

        if($result) {
            echo "<script>
                alert('Internship Updated Successfully');
                window.location='view_internship_company.php';
            </script>";
        } else {
            echo "<pre>";
            print_r($stmt->errorInfo());
            echo "</pre>";
        }
    } catch(PDOException $e) {
        echo $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Internship</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <a href="company_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="add_internship.php"><i class="fa fa-briefcase"></i> Post Internship</a>
    <a href="add_placement.php"><i class="fa fa-briefcase"></i> Post Placement</a>
    <a href="view_applications.php"><i class="fa fa-users"></i> View Applications</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">

<div class="navbar">
    Welcome <?php echo $_SESSION['user']['name']; ?>
</div>

<div class="form-box">
    <h2>Edit Internship</h2>
    <div class="card" style="width:350px; padding:30px; margin:auto;">
        <form method="POST">
            <input type="text" name="title" placeholder="Title" value="<?php echo htmlspecialchars($internship['title']); ?>" required>
            
            <select name="qualification" style="width:100%; padding:10px; margin:10px 0; border-radius:6px; border:1px solid #ccc;">
                <option value="">Select Qualification</option>
                <option value="Bachelor" <?php echo ($internship['qualification'] == 'Bachelor') ? 'selected' : ''; ?>>Bachelor</option>
                <option value="Postgraduate" <?php echo ($internship['qualification'] == 'Postgraduate') ? 'selected' : ''; ?>>Postgraduate</option>
            </select>
            
            <input type="text" name="designation" placeholder="Designation" value="<?php echo htmlspecialchars($internship['designation']); ?>" required>
            <input type="text" name="period" placeholder="Duration" value="<?php echo htmlspecialchars($internship['period']); ?>" required>
            <input type="text" name="stipend" placeholder="Stipend" value="<?php echo htmlspecialchars($internship['stipend']); ?>" required>
            <input type="text" name="skills" placeholder="Skills" value="<?php echo htmlspecialchars($internship['skills']); ?>" required>
            <textarea name="description" placeholder="Description" required><?php echo htmlspecialchars($internship['description']); ?></textarea>
            
            <button type="submit" name="update" class="btn">Update Internship</button>
        </form>
    </div>
</div>

</body>
</html>