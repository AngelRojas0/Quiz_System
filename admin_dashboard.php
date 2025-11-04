<?php
require_once 'config.php';
require_role('admin');

// Initialize $message to prevent the "Undefined variable" Warning
$message = ''; 

// --- Quiz Management Logic & Deletion Logic ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'create_quiz') {
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if (!empty($title)) {
            $stmt = $pdo->prepare("INSERT INTO quizzes (title, description, created_by) VALUES (?, ?, ?)");
            $stmt->execute([$title, $desc, $_SESSION['user_id']]);
            $message = "Quiz '{$title}' created successfully! (Questions must be added manually/via separate editor).";
        }
    } 
    // Existing Logic: Delete All Student Results (Mass Delete)
    elseif (isset($_POST['action']) && $_POST['action'] === 'delete_all_results') {
        // Deletes records from the 'results' table associated with users having the 'student' role.
        $delete_stmt = $pdo->prepare("
            DELETE results 
            FROM results
            INNER JOIN users ON results.user_id = users.id
            WHERE users.role = 'student'
        ");
        $delete_stmt->execute();
        $count = $delete_stmt->rowCount();
        $message = "✅ Successfully deleted **{$count}** student quiz attempt records!";
    } 
    //  Delete Single Result
    elseif (isset($_POST['action']) && $_POST['action'] === 'delete_result_single') {
        $result_id_to_delete = (int)$_POST['result_id'];
        
        // Ensure only student results can be deleted
        $delete_stmt = $pdo->prepare("
            DELETE FROM results 
            WHERE id = ? 
            AND user_id IN (SELECT id FROM users WHERE role = 'student')
        ");
        $delete_stmt->execute([$result_id_to_delete]);
        
        if ($delete_stmt->rowCount()) {
             $message = "🗑️ Successfully deleted quiz record #{$result_id_to_delete}.";
        } else {
             $message = "⚠️ Could not delete the specified quiz record or it did not belong to a student.";
        }
    }
    // Activate/Deactivate Logic
    elseif (isset($_POST['action']) && isset($_POST['quiz_id'])) {
        $quiz_id = (int)$_POST['quiz_id'];
        $status = $_POST['action'] === 'activate' ? 1 : 0;
        $stmt = $pdo->prepare("UPDATE quizzes SET is_active = ? WHERE id = ?");
        $stmt->execute([$status, $quiz_id]);
    }
}

$all_quizzes = $pdo->query("SELECT * FROM quizzes ORDER BY id DESC")->fetchAll();

// --- Student Monitoring Logic (fetch result_id) ---
$monitoring_stmt = $pdo->query("
    SELECT 
        r.id AS result_id, /* 🔑 FETCH THE RESULT ID for individual deletion */
        u.name AS student_name, 
        q.title AS quiz_title, 
        r.start_time, 
        r.end_time, 
        r.score, 
        r.is_finished,
        TIMESTAMPDIFF(SECOND, r.start_time, r.end_time) AS duration_seconds
    FROM results r
    JOIN users u ON r.user_id = u.id
    JOIN quizzes q ON r.quiz_id = q.id
    WHERE u.role = 'student'
    ORDER BY r.is_finished ASC, r.start_time DESC
");
$monitoring_data = $monitoring_stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Quiz System</title>
    <link rel="stylesheet" href="styles.css">
    
    <script>
        function confirmDeleteAllResults() {
            return confirm("WARNING! Are you absolutely sure you want to delete ALL student quiz attempt records? This action cannot be undone.");
        }
        //Individual deletion confirmation function
        function confirmDeleteSingleResult(id) {
            return confirm("Are you sure you want to delete this single result (ID: " + id + ")?");
        }
    </script>
</head>
<body>
    <div class="header">
        <h2>Admin Panel, Welcome <?php echo e($_SESSION['name']); ?></h2>
        <a href="logout.php" class="button danger">Logout</a>
    </div>

    <div class="container wide admin-view">
        
        <?php if ($message): ?><div class="msg success"><?php echo e($message); ?></div><?php endif; ?>

        <div class="card quiz-creator-card">
            <h3>📝 Create New Quiz</h3>
            <form method="post" class="create-quiz-form">
                <input type="hidden" name="action" value="create_quiz">
                
                <div class="form-group-inline">
                    <label>Title <input type="text" name="title" required></label>
                    <label>Description <textarea name="description"></textarea></label>
                </div>
                
                <button type="submit" class="button primary">Create Quiz</button>
            </form>
        </div>
        
        <div class="card quiz-management-card">
            <h3>🗂️ Quiz Management</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($all_quizzes)): ?>
                        <tr><td colspan="3" class="text-center">No quizzes have been created yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($all_quizzes as $quiz): ?>
                            <tr>
                                <td><?php echo e($quiz['title']); ?></td>
                                <td><?php echo $quiz['is_active'] ? '<span class="status-active">Active</span>' : '<span class="status-inactive">Inactive</span>'; ?></td>
                                <td class="action-cell">
                                    <form method="post" class="inline-form">
                                        <input type="hidden" name="quiz_id" value="<?php echo e($quiz['id']); ?>">
                                        <input type="hidden" name="action" value="<?php echo $quiz['is_active'] ? 'deactivate' : 'activate'; ?>">
                                        <button type="submit" class="button small <?php echo $quiz['is_active'] ? 'danger' : 'success'; ?>">
                                            <?php echo $quiz['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                         <a href="edit_quiz.php?quiz_id=<?php echo e($quiz['id']); ?>" class="button small primary">Edit</a>
                                    </form>
                                 </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>


        <div class="card monitoring-card">
            <h3>📊 Student Activity Monitoring</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Quiz</th>
                        <th>Start Time</th>
                        <th>Finish Time</th>
                        <th>Duration</th>
                        <th>Score</th>
                        <th>Status</th>
                        <th>Actions</th> </tr>
                </thead>
                <tbody>
                    <?php if (empty($monitoring_data)): ?>
                        <tr><td colspan="8" class="text-center">No quiz attempts recorded yet.</td></tr> <?php else: ?>
                        <?php foreach ($monitoring_data as $data): ?>
                            <tr>
                                <td><?php echo e($data['student_name']); ?></td>
                                <td><?php echo e($data['quiz_title']); ?></td>
                                <td><?php echo e(date('H:i:s', strtotime($data['start_time']))); ?></td>
                                <td><?php echo $data['end_time'] ? e(date('H:i:s', strtotime($data['end_time']))) : 'N/A'; ?></td>
                                <td><?php echo $data['is_finished'] ? e($data['duration_seconds']) . 's' : '...'; ?></td>
                                <td><?php echo $data['is_finished'] ? e($data['score']) : 'N/A'; ?></td>
                                <td><?php echo $data['is_finished'] ? '<span class="status-finished">Finished</span>' : '<span class="status-progress">In Progress</span>'; ?></td>
                                
                                <td>
                                    <form method="post" onsubmit="return confirmDeleteSingleResult(<?php echo e($data['result_id']); ?>);" class="inline-form">
                                        <input type="hidden" name="action" value="delete_result_single">
                                        <input type="hidden" name="result_id" value="<?php echo e($data['result_id']); ?>">
                                        <button type="submit" class="button small danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <div style="margin-top: 20px; text-align: right;">
                <form method="post" onsubmit="return confirmDeleteAllResults();">
                    <input type="hidden" name="action" value="delete_all_results">
                    <button type="submit" class="button danger large-button">
                        ❌ Delete ALL Student Results
                    </button>
                </form>
            </div>
            
        </div>
    </div>
</body>
</html>