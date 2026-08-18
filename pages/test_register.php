<?php
include "../config/db.php";

if($_POST) {
    echo "<pre>";
    echo "POST Data Received:\n";
    print_r($_POST);
    echo "</pre>";
    
    // Test database connection
    $db = (new Database())->connect();
    if($db) {
        echo "Database connected successfully!<br>";
        
        // Test insert
        $test_query = "INSERT INTO companies (company_name, email, password, role, status) VALUES (:name, :email, 'test123', 'company', 'pending')";
        $stmt = $db->prepare($test_query);
        $stmt->bindParam(':name', $_POST['company_name']);
        $stmt->bindParam(':email', $_POST['email']);
        
        if($stmt->execute()) {
            echo "Test insert successful! Last ID: " . $db->lastInsertId();
        } else {
            echo "Insert failed: ";
            print_r($stmt->errorInfo());
        }
    } else {
        echo "Database connection failed!";
    }
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Company Registration</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: linear-gradient(135deg, #1e3c72, #2a5298); padding: 20px; }
        .container { max-width: 500px; margin: 50px auto; background: white; padding: 30px; border-radius: 10px; }
        input, select, textarea { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 5px; }
        button { background: #28a745; color: white; padding: 12px; border: none; border-radius: 5px; width: 100%; cursor: pointer; }
        h2 { text-align: center; color: #2a5298; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Test Company Registration</h2>
        <form method="POST">
            <input type="text" name="company_name" placeholder="Company Name" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="text" name="hr_name" placeholder="HR Name" required>
            <input type="text" name="phone" placeholder="Phone" required>
            <input type="text" name="location" placeholder="Location" required>
            <input type="text" name="post_for" value="both">
            <input type="text" name="industry_type" value="IT">
            <input type="text" name="password" value="Test@123">
            <input type="text" name="confirm_password" value="Test@123">
            <button type="submit">Register</button>
        </form>
    </div>
</body>
</html>