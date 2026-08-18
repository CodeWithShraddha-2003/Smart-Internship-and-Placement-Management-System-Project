<?php
include "../config/db.php";
include "../classes/User.php";

$db = (new Database())->connect();
$user = new User($db);

$message = "";
$error = "";

if($_POST) {
    // Password validation
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $errors = array();
    
    // Check if passwords match
    if($password != $confirm_password) {
        $errors[] = "Passwords do not match!";
    }
    
    // Check password length (minimum 8 characters)
    if(strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long!";
    }
    
    // Check for uppercase letter
    if(!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter!";
    }
    
    // Check for lowercase letter
    if(!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter!";
    }
    
    // Check for number
    if(!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number!";
    }
    
    // Check for special character
    if(!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        $errors[] = "Password must contain at least one special character (!@#$%^&* etc.)!";
    }
    
    // If there are validation errors
    if(count($errors) > 0) {
        $error = implode("<br>", $errors);
    } else {
        // Upload resume
        $resume = $_FILES['resume']['name'];
        move_uploaded_file($_FILES['resume']['tmp_name'], "../uploads/" . $resume);

        // Register student with new fields
        $result = $user->registerStudent(
            $_POST['name'],
            $_POST['email'],
            $password, // Will be hashed in the register function
            $_POST['designation'],
            $_POST['experience'],
            $_POST['skills'],
            $_POST['qualification'],
            $_POST['expected_salary'],
            $_POST['location'],
            $_POST['apply_for'],
            $_POST['passout_year'],
            $_POST['university_name'],
            $resume
        );

        if($result) {
            $message = "Student Registration Successful!";
            echo "<script>
            alert('Registration Successful!\\nYou can now login with your credentials.');
            window.location.href='../index.php';
            </script>";
        } else {
            $error = "Registration Failed! Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Registration</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
        }
        .register-box {
            width: 550px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0px 10px 25px rgba(0,0,0,0.2);
        }
        h2 {
            text-align: center;
            color: #2a5298;
            margin-bottom: 20px;
        }
        h3 {
            color: #2a5298;
            margin: 15px 0 10px 0;
            padding-bottom: 5px;
            border-bottom: 2px solid #2a5298;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
            color: #333;
        }
        input, select, textarea {
            width: 100%;
            padding: 10px;
            margin: 5px 0;
            border-radius: 6px;
            border: 1px solid #ccc;
            box-sizing: border-box;
        }
        textarea {
            resize: vertical;
            min-height: 60px;
        }
        button {
            width: 100%;
            padding: 12px;
            background: #2a5298;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            margin-top: 10px;
        }
        button:hover {
            background: #1e3c72;
        }
        .error {
            color: red;
            text-align: center;
            margin-bottom: 10px;
            padding: 10px;
            background: #ffeeee;
            border-radius: 6px;
            border: 1px solid red;
        }
        .success {
            color: green;
            text-align: center;
            margin-bottom: 10px;
            padding: 10px;
            background: #eeffee;
            border-radius: 6px;
            border: 1px solid green;
        }
        .slide {
            display: none;
        }
        .slide.active {
            display: block;
        }
        .nav-buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }
        .nav-buttons button {
            width: 48%;
            margin-top: 0;
        }
        .required:after {
            content: " *";
            color: red;
        }
        .password-strength {
            margin-top: 5px;
            margin-bottom: 10px;
        }
        .strength-bar {
            height: 5px;
            background: #ddd;
            border-radius: 5px;
            margin-top: 5px;
            transition: all 0.3s ease;
        }
        .strength-text {
            font-size: 12px;
            margin-top: 5px;
        }
        .weak { background: #ff4444; width: 33%; }
        .medium { background: #ffaa44; width: 66%; }
        .strong { background: #44ff44; width: 100%; }
        .text-weak { color: #ff4444; }
        .text-medium { color: #ffaa44; }
        .text-strong { color: #44cc44; }
        .password-requirements {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 6px;
            margin-top: 10px;
            font-size: 12px;
        }
        .requirement {
            margin: 5px 0;
            padding-left: 20px;
            position: relative;
        }
        .requirement.valid {
            color: green;
        }
        .requirement.invalid {
            color: #999;
        }
        .requirement:before {
            content: "✗";
            position: absolute;
            left: 0;
            color: #999;
        }
        .requirement.valid:before {
            content: "✓";
            color: green;
        }
        .show-password {
            position: relative;
        }
        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            background: none;
            border: none;
            width: auto;
            padding: 0;
            margin: 0;
            color: #666;
        }
    </style>
</head>
<script>
function nextStep(step) {
    // Validate current step before proceeding
    if(step === 2) {
        // Validate Step 1
        const name = document.querySelector('input[name="name"]').value;
        const email = document.querySelector('input[name="email"]').value;
        const password = document.querySelector('input[name="password"]').value;
        const confirm = document.querySelector('input[name="confirm_password"]').value;
        
        if(!name || !email || !password || !confirm) {
            alert('Please fill all required fields!');
            return;
        }
        
        if(password !== confirm) {
            alert('Passwords do not match!');
            return;
        }
        
        // Check password strength
        if(!isPasswordStrong(password)) {
            alert('Please ensure your password meets all requirements:\n- At least 8 characters\n- At least one uppercase letter\n- At least one lowercase letter\n- At least one number\n- At least one special character');
            return;
        }
    }
    
    if(step === 3) {
        const qualification = document.querySelector('select[name="qualification"]').value;
        const university = document.querySelector('input[name="university_name"]').value;
        const passout = document.querySelector('select[name="passout_year"]').value;
        
        if(!qualification || !university || !passout) {
            alert('Please fill all educational information!');
            return;
        }
    }
    
    if(step === 4) {
        const designation = document.querySelector('input[name="designation"]').value;
        const location = document.querySelector('input[name="location"]').value;
        
        if(!designation || !location) {
            alert('Please fill designation and location!');
            return;
        }
    }
    
    document.querySelectorAll('.slide').forEach(function(s) {
        s.style.display = 'none';
    });
    document.getElementById('step' + step).style.display = 'block';
}

function prevStep(step) {
    document.querySelectorAll('.slide').forEach(function(s) {
        s.style.display = 'none';
    });
    document.getElementById('step' + step).style.display = 'block';
}

function updatePassoutYears() {
    const currentYear = new Date().getFullYear();
    const select = document.getElementById('passout_year');
    if(select) {
        select.innerHTML = '<option value="">Select Passout Year</option>';
        for(let i = currentYear - 5; i <= currentYear + 5; i++) {
            select.innerHTML += '<option value="' + i + '">' + i + '</option>';
        }
    }
}

function isPasswordStrong(password) {
    return password.length >= 8 && 
           /[A-Z]/.test(password) && 
           /[a-z]/.test(password) && 
           /[0-9]/.test(password) && 
           /[!@#$%^&*(),.?":{}|<>]/.test(password);
}

function checkPasswordStrength() {
    const password = document.getElementById('password').value;
    const confirmField = document.getElementById('confirm_password');
    const strengthBar = document.getElementById('strengthBar');
    const strengthText = document.getElementById('strengthText');
    
    // Check requirements
    const hasLength = password.length >= 8;
    const hasUpper = /[A-Z]/.test(password);
    const hasLower = /[a-z]/.test(password);
    const hasNumber = /[0-9]/.test(password);
    const hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(password);
    
    // Update requirement list
    document.getElementById('reqLength').className = hasLength ? 'requirement valid' : 'requirement invalid';
    document.getElementById('reqUpper').className = hasUpper ? 'requirement valid' : 'requirement invalid';
    document.getElementById('reqLower').className = hasLower ? 'requirement valid' : 'requirement invalid';
    document.getElementById('reqNumber').className = hasNumber ? 'requirement valid' : 'requirement invalid';
    document.getElementById('reqSpecial').className = hasSpecial ? 'requirement valid' : 'requirement invalid';
    
    // Calculate strength
    let strength = 0;
    if(hasLength) strength++;
    if(hasUpper) strength++;
    if(hasLower) strength++;
    if(hasNumber) strength++;
    if(hasSpecial) strength++;
    
    // Update strength bar and text
    if(password.length === 0) {
        strengthBar.className = 'strength-bar';
        strengthBar.style.width = '0%';
        strengthText.innerHTML = '';
        strengthText.className = 'strength-text';
    } else if(strength <= 2) {
        strengthBar.className = 'strength-bar weak';
        strengthText.innerHTML = 'Weak Password';
        strengthText.className = 'strength-text text-weak';
    } else if(strength <= 4) {
        strengthBar.className = 'strength-bar medium';
        strengthText.innerHTML = 'Medium Password';
        strengthText.className = 'strength-text text-medium';
    } else {
        strengthBar.className = 'strength-bar strong';
        strengthText.innerHTML = 'Strong Password!';
        strengthText.className = 'strength-text text-strong';
    }
    
    // Check confirm password match
    if(confirmField.value && password !== confirmField.value) {
        confirmField.style.borderColor = 'red';
    } else {
        confirmField.style.borderColor = '#ccc';
    }
}

function checkConfirmPassword() {
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirm_password').value;
    const confirmError = document.getElementById('confirmError');
    
    if(confirm && password !== confirm) {
        confirmError.innerHTML = '✗ Passwords do not match!';
        confirmError.style.color = 'red';
        confirmError.style.fontSize = '12px';
        document.getElementById('confirm_password').style.borderColor = 'red';
    } else if(confirm && password === confirm) {
        confirmError.innerHTML = '✓ Passwords match!';
        confirmError.style.color = 'green';
        document.getElementById('confirm_password').style.borderColor = '#ccc';
    } else {
        confirmError.innerHTML = '';
        document.getElementById('confirm_password').style.borderColor = '#ccc';
    }
}

function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    if(field.type === 'password') {
        field.type = 'text';
    } else {
        field.type = 'password';
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    updatePassoutYears();
    
    // Add event listeners for password fields
    const passwordField = document.getElementById('password');
    const confirmField = document.getElementById('confirm_password');
    
    if(passwordField) {
        passwordField.addEventListener('input', checkPasswordStrength);
        passwordField.addEventListener('input', checkConfirmPassword);
    }
    if(confirmField) {
        confirmField.addEventListener('input', checkConfirmPassword);
    }
});
</script>
<body>

<div class="register-box">
    <h2>Student Registration</h2>
    
    <?php if($error): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if($message): ?>
        <div class="success"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" onsubmit="return validateForm()">
        <div class="form-slider">
            <!-- STEP 1: Basic Information -->
            <div class="slide active" id="step1" style="display:block;">
                <h3>📋 Basic Information</h3>
                
                <div class="form-group">
                    <label class="required">Full Name</label>
                    <input type="text" name="name" placeholder="Enter your full name" required>
                </div>
                
                <div class="form-group">
                    <label class="required">Email Address</label>
                    <input type="email" name="email" placeholder="Enter your email" required>
                </div>
                
                <div class="form-group">
                    <label class="required">Password</label>
                    <div style="position: relative;">
                        <input type="password" name="password" id="password" placeholder="Create a password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('password')">👁️</button>
                    </div>
                    <div class="password-strength">
                        <div class="strength-bar" id="strengthBar"></div>
                        <div class="strength-text" id="strengthText"></div>
                    </div>
                    
                </div>
                
                <div class="form-group">
                    <label class="required">Confirm Password</label>
                    <div style="position: relative;">
                        <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm your password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">👁️</button>
                    </div>
                    <div id="confirmError"></div>
                </div>
                
                <div class="nav-buttons">
                    <button type="button" onclick="nextStep(2)">Next →</button>
                </div>
            </div>

            <!-- STEP 2: Educational Information -->
            <div class="slide" id="step2" style="display:none;">
                <h3>🎓 Educational Information</h3>
                
                <div class="form-group">
                    <label class="required">Qualification</label>
                    <select name="qualification" required>
                        <option value="">Select Qualification</option>
                        <option value="Bachelor">Bachelor's Degree</option>
                        <option value="Postgraduate">Postgraduate/Master's Degree</option>
                        <option value="Diploma">Diploma</option>
                        <option value="PhD">PhD/Doctorate</option>
                         <option value="PhD">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="required">University / Institute Name</label>
                    <input type="text" name="university_name" placeholder="Enter your university or institute name" required>
                </div>
                
                <div class="form-group">
                    <label class="required">Passout Year</label>
                    <select name="passout_year" id="passout_year" required>
                        <option value="">Select Passout Year</option>
                    </select>
                </div>
                
                <div class="nav-buttons">
                    <button type="button" onclick="prevStep(1)">← Back</button>
                    <button type="button" onclick="nextStep(3)">Next →</button>
                </div>
            </div>

            <!-- STEP 3: Professional Information -->
            <div class="slide" id="step3" style="display:none;">
                <h3>💼 Professional Information</h3>
                
                <div class="form-group">
                    <label class="required">Current Designation</label>
                    <input type="text" name="designation" placeholder="e.g., Student, Fresher, Junior Developer" required>
                </div>
                
                <div class="form-group">
                    <label>Years of Experience</label>
                    <input type="number" name="experience" placeholder="0" min="0" step="1">
                </div>
                
                <div class="form-group">
                    <label>Skills (comma separated)</label>
                    <textarea name="skills" placeholder="e.g., PHP, JavaScript, Python, Communication"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Expected Salary</label>
                    <input type="text" name="expected_salary" placeholder="e.g., 25,000/- per month">
                </div>
                
                <div class="form-group">
                    <label class="required">Preferred Location</label>
                    <input type="text" name="location" placeholder="e.g., Pune, Mumbai, Bangalore" required>
                </div>
                
                <div class="nav-buttons">
                    <button type="button" onclick="prevStep(2)">← Back</button>
                    <button type="button" onclick="nextStep(4)">Next →</button>
                </div>
            </div>

            <!-- STEP 4: Application Preferences & Documents -->
            <div class="slide" id="step4" style="display:none;">
                <h3>📝 Application Preferences</h3>
                
                <div class="form-group">
                    <label class="required">Apply For</label>
                    <select name="apply_for" required>
                        <option value="">Select your preference</option>
                        <option value="internship">🎯 Internship Only</option>
                        <option value="placement">💼 Placement Only</option>
                        <option value="both">✨ Both Internship & Placement</option>
                    </select>
                    <small style="color: #666;">Select what type of opportunities you want to apply for</small>
                </div>
                
                <div class="form-group">
                    <label class="required">Upload Resume</label>
                    <input type="file" name="resume" accept=".pdf,.doc,.docx" required>
                    <small style="color: #666;">Allowed formats: PDF, DOC, DOCX</small>
                </div>
                
                <div class="nav-buttons">
                    <button type="button" onclick="prevStep(3)">← Back</button>
                    <button type="submit">✓ Register Now</button>
                </div>
            </div>
        </div>
    </form>

    <p style="text-align:center; margin-top:20px;">
        Already have an account? <a href="../index.php">Login Here</a>
    </p>
</div>

</body>
</html>