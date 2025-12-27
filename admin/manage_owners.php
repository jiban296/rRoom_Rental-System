<?php
// manage_owners.php
session_start();
require_once '../database/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit;
}

// Handle owner deletion (delete owner + their properties)
if (isset($_GET['delete'])) {
    $owner_id = (int)$_GET['delete'];

    // Delete related rooms first (to avoid foreign key issues)
    $stmt_rooms = $conn->prepare("DELETE FROM rooms WHERE owner_id = ?");
    $stmt_rooms->bind_param("i", $owner_id);
    $stmt_rooms->execute();

    // Delete owner
    $stmt = $conn->prepare("DELETE FROM owners WHERE id = ?");
    $stmt->bind_param("i", $owner_id);
    if ($stmt->execute()) {
        $_SESSION['message'] = "Owner and their properties deleted successfully";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error deleting owner";
        $_SESSION['message_type'] = "error";
    }
    header("Location: manage_owners.php");
    exit;
}

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search and filter
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$verification_filter = isset($_GET['verification']) ? $_GET['verification'] : '';

$where = [];
if (!empty($search)) {
    $where[] = "(name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%')";
}
if (!empty($status_filter)) {
    $where[] = "status = '$status_filter'";
}
if (!empty($verification_filter)) {
    $where[] = "is_verified = " . ($verification_filter === 'verified' ? 1 : 0);
}
$where_clause = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

// Get owners
$query = "SELECT * FROM owners $where_clause ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$owners = $conn->query($query);

// Count total owners for pagination
$count_query = "SELECT COUNT(*) FROM owners $where_clause";
$total_owners = $conn->query($count_query)->fetch_row()[0];
$total_pages = ceil($total_owners / $limit);

// Get current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = "Manage Owners | Admin Panel";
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
        .sidebar { position: fixed; height: 100vh; overflow-y: auto; transition: all 0.3s; z-index: 50; }
        .content-area { margin-left: 16rem; width: calc(100% - 16rem); }
        .active-menu { background-color: #3B82F6; color: white; }
        .active-menu:hover { background-color: #2563EB; }
        @media (max-width: 768px) {
            .sidebar { margin-left: -16rem; }
            .sidebar.active { margin-left: 0; }
            .content-area { margin-left: 0; width: 100%; }
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex">
        <!-- Sidebar -->
        <?php include 'admin_sidebar.php'; ?>

        <!-- Main Content -->
        <div class="content-area flex-1 overflow-auto">
            <!-- Top Navigation -->
            <?php include 'admin_header.php'; ?>

            <main class="p-6">
                <!-- Message Display -->
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="mb-4 p-4 rounded <?= $_SESSION['message_type'] === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                        <?= $_SESSION['message'] ?>
                        <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
                    </div>
                <?php endif; ?>

                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold">Property Owners</h2>
                    <div>
                        <a href="add_owner.php" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            <i class="fas fa-plus mr-2"></i> Add New Owner
                        </a>
                    </div>
                </div>

                <!-- Search and Filter -->
                <div class="bg-white rounded-lg shadow p-4 mb-6">
                    <form method="GET" class="flex flex-wrap items-center gap-4">
                        <div class="flex-1">
                            <input type="text" name="search" placeholder="Search by name, email or phone" 
                                   value="<?= htmlspecialchars($search) ?>" 
                                   class="w-full px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <select name="status" class="px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">All Status</option>
                                <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        <div>
                            <select name="verification" class="px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">All Verification</option>
                                <option value="verified" <?= $verification_filter === 'verified' ? 'selected' : '' ?>>Verified</option>
                                <option value="unverified" <?= $verification_filter === 'unverified' ? 'selected' : '' ?>>Unverified</option>
                            </select>
                        </div>
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                            <i class="fas fa-filter mr-2"></i> Filter
                        </button>
                        <a href="manage_owners.php" class="bg-gray-200 text-gray-800 px-4 py-2 rounded hover:bg-gray-300">
                            <i class="fas fa-sync-alt mr-2"></i> Reset
                        </a>
                    </form>
                </div>

                <!-- Owners Table -->
                <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-black-700 uppercase">ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-black-700 uppercase">Owner</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-black-700 uppercase">Contact</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-black-700 uppercase">Properties</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-black-700 uppercase">Verification</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-black-700 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if ($owners && $owners->num_rows > 0): ?>
                                    <?php while ($owner = $owners->fetch_assoc()): 
                                        $prop_query = "SELECT COUNT(*) FROM rooms WHERE owner_id = " . (int)$owner['id'];
                                        $property_count = $conn->query($prop_query)->fetch_row()[0];
                                    ?>
                                    <tr>
                                        <td class="px-6 py-4 text-sm text-gray-900"><?= $owner['id'] ?></td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($owner['name']) ?></div>
                                            <div class="text-sm text-gray-500"><?= htmlspecialchars($owner['email']) ?></div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-500">
                                            <div><?= htmlspecialchars($owner['phone']) ?></div>
                                            <div><?= htmlspecialchars($owner['address']) ?></div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs">
                                                <?= $property_count ?> Properties
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            <?php if ($owner['is_verified']): ?>
                                                <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">
                                                    <i class="fas fa-check-circle mr-1"></i> Verified
                                                </span>
                                            <?php else: ?>
                                                <span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded-full text-xs">
                                                    <i class="fas fa-exclamation-circle mr-1"></i> Unverified
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm font-medium">
                                            <a href="view_owner.php?id=<?= $owner['id'] ?>" class="text-blue-600 hover:text-blue-900 mr-3" title="View"><i class="fas fa-eye"></i></a>
                                            <a href="edit_owner.php?id=<?= $owner['id'] ?>" class="text-yellow-600 hover:text-yellow-900 mr-3" title="Edit"><i class="fas fa-edit"></i></a>
                                            <?php if (!$owner['is_verified']): ?>
                                                <a href="verify_owner.php?id=<?= $owner['id'] ?>" class="text-green-600 hover:text-green-900 mr-3" title="Verify"><i class="fas fa-check"></i></a>
                                            <?php endif; ?>
                                            <a href="#" onclick="confirmDelete(<?= $owner['id'] ?>)" class="text-red-600 hover:text-red-900" title="Delete"><i class="fas fa-trash"></i></a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-4 text-center text-gray-500">No owners found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200">
                            <p class="text-sm text-gray-700">
                                Showing <span class="font-medium"><?= ($offset + 1) ?></span>
                                to <span class="font-medium"><?= min($offset + $limit, $total_owners) ?></span>
                                of <span class="font-medium"><?= $total_owners ?></span> results
                            </p>
                            <div>
                                <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <a href="manage_owners.php?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= $status_filter ?>&verification=<?= $verification_filter ?>" 
                                           class="<?= $i == $page ? 'z-10 bg-blue-50 border-blue-500 text-blue-600' : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50' ?> relative inline-flex items-center px-4 py-2 border text-sm font-medium">
                                            <?= $i ?>
                                        </a>
                                    <?php endfor; ?>
                                </nav>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <script>
        // Toggle sidebar on mobile
        const sidebarToggle = document.getElementById('sidebarToggle');
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function() {
                document.querySelector('.sidebar').classList.toggle('active');
            });
        }

        // Confirm delete
        function confirmDelete(ownerId) {
            if (confirm('Are you sure you want to delete this owner and all their properties?')) {
                window.location.href = 'manage_owners.php?delete=' + ownerId;
            }
        }
    </script>
</body>
</html>
