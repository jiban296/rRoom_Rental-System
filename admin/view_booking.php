<?php
// view_booking.php
session_start();

require_once '../database/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit;
}

// Get booking ID from URL
if (!isset($_GET['id'])) {
    header("Location: manage_bookings.php");
    exit;
}

$booking_id = (int)$_GET['id'];

// Get booking details
$query = "SELECT b.*, 
                 u.name as user_name, u.email as user_email, u.username as user_username,
                 o.name as owner_name, o.email as owner_email, o.contact as owner_phone,
                 r.*, l.*,
                 p.amount as payment_amount, p.status as payment_status, p.payment_method, 
                 p.transaction_id, p.paid_at as payment_date
          FROM bookings b
          JOIN users u ON b.user_id = u.id
          JOIN rooms r ON b.room_id = r.id
          JOIN owners o ON r.owner_id = o.id
          JOIN locations l ON r.location_id = l.id
          LEFT JOIN payments p ON b.id = p.booking_id
          WHERE b.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();

if (!$booking) {
    header("Location: manage_bookings.php");
    exit;
}

// Get room images
$images_query = "SELECT image_path FROM room_images WHERE room_id = ?";
$images_stmt = $conn->prepare($images_query);
$images_stmt->bind_param("i", $booking['room_id']);
$images_stmt->execute();
$images_result = $images_stmt->get_result();
$room_images = $images_result->fetch_all(MYSQLI_ASSOC);

// Get room facilities
$facilities_query = "SELECT facility_name FROM room_facilities WHERE room_id = ?";
$facilities_stmt = $conn->prepare($facilities_query);
$facilities_stmt->bind_param("i", $booking['room_id']);
$facilities_stmt->execute();
$facilities_result = $facilities_stmt->get_result();
$facilities = $facilities_result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Details | Admin Dashboard</title>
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
        .image-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
        }
        .main-image {
            grid-column: span 2;
            grid-row: span 2;
        }
    </style>
