<?php
include "../config/db.php";

echo "<h2>Database Connection Test</h2>";

try {
    $db = (new Database())->connect();
    echo "✅ Database connected successfully!<br><br>";
    
    // Check if companies table exists
    $stmt = $db->query("SHOW TABLES LIKE 'companies'");
    if($stmt->rowCount() > 0) {
        echo "✅ Companies table exists<br>";
        
        // Show table structure
        $stmt = $db->query("DESCRIBE companies");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<h3>Companies Table Structure:</h3>";
        echo "<table border='1' cellpadding='5'><tr><th>Field</th><th>Type</th></tr>";
        foreach($columns as $col) {
            echo "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td></tr>";
        }
        echo "</table>";
    } else {
        echo "❌ Companies table does not exist!";
    }
} catch(PDOException $e) {
    echo "❌ Connection failed: " . $e->getMessage();
}
?>