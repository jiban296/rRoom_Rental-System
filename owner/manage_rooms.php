<?php
session_start();
require_once '../database/config.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'owner') {
    header("Location: owner_login.php");
    exit;
}

$owner_id = $_SESSION['user']['id'];

// Fetch regular rooms with first image and status
$stmt = $conn->prepare("
    SELECT r.id, r.title, r.room_type, r.rent_amount, r.rent_type, 
           l.city, l.municipality, l.district, l.state, r.rental_type, r.status,
           (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) AS image_path
    FROM rooms r 
    JOIN locations l ON r.location_id = l.id 
    WHERE r.owner_id = ?
    ORDER BY r.id DESC
");
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$regular_rooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch short term rooms with first image and status
$stmt = $conn->prepare("
    SELECT s.id, s.company_name AS title, s.room_type, s.rent_amount, '-' AS rent_type, 
           l.city, l.municipality, l.district, l.state, s.rental_type, s.status,
           (SELECT image_path FROM short_term_room_images WHERE short_term_room_id = s.id LIMIT 1) AS image_path
    FROM short_term_rooms s 
    JOIN locations l ON s.location_id = l.id 
    WHERE s.owner_id = ?
    ORDER BY s.id DESC
");
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$short_rooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Merge all rooms
$all_rooms = array_merge($regular_rooms, $short_rooms);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Rooms</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6">
<div class="max-w-7xl mx-auto bg-white p-8 rounded shadow-md">
    <h1 class="text-3xl font-bold mb-8">Your Rooms</h1>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 p-4 mb-6 rounded">
            <?= htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
        </div>
    <?php endif; ?>

    <?php if (empty($all_rooms)): ?>
        <div class="text-gray-600">You have not added any rooms yet.</div>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="min-w-full bg-white border border-gray-200 rounded-lg">
            <thead class="bg-gray-200 text-gray-700">
                <tr>
                    <th class="py-3 px-4 text-left">Image</th>
                    <th class="py-3 px-4 text-left">Title</th>
                    <th class="py-3 px-4 text-left">Type</th>
                    <th class="py-3 px-4 text-left">Rent</th>
                    <th class="py-3 px-4 text-left">Location</th>
                    <th class="py-3 px-4 text-left">Listing</th>
                    <th class="py-3 px-4 text-left">Status</th>
                    <th class="py-3 px-4 text-center">Actions</th>
                </tr>
            </thead>
            <tbody class="text-gray-600">
                <?php foreach ($all_rooms as $room): ?>
                <tr class="border-b hover:bg-gray-50 transition">
                    <td class="py-3 px-4">
                        <?php if (!empty($room['image_path'])): ?>
                            <img src="../uploads/<?= basename($room['image_path']) ?>" alt="Room Image" class="w-20 h-16 object-cover rounded">
                        <?php else: ?>
                            <div class="w-20 h-16 bg-gray-300 flex items-center justify-center text-gray-500 rounded">
                                N/A
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="py-3 px-4"><?= htmlspecialchars($room['title']) ?></td>
                    <td class="py-3 px-4 capitalize"><?= htmlspecialchars($room['room_type']) ?></td>
                    <td class="py-3 px-4">
                        Rs <?= htmlspecialchars($room['rent_amount']) ?>
                        <?php if ($room['rent_type'] !== '-'): ?>/ <?= htmlspecialchars($room['rent_type']) ?><?php endif; ?>
                    </td>
                    <td class="py-3 px-4">
                        <?= htmlspecialchars($room['city']) ?>, <?= htmlspecialchars($room['district']) ?>, <?= htmlspecialchars($room['state']) ?>
                    </td>
                    <td class="py-3 px-4 capitalize">
                        <?= htmlspecialchars($room['rental_type']) ?>
                    </td>
                    <td class="py-3 px-4">
                        <?php 
                        $status_color = '';
                        switch($room['status']) {
                            case 'approved':
                                $status_color = 'bg-green-100 text-green-800';
                                break;
                            case 'rejected':
                                $status_color = 'bg-red-100 text-red-800';
                                break;
                            default: // pending
                                $status_color = 'bg-yellow-100 text-yellow-800';
                        }
                        ?>
                        <span class="px-2 py-1 rounded-full text-xs font-medium <?= $status_color ?>">
                            <?= ucfirst($room['status']) ?>
                        </span>
                    </td>
                    <td class="py-3 px-4 text-center space-x-2">
                        <!-- Corrected Edit button -->
                        <a href="edit_room.php?id=<?= $room['id'] ?>&type=<?= $room['rental_type'] ?>"
                            class="inline-block bg-blue-600 hover:bg-blue-700 text-white px-4 py-1 rounded text-sm">
                            Edit
                        </a>

                        <form action="delete_room.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this room?');" class="inline">
                            <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
                            <input type="hidden" name="rental_type" value="<?= $room['rental_type'] ?>">
                            <button type="submit" class="inline-block bg-red-600 hover:bg-red-700 text-white px-4 py-1 rounded text-sm">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
