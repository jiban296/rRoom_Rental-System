<?php
session_start();
require_once '../database/config.php';

if (!isset($_GET['token']) || !isset($_GET['amount'])) {
    header("Location: payment_failed.php");
    exit;
}

$token = $_GET['token'];
$amount = $_GET['amount'] / 100; // Convert from paisa to rupees

// Khalti Test Credentials
$khalti_secret_key = "test_secret_key_979b9e5d0e984d5b8d6e9b0f5e8f8f9"; // Test secret key

$url = "https://a.khalti.com/api/v2/payment/verify/";

# Make the call to API.
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array('token' => $token, 'amount' => $amount * 100))); // Amount in paisa
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'Authorization: Key ' . $khalti_secret_key,
    'Content-Type: application/json',
));

$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$response = json_decode($response, true);

if ($httpcode == 200 && isset($response['state']['name']) && $response['state']['name'] == 'Completed') {
    // Payment successful
    // Save booking to database, send confirmation, etc.
    header("Location: payment_success.php");
    exit;
} else {
    // Payment failed
    header("Location: payment_failed.php");
    exit;
}
?>