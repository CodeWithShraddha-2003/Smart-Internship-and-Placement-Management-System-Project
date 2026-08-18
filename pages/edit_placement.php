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
    die("Invalid Placement ID");
}

$id = $_GET['id'];

/* FETCH PLACEMENT */
$stmt = $db->prepare("SELECT * FROM placements WHERE id=?");
$stmt->execute([$id]);
$placement = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$placement) {
    die("Placement not found");
}

/* UPDATE */
if(isset($_POST['update'])) {
    try {
        $stmt = $db->prepare("
            UPDATE placements SET
                title=?,
                qualification=?,
                experience=?,
                designation=?,
                salary=?,
                skills=?,
                description=?
            WHERE id=?
        ");

        $result = $stmt->execute([
            $_POST['title'],
            $_POST['qualification'],
            $_POST['experience'],
            $_POST['designation'],
            $_POST['salary'],
            $_POST['skills'],
            $_POST['description'],
            $id
        ]);

        if($result) {
            echo "<script>
                alert('Placement Updated Successfully');
                window.location='view_placement_company.php';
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
    <title>Edit Placement</title>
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

<!-- MAIN -->
<div class="main">
    <div class="navbar">
        Welcome <?php echo $_SESSION['user']['name']; ?>
    </div>

    <div class="form-box">
        <h2>Edit Placement</h2>
        <div class="card" style="width:350px; padding:30px; margin:auto;">
            <form method="POST">
                <input type="text" name="title" placeholder="Placement Title" value="<?php echo htmlspecialchars($placement['title']); ?>" required>
                
                <select name="qualification" style="width:100%; padding:10px; margin:10px 0; border-radius:6px; border:1px solid #ccc;">
                    <option value="">Select Qualification</option>
                    <option value="Bachelor" <?php echo ($placement['qualification'] == 'Bachelor') ? 'selected' : ''; ?>>Bachelor</option>
                    <option value="Postgraduate" <?php echo ($placement['qualification'] == 'Postgraduate') ? 'selected' : ''; ?>>Postgraduate</option>
                </select>
                
                <select name="experience" style="width:100%; padding:10px; margin:10px 0; border-radius:6px; border:1px solid #ccc;">
                    <option value="">Select Experience</option>
                    <option value="0-1 Years" <?php echo ($placement['experience'] == '0-1 Years') ? 'selected' : ''; ?>>0-1 Years</option>
                    <option value="1-2 Years" <?php echo ($placement['experience'] == '1-2 Years') ? 'selected' : ''; ?>>1-2 Years</option>
                    <option value="2-3 Years" <?php echo ($placement['experience'] == '2-3 Years') ? 'selected' : ''; ?>>2-3 Years</option>
                    <option value="3-5 Years" <?php echo ($placement['experience'] == '3-5 Years') ? 'selected' : ''; ?>>3-5 Years</option>
                    <option value="5+ Years" <?php echo ($placement['experience'] == '5+ Years') ? 'selected' : ''; ?>>5+ Years</option>
                </select>
                
                <input type="text" name="designation" placeholder="Designation" value="<?php echo htmlspecialchars($placement['designation']); ?>" required>
                <input type="text" name="salary" placeholder="Salary" value="<?php echo htmlspecialchars($placement['salary']); ?>" required>
                <input type="text" name="skills" placeholder="Skills" value="<?php echo htmlspecialchars($placement['skills']); ?>" required>
                <textarea name="description" placeholder="Description" required><?php echo htmlspecialchars($placement['description']); ?></textarea>
                
                <button type="submit" name="update" class="btn">Update Placement</button>
            </form>
        </div>
    </div>
</div>

</body>
</html>