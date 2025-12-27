<?php
session_start();
require_once '../database/config.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $sql = "SELECT * FROM owners WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $owner = $result->fetch_assoc();

    if ($owner && password_verify($password, $owner['password'])) {
        $_SESSION['user'] = [
            'id' => $owner['id'],
            'name' => $owner['name'],
            'role' => 'owner',
        ];
        header("Location: room_owner.php");
        exit();
    } else {
        $error = "Invalid email or password";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Owner Login</title>
    <link rel="stylesheet" href="../assets/css/owner.css">

    <style>
        /* Password Eye Icon */
        .password-wrapper {
            position: relative;
        }
        .toggle-eye {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            width: 22px;
        }

        /* Toast Notification */
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #ff4b4b;
            color: #fff;
            padding: 12px 18px;
            border-radius: 8px;
            display: none;
            animation: slideIn 0.5s ease-out;
            z-index: 9999;
        }

        @keyframes slideIn {
            from { right: -200px; opacity: 0; }
            to { right: 20px; opacity: 1; }
        }
    </style>
</head>
<body>

    <!-- Toast Popup -->
    <?php if ($error): ?>
    <div class="toast" id="toast"><?php echo $error; ?></div>
    <script>
        document.getElementById("toast").style.display = "block";
        setTimeout(() => {
            document.getElementById("toast").style.display = "none";
        }, 3000);
    </script>
    <?php endif; ?>

    <div class="login-container">
        <h2>Owner Login</h2>

        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>

            <!-- Password Input with Eye -->
            <div class="password-wrapper">
                <input type="password" id="password" name="password" placeholder="Password" required>
                <img src="https://cdn-icons-png.flaticon.com/512/709/709612.png" 
                     class="toggle-eye" id="toggleEye">
            </div>

            <button type="submit">Login</button>
        </form>

        <p style="margin-top:10px;">
<a href="../forgot_password.php?role=owner">Forgot password?</a>        </p>

        <p style="margin-top:10px;">
            Create a new account? <a href="owner_signup.php">Signup here</a>
        </p>
    </div>

<script>
    // Show/Hide Password
    const password = document.getElementById("password");
    const toggleEye = document.getElementById("toggleEye");

    toggleEye.addEventListener("click", () => {
        if (password.type === "password") {
            password.type = "text";
            toggleEye.src = "https://cdn-icons-png.flaticon.com/512/709/709612.png";
        } else {
            password.type = "password";
            toggleEye.src = "https://cdn-icons-png.flaticon.com/512/709/709612.png";
        }
    });
</script>

</body>
</html>
