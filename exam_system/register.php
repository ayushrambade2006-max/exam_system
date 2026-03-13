<?php
require_once 'includes/config.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? SITE_URL.'/admin/dashboard.php' : SITE_URL.'/student/dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $roll = sanitize($_POST['roll_number'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (strlen($name) < 3) $error = 'Name must be at least 3 characters.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Invalid email address.';
        elseif (strlen($password) < 8) $error = 'Password must be at least 8 characters.';
        elseif ($password !== $confirm) $error = 'Passwords do not match.';
        else {
            // Check email exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $error = 'Email already registered. Please login.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt2 = $conn->prepare("INSERT INTO users (name, email, password, role, roll_number) VALUES (?, ?, ?, 'student', ?)");
                $stmt2->bind_param("ssss", $name, $email, $hash, $roll);
                if ($stmt2->execute()) {
                    $success = 'Account created! You can now login.';
                } else {
                    $error = 'Registration failed. Try again.';
                }
            }
        }
    }
}
$csrf = generateCSRF();
header("Location: index.php?registered=1");
exit();
?>
