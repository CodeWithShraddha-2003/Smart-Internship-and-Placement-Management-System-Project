<?php
session_start();
include "../config/db.php";

if(!isset($_SESSION['user']) || ($_SESSION['user']['role'] != 'admin' && $_SESSION['user']['role'] != 'company')) {
    header("Location: login.php");
    exit;
}

$db = (new Database())->connect();
$assessment_id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get assessment details
$stmt = $db->prepare("SELECT * FROM assessments WHERE id = ?");
$stmt->execute([$assessment_id]);
$assessment = $stmt->fetch(PDO::FETCH_ASSOC);

if($_POST) {
    $question = $_POST['question'];
    $option_a = $_POST['option_a'];
    $option_b = $_POST['option_b'];
    $option_c = $_POST['option_c'];
    $option_d = $_POST['option_d'];
    $correct_answer = $_POST['correct_answer'];
    
    $stmt = $db->prepare("
        INSERT INTO assessment_questions (assessment_id, question, option_a, option_b, option_c, option_d, correct_answer) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$assessment_id, $question, $option_a, $option_b, $option_c, $option_d, $correct_answer]);
    
    $message = "Question added successfully!";
}

// Get existing questions
$stmt = $db->prepare("SELECT * FROM assessment_questions WHERE assessment_id = ? ORDER BY id");
$stmt->execute([$assessment_id]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Assessment Questions</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .main { margin-left: 250px; padding: 20px; }
        .navbar { background: #1e3c72; color: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .form-container { background: white; padding: 30px; border-radius: 12px; margin-bottom: 20px; }
        .question-card { background: #f8f9fa; padding: 15px; margin-bottom: 15px; border-radius: 8px; border-left: 4px solid #28a745; }
        input, textarea { width: 100%; padding: 10px; margin: 5px 0; border: 1px solid #ddd; border-radius: 5px; }
        .options-row { display: flex; gap: 15px; }
        .options-row input { flex: 1; }
        button { background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
        .btn-finish { background: #17a2b8; margin-top: 20px; }
        .question-count { background: #2a5298; color: white; padding: 5px 10px; border-radius: 20px; display: inline-block; margin-bottom: 15px; }
    </style>
</head>

<body>

<div class="sidebar">
    <a href="company_dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="send_assessment.php"><i class="fa fa-file-alt"></i> Send Assessment</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">
    <div class="navbar">Add Questions for: <?= htmlspecialchars($assessment['title']); ?></div>
    
    <div class="form-container">
        <h3><i class="fa fa-plus-circle"></i> Add Question</h3>
        
        <?php if(isset($message)): ?>
            <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px;"><?= $message; ?></div>
        <?php endif; ?>
        
        <div class="question-count">Total Questions: <?= count($questions); ?> / 10 (Recommended)</div>
        
        <form method="POST">
            <textarea name="question" rows="3" placeholder="Enter question here..." required></textarea>
            
            <div class="options-row">
                <input type="text" name="option_a" placeholder="Option A" required>
                <input type="text" name="option_b" placeholder="Option B" required>
            </div>
            <div class="options-row">
                <input type="text" name="option_c" placeholder="Option C" required>
                <input type="text" name="option_d" placeholder="Option D" required>
            </div>
            
            <div class="options-row">
                <select name="correct_answer" required style="padding: 10px;">
                    <option value="">Select Correct Answer</option>
                    <option value="A">A</option>
                    <option value="B">B</option>
                    <option value="C">C</option>
                    <option value="D">D</option>
                </select>
            </div>
            
            <button type="submit"><i class="fa fa-save"></i> Add Question</button>
        </form>
    </div>
    
    <?php if(count($questions) > 0): ?>
        <div class="form-container">
            <h3><i class="fa fa-list"></i> Added Questions</h3>
            <?php foreach($questions as $q): ?>
                <div class="question-card">
                    <strong>Q<?= $q['id']; ?>:</strong> <?= htmlspecialchars($q['question']); ?><br>
                    <small>A) <?= htmlspecialchars($q['option_a']); ?></small><br>
                    <small>B) <?= htmlspecialchars($q['option_b']); ?></small><br>
                    <small>C) <?= htmlspecialchars($q['option_c']); ?></small><br>
                    <small>D) <?= htmlspecialchars($q['option_d']); ?></small><br>
                    <strong>Correct: <?= $q['correct_answer']; ?></strong>
                </div>
            <?php endforeach; ?>
            
            <a href="company_dashboard.php" class="btn-finish" style="display: inline-block; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;">
                <i class="fa fa-check"></i> Finish & Send to Student
            </a>
        </div>
    <?php endif; ?>
</div>
</body>
</html>