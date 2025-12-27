<?php
session_start();
require_once '../database/config.php';

if (!isset($_SESSION['booking'])) {
    header("Location: room_bookings.php");
    exit;
}

$booking = $_SESSION['booking'];
$room_id = $booking['room_id'];
$rental_type = $booking['rental_type'];

// Calculate total amount (same as in your original file)
$total_cost = 0;
if ($rental_type === 'short_term') {
    $checkin = new DateTime($booking['check_in']);
    $checkout = new DateTime($booking['check_out']);
    $interval = $checkin->diff($checkout);
    $nights = $interval->days;
    $price_per_night = $room['price'] ?? $room['rent_amount'] ?? 0;
    $total_cost = $price_per_night * $nights;
} else {
    $total_cost = $room['rent_amount'] ?? $room['price'] ?? 0;
}

// Esewa Test Credentials
$esewa_url = "https://rc-epay.esewa.com.np/api/epay/main/v2/form"; // Test URL
$merchant_code = "EPAYTEST"; // Test merchant code
$success_url = "http://yourdomain.com/payment_success.php"; // Change to your success URL
$failure_url = "http://yourdomain.com/payment_failed.php"; // Change to your failure URL

// Generate a unique transaction ID
$transaction_uuid = uniqid();

// Esewa requires amount in format "100.00"
$formatted_amount = number_format($total_cost, 2, '.', '');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pay with Esewa</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css">
</head>
<body class="bg-gray-100">
    <div class="max-w-md mx-auto mt-10 p-6 bg-white rounded-xl shadow-md">
        <h2 class="text-2xl font-bold text-gray-800 mb-4">Redirecting to Esewa...</h2>
        <p class="mb-4">You will be redirected to Esewa payment page to complete your payment of Rs. <?= $total_cost ?></p>
        
        <form id="esewaForm" action="<?= $esewa_url ?>" method="POST">
            <input type="hidden" id="amount" name="amount" value="<?= $formatted_amount ?>" required>
            <input type="hidden" id="tax_amount" name="tax_amount" value="0" required>
            <input type="hidden" id="total_amount" name="total_amount" value="<?= $formatted_amount ?>" required>
            <input type="hidden" id="transaction_uuid" name="transaction_uuid" value="<?= $transaction_uuid ?>" required>
            <input type="hidden" id="product_code" name="product_code" value="EPAYTEST" required>
            <input type="hidden" id="product_service_charge" name="product_service_charge" value="0" required>
            <input type="hidden" id="product_delivery_charge" name="product_delivery_charge" value="0" required>
            <input type="hidden" id="success_url" name="success_url" value="<?= $success_url ?>" required>
            <input type="hidden" id="failure_url" name="failure_url" value="<?= $failure_url ?>" required>
            <input type="hidden" id="signed_field_names" name="signed_field_names" value="total_amount,transaction_uuid,product_code" required>
            <input type="hidden" id="signature" name="signature" value="" required>
            
            <button type="submit" class="w-full bg-green-600 text-white py-2 px-4 rounded hover:bg-green-700">
                Proceed to Esewa Payment
            </button>
        </form>
        
        <p class="mt-4 text-sm text-gray-600">Using Esewa test environment. Merchant Code: EPAYTEST</p>
    </div>

    <script>
        // Auto-submit the form
        document.getElementById('esewaForm').submit();
    </script>
</body>
</html>