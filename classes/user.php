<?php
class User {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Student Registration
    public function registerStudent($name, $email, $password, $designation, $experience, $skills, $qualification, $expected_salary, $location, $apply_for, $passout_year, $university_name, $resume) {
        $query = "INSERT INTO students 
            (name, email, password, role, designation, experience, skills, qualification, expected_salary, location, apply_for, passout_year, university_name, resume, status) 
            VALUES 
            (:name, :email, :password, 'student', :designation, :experience, :skills, :qualification, :expected_salary, :location, :apply_for, :passout_year, :university_name, :resume, 'active')";
        
        $stmt = $this->conn->prepare($query);
        $hashedPassword = md5($password);
        
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':designation', $designation);
        $stmt->bindParam(':experience', $experience);
        $stmt->bindParam(':skills', $skills);
        $stmt->bindParam(':qualification', $qualification);
        $stmt->bindParam(':expected_salary', $expected_salary);
        $stmt->bindParam(':location', $location);
        $stmt->bindParam(':apply_for', $apply_for);
        $stmt->bindParam(':passout_year', $passout_year);
        $stmt->bindParam(':university_name', $university_name);
        $stmt->bindParam(':resume', $resume);
        
        return $stmt->execute();
    }

    // Company Registration - FIXED
    public function registerCompany($company_name, $email, $password, $hr_name, $gst_number, $website, $phone, $location, $description, $post_for, $industry_type, $employee_count, $year_established) {
        
        $query = "INSERT INTO companies 
            (company_name, email, password, role, hr_name, gst_number, website, phone, location, description, post_for, industry_type, employee_count, year_established, status, created_at) 
            VALUES 
            (:company_name, :email, :password, 'company', :hr_name, :gst_number, :website, :phone, :location, :description, :post_for, :industry_type, :employee_count, :year_established, 'pending', NOW())";
        
        $stmt = $this->conn->prepare($query);
        $hashedPassword = md5($password);
        
        $stmt->bindParam(':company_name', $company_name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':hr_name', $hr_name);
        $stmt->bindParam(':gst_number', $gst_number);
        $stmt->bindParam(':website', $website);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':location', $location);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':post_for', $post_for);
        $stmt->bindParam(':industry_type', $industry_type);
        $stmt->bindParam(':employee_count', $employee_count);
        $stmt->bindParam(':year_established', $year_established);
        
        if($stmt->execute()) {
            return true;
        } else {
            // Print error for debugging
            $error = $stmt->errorInfo();
            error_log("Company Registration Error: " . print_r($error, true));
            return false;
        }
    }

    // Login function
    public function login($email, $password) {
        $hashedPassword = md5($password);
        
        // Check admin table
        $query = "SELECT id, name, email, password, role FROM admins WHERE email = :email AND password = :password";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        // Check student table
        $query = "SELECT id, name, email, password, role, qualification, experience, skills, expected_salary, location, apply_for, passout_year, university_name, resume, status FROM students WHERE email = :email AND password = :password";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        // Check company table
        $query = "SELECT id, company_name as name, email, password, role, hr_name, gst_number, website, phone, location, description, post_for, industry_type, employee_count, year_established, status FROM companies WHERE email = :email AND password = :password";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        return false;
    }

    // Get student by ID
    public function getStudentById($id) {
        $query = "SELECT * FROM students WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get company by ID
    public function getCompanyById($id) {
        $query = "SELECT * FROM companies WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get all students
    public function getAllStudents() {
        $query = "SELECT * FROM students ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get all companies
    public function getAllCompanies() {
        $query = "SELECT * FROM companies ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get pending companies
    public function getPendingCompanies() {
        $query = "SELECT * FROM companies WHERE status = 'pending' ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get approved companies
    public function getApprovedCompanies() {
        $query = "SELECT * FROM companies WHERE status = 'approved' ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Approve company
    public function approveCompany($id) {
        $query = "UPDATE companies SET status = 'approved' WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}
?>