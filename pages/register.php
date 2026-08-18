<?php
include "../config/db.php";
include "../classes/User.php";

$db = (new Database())->connect();
$user = new User($db);

if($_POST) {
    $user->register($_POST['name'], $_POST['email'], $_POST['password']);
    echo "<p style='color:green;text-align:center;'>Registered Successfully!</p>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container">
    <h2>Student Register</h2>

    <form method="POST">
        <input type="text" name="name" placeholder="Enter Name" required>
        <input type="email" name="email" placeholder="Enter Email" required>
        <input type="password" name="password" placeholder="Enter Password" required>
        <button type="submit">Register</button>
    </form>

</div>

</body>
</html>