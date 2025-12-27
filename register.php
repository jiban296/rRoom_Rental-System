<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
include './database/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Server-side validation
    if (empty($fname) || empty($lname) || empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required.";
    } elseif (!preg_match("/^[a-zA-Z]+$/", $fname)) {
        $error = "First name should contain only alphabets.";
    } elseif (!preg_match("/^[a-zA-Z]+$/", $lname)) {
        $error = "Last name should contain only alphabets.";
    } elseif (!preg_match("/^[a-zA-Z][a-zA-Z0-9]*$/", $username)) {
        $error = "Username must start with a letter and can contain letters and numbers only.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } else {
        $name = $fname . ' ' . $lname;
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Check if username or email exists
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "Username or Email already exists.";
        } else {
            $stmt = $conn->prepare("INSERT INTO users (name, username, email, password) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $username, $email, $hashedPassword);

            if ($stmt->execute()) {
                $_SESSION['success'] = "Registration successful. Please login.";
                header("Location: login.php");
                exit();
            } else {
                $error = "Registration failed. Try again later.";
            }
            $stmt->close();
        }
        $check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register - RoomRental</title>
<link rel="stylesheet" href="./assets/css/register.css">
<script>
// Client-side validation
function validateForm() {
    const fname = document.getElementById('fname').value.trim();
    const lname = document.getElementById('lname').value.trim();
    const username = document.getElementById('username').value.trim();
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirm_password').value;

    const nameRegex = /^[a-zA-Z]+$/;
    const usernameRegex = /^[a-zA-Z][a-zA-Z0-9]*$/;
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!fname || !lname || !username || !email || !password || !confirm) {
        alert("All fields are required.");
        return false;
    }
    if (!nameRegex.test(fname)) {
        alert("First name should contain only alphabets.");
        return false;
    }
    if (!nameRegex.test(lname)) {
        alert("Last name should contain only alphabets.");
        return false;
    }
    if (!usernameRegex.test(username)) {
        alert("Username must start with a letter and can contain letters and numbers only.");
        return false;
    }
    if (!emailRegex.test(email)) {
        alert("Enter a valid email.");
        return false;
    }
    if (password.length < 8) {
        alert("Password must be at least 8 characters.");
        return false;
    }
    if (password !== confirm) {
        alert("Passwords do not match.");
        return false;
    }
    return true;
}
</script>
</head>
<body>
<div class="wrapper">
<h1>Register</h1>

<?php if(isset($error)): ?>
    <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
<?php elseif(isset($_SESSION['success'])): ?>
    <div class="alert success"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
<?php endif; ?>

<form method="POST" action="" onsubmit="return validateForm()">
    <div class="form-group">
        <label for="fname">First Name:</label>
        <input type="text" id="fname" name="fname" placeholder="Your first name" required
               value="<?php echo isset($_POST['fname']) ? htmlspecialchars($_POST['fname']) : ''; ?>">
    </div>
    <div class="form-group">
        <label for="lname">Last Name:</label>
        <input type="text" id="lname" name="lname" placeholder="Your last name" required
               value="<?php echo isset($_POST['lname']) ? htmlspecialchars($_POST['lname']) : ''; ?>">
    </div>
    <div class="form-group">
        <label for="username">Username:</label>
        <input type="text" id="username" name="username" placeholder="Username" required
               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
    </div>
    <div class="form-group">
        <label for="email">Email:</label>
        <input type="email" id="email" name="email" placeholder="Email" required
               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
    </div>
    <div class="form-group">
        <label for="password">Password (min 8 characters):</label>
        <input type="password" id="password" name="password" placeholder="Password" required minlength="8">
    </div>
    <div class="form-group">
        <label for="confirm_password">Confirm Password:</label>
        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required minlength="8">
    </div>
    <button type="submit" class="btn">Register</button>
</form>

<div class="register-link">
    <p>Already have an account? <a href="login.php">Login</a></p>
</div>
</div>
</body>
</html>
