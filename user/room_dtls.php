<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

include '../database/config.php';
include '../includes/header.php';

// Validate inputs
if (!isset($_GET['id']) || !isset($_GET['rental_type']) || 
    !in_array($_GET['rental_type'], ['regular', 'short_term'])) {
    header("Location: home.php");
    exit;
}

$room_id = (int)$_GET['id'];
$rental_type = $_GET['rental_type'];

// Handle booking submission first
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_room'])) {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $message = trim($_POST['message']);

    // Basic validation
    if (empty($name) || empty($phone) || empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_message'] = "Please fill all required fields with valid information";
    } else {
        $stmt = $conn->prepare("INSERT INTO bookings (room_id, user_name, user_phone, user_email, message, status, rental_type) 
                                VALUES (?, ?, ?, ?, ?, 'pending', ?)");
        $stmt->bind_param("isssss", $room_id, $name, $phone, $email, $message, $rental_type);

        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Booking request submitted successfully! The owner will contact you soon.";
        } else {
            $_SESSION['error_message'] = "Error submitting booking. Please try again later.";
            error_log("Booking submission failed: " . $stmt->error);
        }
        $stmt->close();
    }

    header("Location: room_dtls.php?id=$room_id&rental_type=$rental_type");
    exit;
}

// Fetch room details based on rental type
try {
    if ($rental_type === 'short_term') {
        $stmt = $conn->prepare("
            SELECT s.*, l.state, l.district, l.city, l.street, l.full_address, 
                   o.name as owner_name, o.contact as owner_phone, o.email as owner_email,
                   'short_term' as rental_type
            FROM short_term_rooms s
            JOIN locations l ON s.location_id = l.id
            JOIN owners o ON s.owner_id = o.id
            WHERE s.id = ?
        ");
    } else {
        $stmt = $conn->prepare("
            SELECT r.*, l.state, l.district, l.city, l.street, l.full_address, 
                   o.name as owner_name, o.contact as owner_phone, o.email as owner_email,
                   'regular' as rental_type
            FROM rooms r
            JOIN locations l ON r.location_id = l.id
            JOIN owners o ON r.owner_id = o.id
            WHERE r.id = ?
        ");
    }

    $stmt->bind_param("i", $room_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $room = $result->fetch_assoc();
    $stmt->close();

// Fetch recommended rooms based on location and room type
try {
    if ($rental_type === 'short_term') {
        $stmt = $conn->prepare("
            SELECT s.id, s.company_name AS title, s.room_type, s.rent_amount, l.city, l.street,
                   (SELECT image_path FROM short_term_room_images WHERE short_term_room_id = s.id LIMIT 1) AS image_path
            FROM short_term_rooms s
            JOIN locations l ON s.location_id = l.id
            WHERE s.id != ? 
              AND (l.city = ? OR l.street = ?)
              AND s.room_type = ?
            LIMIT 4
        ");
    } else {
        $stmt = $conn->prepare("
            SELECT r.id, r.title, r.room_type, r.rent_amount, l.city, l.street,
                   (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) AS image_path
            FROM rooms r
            JOIN locations l ON r.location_id = l.id
            WHERE r.id != ? 
              AND (l.city = ? OR l.street = ?)
              AND r.room_type = ?
            LIMIT 4
        ");
    }

    $stmt->bind_param("isss", $room_id, $room['city'], $room['street'], $room['room_type']);
    $stmt->execute();
    $recommended_result = $stmt->get_result();
    $recommended_rooms = $recommended_result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Exception $e) {
    error_log("Error fetching recommended rooms: " . $e->getMessage());
    $recommended_rooms = [];
}




    if (!$room) {
        throw new Exception("Room not found");
    }

    // Fetch room images with path validation
    if ($rental_type === 'short_term') {
        $stmt = $conn->prepare("SELECT image_path FROM short_term_room_images WHERE short_term_room_id = ?");
    } else {
        $stmt = $conn->prepare("SELECT image_path FROM room_images WHERE room_id = ?");
    }
    $stmt->bind_param("i", $room_id);
    $stmt->execute();
    $images_result = $stmt->get_result();
    $images = [];
    while ($row = $images_result->fetch_assoc()) {
        // Validate image path before adding to array
        if (file_exists('../uploads/' . basename($row['image_path']))) {
            $images[] = $row;
        }
    }
    $stmt->close();

    // Fetch facilities only for regular rooms
    $facilities = [];
    if ($rental_type === 'regular') {
        $stmt = $conn->prepare("SELECT facility_name FROM room_facilities WHERE room_id = ?");
        $stmt->bind_param("i", $room_id);
        $stmt->execute();
        $facilities_result = $stmt->get_result();
        while ($row = $facilities_result->fetch_assoc()) {
            $facilities[] = htmlspecialchars($row['facility_name']);
        }
        $stmt->close();
    }
} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    echo "<div class='container mx-auto p-6'><p class='text-red-500'>Error loading room details. Please try again later.</p></div>";
    include '../includes/footer.php';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($room['title'] ?? ($room['company_name'] ?? 'Room Details')) ?> | Room Rental</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .gallery-thumbnail { transition: all 0.3s ease; }
        .gallery-thumbnail:hover { transform: scale(1.05); box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        #mainImage { height: 400px; object-fit: cover; }
        .amenity-icon { width: 24px; height: 24px; margin-right: 8px; }
    </style>
</head>
<body class="bg-gray-50">
<div class="container mx-auto px-4 py-8">

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
            <?= htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
            <?= htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow-md overflow-hidden mb-6">
                <img id="mainImage" src="<?= !empty($images) ? '../uploads/' . basename($images[0]['image_path']) : 'https://via.placeholder.com/800x400?text=Room+Image' ?>" 
                     alt="Room Image" class="w-full">
            </div>

            <?php if (!empty($images)): ?>
                <div class="grid grid-cols-4 gap-4 mb-8">
                    <?php foreach ($images as $index => $image): ?>
                        <div class="gallery-thumbnail cursor-pointer">
                            <img src="../uploads/<?= basename($image['image_path']) ?>" 
                                 alt="Room Image <?= $index + 1 ?>" 
                                 class="w-full h-24 object-cover rounded-lg"
                                 onclick="document.getElementById('mainImage').src = this.src">
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-xl shadow-md overflow-hidden p-6 mb-6">
                <h1 class="text-3xl font-bold text-gray-800 mb-4">
                    <?= htmlspecialchars($room['title'] ?? ($room['company_name'] ?? 'Room Details')) ?>
                </h1>
                
                <div class="flex items-center text-xl mb-6">
                    <span class="font-bold text-blue-600">NPR <?= htmlspecialchars($room['rent_amount'] ?? '') ?></span>
                    <span class="text-gray-500 ml-2">/ <?= $rental_type === 'short_term' ? 'night' : htmlspecialchars($room['rent_type'] ?? '') ?></span>
                </div>

                <?php if ($rental_type === 'regular' && !empty($room['description'])): ?>
                <div class="mb-6">
                    <h2 class="text-xl font-semibold mb-3 text-gray-800">Description</h2>
                    <p class="text-gray-600"><?= nl2br(htmlspecialchars($room['description'])) ?></p>
                </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <h2 class="text-xl font-semibold mb-3 text-gray-800">Room Details</h2>
                        <ul class="space-y-2">
                            <?php if ($rental_type === 'short_term'): ?>
                                <li class="flex items-center"><i class="fas fa-building amenity-icon text-blue-500"></i><span>Company: <?= htmlspecialchars($room['company_name'] ?? '') ?></span></li>
                                <li class="flex items-center"><i class="fas fa-bed amenity-icon text-blue-500"></i><span>Room Type: <?= htmlspecialchars($room['room_type'] ?? '') ?></span></li>
                                <li class="flex items-center"><i class="fas fa-users amenity-icon text-blue-500"></i><span>Max Guests: <?= htmlspecialchars($room['max_guests'] ?? '') ?></span></li>
                            <?php else: ?>
                                <li class="flex items-center"><i class="fas fa-home amenity-icon text-blue-500"></i><span>Type: <?= htmlspecialchars($room['room_type'] ?? '') ?></span></li>
                                <li class="flex items-center"><i class="fas fa-users amenity-icon text-blue-500"></i><span>Capacity: <?= htmlspecialchars($room['people_limit'] ?? 'N/A') ?> people</span></li>
                                <li class="flex items-center"><i class="fas fa-calendar-alt amenity-icon text-blue-500"></i><span>Available for: <?= htmlspecialchars($room['available_for'] ?? '') ?></span></li>
                            <?php endif; ?>
                            <li class="flex items-center"><i class="fas fa-clock amenity-icon text-blue-500"></i><span>Posted: <?= date('M d, Y', strtotime($room['created_at'])) ?></span></li>
                        </ul>
                    </div>
                    <div>
                        <h2 class="text-xl font-semibold mb-3 text-gray-800"><?= $rental_type === 'short_term' ? 'Features' : 'Amenities' ?></h2>
                        <ul class="space-y-2">
                            <?php if (!empty($facilities)): ?>
                                <?php foreach ($facilities as $facility): ?>
                                    <li class="flex items-center">
                                        <i class="fas fa-check-circle text-green-500 amenity-icon"></i><span><?= htmlspecialchars($facility) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li class="flex items-center text-gray-500"><i class="fas fa-times-circle amenity-icon"></i>No additional features listed</li>
                            <?php endif; ?>
                            <?php if ($rental_type === 'regular'): ?>
                                <?php if ($room['water_included']): ?>
                                    <li class="flex items-center"><i class="fas fa-tint amenity-icon text-green-500"></i>Water Included</li>
                                <?php endif; ?>
                                <?php if ($room['electricity_included']): ?>
                                    <li class="flex items-center"><i class="fas fa-bolt amenity-icon text-green-500"></i>Electricity Included</li>
                                <?php endif; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>



<div class="mb-6">
    <h2 class="text-xl font-semibold mb-3 text-gray-800">Location</h2>
    <div class="flex items-start">
        <i class="fas fa-map-marker-alt text-red-500 mt-1 mr-3"></i>
        <div>
            <p class="text-gray-600"><?= htmlspecialchars($room['street'] ?? '') ?></p>
            <p class="text-gray-600"><?= htmlspecialchars($room['city'] ?? '') ?>, <?= htmlspecialchars($room['district'] ?? '') ?></p>
            <p class="text-gray-600"><?= htmlspecialchars($room['state'] ?? '') ?></p>
            <p class="text-gray-600"><?= htmlspecialchars($room['full_address'] ?? '') ?></p>

            <?php
                // Build Google Maps query string from address
                $maps_query = urlencode(
                    trim(($room['full_address'] ?? '') . ' ' .
                    ($room['street'] ?? '') . ' ' .
                    ($room['city'] ?? '') . ' ' .
                    ($room['district'] ?? '') . ' ' .
                    ($room['state'] ?? ''))
                );
            ?>

            <!-- "See Location" button -->
            <a href="https://www.google.com/maps/search/?api=1&query=<?= $maps_query ?>"
               target="_blank"
               class="inline-block mt-3 bg-blue-600 text-white font-medium px-4 py-2 rounded-lg shadow hover:bg-blue-700 transition duration-300">
                <i class="fas fa-map-marked-alt mr-2"></i> See Location
            </a>

            <!-- Embedded Google Map preview -->
            <div class="mt-4 rounded-xl overflow-hidden shadow-md border border-gray-200">
                <iframe
                    src="https://www.google.com/maps?q=<?= $maps_query ?>&output=embed"
                    width="100%"
                    height="300"
                    style="border:0;"
                    allowfullscreen=""
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>
        </div>
    </div>
</div>






            </div>
            
            <div class="bg-white rounded-xl shadow-md overflow-hidden p-6 mb-6">
                <h2 class="text-xl font-semibold mb-4 text-gray-800">Contact Owner</h2>
                <div class="space-y-3">
                    <p class="flex items-center"><i class="fas fa-user mr-3 text-blue-500"></i> <?= htmlspecialchars($room['owner_name'] ?? '') ?></p>
                    <p class="flex items-center"><i class="fas fa-phone mr-3 text-blue-500"></i> <?= htmlspecialchars($room['owner_phone'] ?? '') ?></p>
                    <p class="flex items-center"><i class="fas fa-envelope mr-3 text-blue-500"></i> <?= htmlspecialchars($room['owner_email'] ?? '') ?></p>
                </div>
            </div>
     </div>

        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-md overflow-hidden p-6 sticky top-4">
                <h2 class="text-xl font-semibold mb-4 text-gray-800">Book This <?= $rental_type === 'short_term' ? 'room' : 'Room' ?></h2>
                
                <div class="mb-6 p-4 bg-blue-50 rounded-lg">
                    <div class="flex justify-between items-center mb-2">
                        <span class="font-semibold">Price:</span>
                        <span class="font-bold text-blue-600">NPR <?= htmlspecialchars($room['rent_amount'] ?? '') ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="font-semibold">Duration:</span>
                        <span><?= $rental_type === 'short_term' ? 'Per night' : htmlspecialchars($room['rent_type'] ?? '') ?></span>
                    </div>
                </div>
                
                <a href="room_booking.php?id=<?= $room_id ?>&rental_type=<?= $rental_type ?>" 
                   class="block w-full text-center bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg transition duration-300 mb-4">
                    <?= $rental_type === 'short_term' ? 'Book Now' : 'Book this Room' ?>
                </a>
                
                <div class="border-t border-gray-200 pt-4 mt-4">
                    <h3 class="font-semibold mb-2">Need help?</h3>
                    <p class="text-gray-600 text-sm mb-4">Contact our support team if you have any questions about booking.</p>
                    <a href="contact.php" class="text-blue-600 hover:text-blue-800 text-sm">Contact Support →</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($recommended_rooms)): ?>
<div class="container mx-auto px-4 py-8">
    <h2 class="text-2xl font-bold text-gray-800 mb-6">Recommended Rooms</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <?php foreach ($recommended_rooms as $rec): ?>
            <div class="bg-white rounded-xl shadow hover:shadow-lg transition duration-300 overflow-hidden">
                <a href="room_dtls.php?id=<?= $rec['id'] ?>&rental_type=<?= $rental_type ?>">
                    <img src="<?= !empty($rec['image_path']) && file_exists('../uploads/' . basename($rec['image_path'])) 
                                ? '../uploads/' . basename($rec['image_path']) 
                                : 'https://via.placeholder.com/400x250?text=Room+Image' ?>" 
                         alt="<?= htmlspecialchars($rec['title'] ?? 'Room') ?>" 
                         class="w-full h-48 object-cover">
                    <div class="p-4">
                        <h3 class="text-lg font-semibold text-gray-800 mb-2"><?= htmlspecialchars($rec['title'] ?? '') ?></h3>
                        <p class="text-sm text-gray-600 mb-2"><?= htmlspecialchars($rec['room_type'] ?? '') ?></p>
                        <p class="text-blue-600 font-bold">NPR <?= htmlspecialchars($rec['rent_amount'] ?? '') ?></p>
                        <p class="text-sm text-gray-500"><?= htmlspecialchars($rec['city'] ?? '') ?>, <?= htmlspecialchars($rec['street'] ?? '') ?></p>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>





<?php include '../includes/footer.php'; ?>
</body>
</html>