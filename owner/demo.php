<?php
session_start();
require_once '../database/config.php';

// Redirect if not logged in as owner
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'owner') {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header("Location: owner_login.php");
    exit;
}

// Initialize variables
$errors = $_SESSION['add_room_errors'] ?? [];
$room_data = $_SESSION['room_preview_data'] ?? [];
$rental_type = $room_data['rental_type'] ?? 'regular';

// Clear session data after use
unset($_SESSION['add_room_errors']);
unset($_SESSION['room_preview_data']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Room</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="adding.css">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="form-container">
        <h1 class="form-title">Add New Listing</h1>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <h3>Please fix the following errors:</h3>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Toggle Buttons -->
        <div class="toggle-container mb-6">
            <a href="" class="toggle-btn <?= $rental_type === 'regular' ? 'active' : '' ?>" id="regularBtn">Regular Rooms</a>
            <a href="" class="toggle-btn <?= $rental_type === 'short_term' ? 'active' : '' ?>" id="shortTermBtn">Short Term Rooms</a>
        </div>

        <form action="preview_room.php" method="POST" enctype="multipart/form-data" id="roomForm">
            <input type="hidden" name="rental_type" id="rental_type_input" value="<?= $rental_type ?>">

            <!-- REGULAR ROOM SECTION -->
            <div id="regularBtn" class="form-section <?= $rental_type === 'regular' ? 'active' : 'hidden' ?>">
                <h2 class="section-title">Regular Room Details</h2>
                
                <div class="form-group">
                    <label for="title">Title:</label>
                    <input type="text" id="title" name="title" value="<?= htmlspecialchars($room_data['title'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="description">Description:</label>
                    <textarea id="description" name="description" required><?= htmlspecialchars($room_data['description'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label for="room_type">Room Type:</label>
                    <select id="room_type" name="room_type" required>
                        <option value="">Select Type</option>
                        <option value="single" <?= ($room_data['room_type'] ?? '') === 'single' ? 'selected' : '' ?>>Single</option>
                        <option value="double" <?= ($room_data['room_type'] ?? '') === 'double' ? 'selected' : '' ?>>Double</option>
                        <option value="1bhk" <?= ($room_data['room_type'] ?? '') === '1bhk' ? 'selected' : '' ?>>1BHK</option>
                        <option value="2bhk" <?= ($room_data['room_type'] ?? '') === '2bhk' ? 'selected' : '' ?>>2BHK</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="available_for">Mostly Recommend To:</label>
                    <select id="available_for" name="available_for" required>
                        <option value="">Select</option>
                        <option value="male" <?= ($room_data['available_for'] ?? '') === 'male' ? 'selected' : '' ?>>Male only</option>
                        <option value="female" <?= ($room_data['available_for'] ?? '') === 'female' ? 'selected' : '' ?>>Female only</option>
                        <option value="both" <?= ($room_data['available_for'] ?? '') === 'both' ? 'selected' : '' ?>>Both</option>
                        <option value="family" <?= ($room_data['available_for'] ?? '') === 'family' ? 'selected' : '' ?>>Family</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="rent_type">Rent Type:</label>
                    <select id="rent_type" name="rent_type" required>
                        <option value="monthly" <?= ($room_data['rent_type'] ?? '') === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                        <option value="yearly" <?= ($room_data['rent_type'] ?? '') === 'yearly' ? 'selected' : '' ?>>Yearly</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="rent_amount">Rent Amount (Rs.):</label>
                    <input type="number" id="rent_amount" name="rent_amount" step="0.01" min="0" value="<?= htmlspecialchars($room_data['rent_amount'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="people_limit">Maximum Occupants:</label>
                    <input type="number" id="people_limit" name="people_limit" min="1" value="<?= htmlspecialchars($room_data['people_limit'] ?? '1') ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Facilities:</label>
                    <div class="checkbox-container">
                        <label><input type="checkbox" name="water_included" value="1" <?= isset($room_data['water_included']) ? 'checked' : '' ?>> Water Included</label>
                        <label><input type="checkbox" name="electricity_included" value="1" <?= isset($room_data['electricity_included']) ? 'checked' : '' ?>> Electricity Included</label>
                        <label><input type="checkbox" name="facilities[]" value="WiFi" <?= in_array('WiFi', $room_data['facilities'] ?? []) ? 'checked' : '' ?>> WiFi</label>
                        <label><input type="checkbox" name="facilities[]" value="Parking" <?= in_array('Parking', $room_data['facilities'] ?? []) ? 'checked' : '' ?>> Parking</label>
                    </div>
                </div>

                <h2 class="section-title">Location Details</h2>
                <div class="form-group"><label for="state">State:</label><input type="text" name="state" value="<?= htmlspecialchars($room_data['state'] ?? '') ?>" required></div>
                <div class="form-group"><label for="district">District:</label><input type="text" name="district" value="<?= htmlspecialchars($room_data['district'] ?? '') ?>" required></div>
                <div class="form-group"><label for="city">City:</label><input type="text" name="city" value="<?= htmlspecialchars($room_data['city'] ?? '') ?>" required></div>
                <div class="form-group"><label for="street">Street:</label><input type="text" name="street" value="<?= htmlspecialchars($room_data['street'] ?? '') ?>" required></div>
                <div class="form-group"><label for="full_address">Full Address:</label><input type="text" name="full_address" value="<?= htmlspecialchars($room_data['full_address'] ?? '') ?>" required></div>
                <div class="form-group"><label for="regular_room_images">Room Images (Max 5):</label><input type="file" name="room_images[]" accept="image/*" multiple required></div>
            </div>

            <!-- SHORT TERM SECTION -->
            <div id="shortTermBtn" class="form-section <?= $rental_type === 'short_term' ? 'active' : 'hidden' ?>">
                <h2 class="section-title">Short Term Room Details</h2>
                
                <div class="form-group"><label>Company Name:</label><input type="text" name="company_name" value="<?= htmlspecialchars($room_data['company_name'] ?? '') ?>" required></div>
                <div class="form-group"><label>Title:</label><input type="text" name="short_title" value="<?= htmlspecialchars($room_data['short_title'] ?? '') ?>" required></div>
                <div class="form-group"><label>Description:</label><textarea name="short_description" required><?= htmlspecialchars($room_data['short_description'] ?? '') ?></textarea></div>
                <div class="form-group">
                    <label>Room Type:</label>
                    <select name="short_term_room_type" required>
                        <option value="">Select Type</option>
                        <option value="1bed_bath" <?= ($room_data['short_term_room_type'] ?? '') === '1bed_bath' ? 'selected' : '' ?>>1 Bed with Bathroom</option>
                        <option value="2bed_bath" <?= ($room_data['short_term_room_type'] ?? '') === '2bed_bath' ? 'selected' : '' ?>>2 Beds with Bathroom</option>
                        <option value="3bed_bath" <?= ($room_data['short_term_room_type'] ?? '') === '3bed_bath' ? 'selected' : '' ?>>3 Beds with Bathroom</option>
                    </select>
                </div>
                <div class="form-group"><label>Maximum Guests:</label><input type="number" name="max_guests" min="1" value="<?= htmlspecialchars($room_data['max_guests'] ?? '1') ?>" required></div>
                <div class="form-group"><label>Rent Amount (Rs. per day):</label><input type="number" name="short_term_rent_amount" step="0.01" min="0" value="<?= htmlspecialchars($room_data['short_term_rent_amount'] ?? '') ?>" required></div>
                
                <div class="form-group">
                    <label>Facilities:</label>
                    <div class="checkbox-container">
                        <label><input type="checkbox" name="facilities[]" value="WiFi" <?= in_array('WiFi', $room_data['facilities'] ?? []) ? 'checked' : '' ?>> WiFi</label>
                        <label><input type="checkbox" name="facilities[]" value="Parking" <?= in_array('Parking', $room_data['facilities'] ?? []) ? 'checked' : '' ?>> Parking</label>
                        <label><input type="checkbox" name="facilities[]" value="AC" <?= in_array('AC', $room_data['facilities'] ?? []) ? 'checked' : '' ?>> AC</label>
                        <label><input type="checkbox" name="facilities[]" value="TV" <?= in_array('TV', $room_data['facilities'] ?? []) ? 'checked' : '' ?>> TV</label>
                        <label><input type="checkbox" name="facilities[]" value="Kitchen" <?= in_array('Kitchen', $room_data['facilities'] ?? []) ? 'checked' : '' ?>> Kitchen</label>
                    </div>
                </div>

                <h2 class="section-title">Location Details</h2>
                <div class="form-group"><label>State:</label><input type="text" name="short_state" value="<?= htmlspecialchars($room_data['short_state'] ?? '') ?>" required></div>
                <div class="form-group"><label>District:</label><input type="text" name="short_district" value="<?= htmlspecialchars($room_data['short_district'] ?? '') ?>" required></div>
                <div class="form-group"><label>City:</label><input type="text" name="short_city" value="<?= htmlspecialchars($room_data['short_city'] ?? '') ?>" required></div>
                <div class="form-group"><label>Street:</label><input type="text" name="short_street" value="<?= htmlspecialchars($room_data['short_street'] ?? '') ?>" required></div>
                <div class="form-group"><label>Full Address:</label><input type="text" name="short_full_address" value="<?= htmlspecialchars($room_data['short_full_address'] ?? '') ?>" required></div>
                <div class="form-group"><label>Room Images (Max 5):</label><input type="file" name="room_images[]" accept="image/*" multiple required></div>
            </div>

            <div class="form-submit"><button type="submit">Preview</button></div>
        </form>
    </div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const regularBtn = document.getElementById('regularBtn');
    const shortBtn = document.getElementById('shortTermBtn');
    const regularSection = document.getElementById('regular-section');
    const shortSection = document.getElementById('short-term-section');
    const rentalTypeInput = document.getElementById('rental_type_input');

    function toggle(type) {
        if (type === 'regular') {
            regularSection.classList.remove('hidden');
            shortSection.classList.add('hidden');
            regularBtn.classList.add('active');
            shortBtn.classList.remove('active');
            rentalTypeInput.value = 'regular';
        } else {
            shortSection.classList.remove('hidden');
            regularSection.classList.add('hidden');
            shortBtn.classList.add('active');
            regularBtn.classList.remove('active');
            rentalTypeInput.value = 'short_term';
        }
    }

    regularBtn.addEventListener('click', e => { e.preventDefault(); toggle('regular'); });
    shortBtn.addEventListener('click', e => { e.preventDefault(); toggle('short_term'); });

    toggle('<?= $rental_type ?>');
});
</script>
</body>
</html>
