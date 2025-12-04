<?php
session_start();
require_once("db.php"); // Ensure db.php is included
require 'vendor/autoload.php'; // Include PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = '<label style="color:red;">Invalid email format.</label>';
    } else {
        $userType = '';

        // Check email in users table
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $userType = 'user';
        } else {
            // Check email in company table
            $stmt = $conn->prepare("SELECT * FROM company WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows == 1) {
                $userType = 'company';
            }
        }

        if ($userType) {
            // Generate a 6-digit reset code
            $code = rand(100000, 999999);
            date_default_timezone_set('Asia/Kolkata');
            $expiry = date("Y-m-d H:i:s", strtotime("+1 hour"));

            // Store reset code and expiry in the database
            if ($userType === 'user') {
                $stmt = $conn->prepare("UPDATE users SET reset_code = ?, code_expiry = ? WHERE email = ?");
            } else {
                $stmt = $conn->prepare("UPDATE company SET reset_code = ?, code_expiry = ? WHERE email = ?");
            }

            $stmt->bind_param("sss", $code, $expiry, $email);
            $stmt->execute();

            // Store email in session for verification step
            $_SESSION['reset_email'] = $email;

            // Initialize PHPMailer
            $mail = new PHPMailer(true);

            try {
                // SMTP Server Configuration
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'swathichitte3@gmail.com'; // Use App Password
                $mail->Password = 'yicu pzxb ctxf fpuz'; // Use App Password
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                // Email Settings
                $mail->setFrom('no-reply@yourdomain.com', 'Your Website'); // Use a verified email
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = 'Password Reset Code';
                $mail->Body = "Your password reset verification code is: <b>$code</b>. This code is valid for 1 hour.";

                if ($mail->send()) {
                    header("Location: verify-code.php");
                    exit();
                } else {
                    $error = '<label style="color:red;">Failed to send email. Try again.</label>';
                }
            } catch (Exception $e) {
                $error = '<label style="color:red;">Mailer Error: ' . $mail->ErrorInfo . '</label>';
            }
        } else {
            $error = '<label style="color:red;">No account found with that email address.</label>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
        .container { max-width: 400px; margin: auto; padding: 20px; background: #f4f4f4; border-radius: 10px; }
        .input-text { width: 90%; padding: 10px; margin: 10px 0; border-radius: 5px; border: 1px solid #ccc; }
        .submit-btn { width: 100%; padding: 10px; background-color: #0A76D8; color: white; border: none; border-radius: 5px; cursor: pointer; }
        .submit-btn:hover { background-color: #005bb5; }
        .error { color: red; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Forgot Password</h2>
        <p>Enter your email to receive a reset code.</p>
        <form method="post">
            <input type="email" name="email" class="input-text" required placeholder="Enter your email">
            <button type="submit" class="submit-btn">Send Code</button>
        </form>
        <br>
        <?php echo $error; ?>
    </div>
</body>
</html>
