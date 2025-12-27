<?php
// admin/transactions.php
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

// Handle transaction actions
if (isset($_GET['action'])) {
    $txn_id = (int)$_GET['id'];
    $action = $_GET['action'];
    
    switch ($action) {
        case 'mark_paid':
            $stmt = $conn->prepare("UPDATE payments SET status = 'completed' WHERE id = ?");
            $stmt->bind_param("i", $txn_id);
            if ($stmt->execute()) {
                $_SESSION['message'] = "Transaction marked as completed";
                $_SESSION['message_type'] = "success";
            }
            break;
            
        case 'refund':
            $stmt = $conn->prepare("UPDATE payments SET status = 'refunded' WHERE id = ?");
            $stmt->bind_param("i", $txn_id);
            if ($stmt->execute()) {
                $_SESSION['message'] = "Refund processed successfully";
                $_SESSION['message_type'] = "success";
            }
            break;
    }
    
    header("Location: transactions.php");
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
    $where[] = "(u.name LIKE '%$search%' OR o.name LIKE '%$search%' OR p.transaction_id LIKE '%$search%')";
}
if (!empty($status_filter)) {
    $where[] = "p.status = '$status_filter'";
}
if (!empty($date_from)) {
    $where[] = "p.created_at >= '$date_from'";
}
if (!empty($date_to)) {
    $where[] = "p.created_at <= '$date_to 23:59:59'";
}
$where_clause = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

// Get transactions with room_type instead of room_title
$query = "SELECT p.*, u.name as user_name, u.email as user_email,
                 o.name as owner_name, r.room_type,
                 DATE_FORMAT(p.created_at, '%M %d, %Y') as formatted_date
          FROM payments p
          JOIN bookings b ON p.booking_id = b.id
          JOIN users u ON b.user_id = u.id
          JOIN rooms r ON b.room_id = r.id
          JOIN owners o ON r.owner_id = o.id
          $where_clause
          ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset";
$transactions = $conn->query($query);

// Count total transactions for pagination
$count_query = "SELECT COUNT(*) FROM payments p
                JOIN bookings b ON p.booking_id = b.id
                JOIN users u ON b.user_id = u.id
                JOIN rooms r ON b.room_id = r.id
                JOIN owners o ON r.owner_id = o.id
                $where_clause";
$total_transactions = $conn->query($count_query)->fetch_row()[0];
$total_pages = ceil($total_transactions / $limit);

// Get summary stats
$stats_query = "SELECT 
                SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_revenue,
                SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as pending_revenue,
                SUM(CASE WHEN status = 'refunded' THEN amount ELSE 0 END) as refunded_amount,
                COUNT(*) as total_transactions
                FROM payments";
$stats = $conn->query($stats_query)->fetch_assoc();

