<?php
class Internship {
    private $conn;
    private $table = "internships";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function addInternship($title, $company, $description) {
        $query = "INSERT INTO " . $this->table . " 
                  (title, company, description)
                  VALUES (:title, :company, :description)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':company', $company);
        $stmt->bindParam(':description', $description);

        return $stmt->execute();
    }

    public function getInternships() {
        $query = "SELECT * FROM " . $this->table;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }
}
?>