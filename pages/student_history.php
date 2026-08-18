<?php
session_start();
include "../config/db.php";

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$db = (new Database())->connect();

// Get selected student ID from URL or show all students first
$selected_student_id = isset($_GET['student_id']) ? $_GET['student_id'] : null;

// Get all students for dropdown
$stmt = $db->prepare("SELECT id, name, email, qualification, location, created_at, apply_for FROM students ORDER BY id DESC");
$stmt->execute();
$allStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get student details if selected
$student = null;
$internshipApplications = [];
$placementApplications = [];
$offerLetters = [];
$assessments = [];

if($selected_student_id) {
    // Get student details
    $stmt = $db->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->execute([$selected_student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($student) {
        // Check what the student applied for (internship/placement/both)
        $student_apply_for = $student['apply_for'];
        
        // Get Internship Applications only if student applied for internship or both
        if($student_apply_for == 'internship' || $student_apply_for == 'both') {
            $stmt = $db->prepare("
                SELECT 
                    a.*,
                    i.title as internship_title,
                    i.company_name,
                    i.designation,
                    i.period,
                    i.stipend,
                    i.skills as internship_skills,
                    a.applied_at,
                    ast.status as assessment_status,
                    ast.percentage as assessment_percentage,
                    ast.completed_at as assessment_completed_at
                FROM applications a
                JOIN internships i ON a.internship_id = i.id
                LEFT JOIN assessments ast ON ast.student_id = a.student_id AND ast.internship_id = i.id
                WHERE a.student_id = ?
                ORDER BY a.applied_at DESC
            ");
            $stmt->execute([$selected_student_id]);
            $internshipApplications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        // Get Placement Applications only if student applied for placement or both
        if($student_apply_for == 'placement' || $student_apply_for == 'both') {
            $stmt = $db->prepare("
                SELECT 
                    pa.*,
                    p.title as placement_title,
                    p.company_name,
                    p.designation,
                    p.experience,
                    p.salary,
                    p.skills as placement_skills,
                    pa.applied_at,
                    ast.status as assessment_status,
                    ast.percentage as assessment_percentage,
                    ast.completed_at as assessment_completed_at
                FROM placement_applications pa
                JOIN placements p ON pa.placement_id = p.id
                LEFT JOIN assessments ast ON ast.student_id = pa.student_id AND ast.placement_id = p.id
                WHERE pa.student_id = ?
                ORDER BY pa.applied_at DESC
            ");
            $stmt->execute([$selected_student_id]);
            $placementApplications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        // Get Offer Letters
        $stmt = $db->prepare("
            SELECT 
                ol.*,
                c.company_name,
                CASE 
                    WHEN ol.internship_id IS NOT NULL THEN i.title
                    WHEN ol.placement_id IS NOT NULL THEN p.title
                    ELSE 'N/A'
                END as opportunity_title,
                ol.created_at as offer_date
            FROM offer_letters ol
            JOIN companies c ON ol.company_id = c.id
            LEFT JOIN internships i ON ol.internship_id = i.id
            LEFT JOIN placements p ON ol.placement_id = p.id
            WHERE ol.student_id = ?
            ORDER BY ol.created_at DESC
        ");
        $stmt->execute([$selected_student_id]);
        $offerLetters = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get All Assessments
        $stmt = $db->prepare("
            SELECT 
                a.*,
                c.company_name,
                CASE 
                    WHEN a.placement_id IS NOT NULL THEN p.title
                    WHEN a.internship_id IS NOT NULL THEN i.title
                    ELSE 'N/A'
                END as opportunity_title,
                CASE 
                    WHEN a.placement_id IS NOT NULL THEN 'Placement'
                    WHEN a.internship_id IS NOT NULL THEN 'Internship'
                    ELSE 'N/A'
                END as opportunity_type
            FROM assessments a
            JOIN companies c ON a.company_id = c.id
            LEFT JOIN placements p ON a.placement_id = p.id
            LEFT JOIN internships i ON a.internship_id = i.id
            WHERE a.student_id = ?
            ORDER BY a.created_at DESC
        ");
        $stmt->execute([$selected_student_id]);
        $assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Calculate assessment stats
$totalAssessments = count($assessments);
$completedAssessments = 0;
$passedAssessments = 0;
foreach($assessments as $ass) {
    if($ass['status'] == 'completed') {
        $completedAssessments++;
        if($ass['percentage'] >= 70) $passedAssessments++;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student History - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', sans-serif;
        }
        
        .main {
            margin-left: 250px;
            padding: 20px;
        }
        
        .navbar {
            background: #1e3c72;
            color: white;
            padding: 15px 20px;
            font-size: 18px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .page-header h2 {
            color: #2a5298;
            margin: 0;
        }
        
        .back-btn {
            background: #6c757d;
            color: white;
            padding: 8px 20px;
            border-radius: 5px;
            text-decoration: none;
        }
        
        .student-selector {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .selector-group {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        
        .selector-group select {
            flex: 1;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .selector-group button {
            background: #2a5298;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        
        .profile-card {
            background: linear-gradient(135deg, #2a5298, #1e3c72);
            color: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .profile-info h3 {
            margin: 0 0 10px 0;
            font-size: 24px;
        }
        
        .profile-info p {
            margin: 5px 0;
            opacity: 0.9;
        }
        
        .apply-badge {
            display: inline-block;
            background: #28a745;
            color: white;
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 12px;
            margin-left: 10px;
        }
        
        .profile-stats {
            display: flex;
            gap: 20px;
            text-align: center;
            flex-wrap: wrap;
        }
        
        .stat-box {
            background: rgba(255,255,255,0.2);
            padding: 15px 20px;
            border-radius: 8px;
            min-width: 80px;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: bold;
        }
        
        .stat-label {
            font-size: 11px;
            margin-top: 5px;
        }
        
        .section {
            background: white;
            border-radius: 12px;
            margin-bottom: 25px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .section-header {
            background: #2a5298;
            color: white;
            padding: 15px 20px;
            font-size: 18px;
            font-weight: bold;
        }
        
        .section-header i {
            margin-right: 10px;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: bold;
            color: #333;
            border-bottom: 2px solid #dee2e6;
        }
        
        .data-table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            vertical-align: top;
        }
        
        .data-table tr:hover {
            background: #f9f9f9;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-pending {
            background: #ffaa44;
            color: #333;
        }
        
        .status-approved {
            background: #28a745;
            color: white;
        }
        
        .status-rejected {
            background: #dc3545;
            color: white;
        }
        
        .status-completed {
            background: #28a745;
            color: white;
        }
        
        .status-pending-assessment {
            background: #ffaa44;
            color: #333;
        }
        
        .assessment-pass {
            color: #28a745;
            font-weight: bold;
        }
        
        .assessment-fail {
            color: #dc3545;
            font-weight: bold;
        }
        
        .empty-row td {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            background: white;
            border-radius: 10px;
            color: #999;
        }
        
        .info-message {
            background: #e8f0fe;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: #2a5298;
            text-align: center;
        }
        
        @media (max-width: 768px) {
            .main {
                margin-left: 0;
                padding: 10px;
            }
            .profile-card {
                flex-direction: column;
            }
            .profile-stats {
                justify-content: center;
            }
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <a href="admin_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="company_history.php"><i class="fa fa-building"></i> Companies</a>
    <a href="student_history.php"><i class="fa fa-users"></i> Students</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<!-- MAIN -->
<div class="main">

    <div class="navbar">
        <i class="fa fa-history"></i> Student Activity History - Admin Panel
    </div>

    <div class="page-header">
        <h2><i class="fa fa-graduation-cap"></i> Student Activity History</h2>
        <a href="admin_dashboard.php" class="back-btn"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <!-- Student Selector -->
    <div class="student-selector">
        <h3><i class="fa fa-search"></i> Select Student</h3>
        <form method="GET" action="">
            <div class="selector-group">
                <select name="student_id" required>
                    <option value="">-- Select Student --</option>
                    <?php foreach($allStudents as $s): ?>
                        <option value="<?= $s['id']; ?>" <?= ($selected_student_id == $s['id']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($s['name']); ?> - <?= htmlspecialchars($s['email']); ?> (<?= htmlspecialchars($s['qualification']); ?>)
                            <?php if($s['apply_for'] == 'internship'): ?>[Internship Only]<?php elseif($s['apply_for'] == 'placement'): ?>[Placement Only]<?php else: ?>[Both]<?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit"><i class="fa fa-eye"></i> View History</button>
            </div>
        </form>
    </div>

    <?php if($selected_student_id && $student): ?>
        
        <!-- Student Profile Summary -->
        <div class="profile-card">
            <div class="profile-info">
                <h3>
                    <i class="fa fa-user-graduate"></i> <?= htmlspecialchars($student['name']); ?>
                    <?php if($student['apply_for'] == 'internship'): ?>
                        <span class="apply-badge"><i class="fa fa-briefcase"></i> Internship Only</span>
                    <?php elseif($student['apply_for'] == 'placement'): ?>
                        <span class="apply-badge"><i class="fa fa-building"></i> Placement Only</span>
                    <?php else: ?>
                        <span class="apply-badge"><i class="fa fa-briefcase"></i> Both</span>
                    <?php endif; ?>
                </h3>
                <p><i class="fa fa-envelope"></i> <?= htmlspecialchars($student['email']); ?></p>
                <p><i class="fa fa-graduation-cap"></i> Qualification: <?= htmlspecialchars($student['qualification']) ?: 'Not specified'; ?></p>
                <p><i class="fa fa-map-marker"></i> Location: <?= htmlspecialchars($student['location']) ?: 'Not specified'; ?></p>
                <p><i class="fa fa-calendar"></i> Registered: <?= date('d-m-Y', strtotime($student['created_at'])); ?></p>
            </div>
            <div class="profile-stats">
                <div class="stat-box">
                    <div class="stat-number"><?= count($internshipApplications) + count($placementApplications); ?></div>
                    <div class="stat-label">Total Applications</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?= $totalAssessments; ?></div>
                    <div class="stat-label">Assessments</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?= $passedAssessments; ?></div>
                    <div class="stat-label">Assessments Passed</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?= count($offerLetters); ?></div>
                    <div class="stat-label">Offer Letters</div>
                </div>
            </div>
        </div>

        <!-- Show Information Message based on student's preference -->
        <?php if($student['apply_for'] == 'internship'): ?>
            <div class="info-message">
                <i class="fa fa-info-circle"></i> This student has selected <strong>Internship Only</strong>. Showing only internship-related applications.
            </div>
        <?php elseif($student['apply_for'] == 'placement'): ?>
            <div class="info-message">
                <i class="fa fa-info-circle"></i> This student has selected <strong>Placement Only</strong>. Showing only placement-related applications.
            </div>
        <?php endif; ?>

        <!-- Internship Applications Section - Show only if student applied for internship or both -->
        <?php if(($student['apply_for'] == 'internship' || $student['apply_for'] == 'both') && count($internshipApplications) > 0): ?>
        <div class="section">
            <div class="section-header">
                <i class="fa fa-briefcase"></i> Internship Applications
                <span style="float: right; font-size: 14px;">Total: <?= count($internshipApplications); ?></span>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Applied On</th>
                            <th>Internship Title</th>
                            <th>Company</th>
                            <th>Designation</th>
                            <th>Duration</th>
                            <th>Stipend</th>
                            <th>Application Status</th>
                            <th>Assessment Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($internshipApplications as $app): ?>
                            <tr>
                                <td><?= date('d-m-Y H:i', strtotime($app['applied_at'])); ?></td>
                                <td><strong><?= htmlspecialchars($app['internship_title']); ?></strong></td>
                                <td><?= htmlspecialchars($app['company_name']); ?></td>
                                <td><?= htmlspecialchars($app['designation']); ?></td>
                                <td><?= htmlspecialchars($app['period']); ?></td>
                                <td><?= htmlspecialchars($app['stipend']); ?></td>
                                <td>
                                    <span class="status-badge status-<?= strtolower($app['status']); ?>">
                                        <?= $app['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if(isset($app['assessment_status'])): ?>
                                        <?php if($app['assessment_status'] == 'completed'): ?>
                                            <span class="status-badge status-completed">Completed (<?= $app['assessment_percentage']; ?>%)</span>
                                        <?php else: ?>
                                            <span class="status-badge status-pending-assessment">Pending</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="status-badge status-pending-assessment">Not Started</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Placement Applications Section - Show only if student applied for placement or both -->
        <?php if(($student['apply_for'] == 'placement' || $student['apply_for'] == 'both') && count($placementApplications) > 0): ?>
        <div class="section">
            <div class="section-header">
                <i class="fa fa-building"></i> Placement Applications
                <span style="float: right; font-size: 14px;">Total: <?= count($placementApplications); ?></span>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Applied On</th>
                            <th>Placement Title</th>
                            <th>Company</th>
                            <th>Designation</th>
                            <th>Experience</th>
                            <th>Salary</th>
                            <th>Assessment Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($placementApplications as $app): ?>
                            <tr>
                                <td><?= date('d-m-Y H:i', strtotime($app['applied_at'])); ?></td>
                                <td><strong><?= htmlspecialchars($app['placement_title']); ?></strong></td>
                                <td><?= htmlspecialchars($app['company_name']); ?></td>
                                <td><?= htmlspecialchars($app['designation']); ?></td>
                                <td><?= htmlspecialchars($app['experience']); ?></td>
                                <td><?= htmlspecialchars($app['salary']); ?></td>
                                <td>
                                    <?php if(isset($app['assessment_status'])): ?>
                                        <?php if($app['assessment_status'] == 'completed'): ?>
                                            <span class="status-badge status-completed">Completed (<?= $app['assessment_percentage']; ?>%)</span>
                                        <?php else: ?>
                                            <span class="status-badge status-pending-assessment">Pending</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="status-badge status-pending-assessment">Not Started</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Assessments Section -->
        <?php if(count($assessments) > 0): ?>
        <div class="section">
            <div class="section-header">
                <i class="fa fa-file-alt"></i> Assessments History
                <span style="float: right; font-size: 14px;">Total: <?= count($assessments); ?></span>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Sent On</th>
                            <th>Company</th>
                            <th>Opportunity</th>
                            <th>Type</th>
                            <th>Title</th>
                            <th>Status</th>
                            <th>Percentage</th>
                            <th>Result</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($assessments as $ass): ?>
                            <tr>
                                <td><?= date('d-m-Y H:i', strtotime($ass['created_at'])); ?></td>
                                <td><strong><?= htmlspecialchars($ass['company_name']); ?></strong></td>
                                <td><?= htmlspecialchars($ass['opportunity_title']); ?></td>
                                <td>
                                    <span class="status-badge" style="background:#17a2b8; color:white;">
                                        <?= $ass['opportunity_type']; ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($ass['title']); ?></td>
                                <td>
                                    <?php if($ass['status'] == 'completed'): ?>
                                        <span class="status-badge status-completed">Completed</span>
                                    <?php else: ?>
                                        <span class="status-badge status-pending-assessment">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $ass['percentage'] ?: '-'; ?>%</td>
                                <td>
                                    <?php if($ass['status'] == 'completed'): ?>
                                        <?php if($ass['percentage'] >= 70): ?>
                                            <span class="assessment-pass"><i class="fa fa-check-circle"></i> Passed</span>
                                        <?php else: ?>
                                            <span class="assessment-fail"><i class="fa fa-times-circle"></i> Failed</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color:#ffaa44;"><i class="fa fa-clock"></i> Not Taken</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Offer Letters Section -->
        <?php if(count($offerLetters) > 0): ?>
        <div class="section">
            <div class="section-header">
                <i class="fa fa-envelope"></i> Offer Letters History
                <span style="float: right; font-size: 14px;">Total: <?= count($offerLetters); ?></span>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Offer Date</th>
                            <th>Company</th>
                            <th>Opportunity</th>
                            <th>Type</th>
                            <th>Message</th>
                            <th>Student Response</th>
                          
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($offerLetters as $offer): ?>
                            <tr>
                                <td><?= date('d-m-Y H:i', strtotime($offer['offer_date'])); ?></td>
                                <td><strong><?= htmlspecialchars($offer['company_name']); ?></strong></td>
                                <td><?= htmlspecialchars($offer['opportunity_title']); ?></td>
                                <td>
                                    <span class="status-badge" style="background:#17a2b8; color:white;">
                                        <?= $offer['offer_type']; ?>
                                    </span>
                                </td>
                                <td style="max-width: 250px;"><?= nl2br(htmlspecialchars(substr($offer['message'], 0, 100))); ?>...</td>
                                <td>
                                    <?php if($offer['response'] == 'Accepted'): ?>
                                        <span class="assessment-pass"><i class="fa fa-check-circle"></i> Accepted</span>
                                    <?php elseif($offer['response'] == 'Rejected'): ?>
                                        <span class="assessment-fail"><i class="fa fa-times-circle"></i> Rejected</span>
                                    <?php else: ?>
                                        <span class="status-badge status-pending-assessment"><i class="fa fa-clock"></i> Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Show message if no data found for the selected type -->
        <?php if(count($internshipApplications) == 0 && count($placementApplications) == 0 && count($assessments) == 0 && count($offerLetters) == 0): ?>
            <div class="no-data">
                <i class="fa fa-info-circle" style="font-size: 48px; color: #ffaa44;"></i>
                <p style="margin-top: 15px;">No activities found for this student.</p>
                <?php if($student['apply_for'] == 'internship'): ?>
                    <p>The student has selected <strong>Internship Only</strong> but hasn't applied for any internships yet.</p>
                <?php elseif($student['apply_for'] == 'placement'): ?>
                    <p>The student has selected <strong>Placement Only</strong> but hasn't applied for any placements yet.</p>
                <?php else: ?>
                    <p>The student hasn't applied for any opportunities yet.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    <?php elseif($selected_student_id && !$student): ?>
        <div class="no-data">
            <i class="fa fa-exclamation-triangle" style="font-size: 48px; color: #dc3545;"></i>
            <p style="margin-top: 15px;">Student not found. Please select a valid student.</p>
        </div>
    <?php elseif(!$selected_student_id): ?>
        <div class="no-data">
            <i class="fa fa-graduation-cap" style="font-size: 48px; color: #2a5298;"></i>
            <p style="margin-top: 15px;">Please select a student from the dropdown above to view their complete activity history.</p>
        </div>
    <?php endif; ?>

</div>

</body>
</html>