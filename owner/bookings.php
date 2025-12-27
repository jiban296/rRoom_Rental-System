<?php
session_start();
require_once '../database/config.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'owner') {
    header("Location: owner_login.php");
    exit;
}

$owner_id = $_SESSION['user']['id'];
$stmt = $conn->prepare("SELECT b.*, r.room_type, r.rent_amount, r.rent_type 
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    WHERE r.owner_id = ?
    ORDER BY b.id DESC");
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Owner Bookings | Room Rental</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
<div class="container mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-6">All Bookings</h1>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <table class="min-w-full table-auto">
            <thead class="bg-gray-200">
                <tr>
                    <th class="px-4 py-2">Room</th>
                    <th class="px-4 py-2">Tenant</th>
                    <th class="px-4 py-2">Contact</th>
                    <th class="px-4 py-2">Details</th>
                    <th class="px-4 py-2">Payment</th>
                    <th class="px-4 py-2">Status</th>
                </tr>
            </thead>
            <tbody>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr class="border-t">
                    <td class="px-4 py-2">
                        <?= htmlspecialchars($row['room_type']) ?><br>
                        NPR <?= htmlspecialchars($row['rent_amount']) ?>/<?= htmlspecialchars($row['rent_type']) ?>
                    </td>
                    <td class="px-4 py-2"><?= htmlspecialchars($row['user_name']) ?></td>
                    <td class="px-4 py-2"><?= htmlspecialchars($row['user_phone']) ?><br><?= htmlspecialchars($row['user_email']) ?></td>
                    <td class="px-4 py-2  whitespace-pre-wrap"><?= nl2br(htmlspecialchars($row['additional_details'])) ?></td>
                    <td class="px-4 py-2 font-semibold"><?= htmlspecialchars($row['payment_method']) ?></td>
                    <td class="px-4 py-2 capitalize"><?= htmlspecialchars($row['status']) ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
