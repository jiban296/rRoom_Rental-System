<?php
session_start();
require_once '../database/config.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $contact = trim($_POST['contact']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    // --------------------------
    // BACK-END VALIDATION
    // --------------------------

    // Empty check
    if (empty($name) || empty($email) || empty($contact) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required.";
    }
    // Name validation
    elseif (!preg_match("/^[a-zA-Z ]+$/", $name)) {
        $error = "Name must contain only letters and spaces.";
    }
    // Email validation (letters, numbers, dots, hyphens allowed)
    elseif (!preg_match("/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,6}$/", $email)) {
        $error = "Invalid email format. Example: jiban12@gmail.com";
    }
    // Nepali Contact validation - MUST start with 9 and be 10 digits
    elseif (!preg_match("/^[9][0-9]{9}$/", $contact)) {
        $error = "Contact number must start with 9 and be exactly 10 digits.";
    }
    // Password strength
    elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    }
    elseif (!preg_match("/[A-Z]/", $password)) {
        $error = "Password must contain at least one uppercase letter.";
    }
    elseif (!preg_match("/[a-z]/", $password)) {
        $error = "Password must contain at least one lowercase letter.";
    }
    elseif (!preg_match("/[0-9]/", $password)) {
        $error = "Password must contain at least one number.";
    }
    elseif (!preg_match("/[\W]/", $password)) {
        $error = "Password must contain at least one special character.";
    }
    // Confirm password
    elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } 
    else {
        // Check if email already exists
        $sql = "SELECT id FROM owners WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Email already registered.";
        } else {
            // Insert owner
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert_sql = "INSERT INTO owners (name, email, password, contact) VALUES (?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("ssss", $name, $email, $hashed_password, $contact);

            if ($insert_stmt->execute()) {
                $success = "Account created successfully! Redirecting...";
                header("Refresh:2; url=owner_login.php");
            } else {
                $error = "Database error: could not register.";
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Owner Sign Up</title>
    <link rel="stylesheet" href="../assets/css/owner.css">

    <!-- FRONT-END VALIDATION -->
    <script>
        function validateForm() {
            let email = document.forms["signupForm"]["email"].value.trim();
            let contact = document.forms["signupForm"]["contact"].value.trim();
            let name = document.forms["signupForm"]["name"].value.trim();
            let password = document.forms["signupForm"]["password"].value;
            let confirm_password = document.forms["signupForm"]["confirm_password"].value;

            // Name
            if (!/^[a-zA-Z ]+$/.test(name)) {
                alert("Name must contain only letters and spaces.");
                return false;
            }

            // Email validation
            if (!/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[A-Za-z]{2,6}$/.test(email)) {
                alert("Invalid email format. Example: jiban12@gmail.com");
                return false;
            }

            // Nepali number validation
            if (!/^9[0-9]{9}$/.test(contact)) {
                alert("Contact number must start with 9 and be exactly 10 digits.");
                return false;
            }

            // Password strength
            if (password.length < 8 ||
                !/[A-Z]/.test(password) ||
                !/[a-z]/.test(password) ||
                !/[0-9]/.test(password) ||
                !/[\W]/.test(password)) 
            {
                alert("Password must contain 8+ chars, uppercase, lowercase, number & special character.");
                return false;
            }

            // Confirm password
            if (password !== confirm_password) {
                alert("Passwords do not match.");
                return false;
            }

            return true;
        }
    </script>
</head>
<body>
    <div class="login-container">
        <h2>Owner Sign Up</h2>

        <?php if ($error): ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php elseif ($success): ?>
            <p class="success"><?php echo htmlspecialchars($success); ?></p>
        <?php endif; ?>

        <form method="POST" name="signupForm" onsubmit="return validateForm()">
            <input type="text" name="name" placeholder="Full Name" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="text" name="contact" placeholder="Contact Number" required>
            <input type="password" name="password" placeholder="Password" required>
            <input type="password" name="confirm_password" placeholder="Confirm Password" required>
            <button type="submit">Sign Up</button>
        </form>

        <p style="margin-top:10px;">Already have an account? <a href="owner_login.php">Login here</a></p>
    </div>
</body>
</html>
