<?php
session_start();
require_once '../database/config.php';

// Check if editing
$is_edit = isset($_SESSION['edit_room_id']);
$room_data = $is_edit ? ($_SESSION['edit_room_data'] ?? []) : ($_SESSION['room_preview_data'] ?? []);

// Clear after use
unset($_SESSION['edit_room_data'], $_SESSION['edit_room_id'], $_SESSION['room_preview_data'], $_SESSION['add_room_errors']);

// Redirect if not owner
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'owner') {
    header("Location: owner_login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Short Term Room</title>
    <link rel="stylesheet" href="adding.css">
</head>
<body>
<div class="form-container">
    <h1 class="form-title">Add Short Term Room</h1>

    <?php if (!empty($errors)): ?>
        <div class="error-box">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form id="shortTermForm" action="preview_room.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="rental_type" value="short_term">

        <h2 class="section-title">Short Term Room Details</h2>

        <div class="form-group">
            <label for="company_name">Company Name:</label>
            <input type="text" id="company_name" name="company_name" 
                   value="<?= htmlspecialchars($room_data['company_name'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="title">Title:</label>
            <input type="text" id="title" name="title" 
                   value="<?= htmlspecialchars($room_data['title'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="description">Description:</label>
            <textarea id="description" name="description" required><?= 
                htmlspecialchars($room_data['description'] ?? '') 
            ?></textarea>
        </div>

        <div class="form-group">
            <label for="short_term_room_type">Room Type:</label>
            <select id="short_term_room_type" name="short_term_room_type" required>
                <option value="">Select Type</option>
                <option value="single_bed" <?= ($room_data['short_term_room_type'] ?? '') === 'single_bed' ? 'selected' : '' ?>>Single Bed</option>
                <option value="double_bed" <?= ($room_data['short_term_room_type'] ?? '') === 'double_bed' ? 'selected' : '' ?>>Double Beds</option>
                <option value="triple_bed" <?= ($room_data['short_term_room_type'] ?? '') === 'triple_bed' ? 'selected' : '' ?>>Triple Beds</option>
            </select>
        </div> 

        <div class="form-group">
            <label for="max_guests">Maximum Guests:</label>
            <input type="number" id="max_guests" name="max_guests" min="1"
                   value="<?= htmlspecialchars($room_data['max_guests'] ?? '1') ?>" required>
        </div>

        <div class="form-group">
            <label for="short_term_rent_amount">Rent Amount (Rs. per day):</label>
            <input type="number" id="short_term_rent_amount" name="rent_amount" step="0.01" min="0"
                   value="<?= htmlspecialchars($room_data['rent_amount'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label>Facilities:</label>
            <div class="checkbox-container">
                <?php
                $facilities = ["WiFi", "Parking", "AC", "TV", "Kitchen",
                               "Swimming Pool", "Gym", "Spa", "Restaurant", 
                               "Bar", "Laundry", "Room Service", "Conference Room", "Shuttle Service"];
                foreach ($facilities as $facility):
                    $checked = isset($room_data['facilities']) && is_array($room_data['facilities']) && in_array($facility, $room_data['facilities']) ? 'checked' : '';
                ?>
                    <label class="checkbox-label">
                        <input type="checkbox" name="facilities[]" value="<?= $facility ?>" <?= $checked ?>>
                        <span class="checkmark"></span> <?= $facility ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <h2 class="section-title">Location Details</h2>

        <div class="form-group">
            <label for="state">State:</label>
            <select id="state" name="state" required>
                <option value="">Select State</option>
                <?php
                $states = ["Province 1", "Province 2", "Bagmati Province", 
                           "Gandaki Province", "Lumbini Province", "Karnali Province", "Sudurpashchim Province"];
                foreach ($states as $state):
                    $selected = ($room_data['state'] ?? '') === $state ? 'selected' : '';
                    echo "<option value=\"$state\" $selected>$state</option>";
                endforeach;
                ?>
            </select>
        </div>

        <div class="form-group">
            <label for="district">District:</label>
            <select id="district" name="district" required>
                <option value="">Select District</option>
            </select>
        </div>

        <div class="form-group">
            <label for="municipality">Municipality:</label>
            <select id="municipality" name="municipality" required>
                <option value="">Select Municipality</option>
            </select>
        </div>

        <div class="form-group">
            <label for="city">City:</label>
            <input type="text" id="city" name="city" value="<?= htmlspecialchars($room_data['city'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="street">Street:</label>
            <input type="text" id="street" name="street" value="<?= htmlspecialchars($room_data['street'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="full_address">Full Address:</label>
            <input type="text" id="full_address" name="full_address" value="<?= htmlspecialchars($room_data['full_address'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label>Room Images (Min 1, Max 3):</label>
            <input type="file" id="room_images" name="room_images[]" accept="image/*" required>
            <?php if ($is_edit): ?>
                <p><small>Leave empty to keep existing images.</small></p>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <a href="room_owner.php" class="back-btn">Go Back</a>
            <button type="button" id="previewBtn" class="submit-btn">Preview Room</button>
        </div>
    </form>
</div>

<script>
const districtsByState = {
    "Province 1": ["Bhojpur","Dhankuta","Ilam","Jhapa","Khotang","Morang","Okhaldhunga","Panchthar","Sankhuwasabha","Solukhumbu","Sunsari","Taplejung","Terhathum","Udayapur"],
    "Province 2": ["Saptari","Siraha","Dhanusha","Mahottari","Sarlahi","Bara","Parsa","Rautahat"],
    "Bagmati Province": ["Sindhuli","Ramechhap","Dolakha","Bhaktapur","Dhading","Kathmandu","Kavrepalanchok","Lalitpur","Nuwakot","Rasuwa","Sindhupalchok","Chitwan","Makwanpur"],
    "Gandaki Province": ["Baglung","Gorkha","Kaski","Lamjung","Manang","Mustang","Myagdi","Nawalpur","Parbat","Syangja","Tanahun"],
    "Lumbini Province": ["Arghakhanchi","Banke","Bardiya","Dang","Eastern Rukum","Gulmi","Kapilvastu","NawalParasi","Palpa","Pyuthan","Rolpa","Rupandehi"],
    "Karnali Province": ["Dailekh","Dolpa","Humla","Jajarkot","Jumla","Kalikot","Mugu","Salyan","Surkhet","Western Rukum"],
    "Sudurpashchim Province": ["Achham","Baitadi","Bajhang","Bajura","Dadeldhura","Darchula","Doti","Kanchanpur","Kailali"]
};

// ---------- MUNICIPALITIES BY DISTRICT ----------
const municipalitiesByDistrict = {
    "Kathmandu": ["Kathmandu Metropolitan City","Kirtipur Municipality","Tokha Municipality","Budhanilkantha Municipality"],
    "Lalitpur": ["Lalitpur Metropolitan City","Godawari Municipality","Mahalaxmi Municipality"],
    "Bhaktapur": ["Bhaktapur Municipality","Madhyapur Thimi Municipality","Changunarayan Municipality"],
    "Chitwan": ["Bharatpur Metropolitan","Ratnanagar Municipality","Kalika Municipality","Khairahani Municipality"],
    "Jhapa": ["Birtamod Municipality","Mechinagar Municipality","Damak Municipality"],
    "Morang": ["Biratnagar Metropolitan City","Urlabari Municipality","Belbari Municipality","Sundar Haraicha Municipality","Ratuwamai Municipality","Rangeli Municipality","Letang Municipality","Pathari Shanishchare Municipality","Kanepokhari Rural Municipality","Gramthan Rural Municipality","Budhiganga Rural Municipality"],
    "Kaski": ["Pokhara Metropolitan City","Lekhnath Municipality"],
    "Rupandehi": ["Butwal Sub-Metropolitan City","Siddharthanagar Municipality","Tilottama Municipality","Lumbini Sanskritik Municipality","Devdaha Municipality","Sainamaina Municipality","Gaidahawa Rural Municipality","Kanchan Rural Municipality","Kotahimai Rural Municipality","Marchawari Rural Municipality","Mayadevi Rural Municipality","Om Satiya Rural Municipality","Rohini Rural Municipality","Sammarimai Rural Municipality","Siyari Rural Municipality"],
    "Syangja": ["Putalibazar Municipality","Waling Municipality","Galyang Municipality","Chapakot Municipality","Bhirkot Municipality","Aandhikhola Rural Municipality","Arjunchaupari Rural Municipality","Biruwa Rural Municipality","Harinas Rural Municipality","Kaligandaki Rural Municipality","Phedikhola Rural Municipality"],
    "Palpa": ["Tansen Municipality","Rampur Municipality","Bagnaskali Rural Municipality","Mathagadhi Rural Municipality","Nisdi Rural Municipality","Purbakhola Rural Municipality","Rainadevi Chhahara Rural Municipality","Rambha Rural Municipality","Ribdikot Rural Municipality","Tinau Rural Municipality"],
    "Biratnagar": ["Biratnagar Metropolitan City","Belbari Municipality","Sundar Haraicha Municipality","Urlabari Municipality","Rangeli Municipality","Letang Municipality","Ratuwamai Municipality","Kanepokhari Rural Municipality","Gramthan Rural Municipality","Budhiganga Rural Municipality"]
};

const stateSelect = document.getElementById("state");
const districtSelect = document.getElementById("district");
const municipalitySelect = document.getElementById("municipality");

// State → District
stateSelect.addEventListener("change", function() {
    districtSelect.innerHTML = '<option value="">Select District</option>';
    municipalitySelect.innerHTML = '<option value="">Select Municipality</option>';
    if (districtsByState[this.value]) {
        districtsByState[this.value].forEach(d => {
            let option = document.createElement("option");
            option.value = d;
            option.textContent = d;
            districtSelect.appendChild(option);
        });
    }
});

// District → Municipality
districtSelect.addEventListener("change", function() {
    municipalitySelect.innerHTML = '<option value="">Select Municipality</option>';
    if (municipalitiesByDistrict[this.value]) {
        municipalitiesByDistrict[this.value].forEach(m => {
            let option = document.createElement("option");
            option.value = m;
            option.textContent = m;
            municipalitySelect.appendChild(option);
        });
    }
});

// Pre-select saved values
document.addEventListener("DOMContentLoaded", function() {
    const savedState = "<?= $room_data['state'] ?? '' ?>";
    const savedDistrict = "<?= $room_data['district'] ?? '' ?>";
    const savedMunicipality = "<?= $room_data['municipality'] ?? '' ?>";

    if (savedState) {
        stateSelect.value = savedState;
        stateSelect.dispatchEvent(new Event("change"));
        if (savedDistrict) {
            districtSelect.value = savedDistrict;
            districtSelect.dispatchEvent(new Event("change"));
            if (savedMunicipality) municipalitySelect.value = savedMunicipality;
        }
    }
});

// Preview button
document.getElementById('previewBtn').addEventListener('click', function() {
    const form = document.getElementById('shortTermForm');
    const files = document.getElementById('room_images').files;

    if (files.length =< 1 || files.length > 3) {
        alert('Please upload 1 to 3 images for preview.');
        return;
    }

    document.querySelectorAll('input[name="images_base64[]"]').forEach(el => el.remove());

    const readerPromises = [];
    for (let i = 0; i < files.length; i++) {
        readerPromises.push(new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = e => resolve(e.target.result);
            reader.onerror = e => reject(e);
            reader.readAsDataURL(files[i]);
        }));
    }

    Promise.all(readerPromises).then(results => {
        results.forEach(b64 => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'images_base64[]';
            input.value = b64;
            form.appendChild(input);
        });
        form.submit();
    }).catch(err => {
        console.error(err);
        alert('Error reading images.');
    });
});
</script>

</body>
</html>
