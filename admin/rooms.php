<?php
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

// Handle room verification
if (isset($_POST['verify_room'])) {
    $room_id = (int)$_POST['room_id'];
    $room_type = $_POST['room_type'];

    if ($room_type === 'regular') {
        $query = "UPDATE rooms SET is_verified = TRUE, status = 'approved' WHERE id = ?";
    } else {
        $query = "UPDATE short_term_rooms SET is_verified = TRUE, status = 'approved' WHERE id = ?";
    }

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $room_id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Room verified successfully";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error verifying room";
        $_SESSION['message_type'] = "error";
    }

    header("Location: rooms.php");
    exit;
}


// Handle room rejection
if (isset($_POST['reject_room'])) {
    $room_id = (int)$_POST['room_id'];
    $room_type = $_POST['room_type'];

    try {
        $conn->begin_transaction();

        if ($room_type === 'regular') {
            $query = "UPDATE rooms SET is_verified = FALSE, status = 'rejected' WHERE id = ?";
        } else {
            $query = "UPDATE short_term_rooms SET is_verified = FALSE, status = 'rejected' WHERE id = ?";
        }

        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $room_id);
        $stmt->execute();

        $conn->commit();

        $_SESSION['message'] = "Room rejected successfully";
        $_SESSION['message_type'] = "success";
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['message'] = "Error rejecting room: " . $e->getMessage();
        $_SESSION['message_type'] = "error";
    }

    header("Location: rooms.php");
    exit;
}


// Handle room deletion
if (isset($_POST['delete_room'])) {
    $room_id = (int)$_POST['room_id'];
    $room_type = $_POST['room_type'];
    
    try {
        $conn->begin_transaction();
        
        if ($room_type === 'regular') {
            // First delete dependent records
            $conn->query("DELETE FROM room_images WHERE room_id = $room_id");
            $conn->query("DELETE FROM room_amenities WHERE room_id = $room_id");
            $conn->query("DELETE FROM bookings WHERE room_id = $room_id AND room_type = 'regular'");
            
            // Then delete the room
            $query = "DELETE FROM rooms WHERE id = ?";
        } else {
            // First delete dependent records for short-term rooms
            $conn->query("DELETE FROM short_term_room_images WHERE short_term_room_id = $room_id");
            $conn->query("DELETE FROM short_term_room_amenities WHERE short_term_room_id = $room_id");
            $conn->query("DELETE FROM bookings WHERE room_id = $room_id AND room_type = 'short_term'");
            
            // Then delete the room
            $query = "DELETE FROM short_term_rooms WHERE id = ?";
        }
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $room_id);
        $stmt->execute();
        
        $conn->commit();
        
        $_SESSION['message'] = "Room deleted successfully";
        $_SESSION['message_type'] = "success";
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['message'] = "Error deleting room: " . $e->getMessage();
        $_SESSION['message_type'] = "error";
    }
    
    header("Location: rooms.php");
    exit;
}

// Get filter parameters
$filter_type = isset($_GET['type']) ? $_GET['type'] : 'all';
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';
$owner_filter = isset($_GET['owner_id']) ? (int)$_GET['owner_id'] : null;

// Fetch all rooms based on filters
$regular_rooms = [];
$short_term_rooms = [];

