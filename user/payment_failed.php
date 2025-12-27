<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Failed</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css">
</head>
<body class="bg-gray-100">
    <div class="max-w-md mx-auto mt-10 p-6 bg-white rounded-xl shadow-md">
        <div class="text-center">
            <svg class="mx-auto h-12 w-12 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
            <h2 class="mt-3 text-2xl font-bold text-gray-800">Payment Failed</h2>
            <p class="mt-2 text-gray-600">We couldn't process your payment. Please try again.</p>
            
            <div class="mt-6">
                <a href="room_bookings.php" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    Try Again
                </a>
            </div>
        </div>
    </div>
</body>
</html>