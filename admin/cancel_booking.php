<?php
session_start();
include '../database/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = intval($_POST['booking_id']);
    $user_id = $_SESSION['user_id'];
    
    $conn->begin_transaction();
    
    try {
        // Get booking details
        $booking = $conn->query("SELECT * FROM bookings WHERE id = $booking_id AND user_id = $user_id FOR UPDATE");
        if (!$booking || $booking->num_rows === 0) {
            throw new Exception("Booking not found or you don't have permission to cancel it");
        }
        $booking_data = $booking->fetch_assoc();
        
        // Check if booking can be cancelled (only confirmed bookings can be cancelled)
        if ($booking_data['status'] !== 'confirmed') {
            throw new Exception("This booking cannot be cancelled");
        }
        
        // Update booking status
        $conn->query("UPDATE bookings SET status = 'cancelled' WHERE id = $booking_id");
        
        // Update room availability
        if ($booking_data['rental_type'] === 'regular') {
            // Mark regular room as available again
            $conn->query("UPDATE rooms SET is_available = TRUE WHERE id = {$booking_data['room_id']}");
            
            // Remove from availability table
            $conn->query("DELETE FROM room_availability WHERE booking_id = $booking_id");
        } else {
            // For short-term rooms, just remove the availability record
            $conn->query("DELETE FROM room_availability WHERE booking_id = $booking_id");
        }
        
        // Process refund if payment was made
        if ($booking_data['payment_method'] !== 'Cash') {
            // Here you would integrate with your payment gateway to process refund
            // This is just a placeholder
            $conn->query("UPDATE payments SET status = 'refunded' WHERE booking_id = $booking_id");
        }
        
        $conn->commit();
        
        $_SESSION['success'] = "Booking cancelled successfully";
        header("Location: my_bookings.php");
        exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = $e->getMessage();
        header("Location: booking_details.php?id=$booking_id");
        exit();
    }
} else {
    header("Location: my_bookings.php");
    exit();
}
?>