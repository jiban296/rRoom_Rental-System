<?php
session_start();

require_once '../database/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit;
}

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search and filter
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

$where = [];
if (!empty($search)) {
    $where[] = "(u.name LIKE '%$search%' OR o.name LIKE '%$search%' OR r.room_type LIKE '%$search%')";
}
if (!empty($status_filter)) {
    $where[] = "b.status = '$status_filter'";
}
if (!empty($date_from)) {
    $where[] = "b.check_in >= '$date_from'";
}
if (!empty($date_to)) {
    $where[] = "b.check_out <= '$date_to'";
}
$where_clause = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

// Get bookings
$query = "SELECT b.*, u.name as user_name, u.email as user_email, 
                 o.name as owner_name, r.room_type, r.rent_amount,
                 p.amount as payment_amount, p.status as payment_status, p.payment_method
          FROM bookings b
          JOIN users u ON b.user_id = u.id
          JOIN rooms r ON b.room_id = r.id
          JOIN owners o ON r.owner_id = o.id
          LEFT JOIN payments p ON b.id = p.booking_id
          $where_clause
          ORDER BY b.created_at DESC LIMIT $limit OFFSET $offset";
$bookings = $conn->query($query);

// Count total bookings for pagination
$count_query = "SELECT COUNT(*) FROM bookings b
                JOIN users u ON b.user_id = u.id
                JOIN rooms r ON b.room_id = r.id
                JOIN owners o ON r.owner_id = o.id
                $where_clause";
$total_bookings = $conn->query($count_query)->fetch_row()[0];
$total_pages = ceil($total_bookings / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
    <?php include 'admin_sidebar.php'; ?>

    <div class="content-area flex-1 overflow-auto">
        <?php include 'admin_header.php'; ?>
    
        <div class="p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold">Manage Bookings</h2>
            </div>

            <!-- Search and Filter -->
            <div class="bg-white rounded-lg shadow p-4 mb-6">
                <form method="GET" class="flex flex-wrap items-center gap-4">
                    <div class="flex-1">
                        <input type="text" name="search" placeholder="Search by user, owner or room type" 
                               value="<?= htmlspecialchars($search) ?>" 
                               class="w-full px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <select name="status" class="px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">All Status</option>
                            <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="confirmed" <?= $status_filter === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                            <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                        </select>
                    </div>
                    <div>
                        <input type="date" name="date_from" value="<?= $date_from ?>" 
                               class="px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500" 
                               placeholder="From Date">
                    </div>
                    <div>
                        <input type="date" name="date_to" value="<?= $date_to ?>" 
                               class="px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500" 
                               placeholder="To Date">
                    </div>
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        <i class="fas fa-filter mr-2"></i> Filter
                    </button>
                    <a href="manage_bookings.php" class="bg-gray-200 text-gray-800 px-4 py-2 rounded hover:bg-gray-300">
                        <i class="fas fa-sync-alt mr-2"></i> Reset
                    </a>
                </form>
            </div>

            <!-- Bookings Table -->
            <div class="rounded-lg shadow overflow-hidden">
                <table class="min-w-full divide-y divide-gray-300 bg-gray-100 text-base">
                    <thead class="bg-gray-200 text-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Booking ID</th>
                            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">User</th>
                            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Room Type</th>
                            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Owner</th>
                            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Dates</th>
                            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Amount</th>
                            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Payment Method</th>
                            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-300">
                        <?php while ($booking = $bookings->fetch_assoc()): ?>
                        <tr class="hover:bg-gray-200 transition">
                            <td class="px-6 py-4 whitespace-nowrap"><?= $booking['id'] ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="font-medium"><?= htmlspecialchars($booking['user_name']) ?></div>
                                <div class="text-gray-600"><?= htmlspecialchars($booking['user_email']) ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($booking['room_type']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($booking['owner_name']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-gray-700">
                                <div><?= date('M d, Y', strtotime($booking['check_in'])) ?></div>
                                <div>to</div>
                                <div><?= date('M d, Y', strtotime($booking['check_out'])) ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div>Rs. <?= number_format($booking['payment_amount'] ?? $booking['rent_amount']) ?></div>
                                <div class="text-sm <?= ($booking['payment_status'] ?? '') === 'completed' ? 'text-green-600' : 'text-red-600' ?>">
                                    <?= ucfirst($booking['payment_status'] ?? 'unpaid') ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?= $booking['payment_method'] ? ucfirst($booking['payment_method']) : 'N/A' ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <a href="view_booking.php?id=<?= $booking['id'] ?>" class="text-blue-600 hover:text-blue-900 mr-3"><i class="fas fa-eye"></i></a>
                                <?php if ($booking['status'] === 'pending'): ?>
                                    <a href="confirm_booking.php?id=<?= $booking['id'] ?>" class="text-green-600 hover:text-green-900 mr-3" title="Confirm Booking">
                                        <i class="fas fa-check"></i>
                                    </a>
                                    <a href="cancel_booking.php?id=<?= $booking['id'] ?>" class="text-red-600 hover:text-red-900 mr-3" title="Cancel Booking">
                                        <i class="fas fa-times"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="#" onclick="confirmDelete(<?= $booking['id'] ?>)" class="text-red-600 hover:text-red-900"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
                <div class="flex-1 flex justify-between sm:hidden">
                    <a href="manage_bookings.php?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&status=<?= $status_filter ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>" 
                       class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white <?= $page <= 1 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-gray-50' ?>">
                        Previous
                    </a>
                    <a href="manage_bookings.php?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&status=<?= $status_filter ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>" 
                       class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white <?= $page >= $total_pages ? 'opacity-50 cursor-not-allowed' : 'hover:bg-gray-50' ?>">
                        Next
                    </a>
                </div>
                <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm text-gray-700">
                            Showing <span class="font-medium"><?= ($offset + 1) ?></span> to <span class="font-medium"><?= min($offset + $limit, $total_bookings) ?></span> of <span class="font-medium"><?= $total_bookings ?></span> results
                        </p>
                    </div>
                    <div>
                        <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                            <a href="manage_bookings.php?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&status=<?= $status_filter ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>" 
                               class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 <?= $page <= 1 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-gray-50' ?>">
                                <span class="sr-only">Previous</span>
                                <i class="fas fa-chevron-left"></i>
                            </a>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="manage_bookings.php?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= $status_filter ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>" 
                                   class="<?= $i == $page ? 'z-10 bg-blue-50 border-blue-500 text-blue-600' : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50' ?> relative inline-flex items-center px-4 py-2 border text-sm font-medium">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>
                            
                            <a href="manage_bookings.php?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&status=<?= $status_filter ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>" 
                               class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 <?= $page >= $total_pages ? 'opacity-50 cursor-not-allowed' : 'hover:bg-gray-50' ?>">
                                <span class="sr-only">Next</span>
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function confirmDelete(bookingId) {
            if (confirm('Are you sure you want to delete this booking?')) {
                window.location.href = 'delete_booking.php?id=' + bookingId;
            }
        }
    </script>
</body>
</html>