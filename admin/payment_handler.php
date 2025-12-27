<?php
session_start();
include '../database/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = intval($_POST['booking_id']);
    $amount = floatval($_POST['amount']);
    $payment_method = $conn->real_escape_string($_POST['payment_method']);
    $transaction_id = isset($_POST['transaction_id']) ? $conn->real_escape_string($_POST['transaction_id']) : null;
    
    $conn->begin_transaction();
    
    try {
        // Verify booking exists and is pending
        $booking = $conn->query("SELECT * FROM bookings WHERE id = $booking_id AND status = 'pending' FOR UPDATE");
        if (!$booking || $booking->num_rows === 0) {
            throw new Exception("Invalid booking or booking already processed");
        }
        $booking_data = $booking->fetch_assoc();
        
        // Record payment
        $payment_sql = "INSERT INTO payments (booking_id, amount, status, payment_method, transaction_id) 
                       VALUES (?, ?, 'completed', ?, ?)";
        $stmt = $conn->prepare($payment_sql);
        $stmt->bind_param("idss", $booking_id, $amount, $payment_method, $transaction_id);
        $stmt->execute();
        
        // Update booking status
        $conn->query("UPDATE bookings SET status = 'confirmed' WHERE id = $booking_id");
        
        $conn->commit();
        
        $_SESSION['success'] = "Payment successful! Your booking is confirmed.";
        header("Location: booking_confirmation.php?id=$booking_id");
        exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = $e->getMessage();
        header("Location: payment.php?booking_id=$booking_id");
        exit();
    }
} else {
    header("Location: rooms.php");
    exit();
}
?>