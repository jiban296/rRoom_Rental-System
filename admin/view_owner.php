<?php
// view_owner.php
session_start();
require_once '../database/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit;
}

// Get owner ID from URL
$owner_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch owner details
$owner_query = "SELECT * FROM owners WHERE id = ?";
$stmt = $conn->prepare($owner_query);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$owner_result = $stmt->get_result();
$owner = $owner_result->fetch_assoc();

if (!$owner) {
    $_SESSION['message'] = "Owner not found";
    $_SESSION['message_type'] = "error";
    header("Location: manage_owners.php");
    exit;
}

// Fetch owner's properties (both regular and short-term)
$regular_rooms_query = "SELECT r.*, l.city, l.street 
                       FROM rooms r 
                       LEFT JOIN locations l ON r.location_id = l.id 
                       WHERE r.owner_id = ?";
$stmt = $conn->prepare($regular_rooms_query);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$regular_rooms = $stmt->get_result();

$short_term_rooms_query = "SELECT s.*, l.city, l.street 
                          FROM short_term_rooms s 
                          LEFT JOIN locations l ON s.location_id = l.id 
                          WHERE s.owner_id = ?";
$stmt = $conn->prepare($short_term_rooms_query);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$short_term_rooms = $stmt->get_result();

// Count total properties
$total_properties = $regular_rooms->num_rows + $short_term_rooms->num_rows;

