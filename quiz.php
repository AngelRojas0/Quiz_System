<?php
require_once 'config.php';
require_role('student');

$quiz_id = (int)($_GET['quiz_id'] ?? 0);
$user_id = $_SESSION['user_id'];
$error = '';
$message = '';

// Check if quiz exists and is active
$quiz = $pdo->prepare("SELECT * FROM quizzes WHERE id = ? AND is_active = 1");
$quiz->execute([$quiz_id]);
$quiz_data = $quiz->fetch();

if (!$quiz_data) {
    redirect('student_dashboard.php');
}

// Check for existing unfinished attempt or start new one
$result_stmt = $pdo->prepare("SELECT * FROM results WHERE user_id = ? AND quiz_id = ? AND is_finished = 0");
$result_stmt->execute([$user_id, $quiz_id]);
$current_result = $result_stmt->fetch();

if (!$current_result) {
    // Start a new attempt
    $pdo->prepare("INSERT INTO results (user_id, quiz_id, start_time) VALUES (?, ?, NOW())")->execute([$user_id, $quiz_id]);
    $current_result = $pdo->lastInsertId();
    $message = "Quiz started!";
}

$questions = $pdo->prepare("
    SELECT q.id AS question_id, q.question_text, 
           a.id AS answer_id, a.answer_text, a.is_correct
    FROM questions q 
    JOIN answers a ON q.id = a.question_id 
    WHERE q.quiz_id = ? 
    ORDER BY q.id, a.id
");
$questions->execute([$quiz_id]);
$quiz_questions = [];

// Group answers by question
while ($row = $questions->fetch()) {
    $q_id = $row['question_id'];
    if (!isset($quiz_questions[$q_id])) {
        $quiz_questions[$q_id] = [
            'text' => $row['question_text'],
            'answers' => []
        ];
    }
    $quiz_questions[$q_id]['answers'][] = [
        'id' => $row['answer_id'],
        'text' => $row['answer_text'],
        'is_correct' => $row['is_correct']
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'finish') {
    $score = 0;
    
    foreach ($quiz_questions as $q_id => $q_data) {
        // Submitted answer is explicitly cast to integer
        $submitted_answer_id = (int)($_POST["q{$q_id}"] ?? 0);
        
        foreach ($q_data['answers'] as $answer) {
            if ($answer['id'] == $submitted_answer_id && $answer['is_correct']) {
                $score++;
                break;
            }
        }
    }

    // Update the result record
    $update_stmt = $pdo->prepare("UPDATE results SET end_time = NOW(), score = ?, is_finished = 1 WHERE user_id = ? AND quiz_id = ? AND is_finished = 0");
    $update_stmt->execute([$score, $user_id, $quiz_id]);
    
    // results in session for display on dashboard
    $_SESSION['quiz_submitted'] = true;
    $_SESSION['last_quiz_score'] = $score;
    $_SESSION['last_quiz_total'] = count($quiz_questions); 
    $_SESSION['last_quiz_title'] = $quiz_data['title']; 

    // Redirect to show results/dashboard
    redirect('student_dashboard.php');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo e($quiz_data['title']); ?> - Quiz</title>
    <link rel="stylesheet" href="styles.css">
    
    <script src="quiz_navigation.js" defer></script>
</head>
<body>
    <div class="header">
        <h2><?php echo e($quiz_data['title']); ?></h2>
        <a href="student_dashboard.php" class="button secondary">Back to Dashboard</a>
    </div>

    <div class="container wide quiz-view">
        <p class="quiz-desc"><?php echo e($quiz_data['description']); ?></p>

        <form method="post" id="quiz-form">
            
            <div id="question-tracker" class="question-tracker"></div>
            
            <div id="questions-wrapper">
                <?php $q_index = 0; ?>
                <?php foreach ($quiz_questions as $q_id => $q_data): ?>
                    <div class="question-block" data-question-index="<?php echo $q_index; ?>"> 
                        <div class="question-header">
                            <span class="q-number">Question <?php echo $q_index + 1; ?>:</span>
                            <h3 class="q-text"><?php echo e($q_data['text']); ?></h3>
                        </div>

                        <div class="answers-group">
                            <?php foreach ($q_data['answers'] as $answer): ?>
                                <label class="answer-option">
                                    <input type="radio" name="q<?php echo e($q_id); ?>" value="<?php echo e($answer['id']); ?>" required>
                                    <span class="answer-text"><?php echo e($answer['text']); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php $q_index++; ?>
                <?php endforeach; ?>
            </div>

            <div class="actions center-actions quiz-nav-buttons">
                <button type="button" id="prev-btn" class="button secondary large-button" style="display: none;">Previous</button>
                <button type="button" id="next-btn" class="button primary large-button">Next Question</button>
                
                <button type="submit" id="finish-btn" class="button success large-button" style="display: none;">Finish Quiz and Submit</button>
                
                <input type="hidden" name="action" value="finish">
            </div>
            
        </form>
    </div>
</body>
</html>