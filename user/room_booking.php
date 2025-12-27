<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
include '../database/config.php';
include '../includes/header.php';

if (!isset($_GET['id']) || !isset($_GET['rental_type']) || !in_array($_GET['rental_type'], ['regular', 'short_term'])) {
    header("Location: home.php");
    exit;
}

$room_id = (int)$_GET['id'];
$rental_type = $_GET['rental_type'];
$errors = [];

// Fetch room details
if ($rental_type === 'short_term') {
    $stmt = $conn->prepare("SELECT s.id, s.room_type, s.rent_amount, 'Per night' as rent_type, l.full_address, o.name as owner_name, s.company_name, s.max_guests, (SELECT image_path FROM short_term_room_images WHERE short_term_room_id = s.id LIMIT 1) as image_path FROM short_term_rooms s JOIN locations l ON s.location_id = l.id JOIN owners o ON s.owner_id = o.id WHERE s.id = ?");
} else {
    $stmt = $conn->prepare("SELECT r.id, r.room_type, r.rent_amount, r.rent_type, l.full_address, o.name as owner_name, r.people_limit as max_guests, r.description, (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) as image_path FROM rooms r JOIN locations l ON r.location_id = l.id JOIN owners o ON r.owner_id = o.id WHERE r.id = ?");
}
$stmt->bind_param("i", $room_id);
$stmt->execute();
$result = $stmt->get_result();
$room = $result->fetch_assoc();
$stmt->close();

if (!$room) {
    echo "<div class='container mx-auto p-6'><p class='text-red-500'>Room not found.</p></div>";
    include '../includes/footer.php';
    exit;
}

// Prefill session data
$session_booking = $_SESSION['booking'] ?? [];

