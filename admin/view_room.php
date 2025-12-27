<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

require_once '../database/config.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

if (!isset($_GET['id']) || !isset($_GET['type'])) {
    die("Invalid request.");
}

$room_id = (int)$_GET['id'];
$type = $_GET['type'];   // 'regular' or 'short_term'

// ===========================
// FETCH ROOM DATA
// ===========================
if ($type === 'regular') {

    $stmt = $conn->prepare("
        SELECT r.*, o.owner_name, o.owner_phone, o.owner_email
        FROM rooms r
        LEFT JOIN owners o ON r.owner_id = o.id
        WHERE r.id = ?
    ");
}

else if ($type === 'short_term') {

    $stmt = $conn->prepare("
        SELECT r.*, o.owner_name, o.owner_phone, o.owner_email
        FROM short_term_rooms r
        LEFT JOIN owners o ON r.owner_id = o.id
        WHERE r.id = ?
    ");
}

$stmt->bind_param("i", $room_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Room not found.");
}

$room = $result->fetch_assoc();

// ===========================
// FETCH AMENITIES (table: room_amenties)
// ===========================
$amenities_stmt = $conn->prepare("
    SELECT amenity_name 
    FROM room_amenties 
    WHERE room_id = ?
");
$amenities_stmt->bind_param("i", $room_id);
$amenities_stmt->execute();
$amenities_result = $amenities_stmt->get_result();

$amenities = [];
while ($row = $amenities_result->fetch_assoc()) {
    $amenities[] = $row['amenity_name'];
}

// ===========================
// FETCH ROOM IMAGES
// ===========================
$img_stmt = $conn->prepare("
    SELECT image_path 
    FROM room_images 
    WHERE room_id = ?
");
$img_stmt->bind_param("i", $room_id);
$img_stmt->execute();
$img_res = $img_stmt->get_result();

$images = [];
while ($row = $img_res->fetch_assoc()) {
    $images[] = $row['image_path'];
}

?>

<!DOCTYPE html>
<html>
<head>
<title>View Room Details</title>
<style>
body{
    font-family: Arial, sans-serif;
    background: #f5f5f5;
}
.container{
    width: 80%;
    margin: auto;
    background: #fff;
    padding: 20px;
    border-radius: 8px;
}
.btn{
    padding: 10px 20px;
    border-radius: 6px;
    text-decoration: none;
    color: white;
    margin-right: 10px;
}
.btn-green{ background: green; }
.btn-yellow{ background: #d1a300; }
.btn-red{ background: red; }
.room-images img{
    width: 200px;
    height: 150px;
    margin: 10px;
    border-radius: 8px;
}
.amenities-box{
    background: #eef3ff;
    padding: 10px;
    border-radius: 8px;
    width: 40%;
}
</style>
</head>

<body>
<div class="container">
    <h2>Room Details</h2>

    <div style="margin-top: 20px;">

        <!-- VERIFY BUTTON -->
        <?php if ($room['is_verified'] == 0) { ?>
            <a href="verify_room.php?id=<?php echo $room_id; ?>&type=<?php echo $type; ?>"
               class="btn btn-green">
               ✔ Verify Room
            </a>

            <!-- REJECT BUTTON -->
            <a href="reject_room.php?id=<?php echo $room_id; ?>&type=<?php echo $type; ?>"
               onclick="return confirm('Are you sure you want to reject this room?');"
               class="btn btn-yellow">
               ✖ Reject Room
            </a>

        <?php } else { ?>
            <span class="btn" style="background:#888;">Room Verified ✔</span>
        <?php } ?>

        <!-- DELETE BUTTON -->
        <a href="delete_room.php?id=<?php echo $room_id; ?>&type=<?php echo $type; ?>"
           onclick="return confirm('❗ This will permanently delete the room. Continue?');"
           class="btn btn-red">
           🗑 Delete Room
        </a>

    </div>

    <h3><?php echo htmlspecialchars($room['title']); ?></h3>

    <p><strong>Price:</strong> NPR <?php echo $room['price']; ?></p>
    <p><strong>Location:</strong> <?php echo $room['location']; ?></p>
    <p><strong>Description:</strong> <?php echo nl2br($room['description']); ?></p>

    <p><strong>Owner:</strong> <?php echo $room['owner_name']; ?></p>
    <p><strong>Phone:</strong> <?php echo $room['owner_phone']; ?></p>
    <p><strong>Email:</strong> <?php echo $room['owner_email']; ?></p>

    <h3>Amenities</h3>
    <div class="amenities-box">
        <?php 
        if (empty($amenities)) echo "No amenities listed."; 
        else echo implode(", ", $amenities);
        ?>
    </div>

    <h3>Room Images</h3>
    <div class="room-images">
        <?php
        if (empty($images)) {
            echo "<p>No images uploaded.</p>";
        } else {
            foreach ($images as $img) {
                echo "<img src='../uploads/rooms/$img' alt='room image'>";
            }
        }
        ?>
    </div>

</div>
</body>
</html>
