<?php
// owner_dashboard.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Check if user is logged in as owner
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'owner') {
    header("Location: owner_login.php");
    exit;
}

$owner_id = $_SESSION['user']['id'];
$owner_name = htmlspecialchars($_SESSION['user']['name'] ?? 'Owner');

// Database configuration - replace these with your actual database credentials
$db_host = "localhost"; // Your database host
$db_user = "root";      // Your database username
$db_pass = "root";      // Your database password
$db_name = "RoomRental"; // Your database name

// Database connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Function to safely execute queries
function executeQuery($conn, $query) {
    $result = mysqli_query($conn, $query);
    if (!$result) {
        die("Query failed: " . mysqli_error($conn));
    }
    return $result;
}

// Get all stats in one go to avoid multiple queries
$query = "SELECT 
            (SELECT COUNT(*) FROM rooms WHERE owner_id = '$owner_id') as total_rooms,
            (SELECT COUNT(*) FROM bookings b JOIN rooms r ON b.room_id = r.id WHERE r.owner_id = '$owner_id' AND b.status = 'approved') as active_bookings,
            (SELECT SUM(r.rent_amount) FROM bookings b JOIN rooms r ON b.room_id = r.id WHERE r.owner_id = '$owner_id' AND b.status = 'approved' AND b.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) as monthly_revenue,
            (SELECT COUNT(*) FROM bookings b JOIN rooms r ON b.room_id = r.id WHERE r.owner_id = '$owner_id' AND b.status = 'pending') as pending_bookings";

$result = executeQuery($conn, $query);
$stats = mysqli_fetch_assoc($result);

// Recent bookings (last 5)
$query = "SELECT b.*, r.title as room_name, 
          (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) as thumbnail
          FROM bookings b 
          JOIN rooms r ON b.room_id = r.id 
          WHERE r.owner_id = '$owner_id' 
          ORDER BY b.created_at DESC LIMIT 5";
$result = executeQuery($conn, $query);
$recent_bookings = [];
while ($row = mysqli_fetch_assoc($result)) {
    $recent_bookings[] = $row;
}

// Popular rooms (by bookings)
$query = "SELECT r.id, r.title as room_name, 
          (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) as thumbnail,
          COUNT(b.id) as booking_count
          FROM rooms r
          LEFT JOIN bookings b ON r.id = b.room_id
          WHERE r.owner_id = '$owner_id'
          GROUP BY r.id
          ORDER BY booking_count DESC
          LIMIT 3";
$result = executeQuery($conn, $query);
$popular_rooms = [];
while ($row = mysqli_fetch_assoc($result)) {
    $popular_rooms[] = $row;
}

