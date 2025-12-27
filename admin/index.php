<?php
// admin/index.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once '../database/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit;
}

// Get stats for dashboard
$stats = [];
$queries = [
    'total_users' => "SELECT COUNT(*) FROM users",
    'total_owners' => "SELECT COUNT(*) FROM owners",
    'total_bookings' => "SELECT COUNT(*) FROM bookings",
    'total_revenue' => "SELECT SUM(amount) FROM payments WHERE status='completed'",
    'pending_bookings' => "SELECT COUNT(*) FROM bookings WHERE status='pending'"
];

foreach ($queries as $key => $query) {
    $result = $conn->query($query);
    $stats[$key] = $result->fetch_row()[0];
}

// Get recent bookings
$recent_bookings = [];
$query = "SELECT b.*, u.name as user_name, u.email as user_email, 
          o.name as owner_name, r.room_type, r.rent_amount, 
          p.amount as payment_amount, p.status as payment_status, 
          p.payment_method
          FROM bookings b
          LEFT JOIN users u ON b.user_id = u.id
          LEFT JOIN rooms r ON b.room_id = r.id
          LEFT JOIN owners o ON r.owner_id = o.id
          LEFT JOIN payments p ON b.id = p.booking_id
          ORDER BY b.created_at DESC LIMIT 5";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $recent_bookings[] = $row;
}

// Get current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = "Admin Dashboard | Room Rental System";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .sidebar {
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: all 0.3s;
            z-index: 50;
        }
        .content-area {
            margin-left: 16rem;
            width: calc(100% - 16rem);
        }
        .active-menu {
            background-color: #3B82F6;
            color: white;
        }
        .active-menu:hover {
            background-color: #2563EB;
        }
        @media (max-width: 768px) {
            .sidebar {
                margin-left: -16rem;
            }
            .sidebar.active {
                margin-left: 0;
            }
            .content-area {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex">
        <!-- Include Sidebar -->
        <?php include 'admin_sidebar.php'; ?>

        <!-- Main Content -->
        <div class="content-area flex-1 overflow-auto">
            <!-- Top Navigation -->
            <?php include 'admin_header.php'; ?>

            <!-- Dashboard Content -->
            <main class="p-6">
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                                <i class="fas fa-users text-xl"></i>
                            </div>
                            <div>
                                <p class="text-gray-500">Total Users</p>
                                <h3 class="text-2xl font-bold"><?= $stats['total_users'] ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                                <i class="fas fa-user-tie text-xl"></i>
                            </div>
                            <div>
                                <p class="text-gray-500">Total Owners</p>
                                <h3 class="text-2xl font-bold"><?= $stats['total_owners'] ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-purple-100 text-purple-600 mr-4">
                                <i class="fas fa-calendar-check text-xl"></i>
                            </div>
                            <div>
                                <p class="text-gray-500">Total Bookings</p>
                                <h3 class="text-2xl font-bold"><?= $stats['total_bookings'] ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-yellow-100 text-yellow-600 mr-4">
                                <i class="fas fa-money-bill-wave text-xl"></i>
                            </div>
                            <div>
                                <p class="text-gray-500">Total Revenue</p>
                                <h3 class="text-2xl font-bold">Rs. <?= number_format($stats['total_revenue'] ?? 0) ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                    <!-- Bookings Chart -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h3 class="text-lg font-semibold mb-4">Bookings Overview</h3>
                        <canvas id="bookingsChart" height="250"></canvas>
                    </div>
                    
                    <!-- Revenue Chart -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h3 class="text-lg font-semibold mb-4">Revenue Overview</h3>
                        <canvas id="revenueChart" height="250"></canvas>
                    </div>
                </div>

                <!-- Recent Bookings -->
                <div class="rounded-lg shadow overflow-hidden mb-6">
                    <div class="p-6 border-b">
                        <h3 class="text-lg font-semibold">Recent Bookings</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-300 bg-gray-100 text-base">
                            <thead class="bg-gray-200 text-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Booking ID</th>
                                    <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">User</th>
                                    <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Room Type</th>
                                    <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Owner</th>
                                    <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Date</th>
                                    <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Amount</th>
                                    <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Payment Method</th>
                                    <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-300">
                                <?php foreach ($recent_bookings as $booking): ?>
                                <tr class="hover:bg-gray-200 transition">
                                    <td class="px-6 py-4 whitespace-nowrap">#<?= $booking['id'] ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="font-medium"><?= htmlspecialchars($booking['user_name'] ?? 'N/A') ?></div>
                                        <div class="text-gray-600"><?= htmlspecialchars($booking['user_email'] ?? 'N/A') ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($booking['room_type'] ?? 'N/A') ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($booking['owner_name'] ?? 'N/A') ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-gray-700">
                                        <?= date('M d, Y', strtotime($booking['created_at'])) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div>Rs. <?= number_format($booking['payment_amount'] ?? $booking['rent_amount'] ?? 0) ?></div>
                                        <div class="text-sm <?= ($booking['payment_status'] ?? '') === 'completed' ? 'text-green-600' : 'text-red-600' ?>">
                                            <?= ucfirst($booking['payment_status'] ?? 'unpaid') ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?= !empty($booking['payment_method']) ? ucfirst($booking['payment_method']) : 'N/A' ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                            <?= $booking['status'] === 'approved' ? 'bg-green-100 text-green-800' : 
                                               ($booking['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') ?>">
                                            <?= ucfirst($booking['status'] ?? 'unknown') ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4 border-t text-right">
                        <a href="manage_bookings.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">View All Bookings →</a>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        // Toggle sidebar on mobile
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.querySelector('.sidebar');
            const sidebarToggle = document.getElementById('sidebarToggle');
            
            if (window.innerWidth <= 768 && 
                !sidebar.contains(event.target) && 
                event.target !== sidebarToggle && 
                !sidebarToggle.contains(event.target)) {
                sidebar.classList.remove('active');
            }
        });

        // Bookings Chart
        const bookingsCtx = document.getElementById('bookingsChart').getContext('2d');
        const bookingsChart = new Chart(bookingsCtx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul'],
                datasets: [{
                    label: 'Bookings',
                    data: [12, 19, 15, 22, 18, 25, 30],
                    backgroundColor: 'rgba(59, 130, 246, 0.7)',
                    borderColor: 'rgba(59, 130, 246, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueChart = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul'],
                datasets: [{
                    label: 'Revenue (Rs.)',
                    data: [12000, 19000, 15000, 22000, 18000, 25000, 30000],
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderColor: 'rgba(16, 185, 129, 1)',
                    borderWidth: 2,
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>