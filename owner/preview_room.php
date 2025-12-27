<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../database/config.php';

// Check if owner
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'owner') {
    header("Location: owner_login.php");
    exit;
}

$owner_id = $_SESSION['user']['id'];
$errors = [];
$room_data = $_POST;
$rental_type = $_POST['rental_type'] ?? 'regular';

try {
    // Handle final submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['final_submit'])) {
        $conn->begin_transaction();

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $rent_amount = floatval($_POST['rent_amount'] ?? 0);
        $facilities = $_POST['facilities'] ?? [];
        $state = trim($_POST['state'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $municipality = trim($_POST['municipality'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $street = trim($_POST['street'] ?? '');
        $full_address = trim($_POST['full_address'] ?? '');
        $images_base64 = $_POST['images_base64'] ?? [];

        // Universal validations
        $required = ['state', 'district', 'municipality', 'city', 'street', 'full_address'];

        if ($rental_type === 'regular') {
            $required = array_merge($required, ['title', 'description', 'rent_amount', 'room_type', 'available_for', 'rent_type']);
            $room_type = strtolower(trim($_POST['room_type'] ?? ''));
            // Require people_limit only for single/double rooms
            if (in_array($room_type, ['single room', 'double room'])) {
                $required[] = 'people_limit';
            }
        } else { // short term
            $required = array_merge($required, ['company_name', 'short_term_room_type', 'description', 'rent_amount', 'max_guests']);
        }

        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . " is required.";
            }
        }

        if (empty($images_base64) || count($images_base64) < 2) {
            $errors[] = "Minimum 2 room images are required.";
        }

        if (!empty($errors)) {
            throw new Exception(implode("<br>", $errors));
        }

        // Insert location
        $stmt = $conn->prepare("INSERT INTO locations (state, district, municipality, city, street, full_address) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $state, $district, $municipality, $city, $street, $full_address);
        $stmt->execute();
        $location_id = $stmt->insert_id;
        $stmt->close();

        if ($rental_type === 'regular') {
            $available_for = trim($_POST['available_for']);
            $people_limit = intval($_POST['people_limit'] ?? 0);
            $rent_type = trim($_POST['rent_type']);
            $water_included = isset($_POST['water_included']) ? 1 : 0;
            $electricity_included = isset($_POST['electricity_included']) ? 1 : 0;

            $stmt = $conn->prepare("INSERT INTO rooms (owner_id, title, description, rent_amount, rent_type, room_type, water_included, electricity_included, people_limit, available_for, location_id, rental_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param(
                "issdssiissis",
                $owner_id,
                $title,
                $description,
                $rent_amount,
                $rent_type,
                $room_type,
                $water_included,
                $electricity_included,
                $people_limit,
                $available_for,
                $location_id,
                $rental_type
            );
            $stmt->execute();
            $room_id = $stmt->insert_id;
            $stmt->close();

            foreach ($facilities as $facility) {
                $stmt = $conn->prepare("INSERT INTO room_facilities (room_id, facility_name) VALUES (?, ?)");
                $stmt->bind_param("is", $room_id, $facility);
                $stmt->execute();
                $stmt->close();
            }

            foreach ($images_base64 as $img) {
                $img_data = explode(',', $img)[1];
                $img_path = '../uploads/' . uniqid('room_', true) . '.jpg';
                if (file_put_contents($img_path, base64_decode($img_data))) {
                    $stmt = $conn->prepare("INSERT INTO room_images (room_id, image_path) VALUES (?, ?)");
                    $stmt->bind_param("is", $room_id, $img_path);
                    $stmt->execute();
                    $stmt->close();
                }
            }

        } else { // short term
            $company_name = trim($_POST['company_name']);
            $short_term_room_type = strtolower(trim($_POST['short_term_room_type']));
            $max_guests = intval($_POST['max_guests']);

            $stmt = $conn->prepare("INSERT INTO short_term_rooms (company_name, room_type, rent_amount, max_guests, location_id, owner_id, rental_type, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->bind_param("ssdiiis", $company_name, $short_term_room_type, $rent_amount, $max_guests, $location_id, $owner_id, $rental_type);
            $stmt->execute();
            $room_id = $stmt->insert_id;
            $stmt->close();

            foreach ($images_base64 as $img) {
                $img_data = explode(',', $img)[1];
                $img_path = '../uploads/' . uniqid('shortterm_', true) . '.jpg';
                if (file_put_contents($img_path, base64_decode($img_data))) {
                    $stmt = $conn->prepare("INSERT INTO short_term_room_images (short_term_room_id, image_path) VALUES (?, ?)");
                    $stmt->bind_param("is", $room_id, $img_path);
                    $stmt->execute();
                    $stmt->close();
                }
            }
        }

        $conn->commit();
        $_SESSION['success_message'] = "Room saved successfully! It will be visible after admin verification."; 
        header("Location: manage_rooms.php");
        exit;
    }

    // Build preview images from upload if no base64
    if (empty($room_data['images_base64']) && !empty($_FILES['room_images']['tmp_name'][0])) {
        $room_data['images_base64'] = [];
        foreach ($_FILES['room_images']['tmp_name'] as $file) {
            if (is_uploaded_file($file) && in_array(mime_content_type($file), ['image/jpeg','image/png','image/gif'])) {
                $room_data['images_base64'][] = 'data:' . mime_content_type($file) . ';base64,' . base64_encode(file_get_contents($file));
            }
        }
    }

} catch (Exception $e) {
    $conn->rollback();
    $errors[] = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Preview Room</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6">
<div class="max-w-4xl mx-auto bg-white p-8 rounded shadow-md">
<h1 class="text-2xl font-bold mb-6">Preview Your Room Listing</h1>

<?php if (!empty($errors)): ?>
<div class="bg-red-100 border border-red-400 text-red-700 p-4 mb-4 rounded">
<ul><?php foreach ($errors as $err): ?><li><?= htmlspecialchars($err) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<div class="mb-4 p-4 bg-blue-50 rounded">
<span class="font-semibold">Listing Type:</span> <?= htmlspecialchars(ucfirst($rental_type)) ?> Room
</div>

<div class="grid grid-cols-2 gap-6 mb-6">
<div>
<h2 class="font-semibold mb-2">Room Details</h2>
<?php if ($rental_type === 'regular'): ?>
<p><b>Title:</b> <?= htmlspecialchars($room_data['title'] ?? '') ?></p>
<p><b>Type:</b> <?= htmlspecialchars($room_data['room_type'] ?? '') ?></p>
<p><b>Available For:</b> <?= htmlspecialchars($room_data['available_for'] ?? '') ?></p>
<?php if (in_array(strtolower($room_data['room_type'] ?? ''), ['single room', 'double room'])): ?>
<p><b>Max People:</b> <?= htmlspecialchars($room_data['people_limit'] ?? 'N/A') ?></p>
<?php endif; ?>
<p><b>Rent:</b> Rs <?= htmlspecialchars($room_data['rent_amount'] ?? '') ?> / <?= htmlspecialchars($room_data['rent_type'] ?? 'N/A') ?></p>
<p><b>Water:</b> <?= isset($room_data['water_included']) ? 'Yes' : 'No' ?></p>
<p><b>Electricity:</b> <?= isset($room_data['electricity_included']) ? 'Yes' : 'No' ?></p>
<?php else: ?>
<p><b>Company:</b> <?= htmlspecialchars($room_data['company_name'] ?? '') ?></p>
<p><b>Room Type:</b> <?= htmlspecialchars($room_data['short_term_room_type'] ?? '') ?></p>
<p><b>Max Guests:</b> <?= htmlspecialchars($room_data['max_guests'] ?? '') ?></p>
<p><b>Daily Rate:</b> Rs <?= htmlspecialchars($room_data['rent_amount'] ?? '') ?></p>
<?php endif; ?>
<p><b>Description:</b> <?= htmlspecialchars($room_data['description'] ?? '') ?></p>
</div>

<div>
<h2 class="font-semibold mb-2">Location</h2>
<p><b>State:</b> <?= htmlspecialchars($room_data['state'] ?? '') ?></p>
<p><b>District:</b> <?= htmlspecialchars($room_data['district'] ?? '') ?></p>
<p><b>Municipality:</b> <?= htmlspecialchars($room_data['municipality'] ?? '') ?></p>
<p><b>City:</b> <?= htmlspecialchars($room_data['city'] ?? '') ?></p>
<p><b>Street:</b> <?= htmlspecialchars($room_data['street'] ?? '') ?></p>
<p><b>Address:</b> <?= htmlspecialchars($room_data['full_address'] ?? '') ?></p>
</div>
</div>

<h2 class="font-semibold mb-2">Images</h2>
<div class="flex flex-wrap gap-3 mb-6">
<?php foreach ((array)$room_data['images_base64'] as $img): ?>
<img src="<?= htmlspecialchars($img) ?>" class="w-32 h-32 object-cover rounded border" />
<?php endforeach; ?>
</div>

<form method="POST" action="preview_room.php">
<?php foreach ($room_data as $k => $v): ?>
<?php if ($k === 'images_base64'): ?>
<?php foreach ((array)$v as $img): ?>
<input type="hidden" name="images_base64[]" value="<?= htmlspecialchars($img) ?>">
<?php endforeach; ?>
<?php elseif (is_array($v)): ?>
<?php foreach ($v as $val): ?>
<input type="hidden" name="<?= htmlspecialchars($k) ?>[]" value="<?= htmlspecialchars($val) ?>">
<?php endforeach; ?>
<?php else: ?>
<input type="hidden" name="<?= htmlspecialchars($k) ?>" value="<?= htmlspecialchars($v) ?>">
<?php endif; ?>
<?php endforeach; ?>
<input type="hidden" name="final_submit" value="1">

<div class="flex gap-4">
<button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded">Confirm & Save</button>
<a href="<?= $rental_type === 'regular' ? 'regular_room.php' : 'short_term_room.php' ?>" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded">Edit</a>
</div>
</form>
</div>
</body>
</html>
