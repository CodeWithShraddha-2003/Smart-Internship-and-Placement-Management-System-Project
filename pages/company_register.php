<?php
include "../config/db.php";

$error = "";
$success = "";

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Get form data
    $company_name = $_POST['company_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $hr_name = $_POST['hr_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $location = $_POST['location'] ?? '';
    $gst_number = $_POST['gst_number'] ?? '';
    $website = $_POST['website'] ?? '';
    $industry_type = $_POST['industry_type'] ?? '';
    $post_for = $_POST['post_for'] ?? '';
    $employee_count = $_POST['employee_count'] ?? '';
    $year_established = $_POST['year_established'] ?? '';
    $description = $_POST['description'] ?? '';
    
    // Validate
    if(empty($company_name)) {
        $error = "Company name is required";
    } elseif(empty($email)) {
        $error = "Email is required";
    } elseif(empty($hr_name)) {
        $error = "HR name is required";
    } elseif(empty($phone)) {
        $error = "Phone number is required";
    } elseif(empty($location)) {
        $error = "Location is required";
    } elseif(empty($password)) {
        $error = "Password is required";
    } elseif($password !== $confirm_password) {
        $error = "Passwords do not match";
    } elseif(strlen($password) < 6) {
        $error = "Password must be at least 6 characters";
    } else {
        
        // Hash password
        $hashed_password = md5($password);
        
        try {
            $db = (new Database())->connect();
            
            // Check if email already exists
            $check = $db->prepare("SELECT id FROM companies WHERE email = ?");
            $check->execute([$email]);
            if($check->rowCount() > 0) {
                $error = "Email already registered!";
            } else {
                // Insert into database
                $sql = "INSERT INTO companies (company_name, email, password, role, hr_name, phone, location, gst_number, website, industry_type, post_for, employee_count, year_established, description, status, created_at) 
                        VALUES (?, ?, ?, 'company', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
                
                $stmt = $db->prepare($sql);
                $result = $stmt->execute([
                    $company_name,
                    $email,
                    $hashed_password,
                    $hr_name,
                    $phone,
                    $location,
                    $gst_number,
                    $website,
                    $industry_type,
                    $post_for,
                    $employee_count,
                    $year_established,
                    $description
                ]);
                
                if($result) {
                    $success = "Registration successful! Your account is pending admin approval.";
                    echo "<script>alert('$success'); window.location.href='../index.php';</script>";
                    exit;
                } else {
                    $error = "Registration failed. Please try again.";
                }
            }
        } catch(PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Company Registration</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            font-family: 'Segoe UI', sans-serif;
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container {
            max-width: 550px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .header {
            background: #2a5298;
            color: white;
            padding: 25px;
            text-align: center;
        }
        .header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 14px;
            opacity: 0.9;
        }
        .form-body {
            padding: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            color: #333;
        }
        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #2a5298;
        }
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        .row {
            display: flex;
            gap: 15px;
        }
        .row .form-group {
            flex: 1;
        }
        button {
            width: 100%;
            padding: 14px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover {
            background: #218838;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        .required:after {
            content: " *";
            color: red;
        }
        .footer {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-top: 1px solid #eee;
        }
        .footer a {
            color: #2a5298;
            text-decoration: none;
        }
        .footer a:hover {
            text-decoration: underline;
        }
        small {
            color: #666;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏢 Company Registration</h1>
            <p>Register your company to post internships and placements</p>
        </div>
        
        <div class="form-body">
            <?php if($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" id="registerForm">
                <div class="form-group">
                    <label class="required">Company Name</label>
                    <input type="text" name="company_name" required>
                </div>
                
                <div class="form-group">
                    <label class="required">Company Email</label>
                    <input type="email" name="email" required>
                </div>
                
                <div class="row">
                    <div class="form-group">
                        <label class="required">HR/Contact Person</label>
                        <input type="text" name="hr_name" required>
                    </div>
                    <div class="form-group">
                        <label class="required">Phone Number</label>
                        <input type="tel" name="phone" required>
                    </div>
                </div>
                
                <div class="row">
                    <div class="form-group">
                        <label class="required">Location</label>
                        <input type="text" name="location" required>
                    </div>
                    <div class="form-group">
                        <label>GST Number</label>
                        <input type="text" name="gst_number">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Website</label>
                    <input type="url" name="website" placeholder="https://example.com">
                </div>
                
                <div class="form-group">
                    <label class="required">Industry Type</label>
                    <select name="industry_type" required>
                        <option value="">Select Industry</option>
                        <option value="IT & Software">IT & Software</option>
                        <option value="Banking & Finance">Banking & Finance</option>
                        <option value="Healthcare & Pharma">Healthcare & Pharma</option>
                        <option value="Education & Training">Education & Training</option>
                        <option value="Manufacturing">Manufacturing</option>
                        <option value="Retail & E-commerce">Retail & E-commerce</option>
                        <option value="Consulting">Consulting</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="required">I want to post</label>
                    <select name="post_for" required>
                        <option value="">Select</option>
                        <option value="internship">Internship Only</option>
                        <option value="placement">Placement Only</option>
                        <option value="both">Both Internship & Placement</option>
                    </select>
                </div>
                
                <div class="row">
                    <div class="form-group">
                        <label>Employee Count</label>
                        <select name="employee_count">
                            <option value="">Select</option>
                            <option value="1-10">1-10</option>
                            <option value="11-50">11-50</option>
                            <option value="51-200">51-200</option>
                            <option value="201-500">201-500</option>
                            <option value="501-1000">501-1000</option>
                            <option value="1000+">1000+</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Year Established</label>
                        <select name="year_established">
                            <option value="">Select Year</option>
                            <?php for($i = date('Y'); $i >= 1950; $i--): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Company Description</label>
                    <textarea name="description" placeholder="Tell us about your company..."></textarea>
                </div>
                
                <div class="row">
                    <div class="form-group">
                        <label class="required">Password</label>
                        <input type="password" name="password" id="password" required>
                        <small>Min 6 characters, with uppercase, lowercase & number</small>
                    </div>
                    <div class="form-group">
                        <label class="required">Confirm Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" required>
                    </div>
                </div>
                <div id="pwdError" style="color: red; font-size: 12px; margin-bottom: 15px;"></div>
                
                <button type="submit">Register Company</button>
            </form>
        </div>
        
        <div class="footer">
            <a href="../index.php">← Back to Login</a> | Already have an account? <a href="../index.php">Login</a>
        </div>
    </div>
    
    <script>
        const password = document.getElementById('password');
        const confirm = document.getElementById('confirm_password');
        const pwdError = document.getElementById('pwdError');
        
        function validatePassword() {
            if(confirm.value && password.value !== confirm.value) {
                pwdError.innerHTML = '✗ Passwords do not match!';
                return false;
            } else if(confirm.value && password.value === confirm.value) {
                pwdError.innerHTML = '✓ Passwords match!';
                pwdError.style.color = 'green';
                return true;
            } else {
                pwdError.innerHTML = '';
                return true;
            }
        }
        
        password.addEventListener('input', validatePassword);
        confirm.addEventListener('input', validatePassword);
        
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            if(password.value !== confirm.value) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            if(password.value.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters!');
                return false;
            }
            if(!/[A-Z]/.test(password.value)) {
                e.preventDefault();
                alert('Password must contain at least one uppercase letter!');
                return false;
            }
            if(!/[0-9]/.test(password.value)) {
                e.preventDefault();
                alert('Password must contain at least one number!');
                return false;
            }
            return true;
        });
    </script>
</body>
</html>