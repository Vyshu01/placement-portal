<?php
session_start();
require_once("db.php"); // Ensure database connection

$error = '';
$success = '';

// Ensure session contains necessary information
if (!isset($_SESSION['reset_email']) || !isset($_SESSION['user_type'])) {
    die("Unauthorized access.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_SESSION['reset_email'];
    $userType = $_SESSION['user_type']; // Check if it's a user or company
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Validate password complexity
    if (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[a-z]/', $password)) {
        $error = 'Password must contain at least one lowercase letter.';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least one number.';
    } elseif (!preg_match('/[@$!%*?&]/', $password)) {
        $error = 'Password must contain at least one special character (e.g., @$!%*?&).';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match. Please try again.';
    } else {
        // Store password as plain text (⚠️ Not secure, only as per request)
        $plain_password = $password;

        // Determine which table to update
        if ($userType === 'user') {
            $stmt = $conn->prepare("UPDATE users SET password = ?, reset_code = NULL, code_expiry = NULL WHERE email = ?");
        } elseif ($userType === 'company') {
            $stmt = $conn->prepare("UPDATE company SET password = ?, reset_code = NULL, code_expiry = NULL WHERE email = ?");
        } else {
            $error = 'Invalid user type!';
            exit();
        }

        if ($stmt) {
            $stmt->bind_param('ss', $plain_password, $email);
            if ($stmt->execute()) {
                $success = 'Password reset successfully! You can login now.';
                session_unset();
                session_destroy();
            } else {
                $error = 'An error occurred. Please try again.';
            }
            $stmt->close();
        } else {
            $error = 'Database error. Please try again later.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background-color: #f9f9f9; }
        .container { max-width: 400px; margin: auto; padding: 20px; background: white; border-radius: 10px; box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1); }
        .input-text { width: 90%; padding: 10px; margin: 10px 0; border-radius: 5px; border: 1px solid #ccc; }
        .submit-btn { width: 100%; padding: 10px; background-color: #0A76D8; color: white; border: none; border-radius: 5px; cursor: pointer; }
        .submit-btn:hover { background-color: #005bb5; }
        .error { color: red; }
        .success { color: green; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Reset Your Password</h2>
        <form method="post">
            <input type="password" name="password" class="input-text" placeholder="Enter new password" required>
            <input type="password" name="confirm_password" class="input-text" placeholder="Confirm new password" required>
            <button type="submit" class="submit-btn">Reset Password</button>
        </form>
        <br>
        <?php if ($error) echo "<div class='error'>$error</div>"; ?>
        <?php if ($success) echo "<div class='success'>$success</div>"; ?>
        <br>
        <a href="login.php">Back to Login</a>
    </div> 
</body>
</html>
