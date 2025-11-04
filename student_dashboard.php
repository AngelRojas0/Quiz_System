<?php
require_once 'config.php';
require_role('student');

$user_id = $_SESSION['user_id'];
$quizzes = $pdo->query("SELECT * FROM quizzes WHERE is_active = 1")->fetchAll();

// --- Ranking Logic (Top 10) ---
// Initializing $ranking to an empty array to prevent the "Undefined variable" and "foreach() argument must be of type array|object, null given" warnings if the query fails.
$ranking = []; 
try {
    $ranking_stmt = $pdo->query("
        SELECT 
            u.name, 
            q.title AS quiz_title,
            TIMESTAMPDIFF(SECOND, r.start_time, r.end_time) AS duration_seconds,
            r.score
        FROM results r
        JOIN users u ON r.user_id = u.id
        JOIN quizzes q ON r.quiz_id = q.id
        WHERE r.is_finished = 1 AND u.role = 'student'
        
        
        ORDER BY r.score DESC, duration_seconds ASC 
        LIMIT 10
    ");
    $ranking = $ranking_stmt->fetchAll(); // Data is stored in $ranking
} catch (PDOException $e) {
    // Optionally log error, but keep $ranking as [] to prevent display issues.
    // error_log("Ranking query failed: " . $e->getMessage()); 
}


// Quotes for top students
$quotes = [
    "A journey of a thousand miles begins with a single step.",
    "The mind is everything. What you think you become.",
    "Believe you can and you're halfway there.",
    "The best way to predict the future is to create it."
];

// Helper function to format seconds into minutes:seconds
function format_duration($seconds) {
    $minutes = floor($seconds / 60);
    $remaining_seconds = $seconds % 60;
    return sprintf("%d:%02d min", $minutes, $remaining_seconds);
}

//FUNCTION for colored quizzes
function get_quiz_subject_class($quiz_title) {
    $title_lower = strtolower($quiz_title);
    if (strpos($title_lower, 'science') !== false) {
        return 'quiz-subject-science';
    } elseif (strpos($title_lower, 'math') !== false) {
        return 'quiz-subject-math';
    } elseif (strpos($title_lower, 'art') !== false) { 
        return 'quiz-subject-art';
    }
    return 'quiz-subject-default'; // Fallback class
}


//LOGIC FOR POST-QUIZ DISPLAY

$display_quote_and_results = false;
$random_quote = '';

if (isset($_SESSION['quiz_submitted']) && $_SESSION['quiz_submitted']) {
    // 1. Retrieve data stored in session by quiz.php
    $last_quiz_score = $_SESSION['last_quiz_score'] ?? 0;
    $last_quiz_total = $_SESSION['last_quiz_total'] ?? 0;
    $last_quiz_title = $_SESSION['last_quiz_title'] ?? 'Quiz';
    
    // 2. AWARD LOGIC: Determine if stars are awarded (80% threshold)
    $passing_threshold = 0.8; // 80% score or better
    $score_percentage = ($last_quiz_total > 0) ? ($last_quiz_score / $last_quiz_total) : 0;
    $award_stars = $score_percentage >= $passing_threshold;
    
    // 3. Pick a random quote
    $random_key = array_rand($quotes);
    $random_quote = $quotes[$random_key];
    
    $display_quote_and_results = true;
    
    // 4. Clear session flags to prevent repeated display on refresh
    unset($_SESSION['quiz_submitted']);
    unset($_SESSION['last_quiz_score']);
    unset($_SESSION['last_quiz_total']);
    unset($_SESSION['last_quiz_title']);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard - Quiz System</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="header">
        <h2>Welcome, <?php echo e($_SESSION['name']); ?>!</h2>
        <a href="logout.php" class="button danger">Logout</a>
    </div>

    <?php if ($display_quote_and_results): ?>
    <div class="container wide" style="margin-top: 20px;">
        <div class="score-card status-passed">
            
            <h2>Results for "<?php echo e($last_quiz_title); ?>"</h2>
            
            <p class="score-label">Your Score:</p>
            <div class="score-display"><?php echo e($last_quiz_score); ?> / <?php echo e($last_quiz_total); ?></div> 
            
            <div class="result-status" style="background-color: #e0f2f1; color: #004d40; border: 1px solid #b2dfdb; font-style: italic; font-size: 1.2em;">
                "<?php echo e($random_quote); ?>"
            </div>
            
            <?php if ($award_stars): ?>
            <div class="congratulations-stars">
                <h3>Congratulations! You excelled!</h3>
                <div class="star-rating">
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                </div>
            </div>
            <?php endif; ?>
            <div class="summary-details">
                <a href="student_dashboard.php" class="button primary">Back to Dashboard</a>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="container full-width"> 
        <div class="main-content-card">
            
            <div class="dashboard-grid">
                <div class="card quizzes-section">
                    <h3>Available Quizzes</h3>
                    <?php if (empty($quizzes)): ?>
                        <p>No active quizzes available right now.</p>
                    <?php else: ?>
                        <ul class="quiz-list-colorful">
                            <?php foreach ($quizzes as $quiz): ?>
                                <li class="<?php echo get_quiz_subject_class($quiz['title']); ?>">
                                    <div class="quiz-info">
                                        
                                        <?php 
                                            $subject_class = get_quiz_subject_class($quiz['title']);
                                            $icon = '';
                                            
                                    
                                            if (strpos($subject_class, 'science') !== false) {
                                                $icon = '<i class="fas fa-flask"></i>';
                                            } elseif (strpos($subject_class, 'math') !== false) {
                                                $icon = '<i class="fas fa-calculator"></i>';
                                            } elseif (strpos($subject_class, 'art') !== false) {
                                                $icon = '<i class="fas fa-palette"></i>';
                                            } elseif (strpos($subject_class, 'history') !==false) {
                                                $icon = '<i class="fas fa-pen"></i>';    
                                            } else {
                                                $icon = '<i class="fas fa-question-circle"></i>';
                                            }
                                        ?>
                                        <span class="quiz-icon"><?php echo $icon; ?></span>
                                        <div class="quiz-details">
                                            <strong><?php echo e($quiz['title']); ?></strong>
                                            <p><?php echo e($quiz['description']); ?></p>
                                        </div>
                                    </div>
                                    <a href="quiz.php?quiz_id=<?php echo e($quiz['id']); ?>" class="button primary">Start Quiz</a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <div class="card ranking-section">
                    <h3>🏆 Student Ranking (Top 10)</h3>
                    <?php if (empty($ranking)): ?>
                        <p>No completed quizzes yet to display a ranking.</p>
                    <?php else: ?>
                        <ul class="ranking-list">
                        <?php $rank = 1; ?> 
                        <?php foreach ($ranking as $entry): ?>
                            <li>
                                <div class="rank-number-container">
                                    <span class="rank-number"><?php echo $rank; ?></span>
                                </div>
                                
                                <span class="rank-user"><?php echo e($entry['name']); ?></span>
                                
                                <div class="rank-score-time">
                                    <?php echo e($entry['score']); ?> Pts (<span class="subject-tag"><?php echo e($entry['quiz_title']); ?></span>)
                                    <span class="time-stamp">Time: <?php echo format_duration($entry['duration_seconds']); ?></span>
                                </div>
                            </li>
                        <?php $rank++; endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>