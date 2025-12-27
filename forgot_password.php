<?php
session_start();
$role = $_GET['role'] ?? 'user'; // default to user
$role = in_array($role, ['user','owner','admin']) ? $role : 'user';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Forgot Password</title>
<link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
<div class="wrapper">
<h2>Forgot Password</h2>

<?php if(!empty($_SESSION['fp_message'])): ?>
<p class="alert success"><?php echo $_SESSION['fp_message']; unset($_SESSION['fp_message']); ?></p>
<?php endif; ?>

<form method="post" action="send_reset_link.php">
    <input type="email" name="email" placeholder="Enter your email" required>
    <input type="hidden" name="user_type" value="<?= htmlspecialchars($role) ?>">
    <button type="submit" class="btn">Send Reset Link</button>
</form>

<p style="text-align:center; margin-top:10px;">
<a href="<?= ($role==='admin')?'admin_login.php':(($role==='owner')?'owner_login.php':'login.php') ?>">Back to Login</a>
</p>
</div>
</body>
</html>
