<?php
session_start();
require_once("db.php");

$error = '';

// Check if email is stored in the session
if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot-password.php"); // Redirect if accessed directly
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_SESSION['reset_email'];
    $entered_code = trim($_POST['code']);

    // Ensure it's a valid 6-digit number
    if (!preg_match('/^[0-9]{6}$/', $entered_code)) {
        $error = '<label style="color:red;">Please enter a valid 6-digit code.</label>';
    } else {
        $userType = '';

        // Check in users table
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND reset_code = ? AND code_expiry > NOW()");
        $stmt->bind_param("ss", $email, $entered_code);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $userType = 'user';
        } else {
            // Check in company table (correcting column name)
            $stmt = $conn->prepare("SELECT * FROM company WHERE email = ? AND reset_code = ? AND code_expiry > NOW()");
            $stmt->bind_param("ss", $email, $entered_code);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows == 1) {
                $userType = 'company';
            }
        }

        // If user type is identified, allow access
        if ($userType) {
            $_SESSION['verified'] = true;
            $_SESSION['user_type'] = $userType;
            header("Location: reset-password.php");
            exit();
        } else {
            $error = '<label style="color:red;">Invalid or expired verification code.</label>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Code</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            padding: 50px;
        }
        .container {
            max-width: 400px;
            margin: auto;
            padding: 20px;
            background: #f4f4f4;
            border-radius: 10px;
        }
        .input-text {
            width: 90%;
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        .submit-btn {
            width: 100%;
            padding: 10px;
            background-color: #0A76D8;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .submit-btn:hover {
            background-color: #005bb5;
        }
        .error {
            color: red;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Verify Code</h2>
        <p>Enter the 6-digit verification code sent to your email.</p>
        <form method="post">
            <input type="text" name="code" class="input-text" required placeholder="Enter your verification code" maxlength="6">
            <button type="submit" class="submit-btn">Verify</button>
        </form>
        <br>
        <?php if ($error) { echo "<div class='error'>$error</div>"; } ?>
        <br>
        <a href="forgot-password.php">Resend Code</a>
    </div>
</body>
</html>
