<?php
session_start();
include './database/config.php';

$error = '';
$success = '';
$redirectTo = isset($_GET['redirect']) ? urldecode($_GET['redirect']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login']);
    $password = $_POST['password'];
    $redirectTo = isset($_POST['redirect']) ? $_POST['redirect'] : '';

    if (empty($login) || empty($password)) {
        $error = "Both fields are required.";
    } else {
        $stmt = $conn->prepare("SELECT id, name, username, email, password, role FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $login, $login);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {
            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['role'] = $user['role'];
                session_regenerate_id(true);

                if (!empty($redirectTo)) {
                    header("Location: " . $redirectTo);
                } else {
                    $redirect = match($user['role']) {
                        'admin' => 'admin/dashboard.php',
                        'owner' => 'owner/dashboard.php',
                        default => 'user/home.php'
                    };
                    header("Location: $redirect");
                }
                exit;
            } else {
                $error = "Invalid password.";
            }
        } else {
            $error = "User not found.";
        }

        $stmt->close();
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - RoomRental</title>
<link rel="stylesheet" href="./assets/css/login.css">
<script>
function validateLogin() {
    const login = document.getElementById('login').value.trim();
    const password = document.getElementById('password').value;
    if(!login || !password) {
        alert("Both fields are required.");
        return false;
    }
    return true;
}
</script>
</head>
<body>
<div class="wrapper">
<h1>Login</h1>

<?php if (!empty($error)) : ?>
    <div class="alert error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (!empty($success)) : ?>
    <div class="alert success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<form method="POST" action="" onsubmit="return validateLogin()">
    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectTo) ?>">
    <div class="form-group">
        <label for="login">Username or Email:</label>
        <input type="text" id="login" name="login" placeholder="Enter username or email" required
               value="<?= isset($_POST['login']) ? htmlspecialchars($_POST['login']) : '' ?>">
    </div>

    <div class="form-group">
        <label for="password">Password:</label>
        <input type="password" id="password" name="password" placeholder="Enter password" required>
        <div class="forgot-password">
            <a href="forgot_password.php?role=user">Forgot password?</a>
        </div>

    </div>

    <button type="submit" class="btn">Login</button>
</form>

<div class="register-link">
    <p>Don't have an account? <a href="register.php<?= !empty($redirectTo) ? '?redirect=' . urlencode($redirectTo) : '' ?>">Register here</a></p>
</div>
</div>
</body>
</html>