// Get current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = "View Owner | Admin Panel";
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
                <!-- Back Button -->
                <a href="manage_owners.php" class="inline-flex items-center text-blue-600 hover:text-blue-800 mb-4">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Owners
                </a>

                <!-- Owner Details -->
                <div class="bg-white rounded-lg shadow p-6 mb-6">
                    <div class="flex flex-col md:flex-row gap-6">
                        <!-- Owner Profile -->
                        <div class="md:w-1/3">
                            <div class="bg-gray-100 rounded-lg p-4 text-center">
                                <div class="w-32 h-32 rounded-full bg-gray-300 mx-auto mb-4 overflow-hidden">
                                    <?php if ($owner['profile_pic']): ?>
                                        <img src="<?= htmlspecialchars($owner['profile_pic']) ?>" alt="Profile" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <i class="fas fa-user text-6xl text-gray-400 mt-4"></i>
                                    <?php endif; ?>
                                </div>
                                <h3 class="text-xl font-bold"><?= htmlspecialchars($owner['name']) ?></h3>
                                <p class="text-gray-600 mb-2"><?= htmlspecialchars($owner['email']) ?></p>
                                <p class="text-gray-600 mb-2"><?= htmlspecialchars($owner['contact']) ?></p>
                                
                                <div class="mt-4">
                                    <span class="inline-block px-3 py-1 rounded-full text-sm font-semibold 
                                        <?= $owner['is_verified'] ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' ?>">
                                        <?= $owner['is_verified'] ? 'Verified' : 'Unverified' ?>
                                    </span>
                                </div>
                                
                                <div class="mt-6">
                                    <a href="edit_owner.php?id=<?= $owner['id'] ?>" class="inline-block px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 mr-2">
                                        <i class="fas fa-edit mr-1"></i> Edit
                                    </a>
                                    <?php if (!$owner['is_verified']): ?>
                                        <a href="verify_owner.php?id=<?= $owner['id'] ?>" class="inline-block px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                                            <i class="fas fa-check mr-1"></i> Verify
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Owner Stats -->
                        <div class="md:w-2/3">
                            <h3 class="text-lg font-semibold mb-4">Owner Statistics</h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                                <div class="bg-blue-50 p-4 rounded-lg">
                                    <div class="text-blue-800 font-bold text-xl"><?= $total_properties ?></div>
                                    <div class="text-gray-600">Total Properties</div>
                                </div>
                                
                                <div class="bg-green-50 p-4 rounded-lg">
                                    <div class="text-green-800 font-bold text-xl">
                                        <?= $regular_rooms->num_rows ?>
                                    </div>
                                    <div class="text-gray-600">Regular Rooms</div>
                                </div>
                                
                                <div class="bg-purple-50 p-4 rounded-lg">
                                    <div class="text-purple-800 font-bold text-xl">
                                        <?= $short_term_rooms->num_rows ?>
                                    </div>
                                    <div class="text-gray-600">Short-term Rooms</div>
                                </div>
                            </div>
                            
                            <!-- Properties Section -->
                            <h3 class="text-lg font-semibold mb-4">Properties</h3>
                            
                            <?php if ($total_properties > 0): ?>
                                <!-- Regular Rooms -->
                                <?php if ($regular_rooms->num_rows > 0): ?>
                                    <h4 class="font-medium text-gray-700 mb-2">Regular Rental Rooms</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                                        <?php while ($room = $regular_rooms->fetch_assoc()): ?>
                                            <?php
                                            // Get room images
                                            $images_query = "SELECT * FROM room_images WHERE room_id = ?";
                                            $stmt = $conn->prepare($images_query);
                                            $stmt->bind_param("i", $room['id']);
                                            $stmt->execute();
                                            $images = $stmt->get_result();
                                            ?>
                                            
                                            <div class="property-card bg-white rounded-lg shadow overflow-hidden">
                                                <?php if ($images->num_rows > 0): ?>
                                                    <img src="<?= htmlspecialchars($images->fetch_assoc()['image_path']) ?>" alt="Room Image" class="w-full h-48 object-cover">
                                                <?php else: ?>
                                                    <div class="w-full h-48 bg-gray-200 flex items-center justify-center">
                                                        <i class="fas fa-home text-4xl text-gray-400"></i>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <div class="p-4">
                                                    <h4 class="font-bold text-lg"><?= htmlspecialchars($room['title']) ?></h4>
                                                    <p class="text-gray-600 mb-2">
                                                        <i class="fas fa-map-marker-alt mr-1"></i>
                                                        <?= htmlspecialchars($room['street']) ?>, <?= htmlspecialchars($room['city']) ?>
                                                    </p>
                                                    <div class="flex justify-between items-center">
                                                        <span class="font-bold text-blue-600">Rs. <?= number_format($room['rent_amount']) ?></span>
                                                        <span class="text-sm bg-gray-100 px-2 py-1 rounded">
                                                            <?= ucfirst($room['room_type']) ?>
                                                        </span>
                                                    </div>
                                                    <div class="mt-2">
                                                        <a href="../view_room.php?id=<?= $room['id'] ?>" target="_blank" class="text-blue-600 hover:text-blue-800 text-sm">
                                                            <i class="fas fa-external-link-alt mr-1"></i> View on Site
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Short-term Rooms -->
                                <?php if ($short_term_rooms->num_rows > 0): ?>
                                    <h4 class="font-medium text-gray-700 mb-2">Short-term Rental Rooms</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <?php while ($room = $short_term_rooms->fetch_assoc()): ?>
                                            <?php
                                            // Get room images
                                            $images_query = "SELECT * FROM short_term_room_images WHERE short_term_room_id = ?";
                                            $stmt = $conn->prepare($images_query);
                                            $stmt->bind_param("i", $room['id']);
                                            $stmt->execute();
                                            $images = $stmt->get_result();
                                            ?>
                                            
                                            <div class="property-card bg-white rounded-lg shadow overflow-hidden">
                                                <?php if ($images->num_rows > 0): ?>
                                                    <img src="<?= htmlspecialchars($images->fetch_assoc()['image_path']) ?>" alt="Room Image" class="w-full h-48 object-cover">
                                                <?php else: ?>
                                                    <div class="w-full h-48 bg-gray-200 flex items-center justify-center">
                                                        <i class="fas fa-hotel text-4xl text-gray-400"></i>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <div class="p-4">
                                                    <h4 class="font-bold text-lg"><?= htmlspecialchars($room['company_name']) ?></h4>
                                                    <p class="text-gray-600 mb-2">
                                                        <i class="fas fa-map-marker-alt mr-1"></i>
                                                        <?= htmlspecialchars($room['street']) ?>, <?= htmlspecialchars($room['city']) ?>
                                                    </p>
                                                    <div class="flex justify-between items-center">
                                                        <span class="font-bold text-blue-600">Rs. <?= number_format($room['rent_amount']) ?></span>
                                                        <span class="text-sm bg-gray-100 px-2 py-1 rounded">
                                                            <?= str_replace('_', ' ', ucfirst($room['room_type'])) ?>
                                                        </span>
                                                    </div>
                                                    <div class="mt-2">
                                                        <a href="../view_short_term_room.php?id=<?= $room['id'] ?>" target="_blank" class="text-blue-600 hover:text-blue-800 text-sm">
                                                            <i class="fas fa-external-link-alt mr-1"></i> View on Site
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="bg-gray-50 p-4 rounded-lg text-center">
                                    <i class="fas fa-home text-4xl text-gray-400 mb-3"></i>
                                    <p class="text-gray-600">This owner hasn't added any properties yet.</p>
                                </div>
                            <?php endif; ?>
                        </div>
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
    </script>
</body>
</html>