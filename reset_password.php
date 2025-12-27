<?php
session_start();
require_once 'database/config.php';

$token = $_GET['token'] ?? '';
if (empty($token)) {
    die("Invalid or missing token.");
}

$error = '';
$success = '';

// Check if token exists and is not expired
$stmt = $conn->prepare("SELECT email, user_type, expires_at FROM password_resets WHERE token=? LIMIT 1");
$stmt->bind_param('s', $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Invalid or expired token.");
}

$reset = $result->fetch_assoc();
$expires_at = strtotime($reset['expires_at']);
if ($expires_at < time()) {
    die("This reset link has expired.");
}

$email = $reset['email'];
$user_type = $reset['user_type'];
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($password) || empty($confirm_password)) {
        $error = "Both password fields are required.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $table = ($user_type === 'admin') ? 'admin' : (($user_type === 'owner') ? 'owners' : 'users');

        $upd = $conn->prepare("UPDATE {$table} SET password=? WHERE email=?");
        $upd->bind_param('ss', $hashed, $email);
        if ($upd->execute()) {
            // Delete the token after successful reset
            $del = $conn->prepare("DELETE FROM password_resets WHERE token=?");
            $del->bind_param('s', $token);
            $del->execute();
            $del->close();

            $success = "Password has been reset successfully. <a href='login.php'>Login now</a>.";
        } else {
            $error = "Error updating password. Try again later.";
        }
        $upd->close();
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
* {margin:0; padding:0; box-sizing:border-box; font-family: 'Segoe UI', sans-serif;}
body {background: linear-gradient(135deg,#71b7e6,#9b59b6); min-height:100vh; display:flex; align-items:center; justify-content:center;}
.wrapper {background:#fff; padding:40px 30px; border-radius:15px; box-shadow:0 8px 25px rgba(0,0,0,0.2); width:100%; max-width:450px;}
h1 {text-align:center; margin-bottom:25px; color:#333;}
.form-group {margin-bottom:15px;}
label {display:block; margin-bottom:5px; color:#555; font-weight:500;}
input {width:100%; padding:12px 15px; border-radius:8px; border:1px solid #ccc; font-size:14px;}
input:focus {outline:none; border-color:#9b59b6; box-shadow:0 0 5px rgba(155,89,182,0.3);}
button.btn {width:100%; padding:12px; border:none; border-radius:8px; background:#9b59b6; color:#fff; font-size:16px; cursor:pointer; transition:0.3s;}
button.btn:hover {background:#8e44ad;}
.alert {padding:10px 15px; border-radius:8px; margin-bottom:15px; font-size:14px;}
.alert.error {background:#f8d7da; color:#842029;}
.alert.success {background:#d1e7dd; color:#0f5132;}
</style>
<script>
// Client-side validation
function validateForm(){
    const pw=document.getElementById('password').value;
    const cpw=document.getElementById('confirm_password').value;
    if(!pw || !cpw){ alert('Both fields required'); return false;}
    if(pw.length<8){ alert('Password must be at least 8 characters'); return false;}
    if(pw!==cpw){ alert('Passwords do not match'); return false;}
    return true;
}
</script>
</head>
<body>
<div class="wrapper">
<h1>Reset Password</h1>

<?php if($error): ?>
    <div class="alert error"><?=htmlspecialchars($error)?></div>
<?php endif; ?>

<?php if($success): ?>
    <div class="alert success"><?= $success ?></div>
<?php else: ?>
<form method="POST" onsubmit="return validateForm()">
    <div class="form-group">
        <label for="password">New Password (min 8 characters)</label>
        <input type="password" id="password" name="password" required minlength="8">
    </div>
    <div class="form-group">
        <label for="confirm_password">Confirm New Password</label>
        <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
    </div>
    <button type="submit" class="btn">Reset Password</button>
</form>
<?php endif; ?>
</div>
</body>
</html>
