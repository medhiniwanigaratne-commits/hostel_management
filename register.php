<?php
require_once 'includes/auth.php';

// If already logged in, redirect to appropriate dashboard
if (is_logged_in()) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: ' . base_url('admin/dashboard.php'));
    } else {
        header('Location: ' . base_url('student/dashboard.php'));
    }
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Gather all inputs from the form
    $studentNumber   = trim($_POST['student_number'] ?? '');
    $fullName        = trim($_POST['full_name'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $gender          = $_POST['gender'] ?? 'male';
    $password        = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $phone           = trim($_POST['phone'] ?? '');
    $course          = trim($_POST['course'] ?? '');
    $year            = (isset($_POST['year_of_study']) && $_POST['year_of_study'] !== '') ? (int)$_POST['year_of_study'] : null;

    // 2. Basic Validation
    if (empty($studentNumber) || empty($fullName) || empty($email) || empty($password) || empty($confirmPassword) || empty($gender)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        try {
            // Check if email already exists in users table
            $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'An account with this email address already exists.';
            } else {
                // Check if student number already exists in students table
                $stmt = db()->prepare('SELECT id FROM students WHERE student_number = ? LIMIT 1');
                $stmt->execute([$studentNumber]);
                if ($stmt->fetch()) {
                    $error = 'A student with this Student Number is already registered.';
                } else {
                    // Start database transaction to make sure BOTH tables get updated
                    db()->beginTransaction();

                    // Hash the password for security
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                    // Insert new user into the users table
                    $insertUserStmt = db()->prepare('INSERT INTO users (full_name, email, password, role, phone, status) VALUES (?, ?, ?, "student", ?, "active")');
                    $insertUserStmt->execute([$fullName, $email, $hashedPassword, $phone]);
                    $userId = db()->lastInsertId();

                    // Insert new student into the students table linking to the user ID above
                    $insertStudentStmt = db()->prepare('INSERT INTO students (user_id, student_number, full_name, gender, course, year_of_study, phone, email, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, "checked_out")');
                    $insertStudentStmt->execute([$userId, $studentNumber, $fullName, $gender, $course, $year, $phone, $email]);

                    db()->commit();
                    $success = 'Registration successful! You can now <a href="' . base_url('index.php') . '">login here</a>.';
                }
            }
        } catch (\Exception $e) {
            // Roll back changes if anything fails midway
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            $error = 'An error occurred while creating your account: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - Hostel Management System</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body>
<div class="login-page">
    <div class="login-card" style="max-width: 600px;">
        <div class="login-logo">
            <h1>HostelMS</h1>
            <p>Student Account Registration</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php else: ?>

        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label for="student_number">Student Number *</label>
                    <input type="text" id="student_number" name="student_number" class="form-control"
                           placeholder="e.g., ST12345" required autofocus
                           value="<?= e($_POST['student_number'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" class="form-control"
                           placeholder="John Doe" required
                           value="<?= e($_POST['full_name'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" class="form-control"
                           placeholder="student@example.com" required
                           value="<?= e($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="text" id="phone" name="phone" class="form-control"
                           placeholder="e.g., +123456789"
                           value="<?= e($_POST['phone'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row-3">
                <div class="form-group">
                    <label for="gender">Gender *</label>
                    <select id="gender" name="gender" class="form-control" style="width: 100%; height: 42px;" required>
                        <option value="male" <?= (($_POST['gender'] ?? '') === 'male') ? 'selected' : '' ?>>Male</option>
                        <option value="female" <?= (($_POST['gender'] ?? '') === 'female') ? 'selected' : '' ?>>Female</option>
                        <option value="other" <?= (($_POST['gender'] ?? '') === 'other') ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="course">Course</label>
                    <input type="text" id="course" name="course" class="form-control"
                           placeholder="e.g., Computer Science"
                           value="<?= e($_POST['course'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="year_of_study">Year of Study</label>
                    <input type="number" id="year_of_study" name="year_of_study" class="form-control"
                           placeholder="e.g., 1" min="1" max="6"
                           value="<?= e($_POST['year_of_study'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="Choose a password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                           placeholder="Re-enter password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 10px;">Register Account</button>
        </form>

        <?php endif; ?>

        <div class="login-footer" style="margin-top: 20px; text-align: center;">
            <p>Already have an account? <a href="<?= base_url('index.php') ?>">Sign in here</a></p>
        </div>
    </div>
</div>
</body>
</html>