// Close connection after all queries are done
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="container mx-auto px-4 py-6">
        <!-- Header Section -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">Dashboard Overview</h1>
                <p class="text-gray-600">Welcome back, <?= htmlspecialchars($owner_name ?? 'Owner') ?></p>
            </div>
            <div class="flex items-center gap-4">
                <div class="text-sm text-gray-500 bg-white px-4 py-2 rounded-lg shadow-sm">
                    <?= date('l, F j, Y') ?>
                </div>
            </div> 
        </div>

        <!-- Stats Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Rooms -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden transition-transform hover:scale-[1.02]">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500">Total Rooms</p>
                            <h3 class="text-2xl font-bold mt-1"><?= htmlspecialchars($stats['total_rooms'] ?? 0) ?></h3>
                        </div>
                        <div class="p-3 rounded-full bg-indigo-50 text-indigo-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-4">
                        <a href="#" data-page="manage_rooms" class="text-indigo-600 hover:text-indigo-800 text-sm font-medium flex items-center gap-1">
                            View all rooms
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Active Bookings -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden transition-transform hover:scale-[1.02]">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500">Active Bookings</p>
                            <h3 class="text-2xl font-bold mt-1"><?= htmlspecialchars($stats['active_bookings'] ?? 0) ?></h3>
                        </div>
                        <div class="p-3 rounded-full bg-green-50 text-green-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-4">
                        <a href="#" data-page="bookings" class="text-green-600 hover:text-green-800 text-sm font-medium flex items-center gap-1">
                            Manage bookings
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Monthly Revenue -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden transition-transform hover:scale-[1.02]">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500"> Revenue</p>
                            <h3 class="text-2xl font-bold mt-1">NPR: <?= number_format($stats['monthly_revenue'] ?? 0, 2) ?></h3>
                        </div>
                        <div class="p-3 rounded-full bg-blue-50 text-blue-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pending Bookings -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden transition-transform hover:scale-[1.02]">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500">Pending Bookings</p>
                            <h3 class="text-2xl font-bold mt-1"><?= htmlspecialchars($stats['pending_bookings'] ?? 0) ?></h3>
                        </div>
                        <div class="p-3 rounded-full bg-yellow-50 text-yellow-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-4">
                        <a href="#" data-page="bookings" class="text-yellow-600 hover:text-yellow-800 text-sm font-medium flex items-center gap-1">
                            Review pending
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Bookings & Popular Rooms -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Recent Bookings -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Recent Bookings</h3>
                    <a href="#" data-page="bookings" class="text-sm text-blue-600 hover:text-blue-800">View All</a>
                </div>
                <div class="space-y-4">
                    <?php if (!empty($recent_bookings)): ?>
                        <?php foreach ($recent_bookings as $booking): ?>
                            <div class="flex items-center justify-between p-3 hover:bg-gray-50 rounded-lg transition">
                                <div class="flex items-center gap-3">
                                    <?php if (!empty($booking['thumbnail'])): ?>
                                        <img src="../uploads/<?= htmlspecialchars($booking['thumbnail'] ?? '') ?>" alt="<?= htmlspecialchars($booking['room_name'] ?? 'Room') ?>" class="w-12 h-12 rounded-md object-cover">
                                    <?php else: ?>
                                        <div class="w-12 h-12 rounded-md bg-gray-200 flex items-center justify-center">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                            </svg>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <h4 class="font-medium text-gray-800"><?= htmlspecialchars($booking['room_name'] ?? 'Room') ?></h4>
                                        <p class="text-sm text-gray-500">
                                            <?= date('M j, Y', strtotime($booking['created_at'] ?? 'now')) ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm"><?= htmlspecialchars($booking['user_name'] ?? 'Guest') ?></p>
                                    <span class="text-xs px-2 py-1 rounded-full 
                                        <?= ($booking['status'] ?? '') === 'approved' ? 'bg-green-100 text-green-800' : 
                                           (($booking['status'] ?? '') === 'pending' ? 'bg-yellow-100 text-yellow-800' : 
                                           (($booking['status'] ?? '') === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800')) ?>">
                                        <?= ucfirst($booking['status'] ?? 'unknown') ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-8 text-gray-500">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <p class="mt-2">No recent bookings found</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Popular Rooms -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Most Popular Rooms</h3>
                    <a href="#" data-page="manage_rooms" class="text-sm text-blue-600 hover:text-blue-800">Manage Rooms</a>
                </div>
                <div class="space-y-4">
                    <?php if (!empty($popular_rooms)): ?>
                        <?php foreach ($popular_rooms as $room): ?>
                            <div class="flex items-center justify-between p-3 hover:bg-gray-50 rounded-lg transition">
                                <div class="flex items-center gap-3">
                                    <?php if (!empty($room['thumbnail'])): ?>
                                        <img src="../uploads/<?= htmlspecialchars($room['thumbnail'] ?? '') ?>" alt="<?= htmlspecialchars($room['room_name'] ?? 'Room') ?>" class="w-12 h-12 rounded-md object-cover">
                                    <?php else: ?>
                                        <div class="w-12 h-12 rounded-md bg-gray-200 flex items-center justify-center">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                            </svg>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <h4 class="font-medium text-gray-800"><?= htmlspecialchars($room['room_name'] ?? 'Room') ?></h4>
                                        <p class="text-sm text-gray-500">
                                            <?= htmlspecialchars($room['booking_count'] ?? 0) ?> bookings
                                        </p>
                                    </div>
                                </div>
                                <div>
                                    <a href="#" data-page="edit_room" data-room-id="<?= htmlspecialchars($room['id'] ?? '') ?>" class="text-sm text-blue-600 hover:text-blue-800 flex items-center gap-1">
                                        Edit
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-8 text-gray-500">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                            <p class="mt-2">No room data available</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Handle navigation links
        document.querySelectorAll('[data-page]').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const page = this.getAttribute('data-page');
                const roomId = this.getAttribute('data-room-id');
                
                if (page === 'edit_room' && roomId) {
                    window.location.href = `edit_room.php?id=${roomId}`;
                } else {
                    window.location.href = `${page}.php`;
                }
            });
        });
    });
    </script>
</body>
</html>