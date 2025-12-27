<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../database/config.php';

if (!isset($_SESSION['booking'])) {
    header("Location: room_bookings.php");
    exit;
}

$booking = $_SESSION['booking'];
$user_id = $_SESSION['user_id'] ?? null;
$room_id = (int)($booking['room_id'] ?? 0);
$rental_type = $booking['rental_type'] ?? 'regular';

// Fetch room details
if ($rental_type === 'short_term') {
    $stmt = $conn->prepare("SELECT s.*, l.city, l.state, l.district, s.company_name
                           FROM short_term_rooms s 
                           JOIN locations l ON s.location_id = l.id 
                           WHERE s.id = ?");
} else {
    $stmt = $conn->prepare("SELECT r.*, l.city, l.state, l.district, o.name as owner_name
                           FROM rooms r 
                           JOIN locations l ON r.location_id = l.id
                           JOIN owners o ON r.owner_id = o.id
                           WHERE r.id = ?");
}
$stmt->bind_param("i", $room_id);
$stmt->execute();
$result = $stmt->get_result();
$room = $result->fetch_assoc();

if (!$room) {
    die("Room not found.");
}

$location = implode(', ', array_filter([
    $room['city'] ?? '',
    $room['state'] ?? '',
    $room['district'] ?? ''
]));

// Calculate total cost
if ($rental_type === 'short_term') {
    $check_in = $booking['check_in'] ?? '';
    $check_out = $booking['check_out'] ?? '';
    
    if ($check_in && $check_out) {
        $start_ts = strtotime($check_in);
        $end_ts = strtotime($check_out);
        $nights = max(1, ceil(($end_ts - $start_ts) / (60 * 60 * 24)));
    } else {
        $nights = 1;
    }
    
    $price_per_night = floatval($room['rent_amount'] ?? 0);
    $total_cost = $price_per_night * $nights;
} else {
    $price_per_night = floatval($room['rent_amount'] ?? 0);
    $total_cost = $price_per_night;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mobile = $_POST['mobile'] ?? '';
    $mpin = $_POST['mpin'] ?? '';
    
    if ($mobile === '9800000000' && $mpin === '111111') {
        // Common booking data
        $full_name = $booking['full_name'] ?? '';
        $contact_no = $booking['contact_no'] ?? '';
        $email = $booking['email'] ?? '';
        $no_of_people = $booking['no_of_people'] ?? '';
        $message = $booking['message'] ?? '';
        $status = 'approved';
        $payment_method = 'Khalti';

        // Rental type specific data
        $additional_details = [];
        if ($rental_type === 'regular') {
            $additional_details = [
                'gender' => $booking['gender'] ?? '',
                'relationship' => $booking['relationship'] ?? '',
                'purpose' => $booking['purpose'] ?? '',
                'job_info' => $booking['job_info'] ?? '',
                'permanent_address' => $booking['permanent_address'] ?? ''
            ];
        } else {
            $additional_details = [
                'company_name' => $booking['company_name'] ?? '',
                'check_in' => $check_in,
                'check_out' => $check_out
            ];
        }
        $additional_details_json = json_encode($additional_details);

        // Prepare all variables before binding
        $gender = $booking['gender'] ?? '';
        $relationship = $booking['relationship'] ?? '';
        $purpose = $booking['purpose'] ?? '';
        $job_info = $booking['job_info'] ?? '';
        $permanent_address = $booking['permanent_address'] ?? '';

        // Insert booking (unified table)
        if ($rental_type === 'short_term') {
            $sql = "INSERT INTO bookings (
                        short_term_room_id, rental_type, room_type, user_id, 
                        user_name, user_phone, no_of_people, message, additional_details, 
                        status, payment_method, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "ississsssss", 
                $room_id, 
                $rental_type, 
                $room['room_type'], 
                $user_id,
                $full_name, 
                $contact_no, 
                $no_of_people, 
                $message, 
                $additional_details_json,
                $status, 
                $payment_method
            );
        } else {
            $sql = "INSERT INTO bookings (
                        room_id, rental_type, room_type, user_id, 
                        user_name, user_phone, no_of_people, gender, relationship, purpose, 
                        job_info, permanent_address, message, additional_details, 
                        status, payment_method, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "ississssssssssss", 
                $room_id, 
                $rental_type, 
                $room['room_type'], 
                $user_id,
                $full_name, 
                $contact_no, 
                $no_of_people, 
                $gender, 
                $relationship, 
                $purpose,
                $job_info, 
                $permanent_address, 
                $message, 
                $additional_details_json,
                $status, 
                $payment_method
            );
        }

        if ($stmt->execute()) {
            $booking_id = $conn->insert_id;

            // ✅ Update availability
            if ($rental_type === 'regular') {
                // Mark regular room as unavailable
                $update_sql = "UPDATE rooms SET is_available = 0 WHERE id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("i", $room_id);
                $update_stmt->execute();
                $update_stmt->close();
            } else {
                // Insert booked dates into room_availability for short-term
                if (!empty($check_in) && !empty($check_out)) {
                    $avail_sql = "INSERT INTO room_availability (room_id, rental_type, start_date, end_date) 
                                  VALUES (?, 'short_term', ?, ?)";
                    $avail_stmt = $conn->prepare($avail_sql);
                    $avail_stmt->bind_param("iss", $room_id, $check_in, $check_out);
                    $avail_stmt->execute();
                    $avail_stmt->close();
                }
            }

            // Insert payment record
            $payment_sql = "INSERT INTO payments (
                                booking_id, amount, status, payment_method, transaction_id, paid_at
                            ) VALUES (?, ?, ?, ?, ?, NOW())";
            $payment_stmt = $conn->prepare($payment_sql);
            $payment_status = 'completed';
            $transaction_id = 'KHT-' . uniqid();
            $payment_stmt->bind_param("idsss", $booking_id, $total_cost, $payment_status, $payment_method, $transaction_id);
            $payment_stmt->execute();
            $payment_stmt->close();

            unset($_SESSION['booking']);
            header("Location: payment_success.php?booking_id=$booking_id");
            exit;
        } else {
            $error = "Failed to save booking: " . $conn->error;
        }

    } else {
        $error = "Invalid Khalti credentials. Use demo credentials: Mobile: 9800000000, MPIN: 111111";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Khalti Payment</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        .khalti-purple { background-color: #5C2D91; }
        .khalti-purple:hover { background-color: #4B2573; }
    </style>
</head>
<body class="bg-gray-100 py-10 px-4">
    <div class="max-w-3xl mx-auto bg-white p-8 rounded-lg shadow-md">
        <h2 class="text-2xl font-bold mb-6 text-center text-blue-600">Booking Summary & Khalti Payment</h2>

        <div class="mb-6 text-gray-800">
            <h3 class="text-xl font-semibold text-gray-700 mb-4">Booking Details</h3>
            <div class="grid grid-cols-2 gap-4">
                <?php if ($rental_type === 'short_term'): ?>
                    <div><strong>Company:</strong></div>
                    <div><?= htmlspecialchars($room['company_name'] ?? 'N/A') ?></div>
                <?php else: ?>
                    <div><strong>Owner:</strong></div>
                    <div><?= htmlspecialchars($room['owner_name'] ?? 'N/A') ?></div>
                <?php endif; ?>
                
                <div><strong>Room Type:</strong></div>
                <div><?= htmlspecialchars($room['room_type']) ?></div>

                <div><strong>Location:</strong></div>
                <div><?= htmlspecialchars($location) ?></div>

                <div><strong>Price:</strong></div>
                <div>NPR <?= number_format($price_per_night, 2) ?> <?= ($rental_type === 'short_term') ? 'per night' : '' ?></div>

                <?php if ($rental_type === 'short_term'): ?>
                    <div><strong>Check-in:</strong></div>
                    <div><?= htmlspecialchars(date('F j, Y', strtotime($check_in))) ?></div>

                    <div><strong>Check-out:</strong></div>
                    <div><?= htmlspecialchars(date('F j, Y', strtotime($check_out))) ?></div>

                    <div><strong>Total Nights:</strong></div>
                    <div><?= $nights ?></div>
                <?php endif; ?>

                <div><strong>Total Cost:</strong></div>
                <div class="font-semibold text-green-600">NPR <?= number_format($total_cost, 2) ?></div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow-inner">
            <div class="text-center mb-6">
                <img src="https://khalti.com/static/img/khalti-logo.049c69b5d803.svg" alt="Khalti" class="h-12 mx-auto">
                <h1 class="text-xl font-semibold mt-4">Payment via Khalti</h1>
            </div>

            <?php if (isset($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-4">
                    <label for="mobile" class="block text-gray-700 text-sm font-bold mb-2">Mobile Number</label>
                    <input type="text" id="mobile" name="mobile"
                           class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500"
                           placeholder="98XXXXXXXX" required
                           pattern="98[0-9]{8}" title="Enter a valid Nepali mobile number (98XXXXXXXX)">
                </div>

                <div class="mb-6">
                    <label for="mpin" class="block text-gray-700 text-sm font-bold mb-2">MPIN</label>
                    <input type="password" id="mpin" name="mpin"
                           class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500"
                           placeholder="Enter 6-digit MPIN" required
                           pattern="[0-9]{6}" title="Enter 6-digit MPIN">
                </div>

                <button type="submit" class="w-full khalti-purple text-white py-3 px-4 rounded-lg hover:bg-purple-700 font-semibold">
                    Confirm Payment of NPR <?= number_format($total_cost, 2) ?>
                </button>
            </form>

            <div class="mt-6 text-xs text-gray-500 text-center">
                <p>This is a simulated Khalti payment page for demonstration purposes only.</p>
                <p>No real payments will be processed.</p>
                <p class="mt-2 text-purple-600">Demo credentials: Mobile: 9800000000, MPIN: 111111</p>
            </div>
        </div>
    </div>
</body>
</html>