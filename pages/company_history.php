<?php
session_start();
include "../config/db.php";

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$db = (new Database())->connect();

// Get selected company ID from URL
$selected_company_id = isset($_GET['company_id']) ? $_GET['company_id'] : null;

// Get all companies for dropdown
$stmt = $db->prepare("SELECT id, company_name, email, industry_type, status, created_at FROM companies ORDER BY id DESC");
$stmt->execute();
$allCompanies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get company details if selected
$company = null;
$internshipsPosted = [];
$placementsPosted = [];
$applicationsReceived = [];
$offerLettersSent = [];

if($selected_company_id) {
    // Get company details
    $stmt = $db->prepare("SELECT * FROM companies WHERE id = ?");
    $stmt->execute([$selected_company_id]);
    $company = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($company) {
        // Check if company has any internships
        $stmt = $db->prepare("SELECT COUNT(*) FROM internships WHERE company_id = ?");
        $stmt->execute([$selected_company_id]);
        $hasInternships = $stmt->fetchColumn() > 0;
        
        // Check if company has any placements
        $stmt = $db->prepare("SELECT COUNT(*) FROM placements WHERE company_id = ?");
        $stmt->execute([$selected_company_id]);
        $hasPlacements = $stmt->fetchColumn() > 0;
        
        // Get Internships Posted
        if($hasInternships) {
            $stmt = $db->prepare("
                SELECT 
                    i.*,
                    (SELECT COUNT(*) FROM applications WHERE internship_id = i.id) as total_applications
                FROM internships i
                WHERE i.company_id = ?
                ORDER BY i.id DESC
            ");
            $stmt->execute([$selected_company_id]);
            $internshipsPosted = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        // Get Placements Posted
        if($hasPlacements) {
            $stmt = $db->prepare("
                SELECT 
                    p.*,
                    (SELECT COUNT(*) FROM placement_applications WHERE placement_id = p.id) as total_applications
                FROM placements p
                WHERE p.company_id = ?
                ORDER BY p.id DESC
            ");
            $stmt->execute([$selected_company_id]);
            $placementsPosted = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        // Get Applications Received
        $applicationsReceived = [];
        
        // Get Internship Applications
        if($hasInternships) {
            $stmt = $db->prepare("
                SELECT 
                    i.*,
                    (SELECT COUNT(*) FROM applications WHERE internship_id = i.id) as total_applications
                FROM internships i
                WHERE i.company_id = ?
                ORDER BY i.id DESC
            ");
            $stmt->execute([$selected_company_id]);
            $internshipsPosted = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach($internshipsPosted as $key => $internship) {
                $skills_array = explode(',', $internship['skills']);
                $skill_conditions = [];
                $params = [$internship['qualification']];
                
                foreach($skills_array as $skill) {
                    $skill = trim($skill);
                    if(!empty($skill)) {
                        $skill_conditions[] = "skills LIKE ?";
                        $params[] = "%" . $skill . "%";
                    }
                }
                
                $skill_sql = "";
                if(count($skill_conditions) > 0) {
                    $skill_sql = " AND (" . implode(" OR ", $skill_conditions) . ")";
                }
                
                $stmt = $db->prepare("
                    SELECT id, name, email, qualification, skills, location 
                    FROM students 
                    WHERE qualification = ? 
                    AND status = 'active'
                    $skill_sql
                    ORDER BY name
                    LIMIT 20
                ");
                
                $stmt->execute($params);
                $internshipsPosted[$key]['matching_students_list'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $internshipsPosted[$key]['matching_students'] = count($internshipsPosted[$key]['matching_students_list']);
            }
        }
        
        // Get Placement Applications
        if($hasPlacements) {
            $stmt = $db->prepare("
                SELECT 
                    pa.id,
                    pa.applied_at,
                    s.name as student_name,
                    s.email as student_email,
                    s.qualification as student_qualification,
                    p.title as opportunity_title,
                    'Placement' as application_type,
                    'Applied' as application_status
                FROM placement_applications pa
                JOIN placements p ON pa.placement_id = p.id
                JOIN students s ON pa.student_id = s.id
                WHERE p.company_id = ?
                ORDER BY pa.applied_at DESC
            ");
            $stmt->execute([$selected_company_id]);
            $placementApps = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $applicationsReceived = array_merge($applicationsReceived, $placementApps);
        }
        
        // Sort by applied date
        usort($applicationsReceived, function($a, $b) {
            return strtotime($b['applied_at']) - strtotime($a['applied_at']);
        });
        
        // Get Offer Letters Sent
        $stmt = $db->prepare("
            SELECT 
                ol.*,
                s.name as student_name,
                s.email as student_email,
                s.qualification as student_qualification,
                CASE 
                    WHEN ol.internship_id IS NOT NULL THEN i.title
                    WHEN ol.placement_id IS NOT NULL THEN p.title
                    ELSE 'N/A'
                END as opportunity_title,
                CASE 
                    WHEN ol.internship_id IS NOT NULL THEN 'Internship'
                    WHEN ol.placement_id IS NOT NULL THEN 'Placement'
                    ELSE 'N/A'
                END as opportunity_type
            FROM offer_letters ol
            JOIN students s ON ol.student_id = s.id
            LEFT JOIN internships i ON ol.internship_id = i.id
            LEFT JOIN placements p ON ol.placement_id = p.id
            WHERE ol.company_id = ?
            ORDER BY ol.created_at DESC
        ");
        $stmt->execute([$selected_company_id]);
        $offerLettersSent = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Company History - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .main { margin-left: 250px; padding: 20px; }
        .navbar { background: #1e3c72; color: white; padding: 15px 20px; font-size: 18px; border-radius: 8px; margin-bottom: 20px; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .page-header h2 { color: #2a5298; margin: 0; }
        .back-btn { background: #6c757d; color: white; padding: 8px 20px; border-radius: 5px; text-decoration: none; }
        .company-selector { background: white; padding: 20px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .selector-group { display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; }
        .selector-group select { flex: 1; padding: 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; }
        .selector-group button { background: #2a5298; color: white; padding: 12px 25px; border: none; border-radius: 6px; cursor: pointer; }
        .profile-card { background: linear-gradient(135deg, #2a5298, #1e3c72); color: white; padding: 25px; border-radius: 12px; margin-bottom: 25px; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 20px; }
        .profile-info h3 { margin: 0 0 10px 0; font-size: 24px; }
        .profile-info p { margin: 5px 0; opacity: 0.9; }
        .profile-stats { display: flex; gap: 20px; text-align: center; flex-wrap: wrap; }
        .stat-box { background: rgba(255,255,255,0.2); padding: 12px 20px; border-radius: 8px; min-width: 80px; }
        .stat-number { font-size: 24px; font-weight: bold; }
        .stat-label { font-size: 11px; margin-top: 5px; }
        .section { background: white; border-radius: 12px; margin-bottom: 25px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .section-header { background: #2a5298; color: white; padding: 15px 20px; font-size: 18px; font-weight: bold; }
        .section-header i { margin-right: 10px; }
        .table-container { overflow-x: auto; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th { background: #f8f9fa; padding: 12px; text-align: left; font-weight: bold; color: #333; border-bottom: 2px solid #dee2e6; }
        .data-table td { padding: 12px; border-bottom: 1px solid #eee; vertical-align: top; }
        .data-table tr:hover { background: #f9f9f9; }
        .status-badge {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-align: center;
            min-width: 80px;
        }
        .status-pending { background: #ffaa44; color: #333; }
        .status-approved { background: #28a745; color: white; }
        .status-rejected { background: #dc3545; color: white; }
        .status-applied { background: #17a2b8; color: white; }
        .btn-send-assessment { background: #fd7e14; color: white; padding: 5px 12px; border: none; border-radius: 5px; cursor: pointer; font-size: 11px; text-decoration: none; display: inline-block; margin-right: 5px; }
        .btn-send-assessment:hover { background: #e66a0c; }
        .btn-interview { background: #17a2b8; color: white; padding: 5px 12px; border: none; border-radius: 5px; cursor: pointer; font-size: 11px; text-decoration: none; display: inline-block; }
        .btn-interview:hover { background: #138496; }
        .app-count { background: #17a2b8; color: white; padding: 2px 8px; border-radius: 20px; font-size: 11px; margin-left: 8px; }
        .empty-row td { text-align: center; padding: 40px; color: #999; }
        .company-type-badge { background: #28a745; color: white; padding: 3px 10px; border-radius: 20px; font-size: 11px; margin-left: 10px; }
        .action-buttons { display: flex; flex-wrap: wrap; gap: 5px; align-items: center; }
        .type-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
        }
        .type-internship { background: #17a2b8; color: white; }
        .type-placement { background: #28a745; color: white; }
        .skill-tag {
            display: inline-block;
            background: #e9ecef;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 10px;
            margin: 1px;
        }
        .skill-tag.matched {
            background: #d4edda;
            color: #155724;
        }
        .skill-tag.missing {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>

<body>

<div class="sidebar">
    <a href="admin_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="company_history.php"><i class="fa fa-building"></i> Companies</a>
    <a href="student_history.php"><i class="fa fa-users"></i> Students</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">
    <div class="navbar"><i class="fa fa-building"></i> Company Activity History - Admin Panel</div>

    <div class="page-header">
        <h2><i class="fa fa-chart-line"></i> Company Activity History</h2>
        <a href="admin_dashboard.php" class="back-btn"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <!-- Company Selector -->
    <div class="company-selector">
        <h3><i class="fa fa-search"></i> Select Company</h3>
        <form method="GET" action="">
            <div class="selector-group">
                <select name="company_id" required>
                    <option value="">-- Select Company --</option>
                    <?php foreach($allCompanies as $c): ?>
                        <option value="<?= $c['id']; ?>" <?= ($selected_company_id == $c['id']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($c['company_name']); ?> - <?= htmlspecialchars($c['email']); ?> (<?= ucfirst($c['status']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit"><i class="fa fa-eye"></i> View History</button>
            </div>
        </form>
    </div>

    <?php if($selected_company_id && $company): ?>
        
        <!-- Company Profile Summary -->
        <div class="profile-card">
            <div class="profile-info">
                <h3>
                    <i class="fa fa-building"></i> <?= htmlspecialchars($company['company_name']); ?>
                    <?php if($company['post_for'] == 'internship'): ?>
                        <span class="company-type-badge"><i class="fa fa-briefcase"></i> Internship Only</span>
                    <?php elseif($company['post_for'] == 'placement'): ?>
                        <span class="company-type-badge"><i class="fa fa-briefcase"></i> Placement Only</span>
                    <?php elseif($company['post_for'] == 'both'): ?>
                        <span class="company-type-badge"><i class="fa fa-briefcase"></i> Both</span>
                    <?php endif; ?>
                </h3>
                <p><i class="fa fa-envelope"></i> <?= htmlspecialchars($company['email']); ?></p>
                <p><i class="fa fa-user-tie"></i> HR: <?= htmlspecialchars($company['hr_name']) ?: 'Not specified'; ?></p>
                <p><i class="fa fa-phone"></i> <?= htmlspecialchars($company['phone']) ?: 'Not specified'; ?></p>
                <p><i class="fa fa-map-marker"></i> <?= htmlspecialchars($company['location']) ?: 'Not specified'; ?></p>
                <p><i class="fa fa-industry"></i> Industry: <?= htmlspecialchars($company['industry_type']) ?: 'Not specified'; ?></p>
                <p><i class="fa fa-flag"></i> Status: <span class="status-badge status-<?= $company['status']; ?>"><?= ucfirst($company['status']); ?></span></p>
            </div>
            <div class="profile-stats">
                <?php if(count($internshipsPosted) > 0): ?>
                <div class="stat-box"><div class="stat-number"><?= count($internshipsPosted); ?></div><div class="stat-label">Internships</div></div>
                <?php endif; ?>
                <?php if(count($placementsPosted) > 0): ?>
                <div class="stat-box"><div class="stat-number"><?= count($placementsPosted); ?></div><div class="stat-label">Placements</div></div>
                <?php endif; ?>
                <div class="stat-box"><div class="stat-number"><?= count($applicationsReceived); ?></div><div class="stat-label">Applications</div></div>
                <div class="stat-box"><div class="stat-number"><?= count($offerLettersSent); ?></div><div class="stat-label">Offers Sent</div></div>
            </div>
        </div>

        <!-- PLACEMENTS POSTED TABLE WITH QUALIFICATION + EXPERIENCE + SKILLS -->
      <!-- PLACEMENTS POSTED TABLE -->
<?php if(count($placementsPosted) > 0): ?>
<?php
// Function to check experience match
function checkExperienceMatchForHistory($student_exp, $required_exp) {
    if(trim($required_exp) == 'Fresher' && trim($student_exp) == 'Fresher') {
        return true;
    }
    if(trim($required_exp) == 'Fresher' && trim($student_exp) != 'Fresher') {
        return false;
    }
    if(trim($student_exp) == 'Fresher' && trim($required_exp) != 'Fresher') {
        return false;
    }
    
    preg_match_all('/\d+/', $student_exp, $student_matches);
    preg_match_all('/\d+/', $required_exp, $required_matches);
    
    $student_years = !empty($student_matches[0]) ? (int)$student_matches[0][0] : 0;
    $required_years = !empty($required_matches[0]) ? (int)$required_matches[0][0] : 0;
    
    if(strpos($required_exp, '+') !== false) {
        return $student_years >= $required_years;
    }
    
    if(strpos($required_exp, '-') !== false && count($required_matches[0]) >= 2) {
        $min_years = (int)$required_matches[0][0];
        $max_years = (int)$required_matches[0][1];
        return ($student_years >= $min_years && $student_years <= $max_years);
    }
    
    return $student_years >= $required_years;
}

// Function to check skills match for placement (ALL skills required)
function checkSkillsMatchForPlacementHistory($student_skills, $required_skills) {
    if(empty($required_skills)) {
        return ['match' => true, 'matched' => [], 'missing' => []];
    }
    
    $student_skills_array = array_map('trim', explode(',', strtolower($student_skills)));
    $required_skills_array = array_map('trim', explode(',', strtolower($required_skills)));
    
    $matched = [];
    $missing = [];
    
    foreach($required_skills_array as $skill) {
        if(!empty($skill)) {
            if(in_array($skill, $student_skills_array)) {
                $matched[] = $skill;
            } else {
                $missing[] = $skill;
            }
        }
    }
    
    return [
        'match' => (count($missing) == 0),
        'matched' => $matched,
        'missing' => $missing
    ];
}

// Calculate matching and not matching students for each placement
foreach($placementsPosted as $key => $placement)
{
    // Get all active students
    $stmt = $db->prepare("
        SELECT id, name, email, qualification, skills, experience, location 
        FROM students 
        WHERE status='active' 
        ORDER BY name
    ");
    $stmt->execute();
    $all_students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $matching_students = [];
    $not_matching_students = [];
    
    foreach($all_students as $student)
    {
        $reasons = [];
        $skills_result = ['match' => true, 'matched' => [], 'missing' => []];
        
        /* CRITERIA 1: QUALIFICATION CHECK */
        if(strtolower(trim($student['qualification'])) != strtolower(trim($placement['qualification'])))
        {
            $reasons[] = "Qualification not matched (Requires: " . htmlspecialchars($placement['qualification']) . ")";
        }
        
        /* CRITERIA 2: EXPERIENCE CHECK */
        if(!checkExperienceMatchForHistory($student['experience'], $placement['experience']))
        {
            $reasons[] = "Experience not sufficient (Requires: " . htmlspecialchars($placement['experience']) . ", Has: " . htmlspecialchars($student['experience'] ?: 'Fresher') . ")";
        }
        
        /* CRITERIA 3: SKILLS CHECK (ALL required skills must match) */
        if(!empty($placement['skills']))
        {
            $skills_result = checkSkillsMatchForPlacementHistory($student['skills'], $placement['skills']);
            if(!$skills_result['match'])
            {
                $missing_skills = implode(', ', $skills_result['missing']);
                $reasons[] = "Skills not matched (Missing: " . $missing_skills . ")";
            }
        }
        
        /* FINAL RESULT - ALL THREE CRITERIA MUST PASS */
        if(empty($reasons))
        {
            $student['skills_result'] = $skills_result;
            $matching_students[] = $student;
        }
        else
        {
            $student['reason'] = implode(' | ', $reasons);
            $student['skills_result'] = $skills_result;
            $not_matching_students[] = $student;
        }
    }
    
    $placementsPosted[$key]['matching_students_list'] = $matching_students;
    $placementsPosted[$key]['matching_students'] = count($matching_students);
    $placementsPosted[$key]['not_matching_students_list'] = $not_matching_students;
    $placementsPosted[$key]['not_matching_students'] = count($not_matching_students);
}
?>
<div class="section">
    <div class="section-header">
        <i class="fa fa-briefcase"></i> Placements Posted
        <span style="float: right; font-size: 14px;">Total: <?= count($placementsPosted); ?></span>
    </div>
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Posted Date</th>
                    <th>Title</th>
                    <th>Designation</th>
                    <th>Experience</th>
                    <th>Salary</th>
                    <th>Qualification</th>
                    <th>Skills Required</th>
                    <th>Work Location</th>
                    <th>Applications</th>
                    <th>Matching Students</th>
                    <th>Not Matching Students</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($placementsPosted as $placement): ?>
                    <tr>
                        <td><?= $placement['id']; ?></td>
                        <td><?= date('d-m-Y', strtotime($placement['created_at'])); ?></td>
                        <td><strong><?= htmlspecialchars($placement['title']); ?></strong></td>
                        <td><?= htmlspecialchars($placement['designation']); ?></td>
                        <td><?= htmlspecialchars($placement['experience']); ?></td>
                        <td><?= htmlspecialchars($placement['salary']); ?></td>
                        <td><?= htmlspecialchars($placement['qualification']); ?></td>
                        <td>
                            <?php 
                            $skills_array = explode(',', $placement['skills']);
                            foreach($skills_array as $skill):
                                $skill = trim($skill);
                                if(!empty($skill)):
                            ?>
                                <span class="skill-tag"><?= htmlspecialchars($skill); ?></span>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </td>
                        <td>
                            <?php 
                            if($placement['location_type'] == 'work_from_home') echo '🏠 Work From Home';
                            elseif($placement['location_type'] == 'office') echo '🏢 Office';
                            elseif($placement['location_type'] == 'hybrid') echo '🔄 Hybrid';
                            else echo 'Not specified';
                            ?>
                        </td>
                        <td><span class="app-count"><?= $placement['total_applications']; ?> applicants</span></td>
                        
                        <!-- MATCHING STUDENTS -->
                        <td>
                            <?php if($placement['matching_students'] > 0): ?>
                                <span style="color: green; font-weight: bold;">
                                    <?= $placement['matching_students']; ?> eligible
                                </span>
                                <div style="margin-top: 3px; font-size: 11px;">
                                    <?php foreach(array_slice($placement['matching_students_list'], 0, 2) as $student): ?>
                                        <div style="background: #e8f5e9; padding: 2px 6px; margin: 2px 0; border-radius: 3px;">
                                            <?= htmlspecialchars($student['name']); ?>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if($placement['matching_students'] > 2): ?>
                                        <div style="color: #666;">+<?= ($placement['matching_students'] - 2); ?> more</div>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <span style="color: #999;">No matching students</span>
                            <?php endif; ?>
                        </td>
                        
                        <!-- NOT MATCHING STUDENTS -->
                        <td>
                            <?php if($placement['not_matching_students'] > 0): ?>
                                <span style="color: red; font-weight: bold;">
                                    <?= $placement['not_matching_students']; ?> not eligible
                                </span>
                                <div style="margin-top: 3px; font-size: 11px;">
                                    <?php foreach(array_slice($placement['not_matching_students_list'], 0, 2) as $student): ?>
                                        <div style="background: #ffebee; padding: 2px 6px; margin: 2px 0; border-radius: 3px;">
                                            <?= htmlspecialchars($student['name']); ?>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if($placement['not_matching_students'] > 2): ?>
                                        <div style="color: #666;">+<?= ($placement['not_matching_students'] - 2); ?> more</div>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <span style="color: #999;">No rejected students</span>
                            <?php endif; ?>
                        </td>
                        
                        <!-- ACTION COLUMN WITH TWO BUTTONS -->
                        <td>
                            <!-- Green Notify Button for Matching Students -->
                            <a href="send_notification.php?placement_id=<?= $placement['id']; ?>&type=placement" class="btn-send-assessment" style="background: #28a745; display: inline-block; margin-bottom: 8px;">
                                <i class="fa fa-bell"></i> Notify All
                            </a>
                            
                            <!-- Red Notify Button for Not Matching Students Only -->
                            <?php if($placement['not_matching_students'] > 0): ?>
                                <br>
                                <a href="send_notification.php?placement_id=<?= $placement['id']; ?>&type=placement&notify=not_matching" class="btn-send-assessment" style="background: #dc3545; display: inline-block;">
                                    <i class="fa fa-bell"></i> Notify Not Matching (<?= $placement['not_matching_students']; ?>)
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

        <!-- INTERNSHIPS POSTED TABLE -->
      <!-- INTERNSHIPS POSTED TABLE -->
<!-- INTERNSHIPS POSTED TABLE -->
<?php if(count($internshipsPosted) > 0): ?>

<?php
foreach($internshipsPosted as $key => $internship)
{
    $stmt = $db->prepare("
        SELECT
        id,
        name,
        email,
        qualification,
        skills,
        location

        FROM students

        WHERE status='active'

        ORDER BY name
    ");

    $stmt->execute();

    $all_students =
    $stmt->fetchAll(PDO::FETCH_ASSOC);

    $matching_students = [];

    $not_matching_students = [];

    foreach($all_students as $student)
    {
        $reason = [];

        /* QUALIFICATION CHECK */

        if(
            strtolower(trim($student['qualification']))
            !=
            strtolower(trim($internship['qualification']))
        )
        {
            $reason[] =
            "Qualification not matched";
        }

        /* SKILL CHECK */

        $required_skills =
        explode(',', strtolower($internship['skills']));

        $student_skills =
        explode(',', strtolower($student['skills']));

        $skill_match = false;

        foreach($required_skills as $skill)
        {
            if(
                in_array(
                    trim($skill),
                    array_map('trim', $student_skills)
                )
            )
            {
                $skill_match = true;
                break;
            }
        }

        if(!$skill_match)
        {
            $reason[] =
            "Skills not matched";
        }

        /* FINAL RESULT */

        if(empty($reason))
        {
            $matching_students[] = $student;
        }
        else
        {
            $student['reason'] =
            implode(', ', $reason);

            $not_matching_students[] =
            $student;
        }
    }

    $internshipsPosted[$key]['matching_students_list']
    = $matching_students;

    $internshipsPosted[$key]['matching_students']
    = count($matching_students);

    $internshipsPosted[$key]['not_matching_students_list']
    = $not_matching_students;

    $internshipsPosted[$key]['not_matching_students']
    = count($not_matching_students);
}
?>

<div class="section">

    <div class="section-header">

        <i class="fa fa-briefcase"></i>

        Internships Posted

        <span style="float: right; font-size: 14px;">

            Total:
            <?= count($internshipsPosted); ?>

        </span>

    </div>

    <div class="table-container">

        <table class="data-table">

            <thead>

                <tr>

                    <th>ID</th>

                    <th>Posted Date</th>

                    <th>Title</th>

                    <th>Designation</th>

                    <th>Duration</th>

                    <th>Stipend</th>

                    <th>Qualification</th>

                    <th>Skills Required</th>

                    <th>Applications</th>

                    <th>Matching Students</th>

                    <th>Not Matching Students</th>

                    <th>Action</th>

                </tr>

            </thead>

            <tbody>

            <?php foreach($internshipsPosted as $internship): ?>

                <tr>

                    <td>
                        <?= $internship['id']; ?>
                    </td>

                    <td>
                        <?= date('d-m-Y', strtotime($internship['created_at'])); ?>
                    </td>

                    <td>
                        <strong>
                            <?= htmlspecialchars($internship['title']); ?>
                        </strong>
                    </td>

                    <td>
                        <?= htmlspecialchars($internship['designation']); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($internship['period']); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($internship['stipend']); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($internship['qualification']); ?>
                    </td>

                    <td>
                        <?php 
                        $skills_array = explode(',', $internship['skills']);
                        foreach($skills_array as $skill):
                            $skill = trim($skill);
                            if(!empty($skill)):
                        ?>
                            <span class="skill-tag"><?= htmlspecialchars($skill); ?></span>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </td>

                    <td>

                        <span class="app-count">

                            <?= $internship['total_applications']; ?>

                            applicants

                        </span>

                    </td>

                    <!-- MATCHING -->

                    <td>

                    <?php if(isset($internship['matching_students']) &&
                    $internship['matching_students'] > 0): ?>

                        <span class="matching-count" style="color: green; font-weight: bold;">

                            <?= $internship['matching_students']; ?>

                            eligible

                        </span>

                        <div class="student-list"
                        style="margin-top:5px;">

                        <?php foreach(
                        array_slice(
                        $internship['matching_students_list'],
                        0,
                        2
                        )

                        as $student): ?>

                            <div
                            class="student-item"

                            style="
                            display:inline-block;
                            background:#e8f5e9;
                            padding:2px 6px;
                            margin:2px;
                            border-radius:3px;
                            font-size:11px;">

                                <?= htmlspecialchars(
                                $student['name']
                                ); ?>

                            </div>

                        <?php endforeach; ?>

                        <?php if(
                        count(
                        $internship['matching_students_list']
                        ) > 2): ?>

                            <div
                            class="student-item"

                            style="
                            display:inline-block;
                            background:#e8f5e9;
                            padding:2px 6px;
                            margin:2px;
                            border-radius:3px;
                            font-size:11px;">

                                +<?= (
                                count(
                                $internship['matching_students_list']
                                ) - 2
                                ); ?>

                                more

                            </div>

                        <?php endif; ?>

                        </div>

                    <?php else: ?>

                        <span style="color:#999;">

                            No matching students

                        </span>

                    <?php endif; ?>

                    </td>

                    <!-- NOT MATCHING -->

                    <td>

                    <?php if(
                    isset($internship['not_matching_students'])
                    &&
                    $internship['not_matching_students'] > 0
                    ): ?>

                        <span style="color: red; font-weight: bold;">

                            <?= $internship['not_matching_students']; ?>

                            not eligible

                        </span>

                        <div class="student-list"
                        style="margin-top:5px;">

                        <?php foreach(
                        array_slice(
                        $internship['not_matching_students_list'],
                        0,
                        2
                        )

                        as $student): ?>

                            <div
                            class="student-item"

                            style="
                            background:#ffebee;
                            padding:2px 6px;
                            margin:2px;
                            border-radius:3px;
                            font-size:11px;">

                                <?= htmlspecialchars(
                                $student['name']
                                ); ?>

                            </div>

                        <?php endforeach; ?>

                        <?php if(
                        count(
                        $internship['not_matching_students_list']
                        ) > 2): ?>

                            <div
                            class="student-item"

                            style="
                            display:inline-block;
                            background:#ffebee;
                            padding:2px 6px;
                            margin:2px;
                            border-radius:3px;
                            font-size:11px;">

                                +<?= (
                                count(
                                $internship['not_matching_students_list']
                                ) - 2
                                ); ?>

                                more

                            </div>

                        <?php endif; ?>

                        </div>

                    <?php else: ?>

                        <span style="color:#999;">

                            No rejected students

                        </span>

                    <?php endif; ?>

                    </td>

                    <!-- ACTION COLUMN WITH TWO BUTTONS -->
                    <td>

                        <!-- Green Notify Button for All Students -->
                        <a
                        href="send_notification.php?internship_id=<?= $internship['id']; ?>&type=internship"

                        class="btn-send-assessment"

                        style="
                        background:#28a745;
                        color:white;
                        padding:5px 12px;
                        border-radius:5px;
                        text-decoration:none;
                        display:inline-block;
                        font-size:11px;
                        margin-bottom:8px;">

                            <i class="fa fa-bell"></i>

                            Notify All

                        </a>
                        
                        <!-- Red Notify Button for Not Matching Students Only -->
                        <?php if($internship['not_matching_students'] > 0): ?>
                            <br>
                            <a
                            href="send_notification.php?internship_id=<?= $internship['id']; ?>&type=internship&notify=not_matching"

                            class="btn-send-assessment"

                            style="
                            background:#dc3545;
                            color:white;
                            padding:5px 12px;
                            border-radius:5px;
                            text-decoration:none;
                            display:inline-block;
                            font-size:11px;">

                                <i class="fa fa-bell"></i>

                                Notify Not Matching (<?= $internship['not_matching_students']; ?>)

                            </a>
                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>

<?php endif; ?>
        <!-- APPLICATIONS RECEIVED SECTION -->
        <div class="section">
            <div class="section-header">
                <i class="fa fa-users"></i> Applications Received
                <span style="float: right; font-size: 14px;">Total: <?= count($applicationsReceived); ?></span>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Applied On</th>
                            <th>Student Name</th>
                            <th>Student Email</th>
                            <th>Qualification</th>
                            <th>Applied For</th>
                            <th>Position</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($applicationsReceived) > 0): ?>
                            <?php foreach($applicationsReceived as $app): ?>
                                <tr>
                                    <td><?= date('d-m-Y', strtotime($app['applied_at'])); ?></td>
                                    <td><strong><?= htmlspecialchars($app['student_name']); ?></strong></td>
                                    <td><?= htmlspecialchars($app['student_email']); ?></td>
                                    <td><?= htmlspecialchars($app['student_qualification']) ?: 'N/A'; ?></td>
                                    <td>
                                        <span class="type-badge <?= ($app['application_type'] == 'Internship') ? 'type-internship' : 'type-placement'; ?>">
                                            <?= $app['application_type']; ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($app['opportunity_title']); ?></td>
                                    <td>
                                        <?php 
                                        $status = isset($app['application_status']) ? $app['application_status'] : 'Applied';
                                        if($status == 'Pending'): ?>
                                            <span class="status-badge status-pending">⏳ Pending</span>
                                        <?php elseif($status == 'Approved'): ?>
                                            <span class="status-badge status-approved">✓ Approved</span>
                                        <?php elseif($status == 'Rejected'): ?>
                                            <span class="status-badge status-rejected">✗ Rejected</span>
                                        <?php else: ?>
                                            <span class="status-badge status-applied">📝 Applied</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr class="empty-row"><td colspan="7">No applications received yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- OFFER LETTERS SENT SECTION -->
        <?php if(count($offerLettersSent) > 0): ?>
        <div class="section">
            <div class="section-header">
                <i class="fa fa-envelope"></i> Offer Letters Sent
                <span style="float: right; font-size: 14px;">Total: <?= count($offerLettersSent); ?></span>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Sent On</th>
                            <th>Student Name</th>
                            <th>Student Email</th>
                            <th>Opportunity</th>
                            <th>Type</th>
                            <th>Student Response</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($offerLettersSent as $offer): ?>
                            <tr>
                                <td><?= date('d-m-Y', strtotime($offer['created_at'])); ?></td>
                                <td><strong><?= htmlspecialchars($offer['student_name']); ?></strong></td>
                                <td><?= htmlspecialchars($offer['student_email']); ?></td>
                                <td><?= htmlspecialchars($offer['opportunity_title']); ?></td>
                                <td><span class="type-badge <?= ($offer['opportunity_type'] == 'Internship') ? 'type-internship' : 'type-placement'; ?>"><?= $offer['opportunity_type']; ?></span></td>
                                <td>
                                    <?php if($offer['response'] == 'Accepted'): ?>
                                        <span class="status-badge status-approved">✓ Accepted</span>
                                    <?php elseif($offer['response'] == 'Rejected'): ?>
                                        <span class="status-badge status-rejected">✗ Rejected</span>
                                    <?php else: ?>
                                        <span class="status-badge status-pending">⏳ Pending</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        
    <?php elseif($selected_company_id && !$company): ?>
        <div class="section">
            <div class="empty-row" style="text-align: center; padding: 40px;">
                <i class="fa fa-exclamation-triangle" style="font-size: 48px; color: #dc3545;"></i>
                <p style="margin-top: 15px;">Company not found. Please select a valid company.</p>
            </div>
        </div>
    <?php elseif(!$selected_company_id): ?>
        <div class="section">
            <div class="empty-row" style="text-align: center; padding: 40px;">
                <i class="fa fa-building" style="font-size: 48px; color: #2a5298;"></i>
                <p style="margin-top: 15px;">Please select a company from the dropdown above to view their complete activity history.</p>
            </div>
        </div>
    <?php endif; ?>
    
</div>

</body>
</html>