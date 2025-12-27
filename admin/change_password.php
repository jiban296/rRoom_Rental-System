<?php
session_start();
require_once '../database/config.php';

// If admin not logged in
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

$admin_id = $_SESSION['user']['id'];
$old_pass_error = "";
$new_pass_error = "";
$confirm_pass_error = "";
$success_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $old_password = trim($_POST['old_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Fetch admin old password from DB
    $query = "SELECT password FROM admins WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $stmt->bind_result($db_old_password);
    $stmt->fetch();
    $stmt->close();

    // ---------- OLD PASSWORD CHECK ----------
    if (!password_verify($old_password, $db_old_password)) {
        $old_pass_error = "Old password is incorrect!";
    }

    // ---------- NEW PASSWORD VALIDATION ----------
    if (!preg_match("/[A-Za-z]/", $new_password) ||
        !preg_match("/[0-9]/", $new_password) ||
        !preg_match("/[^A-Za-z0-9]/", $new_password)) {

        $new_pass_error = "Password must include letters, numbers and symbols!";
    }

    // ---------- CONFIRM PASSWORD ----------
    if ($new_password !== $confirm_password) {
        $confirm_pass_error = "Passwords do not match!";
    }

    // If no errors → update password
    if (empty($old_pass_error) && empty($new_pass_error) && empty($confirm_pass_error)) {
        $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);

        $update = "UPDATE admins SET password = ? WHERE id = ?";
        $stmt = $conn->prepare($update);
        $stmt->bind_param("si", $new_hashed, $admin_id);

        if ($stmt->execute()) {
            $success_msg = "Password changed successfully!";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Change Password</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>

<body class="bg-gray-100">

    <div class="max-w-md mx-auto mt-20 bg-white p-8 rounded-lg shadow-lg">

        <h2 class="text-xl font-semibold mb-6 text-center">Change Password</h2>

        <?php if (!empty($success_msg)): ?>
            <p class="text-green-600 text-center mb-4 font-semibold"><?= $success_msg ?></p>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-4">

            <!-- Old Password -->
            <div>
                <label class="block font-medium mb-1">Old Password</label>
                <input type="password" name="old_password" class="w-full p-2 border rounded" required>
                <?php if (!empty($old_pass_error)): ?>
                    <p class="text-red-500 text-sm mt-1"><?= $old_pass_error ?></p>
                <?php endif; ?>
            </div>

            <!-- New Password -->
            <div>
                <label class="block font-medium mb-1">New Password</label>
                <input type="password" name="new_password" class="w-full p-2 border rounded" required>
                <?php if (!empty($new_pass_error)): ?>
                    <p class="text-red-500 text-sm mt-1"><?= $new_pass_error ?></p>
                <?php endif; ?>
            </div>

            <!-- Confirm Password -->
            <div>
                <label class="block font-medium mb-1">Confirm New Password</label>
                <input type="password" name="confirm_password" class="w-full p-2 border rounded" required>
                <?php if (!empty($confirm_pass_error)): ?>
                    <p class="text-red-500 text-sm mt-1"><?= $confirm_pass_error ?></p>
                <?php endif; ?>
            </div>

            <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700">
                Change Password
            </button>

        </form>
    </div>

</body>
</html>