// Build query for regular rooms
if ($filter_type === 'all' || $filter_type === 'regular') {
    $regular_query = "SELECT r.*, l.city, l.street, o.name as owner_name, o.email as owner_email 
                     FROM rooms r 
                     LEFT JOIN locations l ON r.location_id = l.id
                     LEFT JOIN owners o ON r.owner_id = o.id
                     WHERE 1=1";
    
    if ($filter_status === 'verified') {
        $regular_query .= " AND r.is_verified = TRUE";
    } elseif ($filter_status === 'pending') {
        $regular_query .= " AND r.is_verified = FALSE";
    }
    
    if ($owner_filter) {
        $regular_query .= " AND r.owner_id = ?";
    }
    
    $stmt = $conn->prepare($regular_query);
    if ($owner_filter) {
        $stmt->bind_param("i", $owner_filter);
    }
    $stmt->execute();
    $regular_rooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Build query for short-term rooms
if ($filter_type === 'all' || $filter_type === 'short_term') {
    $short_term_query = "SELECT s.*, l.city, l.street, o.name as owner_name, o.email as owner_email 
                        FROM short_term_rooms s 
                        LEFT JOIN locations l ON s.location_id = l.id
                        LEFT JOIN owners o ON s.owner_id = o.id
                        WHERE 1=1";
    
    if ($filter_status === 'verified') {
        $short_term_query .= " AND s.is_verified = TRUE";
    } elseif ($filter_status === 'pending') {
        $short_term_query .= " AND s.is_verified = FALSE";
    }
    
    if ($owner_filter) {
        $short_term_query .= " AND s.owner_id = ?";
    }
    
    $stmt = $conn->prepare($short_term_query);
    if ($owner_filter) {
        $stmt->bind_param("i", $owner_filter);
    }
    $stmt->execute();
    $short_term_rooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Count statistics
$total_rooms = count($regular_rooms) + count($short_term_rooms);
$verified_rooms = 0;
$pending_rooms = 0;

foreach ($regular_rooms as $room) {
    $room['is_verified'] ? $verified_rooms++ : $pending_rooms++;
}

foreach ($short_term_rooms as $room) {
    $room['is_verified'] ? $verified_rooms++ : $pending_rooms++;
}

$current_page = basename($_SERVER['PHP_SELF']);
$page_title = "Room Management | Admin Panel";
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
        .property-card {
            transition: transform 0.3s;
        }
        .property-card:hover {
            transform: translateY(-5px);
        }
        .verification-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .verified-badge {
            background-color: rgba(16, 185, 129, 0.9);
            color: white;
        }
        .pending-badge {
            background-color: rgba(245, 158, 11, 0.9);
            color: white;
        }
        .rejected-badge {
            background-color: rgba(239, 68, 68, 0.9);
            color: white;
        }
        .filter-active {
            background-color: #3B82F6;
            color: white;
        }
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .action-btn {
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.875rem;
            display: inline-flex;
            align-items: center;
        }

.bookings-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

.bookings-table th,
.bookings-table td {
    border: 1px solid #ddd;
    padding: 10px;
    text-align: center;
}

.bookings-table th {
    background-color: #333;
    color: white;
}

.status.pending {
    color: orange;
}

.status.approved {
    color: green;
    font-weight: bold;
}

.status.rejected {
    color: red;
    font-weight: bold;
}

.action-form {
    display: inline-block;
    margin-right: 5px;
}

.approve-btn,
.reject-btn {
    padding: 5px 10px;
    border: none;
    border-radius: 4px;
    color: white;
    cursor: pointer;
}

.approve-btn {
    background-color: green;
}

.reject-btn {
    background-color: red;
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

            <!-- Main Content -->
            <main class="p-6">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold">Room Management</h1>
                    <div class="flex items-center space-x-2">
                        <a href="view_owner.php?id=<?= $owner_filter ?>" class="inline-flex items-center px-3 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 <?= $owner_filter ? '' : 'hidden' ?>">
                            <i class="fas fa-user mr-1"></i> View Owner
                        </a>
                    </div>
                </div>

                <!-- Filters -->
                <div class="bg-white rounded-lg shadow p-4 mb-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- Room Type Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Room Type</label>
                            <div class="flex space-x-1">
                                <a href="?<?= http_build_query(array_merge($_GET, ['type' => 'all'])) ?>" 
                                   class="px-3 py-1 rounded <?= $filter_type === 'all' ? 'filter-active' : 'bg-gray-200 hover:bg-gray-300' ?>">
                                    All
                                </a>
                                <a href="?<?= http_build_query(array_merge($_GET, ['type' => 'regular'])) ?>" 
                                   class="px-3 py-1 rounded <?= $filter_type === 'regular' ? 'filter-active' : 'bg-gray-200 hover:bg-gray-300' ?>">
                                    Regular
                                </a>
                                <a href="?<?= http_build_query(array_merge($_GET, ['type' => 'short_term'])) ?>" 
                                   class="px-3 py-1 rounded <?= $filter_type === 'short_term' ? 'filter-active' : 'bg-gray-200 hover:bg-gray-300' ?>">
                                    Short-term
                                </a>
                            </div>
                        </div>
                        
                        <!-- Status Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Verification Status</label>
                            <div class="flex space-x-1">
                                <a href="?<?= http_build_query(array_merge($_GET, ['status' => 'all'])) ?>" 
                                   class="px-3 py-1 rounded <?= $filter_status === 'all' ? 'filter-active' : 'bg-gray-200 hover:bg-gray-300' ?>">
                                    All
                                </a>
                                <a href="?<?= http_build_query(array_merge($_GET, ['status' => 'verified'])) ?>" 
                                   class="px-3 py-1 rounded <?= $filter_status === 'verified' ? 'filter-active' : 'bg-gray-200 hover:bg-gray-300' ?>">
                                    Verified
                                </a>
                                <a href="?<?= http_build_query(array_merge($_GET, ['status' => 'pending'])) ?>" 
                                   class="px-3 py-1 rounded <?= $filter_status === 'pending' ? 'filter-active' : 'bg-gray-200 hover:bg-gray-300' ?>">
                                    Pending
                                </a>
                            </div>
                        </div>
                        
                        <!-- Stats -->
                        <div class="bg-gray-50 p-3 rounded">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Total Rooms:</span>
                                <span class="font-bold"><?= $total_rooms ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Verified:</span>
                                <span class="font-bold text-green-600"><?= $verified_rooms ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Pending:</span>
                                <span class="font-bold text-yellow-600"><?= $pending_rooms ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Rooms List -->
                <div class="bg-white rounded-lg shadow p-6">
                    <?php if ($total_rooms > 0): ?>
                        <!-- Regular Rooms -->
                        <?php if (count($regular_rooms) > 0): ?>
                            <h3 class="text-lg font-semibold mb-4">Regular Rental Rooms</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                                <?php foreach ($regular_rooms as $room): ?>
                                    <?php
                                    // Get room images
                                    $images_query = "SELECT * FROM room_images WHERE room_id = ? LIMIT 1";
                                    $stmt = $conn->prepare($images_query);
                                    $stmt->bind_param("i", $room['id']);
                                    $stmt->execute();
                                    $image = $stmt->get_result()->fetch_assoc();
                                    
                                    // Determine badge class
                                    $badge_class = $room['is_verified'] ? 'verified-badge' : 'pending-badge';
                                    $badge_text = $room['is_verified'] ? 'Verified' : 'Pending';
                                    ?>
                                    
                                    <div class="property-card bg-white rounded-lg shadow overflow-hidden relative border border-gray-200">
                                        <?php if ($image): ?>
                                            <img src="<?= htmlspecialchars($image['image_path']) ?>" alt="Room Image" class="w-full h-48 object-cover">
                                        <?php else: ?>
                                            <div class="w-full h-48 bg-gray-200 flex items-center justify-center">
                                                <i class="fas fa-home text-4xl text-gray-400"></i>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <span class="verification-badge <?= $badge_class ?>">
                                            <?= $badge_text ?>
                                        </span>
                                        
                                        <div class="p-4">
                                            <h4 class="font-bold text-lg truncate"><?= htmlspecialchars($room['title']) ?></h4>
                                            <p class="text-gray-600 mb-2 truncate">
                                                <i class="fas fa-map-marker-alt mr-1"></i>
                                                <?= htmlspecialchars($room['street']) ?>, <?= htmlspecialchars($room['city']) ?>
                                            </p>
                                            <div class="flex justify-between items-center mb-2">
                                                <span class="font-bold text-blue-600">Rs. <?= number_format($room['rent_amount']) ?></span>
                                                <span class="text-sm bg-gray-100 px-2 py-1 rounded">
                                                    <?= ucfirst($room['room_type']) ?>
                                                </span>
                                            </div>
                                            
                                            <div class="mt-2 text-sm text-gray-600">
                                                <p><i class="fas fa-user mr-1"></i> <?= htmlspecialchars($room['owner_name']) ?></p>
                                                <p class="truncate"><i class="fas fa-envelope mr-1"></i> <?= htmlspecialchars($room['owner_email']) ?></p>
                                            </div>
                                            
                                            <div class="mt-4 flex justify-between items-center action-buttons">
                                               <a href="./view_room.php?id=<?= $room['id'] ?>&type=regular" class="action-btn bg-blue-100 text-blue-800 hover:bg-blue-200">
                                                <i class="fas fa-external-link-alt mr-1"></i> View
                                                    </a>
                                                </a>
                                                
                                                <div class="flex space-x-2">
                                                    <?php if (!$room['is_verified']): ?>
                                                        <form method="POST" class="inline">
                                                            <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
                                                            <input type="hidden" name="room_type" value="regular">
                                                            <button type="submit" name="verify_room" class="action-btn bg-green-100 text-green-800 hover:bg-green-200">
                                                                <i class="fas fa-check mr-1"></i> Verify
                                                            </button>
                                                        </form>
                                                        
                                                        <button onclick="openRejectModal('regular', <?= $room['id'] ?>)" class="action-btn bg-red-100 text-red-800 hover:bg-red-200">
                                                            <i class="fas fa-times mr-1"></i> Reject
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this room? This action cannot be undone.');">
                                                        <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
                                                        <input type="hidden" name="room_type" value="regular">
                                                        <button type="submit" name="delete_room" class="action-btn bg-red-100 text-red-800 hover:bg-red-200">
                                                            <i class="fas fa-trash mr-1"></i> Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Short-term Rooms -->
                        <?php if (count($short_term_rooms) > 0): ?>
                            <h3 class="text-lg font-semibold mb-4">Short-term Rental Rooms</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                <?php foreach ($short_term_rooms as $room): ?>
                                    <?php
                                    // Get room images
                                    $images_query = "SELECT * FROM short_term_room_images WHERE short_term_room_id = ? LIMIT 1";
                                    $stmt = $conn->prepare($images_query);
                                    $stmt->bind_param("i", $room['id']);
                                    $stmt->execute();
                                    $image = $stmt->get_result()->fetch_assoc();
                                    
                                    // Determine badge class
                                    $badge_class = $room['is_verified'] ? 'verified-badge' : 'pending-badge';
                                    $badge_text = $room['is_verified'] ? 'Verified' : 'Pending';
                                    ?>
                                    
                                    <div class="property-card bg-white rounded-lg shadow overflow-hidden relative border border-gray-200">
                                        <?php if ($image): ?>
                                            <img src="<?= htmlspecialchars($image['image_path']) ?>" alt="Room Image" class="w-full h-48 object-cover">
                                        <?php else: ?>
                                            <div class="w-full h-48 bg-gray-200 flex items-center justify-center">
                                                <i class="fas fa-hotel text-4xl text-gray-400"></i>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <span class="verification-badge <?= $badge_class ?>">
                                            <?= $badge_text ?>
                                        </span>
                                        
                                        <div class="p-4">
                                            <h4 class="font-bold text-lg truncate"><?= htmlspecialchars($room['company_name']) ?></h4>
                                            <p class="text-gray-600 mb-2 truncate">
                                                <i class="fas fa-map-marker-alt mr-1"></i>
                                                <?= htmlspecialchars($room['street']) ?>, <?= htmlspecialchars($room['city']) ?>
                                            </p>
                                            <div class="flex justify-between items-center mb-2">
                                                <span class="font-bold text-blue-600">Rs. <?= number_format($room['rent_amount']) ?></span>
                                                <span class="text-sm bg-gray-100 px-2 py-1 rounded">
                                                    <?= str_replace('_', ' ', ucfirst($room['room_type'])) ?>
                                                </span>
                                            </div>
                                            
                                            <div class="mt-2 text-sm text-gray-600">
                                                <p><i class="fas fa-user mr-1"></i> <?= htmlspecialchars($room['owner_name']) ?></p>
                                                <p class="truncate"><i class="fas fa-envelope mr-1"></i> <?= htmlspecialchars($room['owner_email']) ?></p>
                                            </div>
                                            
                                            <div class="mt-4 flex justify-between items-center action-buttons">
                                                <a href="../view_short_term_room.php?id=<?= $room['id'] ?>" target="_blank" class="action-btn bg-blue-100 text-blue-800 hover:bg-blue-200">
                                                    <i class="fas fa-external-link-alt mr-1"></i> View
                                                </a>
                                                
                                                <div class="flex space-x-2">
                                                    <?php if (!$room['is_verified']): ?>
                                                        <form method="POST" class="inline">
                                                            <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
                                                            <input type="hidden" name="room_type" value="short_term">
                                                            <button type="submit" name="verify_room" class="action-btn bg-green-100 text-green-800 hover:bg-green-200">
                                                                <i class="fas fa-check mr-1"></i> Verify
                                                            </button>
                                                        </form>
                                                        
                                                        <button onclick="openRejectModal('short_term', <?= $room['id'] ?>)" class="action-btn bg-red-100 text-red-800 hover:bg-red-200">
                                                            <i class="fas fa-times mr-1"></i> Reject
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this room? This action cannot be undone.');">
                                                        <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
                                                        <input type="hidden" name="room_type" value="short_term">
                                                        <button type="submit" name="delete_room" class="action-btn bg-red-100 text-red-800 hover:bg-red-200">
                                                            <i class="fas fa-trash mr-1"></i> Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="bg-gray-50 p-8 text-center rounded-lg">
                            <i class="fas fa-home text-4xl text-gray-400 mb-4"></i>
                            <h3 class="text-xl font-medium text-gray-700 mb-2">No Rooms Found</h3>
                            <p class="text-gray-600">Try adjusting your filters or check back later.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Rejection Modal -->
    <div id="rejectModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <h3 class="text-lg leading-6 font-medium text-gray-900">Reject Property</h3>
                <div class="mt-2 px-7 py-3">
                    <form id="rejectForm" method="POST">
                        <input type="hidden" id="reject_room_id" name="room_id">
                        <input type="hidden" id="reject_room_type" name="room_type">
                        <div class="items-center px-4 py-3">
                            <button type="submit" name="reject_room" class="px-4 py-2 bg-red-600 text-white text-base font-medium rounded-md shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500">
                                Confirm Rejection
                            </button>
                            <button type="button" onclick="closeRejectModal()" class="ml-2 px-4 py-2 bg-gray-500 text-white text-base font-medium rounded-md shadow-sm hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-500">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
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

        // Rejection modal functions
        function openRejectModal(roomType, roomId) {
            document.getElementById('reject_room_type').value = roomType;
            document.getElementById('reject_room_id').value = roomId;
            document.getElementById('rejectModal').classList.remove('hidden');
        }

        function closeRejectModal() {
            document.getElementById('rejectModal').classList.add('hidden');
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('rejectModal');
            if (event.target === modal) {
                closeRejectModal();
            }
        }
    </script>
</body>
</html>