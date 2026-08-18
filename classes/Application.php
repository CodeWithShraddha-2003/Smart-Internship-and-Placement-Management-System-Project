<?php
class Application {
    private $conn;
    private $table = "applications";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function apply($user_id, $internship_id) {

    // Check if already applied
    $checkQuery = "SELECT * FROM " . $this->table . " 
                   WHERE user_id = :user_id AND internship_id = :internship_id";

    $stmt = $this->conn->prepare($checkQuery);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':internship_id', $internship_id);
    $stmt->execute();

    if($stmt->rowCount() > 0) {
        return "already";
    }
    

    // Insert if not applied
    $query = "INSERT INTO " . $this->table . " 
              (user_id, internship_id)
              VALUES (:user_id, :internship_id)";

    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':internship_id', $internship_id);

    if($stmt->execute()) {
        return "applied";
    }

    return "error";
}
public function hasApplied($user_id, $internship_id) {

    $query = "SELECT * FROM " . $this->table . " 
              WHERE user_id = :user_id AND internship_id = :internship_id";

    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':internship_id', $internship_id);
    $stmt->execute();

    return $stmt->rowCount() > 0;
}
public function getUserApplications($user_id) {

    $query = "SELECT internships.title, internships.company 
              FROM applications
              JOIN internships 
              ON applications.internship_id = internships.id
              WHERE applications.user_id = :user_id";

    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();

    return $stmt;
}
}
?>