// Get current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = "Transactions | Admin Panel";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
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
    <div class="flex">
        <!-- Include Sidebar -->
        <?php include 'admin_sidebar.php'; ?>

        <!-- Main Content -->
        <div class="content-area flex-1 overflow-auto">
            <!-- Top Navigation -->
            <header class="bg-white shadow-sm">
                <div class="flex justify-between items-center p-4">
                    <div class="flex items-center">
                        <button id="sidebarToggle" class="md:hidden mr-4 text-gray-600">
                            <i class="fas fa-bars"></i>
                        </button>
                        <h2 class="text-lg font-semibold">Payment Transactions</h2>
                    </div>
                    <div class="flex items-center space-x-4">
                        <div class="relative">
                            <i class="fas fa-bell text-gray-600"></i>
                            <span class="absolute -top-1 -right-1 bg-red-500 text-white rounded-full w-4 h-4 flex items-center justify-center text-xs">3</span>
                        </div>
                        <div class="flex items-center">
                            <img src="../assets/images/admin-avatar.jpg" alt="Admin" class="w-8 h-8 rounded-full mr-2">
                            <span class="text-sm font-medium">Admin</span>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Content -->
            <main class="p-6">
                <!-- Message Display -->
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="mb-4 p-4 rounded <?= $_SESSION['message_type'] === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                        <?= $_SESSION['message'] ?>
                        <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
                    </div>
                <?php endif; ?>

                <!-- Summary Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                                <i class="fas fa-money-bill-wave text-xl"></i>
                            </div>
                            <div>
                                <p class="text-gray-500">Total Revenue</p>
                                <h3 class="text-2xl font-bold">Rs. <?= number_format($stats['total_revenue'] ?? 0) ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-yellow-100 text-yellow-600 mr-4">
                                <i class="fas fa-clock text-xl"></i>
                            </div>
                            <div>
                                <p class="text-gray-500">Pending Payments</p>
                                <h3 class="text-2xl font-bold">Rs. <?= number_format($stats['pending_revenue'] ?? 0) ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-red-100 text-red-600 mr-4">
                                <i class="fas fa-undo text-xl"></i>
                            </div>
                            <div>
                                <p class="text-gray-500">Refunded Amount</p>
                                <h3 class="text-2xl font-bold">Rs. <?= number_format($stats['refunded_amount'] ?? 0) ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                                <i class="fas fa-exchange-alt text-xl"></i>
                            </div>
                            <div>
                                <p class="text-gray-500">Total Transactions</p>
                                <h3 class="text-2xl font-bold"><?= number_format($stats['total_transactions']) ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search and Filter -->
                <div class="bg-white rounded-lg shadow p-4 mb-6">
                    <form method="GET" class="flex flex-wrap items-center gap-4">
                        <div class="flex-1">
                            <input type="text" name="search" placeholder="Search by user, owner or transaction ID" 
                                   value="<?= htmlspecialchars($search) ?>" 
                                   class="w-full px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <select name="status" class="px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">All Status</option>
                                <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                                <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="failed" <?= $status_filter === 'failed' ? 'selected' : '' ?>>Failed</option>
                                <option value="refunded" <?= $status_filter === 'refunded' ? 'selected' : '' ?>>Refunded</option>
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
                        <a href="transactions.php" class="bg-gray-200 text-gray-800 px-4 py-2 rounded hover:bg-gray-300">
                            <i class="fas fa-sync-alt mr-2"></i> Reset
                        </a>
                    </form>
                </div>

                <!-- Transactions Table -->
                <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Txn ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Room/Owner</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Method</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if ($transactions && $transactions->num_rows > 0): ?>
                                    <?php while ($txn = $transactions->fetch_assoc()): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <span title="<?= $txn['transaction_id'] ?>">
                                                <?= substr($txn['transaction_id'], 0, 8) ?>...
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($txn['user_name']) ?></div>
                                            <div class="text-sm text-gray-500"><?= htmlspecialchars($txn['user_email']) ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-900">
                                                <?= 
                                                    // Format the room type for better display
                                                    ucwords(str_replace('_', ' ', $txn['room_type']))
                                                ?>
                                            </div>
                                            <div class="text-sm text-gray-500"><?= htmlspecialchars($txn['owner_name']) ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            Rs. <?= number_format($txn['amount']) ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <?= ucfirst($txn['payment_method']) ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                <?= $txn['status'] === 'completed' ? 'bg-green-100 text-green-800' : 
                                                   ($txn['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') ?>">
                                                <?= ucfirst($txn['status']) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?= $txn['formatted_date'] ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <a href="view_transaction.php?id=<?= $txn['id'] ?>" class="text-blue-600 hover:text-blue-900 mr-3" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if ($txn['status'] === 'pending'): ?>
                                                <a href="transactions.php?action=mark_paid&id=<?= $txn['id'] ?>" 
                                                   onclick="return confirm('Mark this transaction as completed?')"
                                                   class="text-green-600 hover:text-green-900 mr-3" title="Mark as Paid">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($txn['status'] === 'completed'): ?>
                                                <a href="transactions.php?action=refund&id=<?= $txn['id'] ?>" 
                                                   onclick="return confirm('Process refund for this transaction?')"
                                                   class="text-red-600 hover:text-red-900 mr-3" title="Process Refund">
                                                    <i class="fas fa-undo"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="px-6 py-4 text-center text-gray-500">No transactions found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <div class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
                        <div class="flex-1 flex justify-between sm:hidden">
                            <a href="transactions.php?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&status=<?= $status_filter ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>" 
                               class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white <?= $page <= 1 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-gray-50' ?>">
                                Previous
                            </a>
                            <a href="transactions.php?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&status=<?= $status_filter ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>" 
                               class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white <?= $page >= $total_pages ? 'opacity-50 cursor-not-allowed' : 'hover:bg-gray-50' ?>">
                                Next
                            </a>
                        </div>
                        <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm text-gray-700">
                                    Showing <span class="font-medium"><?= ($offset + 1) ?></span> to <span class="font-medium"><?= min($offset + $limit, $total_transactions) ?></span> of <span class="font-medium"><?= $total_transactions ?></span> results
                                </p>
                            </div>
                            <div>
                                <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                                    <a href="transactions.php?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&status=<?= $status_filter ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>" 
                                       class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 <?= $page <= 1 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-gray-50' ?>">
                                        <span class="sr-only">Previous</span>
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                    
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <a href="transactions.php?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= $status_filter ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>" 
                                           class="<?= $i == $page ? 'z-10 bg-blue-50 border-blue-500 text-blue-600' : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50' ?> relative inline-flex items-center px-4 py-2 border text-sm font-medium">
                                            <?= $i ?>
                                        </a>
                                    <?php endfor; ?>
                                    
                                    <a href="transactions.php?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&status=<?= $status_filter ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>" 
                                       class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 <?= $page >= $total_pages ? 'opacity-50 cursor-not-allowed' : 'hover:bg-gray-50' ?>">
                                        <span class="sr-only">Next</span>
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </nav>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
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
    </script>
</body>
</html>