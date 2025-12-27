<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../database/config.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'owner') {
    header("Location: owner_login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_id = $_POST['room_id'] ?? null;
    $rental_type = $_POST['rental_type'] ?? null;
    $owner_id = $_SESSION['user']['id'];

    if ($room_id && $rental_type) {
        
        // --- REGULAR RENTAL DELETE ---
        if ($rental_type === 'regular') {
            $stmt = $conn->prepare("SELECT id, location_id FROM rooms WHERE id = ? AND owner_id = ?");
            $stmt->bind_param("ii", $room_id, $owner_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $location_id = $row['location_id'];

                // 1. Delete related coupons → bookings
                $bookings_stmt = $conn->prepare("SELECT id FROM bookings WHERE room_id = ?");
                $bookings_stmt->bind_param("i", $room_id);
                $bookings_stmt->execute();
                $bookings_result = $bookings_stmt->get_result();
                while ($booking = $bookings_result->fetch_assoc()) {
                    $booking_id = $booking['id'];

                    $del_coupon = $conn->prepare("DELETE FROM user_coupons WHERE booking_id = ?");
                    $del_coupon->bind_param("i", $booking_id);
                    $del_coupon->execute();
                }

                $del_bookings = $conn->prepare("DELETE FROM bookings WHERE room_id = ?");
                $del_bookings->bind_param("i", $room_id);
                $del_bookings->execute();

                // 2. Delete room facilities and images
                $conn->query("DELETE FROM room_facilities WHERE room_id = $room_id");
                $conn->query("DELETE FROM room_images WHERE room_id = $room_id");

                // 3. Delete room
                $stmt = $conn->prepare("DELETE FROM rooms WHERE id = ?");
                $stmt->bind_param("i", $room_id);
                $stmt->execute();

                // 4. Delete location
                $stmt = $conn->prepare("DELETE FROM locations WHERE id = ?");
                $stmt->bind_param("i", $location_id);
                $stmt->execute();

                $_SESSION['success_message'] = "Room deleted successfully!";
            } else {
                $_SESSION['error_message'] = "Room not found or no permission.";
            }
        }

        // --- SHORT TERM RENTAL DELETE ---
        elseif ($rental_type === 'short_term') {
            $stmt = $conn->prepare("SELECT id, location_id FROM short_term_rooms WHERE id = ? AND owner_id = ?");
            $stmt->bind_param("ii", $room_id, $owner_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $location_id = $row['location_id'];

                // 1. Delete related coupons → bookings
                $bookings_stmt = $conn->prepare("SELECT id FROM bookings WHERE short_term_room_id = ?");
                $bookings_stmt->bind_param("i", $room_id);
                $bookings_stmt->execute();
                $bookings_result = $bookings_stmt->get_result();
                while ($booking = $bookings_result->fetch_assoc()) {
                    $booking_id = $booking['id'];

                    $del_coupon = $conn->prepare("DELETE FROM user_coupons WHERE booking_id = ?");
                    $del_coupon->bind_param("i", $booking_id);
                    $del_coupon->execute();
                }

                $del_bookings = $conn->prepare("DELETE FROM bookings WHERE short_term_room_id = ?");
                $del_bookings->bind_param("i", $room_id);
                $del_bookings->execute();

                // 2. Delete short term room images
                $conn->query("DELETE FROM short_term_room_images WHERE short_term_room_id = $room_id");

                // 3. Delete short term room
                $stmt = $conn->prepare("DELETE FROM short_term_rooms WHERE id = ?");
                $stmt->bind_param("i", $room_id);
                $stmt->execute();

                // 4. Delete location
                $stmt = $conn->prepare("DELETE FROM locations WHERE id = ?");
                $stmt->bind_param("i", $location_id);
                $stmt->execute();

                $_SESSION['success_message'] = "Short term room deleted successfully!";
            } else {
                $_SESSION['error_message'] = "Short term room not found or no permission.";
            }
        }
    }
}

header("Location: manage_rooms.php");
exit;
?>
