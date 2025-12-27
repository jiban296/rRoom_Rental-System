<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'database/config.php';
require_once 'send_mail.php'; // Your PHPMailer helper function

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: forgot_password.php');
    exit;
}

// Get email and user type from form
$email = trim($_POST['email']);
$user_type = $_POST['user_type'] ?? 'user';
$allowed_types = ['user','owner','admin'];
if(!in_array($user_type, $allowed_types)) $user_type = 'user';

// Determine table
$table = ($user_type === 'admin') ? 'admin' : (($user_type === 'owner') ? 'owners' : 'users');

// Check if email exists
$stmt = $conn->prepare("SELECT id FROM {$table} WHERE email=? LIMIT 1");
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();

if($stmt->num_rows === 0){
    $_SESSION['fp_message'] = "If that email exists, a reset link will be sent.";
    header("Location: forgot_password.php?role={$user_type}");
    exit;
}
$stmt->close();

// Generate token & expiry
$token = bin2hex(random_bytes(32));
$expires_at = date('Y-m-d H:i:s', time() + 3600); // 1 hour validity

// Delete old tokens for this email and type
$del = $conn->prepare("DELETE FROM password_resets WHERE email=? AND user_type=?");
$del->bind_param('ss', $email, $user_type);
$del->execute();
$del->close();

// Insert new token
$ins = $conn->prepare("INSERT INTO password_resets (email, user_type, token, expires_at) VALUES (?,?,?,?)");
$ins->bind_param('ssss', $email, $user_type, $token, $expires_at);
$ins->execute();
$ins->close();

// Generate reset link
$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
$reset_link = $baseUrl . "/reset_password.php?token=" . $token;

// Email content
$subject = "Password Reset Request";
$body = "
<h3>Password Reset Request</h3>
<p>Hi,</p>
<p>You requested to reset your password. Click the link below to reset it (valid for 1 hour):</p>
<p><a href='{$reset_link}'>{$reset_link}</a></p>
<p>If you didn't request this, please ignore this email.</p>
";

// Send email
if(sendMail($email, $subject, $body)) {
    $_SESSION['fp_message'] = "If the email exists, a reset link has been sent.";
} else {
    $_SESSION['fp_message'] = "Error sending reset email. Try again later.";
}

// Redirect back to forgot password page
header("Location: forgot_password.php?role={$user_type}");
exit;
