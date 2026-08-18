<?php
session_start();
include "../config/db.php";

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'student') {
    header("Location: login.php");
    exit;
}

$db = (new Database())->connect();
$student_id = $_SESSION['user']['id'];
$assessment_id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get assessment details
$stmt = $db->prepare("SELECT * FROM assessments WHERE id = ? AND student_id = ? AND status = 'pending'");
$stmt->execute([$assessment_id, $student_id]);
$assessment = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$assessment) {
    header("Location: take_assessment.php");
    exit;
}

// Get questions
$stmt = $db->prepare("SELECT * FROM assessment_questions WHERE assessment_id = ?");
$stmt->execute([$assessment_id]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

if(count($questions) == 0) {
    echo "<script>alert('No questions found for this assessment. Please contact company.'); window.location.href='take_assessment.php';</script>";
    exit;
}

$message = "";

// Handle form submission
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_assessment'])) {
    $answers = isset($_POST['answers']) ? $_POST['answers'] : [];
    $score = 0;
    $total_questions = count($questions);
    
    foreach($questions as $q) {
        $selected = isset($answers[$q['id']]) ? $answers[$q['id']] : '';
        $is_correct = ($selected == $q['correct_answer']) ? 1 : 0;
        if($is_correct) {
            $score++;
        }
        
        // Save result - first delete if exists
        $stmt = $db->prepare("DELETE FROM assessment_results WHERE assessment_id = ? AND student_id = ? AND question_id = ?");
        $stmt->execute([$assessment_id, $student_id, $q['id']]);
        
        // Insert new result
        $stmt = $db->prepare("
            INSERT INTO assessment_results (assessment_id, student_id, question_id, selected_answer, is_correct) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$assessment_id, $student_id, $q['id'], $selected, $is_correct]);
    }
    
    $percentage = round(($score / $total_questions) * 100);
    
    // Update assessment
    $stmt = $db->prepare("
        UPDATE assessments SET status = 'completed', score = ?, percentage = ?, completed_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$score, $percentage, $assessment_id]);
    
    // Get company name for notification
    $stmt = $db->prepare("SELECT company_name FROM companies WHERE id = ?");
    $stmt->execute([$assessment['company_id']]);
    $company = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Generate offer letter if percentage >= 70
    if($percentage >= 70) {
        $offer_message = "Congratulations! You have successfully completed the assessment with " . $percentage . "% marks.\n\n";
        $offer_message .= "Based on your performance, we are pleased to offer you the position.\n\n";
        $offer_message .= "Assessment: " . $assessment['title'] . "\n";
        $offer_message .= "Score: " . $score . "/" . $total_questions . " (" . $percentage . "%)\n\n";
        $offer_message .= "Please contact HR for further proceedings.";
        
        $stmt = $db->prepare("
            INSERT INTO offer_letters (student_id, company_id, placement_id, internship_id, offer_type, message, status, response, created_at) 
            VALUES (?, ?, ?, ?, 'placement', ?, 'Pending', 'Pending', NOW())
        ");
        $stmt->execute([$student_id, $assessment['company_id'], $assessment['placement_id'], $assessment['internship_id'], $offer_message]);
        
        $message = "✅ Assessment completed! You scored " . $percentage . "%. An offer letter has been generated!";
    } else {
        $message = "❌ Assessment completed! You scored " . $percentage . "%. You need 70% to get an offer letter.";
    }
    
    // Create notification
    $notify_msg = "You have completed the assessment: " . $assessment['title'] . "\n";
    $notify_msg .= "Score: " . $score . "/" . $total_questions . " (" . $percentage . "%)\n";
    if($percentage >= 70) {
        $notify_msg .= "Congratulations! You have passed and an offer letter has been generated.";
    } else {
        $notify_msg .= "You need 70% to pass. Better luck next time!";
    }
    
    $stmt = $db->prepare("
        INSERT INTO notifications (student_id, company_id, title, message, type, is_read, created_at) 
        VALUES (?, ?, ?, ?, 'assessment', 0, NOW())
    ");
    $stmt->execute([$student_id, $assessment['company_id'], "Assessment Completed: " . $assessment['title'], $notify_msg]);
    
    header("Location: take_assessment.php?msg=" . urlencode($message));
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Start Assessment</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .main { margin-left: 250px; padding: 20px; }
        .navbar { background: #1e3c72; color: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .question-container { background: white; padding: 20px; margin-bottom: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .options { margin: 15px 0 15px 20px; }
        .option { margin: 10px 0; }
        .option input { margin-right: 10px; width: auto; }
        .submit-btn { background: #28a745; color: white; padding: 12px 30px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
        .question-number { background: #2a5298; color: white; display: inline-block; padding: 5px 15px; border-radius: 20px; margin-bottom: 15px; font-size: 14px; }
        .assessment-info { background: #e8f0fe; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .timer { background: #dc3545; color: white; padding: 10px; text-align: center; border-radius: 5px; margin-bottom: 20px; font-size: 18px; }
        .sidebar a i { margin-right: 10px; }
    </style>
</head>

<body>

<div class="sidebar">
    <a href="dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="view_internships.php"><i class="fa fa-briefcase"></i> Internships</a>
    <a href="view_placement.php"><i class="fa fa-building"></i> Placements</a>
    <a href="my_applications.php"><i class="fa fa-file"></i> My Applications</a>
    <a href="view_offer_letters.php"><i class="fa fa-envelope"></i> Offer Letters</a>
    <a href="take_assessment.php"><i class="fa fa-file-alt"></i> Assessments</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">
    <div class="navbar">
        <i class="fa fa-file-alt"></i> <?= htmlspecialchars($assessment['title']); ?>
    </div>
    
    <div class="assessment-info">
        <strong><i class="fa fa-info-circle"></i> Assessment Information:</strong><br>
        Total Questions: <?= count($questions); ?> | Total Marks: <?= count($questions); ?> | Passing Marks: 70% (<?= ceil(count($questions) * 0.7); ?> correct answers)
    </div>
    
    <div class="timer" id="timer">⏱️ Complete all questions carefully</div>
    
    <form method="POST" onsubmit="return confirmSubmit()">
        <input type="hidden" name="submit_assessment" value="1">
        
        <?php foreach($questions as $index => $q): ?>
            <div class="question-container">
                <div class="question-number">Question <?= $index + 1; ?> of <?= count($questions); ?></div>
                <h4><?= htmlspecialchars($q['question']); ?></h4>
                <div class="options">
                    <div class="option">
                        <input type="radio" name="answers[<?= $q['id']; ?>]" value="A" id="q<?= $q['id']; ?>_a" required>
                        <label for="q<?= $q['id']; ?>_a">A) <?= htmlspecialchars($q['option_a']); ?></label>
                    </div>
                    <div class="option">
                        <input type="radio" name="answers[<?= $q['id']; ?>]" value="B" id="q<?= $q['id']; ?>_b">
                        <label for="q<?= $q['id']; ?>_b">B) <?= htmlspecialchars($q['option_b']); ?></label>
                    </div>
                    <div class="option">
                        <input type="radio" name="answers[<?= $q['id']; ?>]" value="C" id="q<?= $q['id']; ?>_c">
                        <label for="q<?= $q['id']; ?>_c">C) <?= htmlspecialchars($q['option_c']); ?></label>
                    </div>
                    <div class="option">
                        <input type="radio" name="answers[<?= $q['id']; ?>]" value="D" id="q<?= $q['id']; ?>_d">
                        <label for="q<?= $q['id']; ?>_d">D) <?= htmlspecialchars($q['option_d']); ?></label>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div style="text-align: center; margin-top: 20px;">
            <button type="submit" class="submit-btn"><i class="fa fa-check-circle"></i> Submit Assessment</button>
        </div>
    </form>
</div>

<script>
function confirmSubmit() {
    // Check if all questions are answered
    var radios = document.querySelectorAll('input[type="radio"]');
    var questions = {};
    for(var i = 0; i < radios.length; i++) {
        var name = radios[i].name;
        if(radios[i].checked) {
            questions[name] = true;
        }
    }
    
    var totalQuestions = document.querySelectorAll('.question-container').length;
    var answeredCount = Object.keys(questions).length;
    
    if(answeredCount < totalQuestions) {
        alert('Please answer all ' + totalQuestions + ' questions before submitting. You have answered ' + answeredCount + ' questions.');
        return false;
    }
    
    return confirm('Are you sure you want to submit the assessment? You cannot change answers after submission.');
}
</script>

</body>
</html>