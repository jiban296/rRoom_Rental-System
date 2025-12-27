<?php
session_start();
require_once '../database/config.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'owner') {
    header("Location: owner_login.php");
    exit;
}

$owner_id = $_SESSION['user']['id'];
$room_id = intval($_GET['id'] ?? 0);
$rental_type = $_GET['type'] ?? '';
$errors = [];

if (!$room_id || !in_array($rental_type, ['regular','short_term'])) {
    $_SESSION['error_message'] = "Invalid room ID or type.";
    header("Location: manage_rooms.php");
    exit;
}

// Fetch room data
if ($rental_type === 'regular') {
    $stmt = $conn->prepare("SELECT * FROM rooms WHERE id=? AND owner_id=?");
    $stmt->bind_param("ii",$room_id,$owner_id);
    $stmt->execute();
    $room = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt = $conn->prepare("SELECT * FROM locations WHERE id=?");
    $stmt->bind_param("i",$room['location_id']);
    $stmt->execute();
    $location = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt = $conn->prepare("SELECT facility_name FROM room_facilities WHERE room_id=?");
    $stmt->bind_param("i",$room_id);
    $stmt->execute();
    $facilities = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $facilities = array_column($facilities,'facility_name');
    $stmt->close();

    $stmt = $conn->prepare("SELECT image_path FROM room_images WHERE room_id=?");
    $stmt->bind_param("i",$room_id);
    $stmt->execute();
    $images = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $images = array_column($images,'image_path');
    $stmt->close();

} else { // short term
    $stmt = $conn->prepare("SELECT * FROM short_term_rooms WHERE id=? AND owner_id=?");
    $stmt->bind_param("ii",$room_id,$owner_id);
    $stmt->execute();
    $room = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt = $conn->prepare("SELECT * FROM locations WHERE id=?");
    $stmt->bind_param("i",$room['location_id']);
    $stmt->execute();
    $location = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt = $conn->prepare("SELECT image_path FROM short_term_room_images WHERE short_term_room_id=?");
    $stmt->bind_param("i",$room_id);
    $stmt->execute();
    $images = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $images = array_column($images,'image_path');
    $stmt->close();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['update_room'])) {
    $conn->begin_transaction();
    try {
        // Common fields
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $rent_amount = floatval($_POST['rent_amount'] ?? 0);
        $state = trim($_POST['state'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $municipality = trim($_POST['municipality'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $street = trim($_POST['street'] ?? '');
        $full_address = trim($_POST['full_address'] ?? '');
        $new_images = $_FILES['room_images'] ?? null;
        $facilities_post = $_POST['facilities'] ?? [];

        // Validation
        $required = ['title','description','rent_amount','state','district','municipality','city','street','full_address'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) $errors[] = ucfirst($field) . " is required.";
        }

        if ($rental_type==='regular') {
            $room_type = strtolower(trim($_POST['room_type'] ?? ''));
            $available_for = trim($_POST['available_for'] ?? '');
            $people_limit = intval($_POST['people_limit'] ?? 0);
            $rent_type = trim($_POST['rent_type'] ?? '');
            $water_included = isset($_POST['water_included']) ? 1 : 0;
            $electricity_included = isset($_POST['electricity_included']) ? 1 : 0;

            if (!in_array($room_type,['single room','double room','1bhk','2bhk'])) $errors[]="Invalid room type.";
            if ($people_limit<1) $errors[]="People limit must be at least 1.";
        } else { // short term
            $company_name = trim($_POST['company_name'] ?? '');
            $short_term_room_type = strtolower(trim($_POST['short_term_room_type'] ?? ''));
            $max_guests = intval($_POST['max_guests'] ?? 0);

            if (empty($company_name)) $errors[]="Company name required.";
            if (!in_array($short_term_room_type,['single_bed','double_bed','triple_bed'])) $errors[]="Invalid short term room type.";
            if ($max_guests<1) $errors[]="Max guests must be at least 1.";
        }

        if (!empty($errors)) throw new Exception(implode('<br>',$errors));

        // Update location
        $stmt = $conn->prepare("UPDATE locations SET state=?, district=?, municipality=?, city=?, street=?, full_address=? WHERE id=?");
        $stmt->bind_param("ssssssi",$state,$district,$municipality,$city,$street,$full_address,$room['location_id']);
        $stmt->execute();
        $stmt->close();

        if ($rental_type==='regular') {
            $stmt = $conn->prepare("UPDATE rooms SET title=?, description=?, rent_amount=?, rent_type=?, room_type=?, water_included=?, electricity_included=?, people_limit=?, available_for=? WHERE id=? AND owner_id=?");
            $stmt->bind_param("ssdssiisiii",$title,$description,$rent_amount,$rent_type,$room_type,$water_included,$electricity_included,$people_limit,$available_for,$room_id,$owner_id);
            $stmt->execute();
            $stmt->close();

            // Update facilities
            $conn->query("DELETE FROM room_facilities WHERE room_id=$room_id");
            foreach ($facilities_post as $f) {
                $stmt = $conn->prepare("INSERT INTO room_facilities (room_id, facility_name) VALUES (?,?)");
                $stmt->bind_param("is",$room_id,$f);
                $stmt->execute();
                $stmt->close();
            }

            // Upload new images
            if ($new_images && isset($new_images['tmp_name'])) {
                foreach ($new_images['tmp_name'] as $key => $tmp_name) {
                    if (is_uploaded_file($tmp_name)) {
                        $img_path = '../uploads/' . uniqid('room_',true) . '.jpg';
                        move_uploaded_file($tmp_name,$img_path);
                        $stmt = $conn->prepare("INSERT INTO room_images (room_id,image_path) VALUES (?,?)");
                        $stmt->bind_param("is",$room_id,$img_path);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            }

        } else { // short term
            $stmt = $conn->prepare("UPDATE short_term_rooms SET company_name=?, room_type=?, rent_amount=?, max_guests=? WHERE id=? AND owner_id=?");
            $stmt->bind_param("ssdiii",$company_name,$short_term_room_type,$rent_amount,$max_guests,$room_id,$owner_id);
            $stmt->execute();
            $stmt->close();

            // Upload new images
            if ($new_images && isset($new_images['tmp_name'])) {
                foreach ($new_images['tmp_name'] as $key => $tmp_name) {
                    if (is_uploaded_file($tmp_name)) {
                        $img_path = '../uploads/' . uniqid('shortterm_',true) . '.jpg';
                        move_uploaded_file($tmp_name,$img_path);
                        $stmt = $conn->prepare("INSERT INTO short_term_room_images (short_term_room_id,image_path) VALUES (?,?)");
                        $stmt->bind_param("is",$room_id,$img_path);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            }
        }

        $conn->commit();
        $_SESSION['success_message']="Room updated successfully!";
        header("Location: manage_rooms.php");
        exit;

    } catch(Exception $e) {
        $conn->rollback();
        $errors[] = $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Room</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6">
<div class="max-w-4xl mx-auto bg-white p-8 rounded shadow-md">
    <h1 class="text-2xl font-bold mb-6">Edit Room</h1>

    <?php if(!empty($errors)): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 p-4 mb-4 rounded">
        <?php foreach($errors as $err): ?>
            <p><?= htmlspecialchars($err) ?></p>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <?php if($rental_type==='regular'): ?>
        <label class="block mb-2">Title *</label>
        <input type="text" name="title" value="<?= htmlspecialchars($room['title']) ?>" required class="w-full p-2 mb-4 border rounded">
        
        <label class="block mb-2">Room Type *</label>
        <select name="room_type" required class="w-full p-2 mb-4 border rounded">
            <?php 
            $types = ['single room','double room','1bhk','2bhk'];
            foreach($types as $t): ?>
            <option value="<?= $t ?>" <?= $room['room_type']==$t?'selected':'' ?>><?= ucfirst($t) ?></option>
            <?php endforeach; ?>
        </select>

        <label class="block mb-2">Available For *</label>
        <select name="available_for" required class="w-full p-2 mb-4 border rounded">
            <?php 
            $options = ['Male','Female','Both','Family'];
            foreach($options as $opt): ?>
            <option value="<?= $opt ?>" <?= $room['available_for']==$opt?'selected':'' ?>><?= $opt ?></option>
            <?php endforeach; ?>
        </select>

        <label class="block mb-2">People Limit *</label>
        <input type="number" name="people_limit" value="<?= htmlspecialchars($room['people_limit']) ?>" min="1" required class="w-full p-2 mb-4 border rounded">

        <label class="block mb-2">Rent Amount *</label>
        <input type="number" name="rent_amount" value="<?= htmlspecialchars($room['rent_amount']) ?>" min="0" required class="w-full p-2 mb-4 border rounded">

        <label class="block mb-2">Rent Type</label>
        <input type="text" name="rent_type" value="<?= htmlspecialchars($room['rent_type']) ?>" class="w-full p-2 mb-4 border rounded">

        <label class="block mb-2">Water Included</label>
        <input type="checkbox" name="water_included" <?= $room['water_included']?'checked':'' ?>>

        <label class="block mb-2">Electricity Included</label>
        <input type="checkbox" name="electricity_included" <?= $room['electricity_included']?'checked':'' ?>>

        <label class="block mb-2">Description *</label>
        <textarea name="description" required class="w-full p-2 mb-4 border rounded"><?= htmlspecialchars($room['description']) ?></textarea>

        <label class="block mb-2">Facilities</label>
        <input type="text" name="facilities[]" value="<?= htmlspecialchars(implode(',',$facilities)) ?>" class="w-full p-2 mb-4 border rounded">

        <?php else: ?>
        <label class="block mb-2">Company Name *</label>
        <input type="text" name="company_name" value="<?= htmlspecialchars($room['company_name']) ?>" required class="w-full p-2 mb-4 border rounded">

        <label class="block mb-2">Room Type *</label>
        <select name="short_term_room_type" required class="w-full p-2 mb-4 border rounded">
            <?php 
            $types = ['single_bed','double_bed','triple_bed'];
            foreach($types as $t): ?>
            <option value="<?= $t ?>" <?= $room['room_type']==$t?'selected':'' ?>><?= ucfirst($t) ?></option>
            <?php endforeach; ?>
        </select>

        <label class="block mb-2">Max Guests *</label>
        <input type="number" name="max_guests" value="<?= htmlspecialchars($room['max_guests']) ?>" min="1" required class="w-full p-2 mb-4 border rounded">

        <label class="block mb-2">Rent Amount *</label>
        <input type="number" name="rent_amount" value="<?= htmlspecialchars($room['rent_amount']) ?>" min="0" required class="w-full p-2 mb-4 border rounded">

        <label class="block mb-2">Description *</label>
        <textarea name="description" required class="w-full p-2 mb-4 border rounded"><?= htmlspecialchars($room['description']) ?></textarea>

        <?php endif; ?>

        <h3 class="font-semibold mb-2">Location</h3>
        <input type="text" name="state" placeholder="State" value="<?= htmlspecialchars($location['state']) ?>" required class="w-full p-2 mb-2 border rounded">
        <input type="text" name="district" placeholder="District" value="<?= htmlspecialchars($location['district']) ?>" required class="w-full p-2 mb-2 border rounded">
        <input type="text" name="municipality" placeholder="Municipality" value="<?= htmlspecialchars($location['municipality']) ?>" required class="w-full p-2 mb-2 border rounded">
        <input type="text" name="city" placeholder="City" value="<?= htmlspecialchars($location['city']) ?>" required class="w-full p-2 mb-2 border rounded">
        <input type="text" name="street" placeholder="Street" value="<?= htmlspecialchars($location['street']) ?>" required class="w-full p-2 mb-2 border rounded">
        <input type="text" name="full_address" placeholder="Full Address" value="<?= htmlspecialchars($location['full_address']) ?>" required class="w-full p-2 mb-4 border rounded">

        <h3 class="font-semibold mb-2">Existing Images</h3>
        <div class="flex flex-wrap gap-2 mb-4">
            <?php foreach($images as $img): ?>
            <img src="../uploads/<?= basename($img) ?>" class="w-24 h-24 object-cover rounded border">
            <?php endforeach; ?>
        </div>

        <label class="block mb-2">Add New Images (Optional)</label>
        <input type="file" name="room_images[]" multiple class="w-full mb-4">

        <button type="submit" name="update_room" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded">Update Room</button>
    </form>
</div>
</body>
</html>
