<?php
session_start();
include '../database/config.php';

// Handle payment method redirection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_gateway'])) {
    $method = $_POST['payment_gateway'];

    if ($method === 'Khalti') {
        header("Location: khalti_payment.php");
        exit;
    } elseif ($method === 'Esewa') {
        header("Location: esewa_payment.php");
        exit;
    } elseif ($method === 'Cash') {
        header("Location: cash_payment.php");
        exit;
    }
}

// Validate booking session
if (!isset($_SESSION['booking'])) {
    header("Location: home.php");
    exit;
}

$booking = $_SESSION['booking'];
$room_id = (int)($booking['room_id'] ?? 0);
$rental_type = $booking['rental_type'] ?? '';

// Fetch room details with owner/company information
if ($rental_type === 'short_term') {
    $stmt = $conn->prepare("SELECT s.*, l.city, l.state, l.district 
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
    echo "Room not found.";
    exit;
}

$location = implode(', ', array_filter([
    $room['city'] ?? '',
    $room['state'] ?? '',
    $room['district'] ?? ''
]));

$total_cost = 0;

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
    $total_cost = floatval($room['rent_amount'] ?? 0);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Payment Process</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen font-sans">
<div class="max-w-3xl mx-auto bg-white shadow-lg rounded-lg mt-10 p-8">

    <h1 class="text-2xl font-bold mb-6 text-center text-blue-600">Confirm Your Booking</h1>

    <div class="mb-8">
        <h2 class="text-xl font-semibold text-gray-700 mb-4 border-b pb-2">Room Details</h2>

        <?php if ($rental_type === 'short_term'): ?>
            <p><strong>Company Name:</strong> <?= htmlspecialchars($room['company_name'] ?? 'N/A') ?></p>
            <p><strong>Room Type:</strong> <?= htmlspecialchars($room['room_type'] ?? 'N/A') ?></p>
            <p><strong>Location:</strong> <?= htmlspecialchars($location) ?></p>
            <p><strong>Check-in:</strong> <?= htmlspecialchars(date('F j, Y', strtotime($check_in))) ?></p>
            <p><strong>Check-out:</strong> <?= htmlspecialchars(date('F j, Y', strtotime($check_out))) ?></p>
            <p><strong>Price Per Night:</strong> Rs. <?= number_format($room['rent_amount'], 2) ?></p>
            <p><strong>Total Nights:</strong> <?= $nights ?></p>
            <p><strong>Total Price:</strong> Rs. <?= number_format($total_cost, 2) ?></p>

        <?php else: ?>
            <p><strong>Owner Name:</strong> <?= htmlspecialchars($room['owner_name'] ?? 'N/A') ?></p>
            <p><strong>Room Type:</strong> <?= htmlspecialchars($room['room_type'] ?? 'N/A') ?></p>
            <p><strong>Location:</strong> <?= htmlspecialchars($location) ?></p>
            <p><strong>Rental Type:</strong> <?= htmlspecialchars(ucfirst($rental_type)) ?></p>
            <p><strong>Price:</strong> Rs. <?= number_format($total_cost, 2) ?></p>
        <?php endif; ?>
    </div>

    <!-- Payment Method Section -->
    <h2 class="text-xl font-semibold text-gray-800 mb-4">Select Payment Method</h2>

    <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <button type="submit" name="payment_gateway" value="Esewa"
                class="bg-white shadow-md p-6 rounded-lg hover:bg-green-50 border">
            <img src="https://esewa.com.np/common/images/esewa_logo.png" alt="Esewa" class="h-12 mx-auto mb-3" />
            <p class="text-center font-semibold text-green-700">Pay with Esewa</p>
        </button>

        <button type="submit" name="payment_gateway" value="Khalti"
                class="bg-white shadow-md p-6 rounded-lg hover:bg-purple-50 border">
            <img src="https://khalti.com/static/img/khalti-logo.049c69b5d803.svg" alt="Khalti" class="h-12 mx-auto mb-3" />
            <p class="text-center font-semibold text-purple-700">Pay with Khalti</p>
        </button>

        <button type="submit" name="payment_gateway" value="Cash"
                class="bg-white shadow-md p-6 rounded-lg hover:bg-gray-100 border">
            <img src="https://cdn-icons-png.flaticon.com/512/3144/3144456.png" alt="Cash" class="h-12 mx-auto mb-3" />
            <p class="text-center font-semibold text-gray-700">Pay with Cash</p>
        </button>
    </form>
</div>
</body>
</html>