</head>
<body class="bg-gray-100">
    <?php include 'admin_sidebar.php'; ?>

    <div class="content-area flex-1 overflow-auto">
        <?php include 'admin_header.php'; ?>
    
        <div class="p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold">Booking Details #<?= $booking['id'] ?></h2>
                <a href="manage_bookings.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Bookings
                </a>
            </div>

            <div class="bg-white rounded-lg shadow overflow-hidden">
                <!-- Booking Status Bar -->
                <div class="bg-<?php 
                    switch($booking['status']) {
                        case 'pending': echo 'yellow'; break;
                        case 'approved': echo 'blue'; break;
                        case 'completed': echo 'green'; break;
                        case 'rejected': echo 'red'; break;
                        default: echo 'gray';
                    }
                ?>-500 text-white px-6 py-3 flex justify-between items-center">
                    <div>
                        <span class="font-semibold">Status:</span> <?= ucfirst($booking['status']) ?>
                    </div>
                    <div class="flex space-x-2">
                        <?php if ($booking['status'] === 'pending'): ?>
                            <a href="confirm_booking.php?id=<?= $booking['id'] ?>" class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">
                                <i class="fas fa-check mr-1"></i> Approve
                            </a>
                            <a href="cancel_booking.php?id=<?= $booking['id'] ?>" class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700">
                                <i class="fas fa-times mr-1"></i> Reject
                            </a>
                        <?php elseif ($booking['status'] === 'approved'): ?>
                            <a href="complete_booking.php?id=<?= $booking['id'] ?>" class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">
                                <i class="fas fa-check-circle mr-1"></i> Mark as Completed
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="p-6">
                    <!-- Room Images Gallery -->
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold mb-4">Room Images</h3>
                        <?php if (!empty($room_images)): ?>
                            <div class="image-gallery">
                                <?php foreach ($room_images as $index => $image): ?>
                                    <div class="<?= $index === 0 ? 'main-image' : '' ?> rounded-lg overflow-hidden shadow">
                                        <img src="<?= htmlspecialchars($image['image_path']) ?>" alt="Room Image <?= $index + 1 ?>" 
                                             class="w-full h-full object-cover">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-gray-500">No images available for this room.</p>
                        <?php endif; ?>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Booking Information -->
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">Booking Information</h3>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Booking ID:</span>
                                    <span class="font-medium">#<?= $booking['id'] ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Booking Date:</span>
                                    <span class="font-medium"><?= date('M d, Y H:i', strtotime($booking['created_at'])) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">No. of People:</span>
                                    <span class="font-medium"><?= $booking['no_of_people'] ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Gender:</span>
                                    <span class="font-medium"><?= ucfirst($booking['gender']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Relationship:</span>
                                    <span class="font-medium"><?= ucfirst($booking['relationship']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Purpose:</span>
                                    <span class="font-medium"><?= ucfirst($booking['purpose']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Job Info:</span>
                                    <span class="font-medium"><?= $booking['job_info'] ? htmlspecialchars($booking['job_info']) : 'N/A' ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Permanent Address:</span>
                                    <span class="font-medium"><?= $booking['permanent_address'] ? htmlspecialchars($booking['permanent_address']) : 'N/A' ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Message:</span>
                                    <span class="font-medium"><?= $booking['message'] ? htmlspecialchars($booking['message']) : 'None' ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Additional Details:</span>
                                    <span class="font-medium"><?= $booking['additional_details'] ? htmlspecialchars($booking['additional_details']) : 'None' ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Payment Information -->
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">Payment Information</h3>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Room Price:</span>
                                    <span class="font-medium">Rs. <?= number_format($booking['rent_amount']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Total Amount:</span>
                                    <span class="font-medium">Rs. <?= number_format($booking['payment_amount'] ?? $booking['rent_amount']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Payment Status:</span>
                                    <span class="font-medium <?= ($booking['payment_status'] ?? '') === 'completed' ? 'text-green-600' : 'text-red-600' ?>">
                                        <?= ucfirst($booking['payment_status'] ?? 'unpaid') ?>
                                    </span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Payment Method:</span>
                                    <span class="font-medium"><?= ucfirst($booking['payment_method'] ?? $booking['payment_method'] ?? 'N/A') ?></span>
                                </div>
                                <?php if ($booking['transaction_id'] ?? ''): ?>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Transaction ID:</span>
                                    <span class="font-medium"><?= $booking['transaction_id'] ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if ($booking['payment_date'] ?? ''): ?>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Payment Date:</span>
                                    <span class="font-medium"><?= date('M d, Y H:i', strtotime($booking['payment_date'])) ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- User Information -->
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">User Information</h3>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Name:</span>
                                    <span class="font-medium"><?= htmlspecialchars($booking['user_name']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Username:</span>
                                    <span class="font-medium"><?= htmlspecialchars($booking['user_username']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Email:</span>
                                    <span class="font-medium"><?= htmlspecialchars($booking['user_email']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Phone:</span>
                                    <span class="font-medium"><?= htmlspecialchars($booking['user_phone']) ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Room Information -->
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">Room Information</h3>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Title:</span>
                                    <span class="font-medium"><?= htmlspecialchars($booking['title']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Description:</span>
                                    <span class="font-medium"><?= htmlspecialchars($booking['description']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Room Type:</span>
                                    <span class="font-medium"><?= ucfirst(str_replace('_', ' ', $booking['room_type'])) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Rent Type:</span>
                                    <span class="font-medium"><?= ucfirst($booking['rent_type']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">People Limit:</span>
                                    <span class="font-medium"><?= $booking['people_limit'] ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Available For:</span>
                                    <span class="font-medium"><?= ucfirst($booking['available_for']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Water Included:</span>
                                    <span class="font-medium"><?= $booking['water_included'] ? 'Yes' : 'No' ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Electricity Included:</span>
                                    <span class="font-medium"><?= $booking['electricity_included'] ? 'Yes' : 'No' ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Facilities:</span>
                                    <span class="font-medium">
                                        <?php 
                                            $facility_names = array_column($facilities, 'facility_name');
                                            echo implode(', ', $facility_names) ?: 'None';
                                        ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Owner Information -->
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">Owner Information</h3>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Name:</span>
                                    <span class="font-medium"><?= htmlspecialchars($booking['owner_name']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Email:</span>
                                    <span class="font-medium"><?= htmlspecialchars($booking['owner_email']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Phone:</span>
                                    <span class="font-medium"><?= htmlspecialchars($booking['owner_phone']) ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Location Information -->
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h3 class="text-lg font-semibold mb-4 border-b pb-2">Location Information</h3>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">State:</span>
                                    <span class="font-medium"><?= htmlspecialchars($booking['state']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">District:</span>
                                    <span class="font-medium"><?= htmlspecialchars($booking['district']) ?></span>
                                </div>

                                <div class="flex justify-between">
                                    <span class="text-gray-600">municipality:</span>
                                    <span class="font-medium"><?= htmlspecialchars($booking['municipality']) ?></span>
                                </div>
                                
                                <div class="flex justify-between">
                                    <span class="text-gray-600">City:</span>
                                    <span class="font-medium"><?= htmlspecialchars($booking['city']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Street:</span>
                                    <span class="font-medium"><?= htmlspecialchars($booking['street']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Full Address:</span>
                                    <span class="font-medium"><?= htmlspecialchars($booking['full_address']) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Simple image gallery functionality
        document.addEventListener('DOMContentLoaded', function() {
            const images = document.querySelectorAll('.image-gallery img');
            images.forEach(img => {
                img.addEventListener('click', function() {
                    // Swap with main image
                    const mainImg = document.querySelector('.main-image img');
                    const tempSrc = mainImg.src;
                    mainImg.src = this.src;
                    this.src = tempSrc;
                });
            });
        });
    </script>
</body>
</html>
