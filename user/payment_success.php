<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../database/config.php';

if (!isset($_GET['booking_id'])) {
    header("Location: home.php");
    exit;
}

$booking_id = (int)$_GET['booking_id'];

// Fetch booking details with room and owner information
$stmt = $conn->prepare("
    SELECT b.*, 
           CASE 
               WHEN b.rental_type = 'regular' THEN r.rent_amount 
               WHEN b.rental_type = 'short_term' THEN s.rent_amount 
           END AS rent_amount,
           CASE 
               WHEN b.rental_type = 'regular' THEN r.room_type 
               WHEN b.rental_type = 'short_term' THEN s.room_type 
           END AS room_type,
           CASE 
               WHEN b.rental_type = 'regular' THEN r.rent_type 
               ELSE 'Per night' 
           END AS rent_type,
           o.name AS owner_name, o.contact AS owner_contact, o.email AS owner_email,
           l.city, l.state, l.district, l.street,
           b.rental_type,
           s.company_name AS short_term_company,
           CASE
               WHEN b.rental_type = 'regular' THEN r.id
               WHEN b.rental_type = 'short_term' THEN s.id
           END AS property_id
    FROM bookings b
    LEFT JOIN rooms r ON b.room_id = r.id AND b.rental_type = 'regular'
    LEFT JOIN short_term_rooms s ON b.short_term_room_id = s.id AND b.rental_type = 'short_term'
    LEFT JOIN owners o ON (r.owner_id = o.id OR s.owner_id = o.id)
    LEFT JOIN locations l ON (r.location_id = l.id OR s.location_id = l.id)
    WHERE b.id = ?
");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();

if (!$booking) {
    die("Booking not found.");
}

// Generate coupon code
$coupon_code = ($booking['rental_type'] === 'short_term' ? 'ST-' : 'RENT-') . strtoupper(substr(md5(uniqid()), 0, 8));

// For short-term rentals, we'll use current date + 1 day as default
// For regular rentals, we'll use current date + 1 month as default
if ($booking['rental_type'] === 'short_term') {
    $check_in = date('Y-m-d');
    $check_out = date('Y-m-d', strtotime('+1 day'));
} else {
    $check_in = date('Y-m-d');
    $check_out = date('Y-m-d', strtotime('+1 month'));
}

// Calculate amount based on rental type
$amount = $booking['rent_amount'];
if ($booking['rental_type'] === 'short_term') {
    $days = 1; // Default 1 day for short term
    $amount = $booking['rent_amount'] * $days;
}

// Insert coupon for both types
$coupon_stmt = $conn->prepare("
    INSERT INTO user_coupons 
    (user_id, booking_id, coupon_code, room_id, amount, created_at) 
    VALUES (?, ?, ?, ?, ?, NOW())
");
$room_id = ($booking['rental_type'] === 'regular') ? $booking['property_id'] : null;
$coupon_stmt->bind_param("iisid", 
    $booking['user_id'], $booking_id, $coupon_code, $room_id, $amount
);
$coupon_stmt->execute();
$coupon_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Success</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        .coupon {
            border: 2px dashed #4a5568;
            background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="container mx-auto py-12 px-4">
        <a href="home.php" class="text-blue-600 hover:underline mb-4 inline-block">
            <i class="fas fa-arrow-left"></i> Back to home
        </a>

        <div class="max-w-4xl mx-auto">
            <div class="bg-white p-8 rounded-lg shadow-lg mb-8 text-center">
                <svg class="w-16 h-16 text-green-500 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                <h1 class="text-3xl font-bold text-gray-800 mb-2">Payment Successful!</h1>
                <p class="text-gray-600 mb-6">Your booking has been confirmed. Below is your rental receipt.</p>
                
                <div class="flex justify-center space-x-4">
                    <a href="user_profile.php" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                        View in Profile
                    </a>
                    <button onclick="downloadCoupon()" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg">
                        Download receipt
                    </button>
                </div>
            </div>

            <!-- Printable Coupon -->
            <div id="coupon" class="coupon p-8 rounded-lg mb-8">
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">Room Rental receipt</h2>
                        <p class="text-gray-600">reciept Code: <span class="font-bold"><?= $coupon_code ?></span></p>
                        <?php if ($booking['rental_type'] === 'short_term' && !empty($booking['short_term_company'])): ?>
                            <p class="text-gray-600">Company: <span class="font-bold"><?= htmlspecialchars($booking['short_term_company']) ?></span></p>
                        <?php endif; ?>
                    </div>
                    <div class="text-right">
                        <p class="text-sm text-gray-500">Issued: <?= date('M d, Y') ?></p>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                    <div>
                        <h3 class="text-lg font-semibold mb-2 text-gray-700">Booking Details</h3>
                        <p><strong>Room Type:</strong> <?= ucfirst(str_replace('_', ' ', $booking['room_type'])) ?></p>
                        <p><strong>Rent Type:</strong> <?= ucfirst($booking['rent_type']) ?></p>
                        <?php if ($booking['rental_type'] === 'short_term'): ?>
                            <p><strong>Check-in:</strong> <?= date('M d, Y', strtotime($check_in)) ?></p>
                            <p><strong>Check-out:</strong> <?= date('M d, Y', strtotime($check_out)) ?></p>
                            <p><strong>Duration:</strong> <?= date_diff(new DateTime($check_in), new DateTime($check_out))->format('%a') ?> nights</p>
                        <?php else: ?>
                            <p><strong>Booking Date:</strong> <?= date('M d, Y', strtotime($booking['created_at'])) ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <h3 class="text-lg font-semibold mb-2 text-gray-700">Payment Details</h3>
                        <p><strong>Amount Paid:</strong> NPR <?= number_format($amount, 2) ?></p>
                        <p><strong>Payment Method:</strong> <?= ucfirst($booking['payment_method'] ?? 'Cash') ?></p>
                        <p><strong>Status:</strong> <span class="text-green-600 font-bold">Confirmed</span></p>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <?php if (!empty($booking['owner_name'])): ?>
                    <div>
                        <h3 class="text-lg font-semibold mb-2 text-gray-700">Owner Information</h3>
                        <p><strong>Name:</strong> <?= htmlspecialchars($booking['owner_name']) ?></p>
                        <p><strong>Contact:</strong> <?= htmlspecialchars($booking['owner_contact'] ?? 'N/A') ?></p>
                        <p><strong>Email:</strong> <?= htmlspecialchars($booking['owner_email'] ?? 'N/A') ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <div>
                        <h3 class="text-lg font-semibold mb-2 text-gray-700">Property Location</h3>
                        <p><?= htmlspecialchars($booking['street'] ?? 'N/A') ?></p>
                        <p><?= htmlspecialchars($booking['city'] ?? 'N/A') ?>, <?= htmlspecialchars($booking['district'] ?? 'N/A') ?></p>
                        <p><?= htmlspecialchars($booking['state'] ?? 'N/A') ?></p>
                    </div>
                </div>
                
                <div class="mt-8 pt-4 border-t border-gray-300 text-center">
                    <p class="text-sm text-gray-500">Present this receipt to the property owner when checking in.</p>
                    <p class="text-xs text-gray-400 mt-2">Booking ID: <?= $booking_id ?></p>
                </div>
            </div>
        </div>
    </div>

    <script>
    function downloadCoupon() {
        html2canvas(document.getElementById('coupon')).then(canvas => {
            const link = document.createElement('a');
            link.download = 'rental-coupon-<?= $coupon_code ?>.png';
            link.href = canvas.toDataURL('image/png');
            link.click();
        });
    }
    </script>
</body>
</html>