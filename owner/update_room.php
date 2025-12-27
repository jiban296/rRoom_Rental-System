<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


session_start();
require_once '../database/config.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'owner') {
    header("Location: owner_login.php");
    exit;
}

$owner_id = $_SESSION['user']['id'];
$room_id = intval($_POST['room_id'] ?? 0);
$rental_type = $_POST['rental_type'] ?? '';

if (!$room_id || !in_array($rental_type, ['regular', 'short_term'])) {
    $_SESSION['error_message'] = "Invalid room ID or type.";
    header("Location: manage_rooms.php");
    exit;
}

// ========== REGULAR ROOM UPDATE ==========
if ($rental_type === 'regular') {
    $title = $_POST['title'];
    $rent_amount = $_POST['rent_amount'];
    $room_type = $_POST['room_type'];
    $description = $_POST['description'];
    $water_included = $_POST['water_included'];
    $electricity_included = $_POST['electricity_included'];
    $facilities = $_POST['facilities'];
    $city = $_POST['city'];
    $district = $_POST['district'];
    $state = $_POST['state'];

    // Update rooms table
    $stmt = $conn->prepare("UPDATE rooms SET title=?, rent_amount=?, room_type=?, description=?, water_included=?, electricity_included=? WHERE id=? AND owner_id=?");
    $stmt->bind_param("sdssiiii", $title, $rent_amount, $room_type, $description, $water_included, $electricity_included, $room_id, $owner_id);
    $stmt->execute();
    $stmt->close();

    // Update location
    $stmt = $conn->prepare("UPDATE locations l JOIN rooms r ON l.id=r.location_id SET l.city=?, l.district=?, l.state=? WHERE r.id=?");
    $stmt->bind_param("sssi", $city, $district, $state, $room_id);
    $stmt->execute();
    $stmt->close();

    // Update facilities
    $conn->query("DELETE FROM room_facilities WHERE room_id=$room_id");
    $facility_array = array_map('trim', explode(',', $facilities));
    $stmt = $conn->prepare("INSERT INTO room_facilities (room_id, facility_name) VALUES (?, ?)");
    foreach ($facility_array as $fac) {
        $stmt->bind_param("is", $room_id, $fac);
        $stmt->execute();
    }
    $stmt->close();

    // Handle new images
    if (!empty($_FILES['images']['name'][0])) {
        foreach ($_FILES['images']['tmp_name'] as $index => $tmp_name) {
            $file_name = basename($_FILES['images']['name'][$index]);
            $target_file = "../uploads/" . $file_name;
            move_uploaded_file($tmp_name, $target_file);
            $stmt = $conn->prepare("INSERT INTO room_images (room_id, image_path) VALUES (?, ?)");
            $stmt->bind_param("is", $room_id, $file_name);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// ========== SHORT TERM ROOM UPDATE ==========
if ($rental_type === 'short_term') {
    $company_name = $_POST['company_name'];
    $rent_amount = $_POST['rent_amount'];
    $room_type = $_POST['short_term_room_type'];
    $max_guests = $_POST['max_guests'];
    $city = $_POST['city'];
    $district = $_POST['district'];
    $state = $_POST['state'];

    // Update short_term_rooms
    $stmt = $conn->prepare("UPDATE short_term_rooms SET company_name=?, rent_amount=?, room_type=?, max_guests=? WHERE id=? AND owner_id=?");
    $stmt->bind_param("sdsiii", $company_name, $rent_amount, $room_type, $max_guests, $room_id, $owner_id);
    $stmt->execute();
    $stmt->close();

    // Update location
    $stmt = $conn->prepare("UPDATE locations l JOIN short_term_rooms s ON l.id=s.location_id SET l.city=?, l.district=?, l.state=? WHERE s.id=?");
    $stmt->bind_param("sssi", $city, $district, $state, $room_id);
    $stmt->execute();
    $stmt->close();

    // Handle new images
    if (!empty($_FILES['images']['name'][0])) {
        foreach ($_FILES['images']['tmp_name'] as $index => $tmp_name) {
            $file_name = basename($_FILES['images']['name'][$index]);
            $target_file = "../uploads/" . $file_name;
            move_uploaded_file($tmp_name, $target_file);
            $stmt = $conn->prepare("INSERT INTO short_term_room_images (short_term_room_id, image_path) VALUES (?, ?)");
            $stmt->bind_param("is", $room_id, $file_name);
            $stmt->execute();
            $stmt->close();
        }
    }
}

$_SESSION['success_message'] = "Room updated successfully!";
header("Location: manage_rooms.php");
exit;