$prefill = function($key) use ($session_booking) {
    return htmlspecialchars($session_booking[$key] ?? '', ENT_QUOTES);
};

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_room'])) {
    $full_name = trim($_POST['full_name']);
    $contact_no = trim($_POST['contact_no']);
    $email = trim($_POST['email']);
    $message = trim($_POST['message'] ?? '');

    if (empty($full_name)) {
        $errors[] = "Full Name is required.";
    } elseif (!preg_match('/^[A-Za-z ]+$/', $full_name)) {
        $errors[] = "Full Name must contain only alphabets.";
    }

    if (!preg_match('/^98\d{8}$/', $contact_no)) $errors[] = "Enter a valid 10-digit Nepalese mobile number starting with 98.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Enter a valid email address.";

    if ($rental_type === 'regular') {
        $gender = $_POST['gender'] ?? '';
        $relationship = trim($_POST['relationship'] ?? '');
        $purpose = $_POST['purpose'] ?? '';
        $job_info = trim($_POST['job_info'] ?? '');
        $permanent_address = trim($_POST['permanent_address'] ?? '');

        if (empty($gender)) $errors[] = "Gender is required.";
        if (empty($purpose)) $errors[] = "Purpose is required.";
        if ($purpose === 'Job' && empty($job_info)) $errors[] = "Job info is required when purpose is Job.";
        if (empty($permanent_address)) $errors[] = "Permanent Address is required.";

        // Only validate no_of_people if room is NOT 1BHK or 2BHK
        if (!in_array(strtolower($room['room_type']), ['1bhk', '2bhk'])) {
            $no_of_people = intval($_POST['no_of_people']);
            if ($no_of_people < 1 || $no_of_people > $room['max_guests']) $errors[] = "Number of guests must be between 1 and " . $room['max_guests'];
        } else {
            $no_of_people = null;
        }

        $booking_data = compact('room_id','rental_type','full_name','contact_no','email','no_of_people','message','gender','relationship','purpose','job_info','permanent_address');
    } else {
        $company_name = trim($_POST['company_name'] ?? '');
        $check_in = $_POST['check_in'] ?? '';
        $check_out = $_POST['check_out'] ?? '';

        if (empty($company_name)) $errors[] = "Company name is required.";
        if (empty($check_in)) $errors[] = "Check-in date is required.";
        if (empty($check_out)) $errors[] = "Check-out date is required.";
        if ($check_in >= $check_out) $errors[] = "Check-out date must be after check-in date.";

        $no_of_people = intval($_POST['no_of_people']); // Keep for short-term if needed
        $booking_data = compact('room_id','rental_type','full_name','contact_no','email','no_of_people','message','company_name','check_in','check_out');
    }

    if (empty($errors)) {
        $_SESSION['booking'] = $booking_data;
        header("Location: process_payment.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Book <?= htmlspecialchars($room['room_type']) ?> | Room Rental</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://kit.fontawesome.com/4ad58b7a7b.js" crossorigin="anonymous"></script>
</head>
<body class="bg-gray-100">
<div class="max-w-6xl mx-auto py-8 px-4">
    <a href="room_dtls.php?id=<?= $room_id ?>&rental_type=<?= $rental_type ?>" class="text-blue-600 hover:underline mb-4 inline-block"><i class="fas fa-arrow-left"></i> Back</a>

    <div class="grid lg:grid-cols-3 gap-8">

        <!-- Room Info -->
        <div class="lg:col-span-1 bg-white rounded shadow p-4">
            <img src="<?= !empty($room['image_path']) ? '../uploads/' . $room['image_path'] : '../assets/images/room-placeholder.jpg' ?>" alt="Room Image" class="w-full h-48 object-cover rounded">
            <h2 class="text-xl font-bold mt-4"><?= htmlspecialchars($room['room_type']) ?></h2>

            <?php if ($rental_type === 'regular'): ?>
                <p class="text-gray-600"><?= htmlspecialchars($room['full_address']) ?></p>
                <p class="text-sm text-gray-500 mt-1">Owner: <?= htmlspecialchars($room['owner_name']) ?></p>
                <p class="font-semibold text-lg mt-2">NPR <?= number_format($room['rent_amount']) ?>/<?= htmlspecialchars($room['rent_type']) ?></p>
                <?php if (!empty($room['description'])): ?>
                    <p class="text-sm text-gray-700 mt-4 border-t pt-2"><?= htmlspecialchars($room['description']) ?></p>
                <?php endif; ?>
            <?php else: ?>
                <p class="text-sm text-gray-500 mt-1">Company: <?= htmlspecialchars($room['company_name']) ?></p>
                <p class="text-gray-600"><?= htmlspecialchars($room['full_address']) ?></p>
                <p class="font-semibold text-lg mt-2">NPR <?= number_format($room['rent_amount']) ?>/<?= htmlspecialchars($room['rent_type']) ?></p>
            <?php endif; ?>
        </div>

        <!-- Booking Form -->
        <div class="lg:col-span-2 bg-white p-6 rounded shadow">

            <?php if(!empty($errors)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 p-4 mb-4 rounded">
                    <?php foreach($errors as $err): ?><p><?= htmlspecialchars($err) ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <h2 class="text-xl font-semibold mb-2">Booking Details</h2>

                <div class="grid md:grid-cols-2 gap-6">

                    <input type="text" name="full_name" placeholder="Full Name" 
                           required pattern="[A-Za-z ]+" 
                           title="Full Name must contain only alphabets."
                           class="form-input w-full border rounded px-4 py-2"
                           value="<?= $prefill('full_name') ?>">

                    <?php if (!in_array(strtolower($room['room_type']), ['1bhk', '2bhk'])): ?>
                        <select name="no_of_people" required class="form-input w-full border rounded px-4 py-2">
                            <option value="">Guests</option>
                            <?php for ($i = 1; $i <= $room['max_guests']; $i++): ?>
                                <option value="<?= $i ?>" <?= ($prefill('no_of_people') == $i) ? 'selected' : '' ?>><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    <?php endif; ?>

                    <input type="email" name="email" placeholder="Email" required class="form-input w-full border rounded px-4 py-2" value="<?= $prefill('email') ?>">
                    <input type="tel" name="contact_no" placeholder="Phone" pattern="98[0-9]{8}" title="Enter a valid 10-digit Nepalese mobile number starting with 98" required class="form-input w-full border rounded px-4 py-2" value="<?= $prefill('contact_no') ?>">

                </div>

                <?php if ($rental_type === 'regular'): ?>
                    <div class="grid md:grid-cols-2 gap-6 mt-4">
                        <select name="gender" required class="form-input w-full border rounded px-4 py-2">
                            <option value="">Gender</option>
                            <option value="Male" <?= $prefill('gender')=='Male'?'selected':'' ?>>Male</option>
                            <option value="Female" <?= $prefill('gender')=='Female'?'selected':'' ?>>Female</option>
                            <option value="Other" <?= $prefill('gender')=='Other'?'selected':'' ?>>Other</option>
                        </select>
                        <input type="text" name="relationship" placeholder="Relationship" class="form-input w-full border rounded px-4 py-2" value="<?= $prefill('relationship') ?>">

                        <select name="purpose" onchange="toggleJobInfo()" required class="form-input w-full border rounded px-4 py-2">
                            <option value="">Purpose</option>
                            <option value="Study" <?= $prefill('purpose')=='Study'?'selected':'' ?>>Study</option>
                            <option value="Job" <?= $prefill('purpose')=='Job'?'selected':'' ?>>Job</option>
                            <option value="Other" <?= $prefill('purpose')=='Other'?'selected':'' ?>>Other</option>
                        </select>

                        <input type="text" name="job_info" id="jobInfoField" placeholder="Job Info (if Job selected)" class="form-input w-full border rounded px-4 py-2" style="display:<?= $prefill('purpose')=='Job'?'block':'none' ?>;" value="<?= $prefill('job_info') ?>">

                        <textarea name="permanent_address" placeholder="Permanent Address" rows="3" required class="form-input w-full border rounded px-4 py-2 md:col-span-2"><?= $prefill('permanent_address') ?></textarea>
                    </div>
                <?php else: ?>
                    <div class="grid md:grid-cols-2 gap-6 mt-4">
                        <input type="text" name="company_name" placeholder="Company Name" required class="form-input w-full border rounded px-4 py-2" value="<?= $prefill('company_name') ?>">
                        <input type="text" name="check_in" id="check_in" placeholder="Check-in Date" required class="form-input w-full border rounded px-4 py-2" value="<?= $prefill('check_in') ?>">
                        <input type="text" name="check_out" id="check_out" placeholder="Check-out Date" required class="form-input w-full border rounded px-4 py-2" value="<?= $prefill('check_out') ?>">
                    </div>
                <?php endif; ?>

                <textarea name="message" placeholder="Additional Message" rows="4" class="form-input w-full border rounded px-4 py-2"><?= $prefill('message') ?></textarea>

                <button type="submit" name="book_room" class="btn-primary text-black py-3 w-full rounded text-lg bg-blue-500 hover:bg-blue-600">
                    Proceed to Payment
                </button>
            </form>
        </div>
    </div>
</div>

<script>
flatpickr("#check_in", { altInput: true, altFormat: "F j, Y", dateFormat: "Y-m-d", minDate: "today" });
flatpickr("#check_out", { altInput: true, altFormat: "F j, Y", dateFormat: "Y-m-d", minDate: "today" });

function toggleJobInfo() {
    const purpose = document.querySelector('select[name="purpose"]').value;
    const jobField = document.getElementById('jobInfoField');
    jobField.style.display = (purpose === 'Job') ? 'block' : 'none';
}
</script>

<?php include '../includes/footer.php'; ?>
</body>
</html>
