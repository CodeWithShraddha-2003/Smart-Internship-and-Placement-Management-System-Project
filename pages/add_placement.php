<?php
session_start();

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'company') {
    header("Location: login.php");
    exit;
}

include "../config/db.php";

$db = (new Database())->connect();

// Check company's post_for preference
$stmt = $db->prepare("SELECT post_for FROM companies WHERE id = ?");
$stmt->execute([$_SESSION['user']['id']]);
$company = $stmt->fetch(PDO::FETCH_ASSOC);

$post_for = $company['post_for'];

// If company selected only internship, redirect to internship page
if($post_for == 'internship') {
    echo "<script>
        alert('Your account is configured for Internships Only. You cannot post Placements.');
        window.location.href='add_internship.php';
    </script>";
    exit;
}

// If company selected only placement or both, allow placement posting
$message = "";

if($_POST) {
    $title = $_POST['title'];
    $company_id = $_SESSION['user']['id'];
    $company_name = $_SESSION['user']['name'];
    $qualification = $_POST['qualification'];
    $experience = $_POST['experience'];
    $designation = $_POST['designation'];
    $salary = $_POST['salary'];
    $skills = $_POST['skills'];
    $description = $_POST['description'];
    $location_type = $_POST['location_type'];
    $job_location = $_POST['job_location'];

    $stmt = $db->prepare("
        INSERT INTO placements 
        (title, company_id, company_name, qualification, experience, designation, salary, skills, description, location_type, job_location) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    if($stmt->execute([$title, $company_id, $company_name, $qualification, $experience, $designation, $salary, $skills, $description, $location_type, $job_location])) {
        $message = "Placement posted successfully!";
        echo "<script>alert('$message'); window.location.href='view_placement_company.php';</script>";
    } else {
        $message = "Error posting placement!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Placement</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        .location-options {
            display: flex;
            gap: 15px;
            margin: 10px 0;
            flex-wrap: wrap;
        }
        .location-option {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .location-option input {
            width: auto;
            margin: 0;
        }
        .office-location {
            margin-top: 10px;
            display: none;
        }
        .office-location.show {
            display: block;
        }
        .warning-banner {
            background: #fff3cd;
            color: #856404;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #ffc107;
        }
    </style>
</head>

<body>

<div class="sidebar">
    <a href="company_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    
    <!-- Show Post Internship only if company allows internships -->
    <?php if($post_for == 'internship' || $post_for == 'both'): ?>
        <a href="add_internship.php"><i class="fa fa-briefcase"></i> Post Internship</a>
        <a href="view_internship_company.php"><i class="fa fa-eye"></i> View Internships</a>
    <?php endif; ?>
    
    <!-- Show Post Placement only if company allows placements -->
    <?php if($post_for == 'placement' || $post_for == 'both'): ?>
        <a href="add_placement.php"><i class="fa fa-check-circle"></i> Post Placement</a>
        <a href="view_placement_company.php"><i class="fa fa-eye"></i> View Placements</a>
    <?php endif; ?>
    
    <a href="view_application.php"><i class="fa fa-users"></i> View Applications</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">

<div class="navbar">
    Company Panel - <?php echo $_SESSION['user']['name']; ?>
    <?php if($post_for == 'placement'): ?>
        <span style="background: #28a745; padding: 5px 12px; border-radius: 20px; font-size: 12px; margin-left: 15px;">
            <i class="fa fa-briefcase"></i> Placement Only Account
        </span>
    <?php elseif($post_for == 'internship'): ?>
        <span style="background: #17a2b8; padding: 5px 12px; border-radius: 20px; font-size: 12px; margin-left: 15px;">
            <i class="fa fa-graduation-cap"></i> Internship Only Account
        </span>
    <?php else: ?>
        <span style="background: #28a745; padding: 5px 12px; border-radius: 20px; font-size: 12px; margin-left: 15px;">
            <i class="fa fa-briefcase"></i> Both
        </span>
    <?php endif; ?>
</div>

<?php if($post_for == 'placement'): ?>
    <div class="warning-banner">
        <i class="fa fa-info-circle"></i> 
        Your account is configured for <strong>Placements Only</strong>. You can only post and manage placement opportunities.
    </div>
<?php endif; ?>

<h2>Post New Placement</h2>

<?php if($message): ?>
    <p style="color:green;"><?php echo $message; ?></p>
<?php endif; ?>

<div class="card" style="width:350px; padding:30px; margin:auto;">
    <form method="POST" id="placementForm">
        <label>Placement Title</label>
        <input type="text" name="title" required placeholder="e.g., Software Engineer, Marketing Manager">

        <label>Qualification Required</label>
        <select name="qualification" style="width:100%; padding:10px; margin:10px 0; border-radius:6px; border:1px solid #ccc;" required>
            <option value="">Select Qualification</option>
            <option value="Bachelor">Bachelor's Degree</option>
            <option value="Postgraduate">Postgraduate/Master's Degree</option>
            <option value="Diploma">Diploma</option>
            <option value="PhD">PhD/Doctorate</option>
        </select>

        <label>Experience Required</label>
        <select name="experience" style="width:100%; padding:10px; margin:10px 0; border-radius:6px; border:1px solid #ccc;" required>
            <option value="">Select Experience</option>
            <option value="Fresher">Fresher (0 years)</option>
            <option value="0-1 Years">0-1 Years</option>
            <option value="1-2 Years">1-2 Years</option>
            <option value="2-3 Years">2-3 Years</option>
            <option value="3-5 Years">3-5 Years</option>
            <option value="5-7 Years">5-7 Years</option>
            <option value="7-10 Years">7-10 Years</option>
            <option value="10+ Years">10+ Years</option>
        </select>

        <label>Designation</label>
        <input type="text" name="designation" required placeholder="e.g., Senior Developer, Team Lead">

        <label>Salary / CTC</label>
        <input type="text" name="salary" required placeholder="e.g., ₹5,00,000 - ₹8,00,000 per annum">

        <label>Required Skills</label>
        <input type="text" name="skills" required placeholder="e.g., PHP, JavaScript, Python, Communication">
        <small style="color: #666; font-size: 11px;">Separate skills with commas</small>

        <!-- Location Type -->
        <label>Work Location</label>
        <div class="location-options">
            <div class="location-option">
                <input type="radio" name="location_type" value="work_from_home" id="wfh" onchange="toggleLocation()" required>
                <label for="wfh">🏠 Work From Home</label>
            </div>
            <div class="location-option">
                <input type="radio" name="location_type" value="office" id="office" onchange="toggleLocation()">
                <label for="office">🏢 Office</label>
            </div>
            <div class="location-option">
                <input type="radio" name="location_type" value="hybrid" id="hybrid" onchange="toggleLocation()">
                <label for="hybrid">🔄 Hybrid</label>
            </div>
        </div>

        <div id="officeLocationDiv" class="office-location">
            <label>Office Address / City</label>
            <input type="text" name="job_location" id="job_location" placeholder="e.g., Pune, Maharashtra">
            <small style="color: #666; font-size: 11px;">Enter the complete office address</small>
        </div>

        <label>Job Description</label>
        <textarea name="description" rows="4" required placeholder="Describe the role, responsibilities, benefits, and what you're looking for in a candidate..."></textarea>

        <br><br>
        <button type="submit" class="btn"><i class="fa fa-plus"></i> Post Placement</button>
    </form>
</div>

</div>

<script>
function toggleLocation() {
    var officeDiv = document.getElementById('officeLocationDiv');
    var wfh = document.getElementById('wfh').checked;
    var office = document.getElementById('office').checked;
    var hybrid = document.getElementById('hybrid').checked;
    var jobLocation = document.getElementById('job_location');
    
    if(office || hybrid) {
        officeDiv.classList.add('show');
        jobLocation.required = true;
    } else {
        officeDiv.classList.remove('show');
        jobLocation.required = false;
        jobLocation.value = '';
    }
}

// Form validation
document.getElementById('placementForm').addEventListener('submit', function(e) {
    var locationSelected = false;
    var radios = document.getElementsByName('location_type');
    for(var i = 0; i < radios.length; i++) {
        if(radios[i].checked) {
            locationSelected = true;
            break;
        }
    }
    
    if(!locationSelected) {
        e.preventDefault();
        alert('Please select a work location type (Work From Home / Office / Hybrid)');
        return false;
    }
    
    var office = document.getElementById('office').checked;
    var hybrid = document.getElementById('hybrid').checked;
    var jobLocation = document.getElementById('job_location').value;
    
    if((office || hybrid) && jobLocation.trim() === '') {
        e.preventDefault();
        alert('Please enter the office location address');
        return false;
    }
    
    return true;
});
</script>

</body>
</html>