<?php
// This file can be used for AJAX validation of company data
session_start();

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

include "../config/db.php";

$db = (new Database())->connect();

if(isset($_GET['id'])) {
    $id = $_GET['id'];
    
    $stmt = $db->prepare("SELECT * FROM companies WHERE id = ?");
    $stmt->execute([$id]);
    $company = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($company) {
        $errors = array();
        
        // Required field validation
        if(empty($company['company_name'])) {
            $errors['company_name'] = "Company name is required";
        }
        if(empty($company['email'])) {
            $errors['email'] = "Email is required";
        } elseif(!filter_var($company['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Invalid email format";
        }
        if(empty($company['hr_name'])) {
            $errors['hr_name'] = "HR name is required";
        }
        if(empty($company['phone'])) {
            $errors['phone'] = "Phone number is required";
        } elseif(!preg_match('/^[0-9]{10}$/', preg_replace('/[^0-9]/', '', $company['phone']))) {
            $errors['phone'] = "Phone number must be 10 digits";
        }
        if(empty($company['location'])) {
            $errors['location'] = "Location is required";
        }
        if(empty($company['post_for'])) {
            $errors['post_for'] = "Post preference is required";
        }
        if(empty($company['industry_type'])) {
            $errors['industry_type'] = "Industry type is required";
        }
        
        header('Content-Type: application/json');
        echo json_encode([
            'is_valid' => count($errors) === 0,
            'errors' => $errors,
            'company' => [
                'id' => $company['id'],
                'name' => $company['company_name']
            ]
        ]);
        exit;
    }
}

header('Content-Type: application/json');
echo json_encode(['error' => 'Company not found']);
?>