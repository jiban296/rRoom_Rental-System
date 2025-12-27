<?php
session_start();
include '../database/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_id = intval($_POST['room_id']);
    $rental_type = $_POST['rental_type'] === 'short_term' ? 'short_term' : 'regular';
    $user_id = $_SESSION['user_id'];
    $user_name = $conn->real_escape_string($_POST['user_name']);
    $user_phone = $conn->real_escape_string($_POST['user_phone']);
    $no_of_people = isset($_POST['no_of_people']) ? intval($_POST['no_of_people']) : 1;
    $gender = isset($_POST['gender']) ? $conn->real_escape_string($_POST['gender']) : null;
    $relationship = isset($_POST['relationship']) ? $conn->real_escape_string($_POST['relationship']) : null;
    $purpose = isset($_POST['purpose']) ? $conn->real_escape_string($_POST['purpose']) : null;
    $job_info = isset($_POST['job_info']) ? $conn->real_escape_string($_POST['job_info']) : null;
    $permanent_address = isset($_POST['permanent_address']) ? $conn->real_escape_string($_POST['permanent_address']) : null;
    $message = isset($_POST['message']) ? $conn->real_escape_string($_POST['message']) : null;
    $additional_details = isset($_POST['additional_details']) ? $conn->real_escape_string($_POST['additional_details']) : null;
    $payment_method = isset($_POST['payment_method']) ? $conn->real_escape_string($_POST['payment_method']) : 'Cash';
    
    // For short-term bookings
    $check_in = null;
    $check_out = null;
    if ($rental_type === 'short_term') {
        $check_in = $conn->real_escape_string($_POST['check_in']);
        $check_out = $conn->real_escape_string($_POST['check_out']);
    }
    
    // Get room details
    if ($rental_type === 'short_term') {
        $room_sql = "SELECT rent_amount, max_guests FROM short_term_rooms WHERE id = $room_id";
    } else {
        $room_sql = "SELECT rent_amount, rent_type, people_limit FROM rooms WHERE id = $room_id";
    }
    $room_result = $conn->query($room_sql);
    if (!$room_result || $room_result->num_rows === 0) {
        $_SESSION['error'] = "Room not found";
        header("Location: " . ($rental_type === 'short_term' ? 'short_term_rooms.php' : 'rooms.php'));
        exit();
    }
    $room = $room_result->fetch_assoc();
    
    // Validate number of people
    if ($no_of_people > $room['people_limit'] || ($rental_type === 'short_term' && $no_of_people > $room['max_guests'])) {
        $_SESSION['error'] = "Number of people exceeds room capacity";
        header("Location: room_dtls.php?id=$room_id&rental_type=$rental_type");
        exit();
    }
    
    $conn->begin_transaction();
    
    try {
        // Check availability
        if ($rental_type === 'regular') {
            // For regular rooms - check is_available flag
            $check = $conn->query("SELECT is_available FROM rooms WHERE id = $room_id FOR UPDATE");
            $room_availability = $check->fetch_assoc();
            
            if (!$room_availability || !$room_availability['is_available']) {
                throw new Exception("This room is no longer available for booking");
            }
        } else {
            // For short-term rooms - check date availability
            $overlap = $conn->query("SELECT 1 FROM room_availability 
                                    WHERE room_id = $room_id 
                                    AND rental_type = 'short_term'
                                    AND (
                                        (start_date <= '$check_in' AND end_date >= '$check_in') OR
                                        (start_date <= '$check_out' AND end_date >= '$check_out') OR
                                        (start_date >= '$check_in' AND end_date <= '$check_out')
                                    )");
            
            if ($overlap->num_rows > 0) {
                throw new Exception("This room is not available for the selected dates");
            }
        }
        
        // Create booking
        $booking_sql = "INSERT INTO bookings (
            room_id, room_type, user_id, user_name, user_phone, no_of_people, 
            gender, relationship, purpose, job_info, permanent_address, 
            message, additional_details, status, payment_method
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)";
        
        $stmt = $conn->prepare($booking_sql);
        $room_type = $rental_type === 'short_term' ? $_POST['room_type'] : $room['room_type'];
        $stmt->bind_param(
            "isisisssssssss", 
            $room_id, $room_type, $user_id, $user_name, $user_phone, $no_of_people,
            $gender, $relationship, $purpose, $job_info, $permanent_address,
            $message, $additional_details, $payment_method
        );
        $stmt->execute();
        $booking_id = $stmt->insert_id;
        
        // Update availability
        if ($rental_type === 'regular') {
            // Mark regular room as unavailable
            $conn->query("UPDATE rooms SET is_available = FALSE WHERE id = $room_id");
            
            // Record in availability table
            $conn->query("INSERT INTO room_availability (room_id, rental_type, booking_id) 
                         VALUES ($room_id, 'regular', $booking_id)");
        } else {
            // Record short-term booking dates
            $conn->query("INSERT INTO room_availability (room_id, rental_type, booking_id, start_date, end_date) 
                         VALUES ($room_id, 'short_term', $booking_id, '$check_in', '$check_out')");
        }
        
        $conn->commit();
        
        // Redirect to payment page or confirmation
        $_SESSION['success'] = "Booking request submitted successfully";
        header("Location: payment.php?booking_id=$booking_id");
        exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = $e->getMessage();
        header("Location: room_dtls.php?id=$room_id&rental_type=$rental_type");
        exit();
    }
} else {
    header("Location: rooms.php");
    exit();
}
?>