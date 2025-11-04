<?php
require_once 'config.php';

if (is_logged_in()) {
    redirect(get_user_role() === 'admin' ? 'admin_dashboard.php' : 'student_dashboard.php');
}

$error = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'student'; // Role choosing

    if (empty($name) || empty($email) || empty($pass)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif ($role !== 'admin' && $role !== 'student') {
        $error = "Invalid role selected.";
    } else {
        try {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hash, $role]);
            $message = "Registration successful! You can now log in.";
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = "Registration failed. That email address is already in use.";
            } else {
                $error = "An unexpected error occurred during registration.";
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - Quiz System</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="center-page">
    <div class="container">
        <h1>📝 Register</h1>
        
        <?php if ($error): ?><div class="msg err"><?php echo e($error); ?></div><?php endif; ?>
        <?php if ($message): ?><div class="msg success"><?php echo e($message); ?></div><?php endif; ?>

        <form method="post">
            <label>First Name <input type="text" name="name" required></label>
            <label>Last Name <input type="text" name="name" required></label>
            <label>Email Address <input type="email" name="email" required></label>
            <label>Password <input type="password" name="password" required></label>
            <label>Role
                <select name="role">
                    <option value="student">Student</option>
                    <option value="admin">Admin (Teacher)</option>
                </select>
            </label>
            
            <div class="actions">
                <button type="submit" class="button success">Register</button>
                <a href="login.php" class="link-secondary">Back to Login</a>
            </div>
        </form>
    </div>
</body>
</html>