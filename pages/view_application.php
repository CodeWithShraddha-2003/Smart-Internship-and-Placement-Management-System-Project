<?php
session_start();

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'company') {
    header("Location: login.php");
    exit;
}

include "../config/db.php";

$db = (new Database())->connect();

$company_id = $_SESSION['user']['id'];
$companyName = $_SESSION['user']['name'];

// Get company's post_for preference
$stmt = $db->prepare("SELECT post_for FROM companies WHERE id = ?");
$stmt->execute([$company_id]);
$company = $stmt->fetch(PDO::FETCH_ASSOC);
$postFor = $company['post_for'];

$internships = [];
$placements = [];

// Get internship applications only if company posts internships
if($postFor == 'internship' || $postFor == 'both') {
    $stmt1 = $db->prepare("
        SELECT 
            a.id as application_id,
            'Internship' AS type,
            a.student_id,
            a.internship_id,
            NULL as placement_id,
            s.name,
            s.email,
            s.qualification,
            s.skills,
            s.experience,
            i.title,
            a.status,
            a.applied_at,
            ol.response,
            ol.id as offer_letter_id
        FROM applications a
        JOIN students s ON a.student_id = s.id
        JOIN internships i ON a.internship_id = i.id
        LEFT JOIN offer_letters ol 
            ON ol.student_id = a.student_id 
            AND ol.internship_id = a.internship_id
        WHERE i.company_id = ?
        ORDER BY a.applied_at DESC
    ");
    $stmt1->execute([$company_id]);
    $internships = $stmt1->fetchAll(PDO::FETCH_ASSOC);
}

// Get placement applications only if company posts placements
if($postFor == 'placement' || $postFor == 'both') {
    $stmt2 = $db->prepare("
        SELECT 
            pa.id as application_id,
            'Placement' AS type,
            pa.student_id,
            NULL as internship_id,
            pa.placement_id,
            s.name,
            s.email,
            s.qualification,
            s.skills,
            s.experience,
            p.title,
            pa.applied_at,
            ol.response,
            ol.id as offer_letter_id
        FROM placement_applications pa
        JOIN students s ON pa.student_id = s.id
        JOIN placements p ON pa.placement_id = p.id
        LEFT JOIN offer_letters ol 
            ON ol.student_id = pa.student_id 
            AND ol.placement_id = pa.placement_id
        WHERE p.company_id = ?
        ORDER BY pa.applied_at DESC
    ");
    $stmt2->execute([$company_id]);
    $placements = $stmt2->fetchAll(PDO::FETCH_ASSOC);
}

$applications = array_merge($internships, $placements);
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Applications</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        .card{
            background:#fff;
            padding:20px;
            margin-bottom:20px;
            border-radius:10px;
            box-shadow:0px 0px 10px rgba(0,0,0,0.1);
        }
        .card h3{
            color:#007bff;
        }
        .btn{
            padding:10px 18px;
            background:#28a745;
            color:white;
            text-decoration:none;
            border-radius:5px;
            display:inline-block;
            margin-top:15px;
            margin-right:10px;
            border:none;
            cursor:pointer;
        }
        .btn-interview{
            background:#fd7e14;
        }
        .btn-interview:hover{
            background:#e66a0c;
        }
        .btn-assessment{
            background:#17a2b8;
        }
        .btn-assessment:hover{
            background:#138496;
        }
        .btn-tracking{
            background:#6c757d;
        }
        .btn-tracking:hover{
            background:#5a6268;
        }
        .btn-disabled{
            background:#6c757d;
            cursor:not-allowed;
            opacity:0.6;
        }
        .btn-disabled:hover{
            background:#6c757d;
        }
        .type-badge{
            display:inline-block;
            padding:3px 10px;
            border-radius:15px;
            font-size:11px;
            font-weight:bold;
        }
        .type-internship{
            background:#17a2b8;
            color:white;
        }
        .type-placement{
            background:#28a745;
            color:white;
        }
        .status-badge{
            display:inline-block;
            padding:3px 10px;
            border-radius:15px;
            font-size:11px;
            font-weight:bold;
        }
        .status-pending{
            background:#ffaa44;
            color:#333;
        }
        .status-accepted{
            background:#28a745;
            color:white;
        }
        .status-rejected{
            background:#dc3545;
            color:white;
        }
        .tracking-info{
            background:#f8f9fa;
            padding:10px;
            border-radius:5px;
            margin-top:10px;
            border-left: 3px solid #17a2b8;
        }
        .tracking-step{
            display:inline-block;
            margin-right:15px;
            font-size:12px;
        }
        .tracking-step.completed{
            color:#28a745;
        }
        .tracking-step.current{
            color:#fd7e14;
            font-weight:bold;
        }
        .tracking-step.pending{
            color:#999;
        }
        .button-group{
            margin-top: 15px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
    </style>
</head>

<body>

<div class="sidebar">
    <a href="company_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <?php if($postFor == 'internship' || $postFor == 'both'): ?>
        <a href="add_internship.php"><i class="fa fa-briefcase"></i> Post Internship</a>
        <a href="view_internship_company.php"><i class="fa fa-eye"></i> View Internships</a>
    <?php endif; ?>
    <?php if($postFor == 'placement' || $postFor == 'both'): ?>
        <a href="add_placement.php"><i class="fa fa-briefcase"></i> Post Placement</a>
        <a href="view_placement_company.php"><i class="fa fa-eye"></i> View Placements</a>
    <?php endif; ?>
    <a href="view_application.php"><i class="fa fa-users"></i> View Applications</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">

<div class="navbar">
    Company Panel - <?php echo $companyName; ?>
</div>

<h2>Student Applications</h2>

<?php if(count($applications) > 0): ?>
    <?php foreach($applications as $app): ?>
        <div class="card">
            <h3>
                <?php echo htmlspecialchars($app['name']); ?>
                <span class="type-badge <?php echo ($app['type'] == 'Internship') ? 'type-internship' : 'type-placement'; ?>" style="float:right;">
                    <?php echo $app['type']; ?>
                </span>
            </h3>
            <p><b>Email:</b> <?php echo htmlspecialchars($app['email']); ?></p>
            <p><b>Qualification:</b> <?php echo htmlspecialchars($app['qualification']); ?></p>
            <p><b>Skills:</b> <?php echo htmlspecialchars($app['skills']); ?></p>
            <p><b>Experience:</b> <?php echo htmlspecialchars($app['experience']); ?> years</p>
            <p><b>Applied For:</b> <?php echo htmlspecialchars($app['title']); ?></p>
            <p><b>Applied On:</b> <?php echo date('d-m-Y H:i', strtotime($app['applied_at'])); ?></p>

            <p><b>Offer Status:</b>
                <?php if(!empty($app['response']) && $app['response'] == 'Accepted'): ?>
                    <span class="status-badge status-accepted"><i class="fa fa-check-circle"></i> Accepted</span>
                <?php elseif(!empty($app['response']) && $app['response'] == 'Rejected'): ?>
                    <span class="status-badge status-rejected"><i class="fa fa-times-circle"></i> Rejected</span>
                <?php else: ?>
                    <span class="status-badge status-pending"><i class="fa fa-clock"></i> Pending</span>
                <?php endif; ?>
            </p>

            <!-- Application Tracking Info -->
            <div class="tracking-info">
                <strong><i class="fa fa-chart-line"></i> Application Tracking:</strong><br>
                <div style="margin-top: 8px;">
                    <span class="tracking-step completed">
                        <i class="fa fa-check-circle"></i> Application Submitted
                    </span>
                    <i class="fa fa-arrow-right"></i>
                    <span class="tracking-step <?php echo (!empty($app['offer_letter_id'])) ? 'completed' : 'current'; ?>">
                        <i class="fa fa-envelope"></i> Offer Letter <?php echo (!empty($app['offer_letter_id'])) ? 'Sent' : 'Not Sent'; ?>
                    </span>
                    <i class="fa fa-arrow-right"></i>
                    <span class="tracking-step <?php echo (!empty($app['response']) && $app['response'] == 'Accepted') ? 'completed' : 'pending'; ?>">
                        <i class="fa fa-clock"></i> Student Response
                    </span>
                </div>
            </div>

            <!-- Action Buttons - Show for all applications that haven't been accepted/rejected yet -->
            <div class="button-group">
                <?php if(empty($app['response']) || ($app['response'] != 'Accepted' && $app['response'] != 'Rejected')): ?>
                    
                    <!-- Send Offer Letter Button -->
                    <?php if($app['type'] == 'Internship'): ?>
                        <a href="send_offer.php?student_id=<?php echo $app['student_id']; ?>&internship_id=<?php echo $app['internship_id']; ?>" class="btn">
                            <i class="fa fa-envelope"></i> Send Offer Letter
                        </a>
                    <?php else: ?>
                        <a href="send_offer.php?student_id=<?php echo $app['student_id']; ?>&placement_id=<?php echo $app['placement_id']; ?>" class="btn">
                            <i class="fa fa-envelope"></i> Send Offer Letter
                        </a>
                    <?php endif; ?>
                    
                    <!-- Schedule Interview Button -->
                    
                    
                    <!-- Send Assessment Button -->
                    <?php if($app['type'] == 'Internship'): ?>
                        <a href="send_assessment.php?student_id=<?php echo $app['student_id']; ?>&internship_id=<?php echo $app['internship_id']; ?>" 
                           class="btn btn-assessment">
                            <i class="fa fa-file-alt"></i> Send Assessment
                        </a>
                    <?php else: ?>
                        <a href="send_assessment.php?student_id=<?php echo $app['student_id']; ?>&placement_id=<?php echo $app['placement_id']; ?>" 
                           class="btn btn-assessment">
                            <i class="fa fa-file-alt"></i> Send Assessment
                        </a>
                    <?php endif; ?>
                    
                <?php elseif($app['response'] == 'Accepted'): ?>
                    <button class="btn btn-disabled" disabled>
                        <i class="fa fa-check-circle"></i> Offer Accepted
                    </button>
                <?php elseif($app['response'] == 'Rejected'): ?>
                    <button class="btn btn-disabled" disabled>
                        <i class="fa fa-times-circle"></i> Offer Rejected
                    </button>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="card">
        <p>No applications found.</p>
    </div>
<?php endif; ?>

</div>

</body>
</html>