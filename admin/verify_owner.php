<?php
// verify_owner.php
session_start();
require_once '../database/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit;
}

// Get owner ID from URL
$owner_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($owner_id <= 0) {
    $_SESSION['message'] = "Invalid owner ID";
    $_SESSION['message_type'] = "error";
    header("Location: manage_owners.php");
    exit;
}

// Verify the owner
$verify_query = "UPDATE owners SET is_verified = 1 WHERE id = ?";
$stmt = $conn->prepare($verify_query);
$stmt->bind_param("i", $owner_id);

if ($stmt->execute()) {
    // Also approve all pending rooms by this owner
    $approve_rooms_query = "UPDATE rooms SET status = 'approved' WHERE owner_id = ? AND status = 'pending'";
    $stmt = $conn->prepare($approve_rooms_query);
    $stmt->bind_param("i", $owner_id);
    $stmt->execute();
    
    // Approve all pending short-term rooms by this owner
    $approve_short_term_query = "UPDATE short_term_rooms SET status = 'approved' WHERE owner_id = ? AND status = 'pending'";
    $stmt = $conn->prepare($approve_short_term_query);
    $stmt->bind_param("i", $owner_id);
    $stmt->execute();
    
    $_SESSION['message'] = "Owner verified successfully! All their properties have been approved.";
    $_SESSION['message_type'] = "success";
} else {
    $_SESSION['message'] = "Error verifying owner";
    $_SESSION['message_type'] = "error";
}

header("Location: view_owner.php?id=" . $owner_id);
exit;
?>