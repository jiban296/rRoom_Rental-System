<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include '../database/config.php';
include '../includes/header.php';

$rooms_per_page = 12;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $rooms_per_page;
$rental_type = isset($_GET['rental_type']) && in_array($_GET['rental_type'], ['regular', 'short_term']) ? $_GET['rental_type'] : 'regular';

// Helper function to safely escape output
function h($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Initialize WHERE clauses array
$where = ["status = 'approved'"]; // Only show approved rooms
$where[] = "is_verified = TRUE"; // Only show verified rooms

// Escape search term safely
if (!empty($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
    if ($rental_type === 'regular') {
        $where[] = "(l.city LIKE '%$search%' 
            OR l.state LIKE '%$search%' 
            OR l.district LIKE '%$search%'
            OR r.title LIKE '%$search%'
            OR r.room_type LIKE '%$search%')";
    } else {
        $where[] = "(l.city LIKE '%$search%' 
            OR l.state LIKE '%$search%' 
            OR l.district LIKE '%$search%'
            OR s.company_name LIKE '%$search%'
            OR s.room_type LIKE '%$search%')";
    }
}

// Escape room_type filter safely
if (!empty($_GET['room_type'])) {
    $roomType = $conn->real_escape_string($_GET['room_type']);
    if ($rental_type === 'regular') {
        $where[] = "r.room_type = '$roomType'";
    } else {
        $where[] = "s.room_type = '$roomType'";
    }
}

// Exclude booked/unavailable rooms
if ($rental_type === 'regular') {
    // On ly show rooms that are currently available
    $where[] = "r.is_available = 1";
} else {
    // For short-term stays, hide rooms currently occupied today
    $where[] = "NOT EXISTS (SELECT 1 FROM room_availability ra WHERE ra.room_id = s.id AND ra.rental_type = 'short_term' AND ra.start_date <= CURDATE() AND ra.end_date >= CURDATE())";
}

// Build base query
if ($rental_type === 'short_term') {
    $sql = "SELECT s.id, s.company_name AS title, s.room_type, s.rent_amount, 
            s.max_guests AS people_limit,
            l.city, l.state, l.district, 'short_term' AS rental_type,
            'day' AS rent_type, 0 AS water_included, 0 AS electricity_included,
            NULL AS rating
            FROM short_term_rooms s
            JOIN locations l ON s.location_id = l.id
            WHERE " . implode(' AND ', $where);
} else {
    $sql = "SELECT r.id, r.title, r.room_type, r.rent_amount, r.rent_type,
            r.people_limit, r.description, r.water_included, 
            r.electricity_included, r.rating,
            l.city, l.state, l.district, 'regular' AS rental_type
            FROM rooms r
            JOIN locations l ON r.location_id = l.id
            WHERE " . implode(' AND ', $where);
}

// Sorting
if (isset($_GET['filter'])) {
    $sortField = ($rental_type === 'short_term') ? 's.' : 'r.';
    
    switch ($_GET['filter']) {
        case 'price_asc':
            $sql .= " ORDER BY {$sortField}rent_amount ASC";
            break;
        case 'price_desc':
            $sql .= " ORDER BY {$sortField}rent_amount DESC";
            break;
        case 'rating':
            if ($rental_type === 'regular') {
                $sql .= " ORDER BY r.rating DESC";
            } else {
                $sql .= " ORDER BY s.id DESC"; // fallback
            }
            break;
        case 'newest':
            $sql .= " ORDER BY {$sortField}id DESC";
            break;
        default:
            $sql .= " ORDER BY {$sortField}id DESC";
    }
} else {
    $sql .= " ORDER BY " . ($rental_type === 'short_term' ? 's.id' : 'r.id') . " DESC";
}

// Pagination
$sql .= " LIMIT $offset, $rooms_per_page";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= $rental_type === 'short_term' ? 'Verified Short Term Stays' : 'Verified Available Rooms' ?> | Room Rental</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet" />
    <style>
        .room-card {
            transition: all 0.3s ease;
        }
        .room-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }
        .price-tag {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-weight: bold;
        }
        .rental-type-tabs .active {
            background-color: #2563eb;
            color: white;
        }
        .star-rating {
            color: #f59e0b;
        }
        .guest-favorite-badge {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background-color: #ff385c;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.75rem;
            font-weight: bold;
        }
        .verified-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: rgba(16, 185, 129, 0.9);
            color: white;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            z-index: 10;
        }
    </style>
</head>
<body class="bg-gray-50">

<!-- Hero Section -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-16">
    <div class="container mx-auto px-4 text-center">
        <h1 class="text-4xl font-bold mb-4">
            <?= $rental_type === 'short_term' ? 'Find Verified Short-Term Stays' : 'Find Verified Rooms' ?>
        </h1>
        <p class="text-xl mb-8">
            <?= $rental_type === 'short_term' ? 'Discover comfortable hotels and resorts for short stays' : 'Discover comfortable and affordable rooms across the country' ?>
        </p>
        
        <!-- Rental Type Tabs -->
        <div class="flex justify-center mb-6">
            <div class="inline-flex rounded-md shadow-sm rental-type-tabs">
                <a href="?rental_type=regular<?= isset($_GET['search']) ? '&search='.h($_GET['search']) : '' ?><?= isset($_GET['room_type']) ? '&room_type='.h($_GET['room_type']) : '' ?><?= isset($_GET['filter']) ? '&filter='.h($_GET['filter']) : '' ?>"
                   class="px-6 py-3 text-sm font-medium rounded-l-lg focus:outline-none focus:ring-2 focus:ring-blue-500 <?= $rental_type === 'regular' ? 'bg-blue-700 text-white' : 'bg-white text-gray-700' ?>">
                    <i class="fas fa-home mr-2"></i> Regular Rooms
                </a>
                <a href="?rental_type=short_term<?= isset($_GET['search']) ? '&search='.h($_GET['search']) : '' ?><?= isset($_GET['room_type']) ? '&room_type='.h($_GET['room_type']) : '' ?><?= isset($_GET['filter']) ? '&filter='.h($_GET['filter']) : '' ?>"
                   class="px-6 py-3 text-sm font-medium rounded-r-lg focus:outline-none focus:ring-2 focus:ring-blue-500 <?= $rental_type === 'short_term' ? 'bg-blue-700 text-white' : 'bg-white text-gray-700' ?>">
                    <i class="fas fa-hotel mr-2"></i> Short Term Rooms
                </a>
            </div>
        </div>

        <!-- Search and Filter Section -->
        <form method="GET" class="max-w-4xl mx-auto bg-gray-50 rounded-lg shadow-md p-6 border border-gray-200">
            <input type="hidden" name="rental_type" value="<?= h($rental_type) ?>">
            
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="md:col-span-2">
                    <input type="text" name="search" placeholder="Search by location, room type..." 
                        value="<?= h($_GET['search'] ?? '') ?>"
                        class="w-full p-3 text-gray-700 bg-white border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-400 focus:border-blue-400 placeholder-gray-400">
                </div>
            
                <div>
                    <select name="room_type" class="w-full p-3 bg-white border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-400 focus:border-blue-400 text-gray-700">
                        <option value="">All Types</option>
                        <?php if ($rental_type === 'regular'): ?>
                            <option value="single room" <?= (($_GET['room_type'] ?? '') === 'single room') ? 'selected' : '' ?>>Single room</option>
                            <option value="double room" <?= (($_GET['room_type'] ?? '') === 'double room') ? 'selected' : '' ?>>Double room</option>
                            <option value="1bhk" <?= (($_GET['room_type'] ?? '') === '1bhk') ? 'selected' : '' ?>>1BHK</option>
                            <option value="2bhk" <?= (($_GET['room_type'] ?? '') === '2bhk') ? 'selected' : '' ?>>2BHK</option>
                        <?php else: ?>
                            <option value="single_bed" <?= (($_GET['room_type'] ?? '') === 'single_bed') ? 'selected' : '' ?>>Single Bed</option>
                            <option value="double_bed" <?= (($_GET['room_type'] ?? '') === 'double_bed') ? 'selected' : '' ?>>Double Bed</option>
                            <option value="triple_bed" <?= (($_GET['room_type'] ?? '') === 'triple_bed') ? 'selected' : '' ?>>Triple Bed</option>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div>
                    <select name="filter" class="w-full p-3 bg-white border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-400 focus:border-blue-400 text-gray-700">
                        <option value="">Sort by</option>
                        <option value="price_asc" <?= (($_GET['filter'] ?? '') === 'price_asc') ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_desc" <?= (($_GET['filter'] ?? '') === 'price_desc') ? 'selected' : '' ?>>Price: High to Low</option>
                        <option value="rating" <?= (($_GET['filter'] ?? '') === 'rating') ? 'selected' : '' ?>>Highest Rating</option>
                        <option value="newest" <?= (($_GET['filter'] ?? '') === 'newest') ? 'selected' : '' ?>>Newest First</option>
                    </select>
                </div>
            </div>
            
            <div class="mt-4">
                <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white font-medium py-3 px-6 rounded-lg transition duration-300 shadow-sm">
                    <i class="fas fa-search mr-2"></i> Search <?= $rental_type === 'short_term' ? 'rooms' : 'Rooms' ?>
                </button>
            </div>
        </form>
    </div>
</section>

<!-- Rooms Section -->
<section class="py-12">
    <div class="container mx-auto px-4">
        <h2 class="text-3xl font-bold mb-8 text-gray-800">
            <?= $rental_type === 'short_term' ? 'Verified Short-Term Rooms' : 'Verified Rooms' ?>
        </h2>
        
        <?php if ($result && $result->num_rows > 0): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
                <?php while ($row = $result->fetch_assoc()):
                    $roomId = $row['id'];
                    
                    if ($row['rental_type'] === 'short_term') {
                        $imgSql = "SELECT image_path FROM short_term_room_images WHERE short_term_room_id = $roomId LIMIT 1";
                    } else {
                        $imgSql = "SELECT image_path FROM room_images WHERE room_id = $roomId LIMIT 1";
                    }
                    
                    $imgResult = $conn->query($imgSql);
                    if ($imgResult && $imgResult->num_rows > 0) {
                        $imgRow = $imgResult->fetch_assoc();
                        $imgSrc = "../uploads/" . basename($imgRow['image_path']);
                    } else {
                        $imgSrc = "https://via.placeholder.com/300x200?text=Room+Image";
                    }
                    
                    $isGuestFavorite = isset($row['rating']) && $row['rating'] > 4.5;
                ?>
                <div class="room-card bg-white rounded-xl overflow-hidden shadow-md relative">
                    <?php if ($isGuestFavorite): ?>
                        <div class="guest-favorite-badge">
                            <i class="fas fa-heart mr-1"></i> Guest favorite
                        </div>
                    <?php endif; ?>
                    
                    <div class="verified-badge">
                        <i class="fas fa-check-circle mr-1"></i> Verified
                    </div>
                    
                    <img src="<?= h($imgSrc) ?>" alt="Room Image" class="w-full h-48 object-cover">

                    <div class="px-6 pt-4">
                        <span class="text-lg font-bold text-blue-600">
                            NPR <?= h($row['rent_amount']) ?>/<?= $row['rental_type'] === 'short_term' ? 'night' : h($row['rent_type']) ?>
                        </span>
                    </div>

                    <div class="p-6 pt-2">
                        <div class="flex justify-between items-start mb-2">
                            <h3 class="text-xl font-bold text-gray-800"><?= h($row['title']) ?></h3>
                            <?php if (isset($row['rating']) && $row['rating'] > 0): ?>
                                <div class="flex items-center">
                                    <span class="star-rating mr-1">
                                        <i class="fas fa-star"></i>
                                    </span>
                                    <span><?= h($row['rating']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="flex items-center text-gray-600 mb-3">
                            <i class="fas fa-map-marker-alt mr-2"></i>
                            <span><?= h($row['city']) . ", " . h($row['state']) ?></span>
                        </div>

                        <div class="flex flex-wrap gap-2 mb-4">
                            <span class="bg-gray-100 text-gray-800 text-xs px-2.5 py-0.5 rounded">
                                <i class="fas fa-user-friends mr-1"></i> <?= h($row['people_limit']) ?> guests
                            </span>

                            <?php if (isset($row['water_included']) && $row['water_included']): ?>
                                <span class="bg-gray-100 text-gray-800 text-xs px-2.5 py-0.5 rounded">
                                    <i class="fas fa-tint mr-1"></i> Water
                                </span>
                            <?php endif; ?>
                            <?php if (isset($row['electricity_included']) && $row['electricity_included']): ?>
                                <span class="bg-gray-100 text-gray-800 text-xs px-2.5 py-0.5 rounded">
                                    <i class="fas fa-bolt mr-1"></i> Electricity
                                </span>
                            <?php endif; ?>
                        </div>

                        <?php
                            $redirectUrlAfterLogin = "user/room_dtls.php?id=" . $roomId . "&rental_type=" . $row['rental_type'];

                            if (isset($_SESSION['user_id'])) {
                                $viewUrl = "room_dtls.php?id=" . $roomId . "&rental_type=" . $row['rental_type'];
                            } else {
                                $viewUrl = "../login.php?redirect=" . urlencode($redirectUrlAfterLogin);
                            }
                        ?>
                        <a href="<?= $viewUrl ?>" 
                           class="block w-full text-center bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition duration-300">
                            <?= $row['rental_type'] === 'short_term' ? 'View Details' : 'View Details' ?>
                        </a>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="bg-gray-100 rounded-lg p-8 text-center">
                <i class="fas fa-search fa-3x text-gray-400 mb-4"></i>
                <h3 class="text-xl font-medium text-gray-700 mb-2">
                    No verified <?= $rental_type === 'short_term' ? 'short-term stays' : 'rooms' ?> found
                </h3>
                <p class="text-gray-500">Try adjusting your search or filter criteria</p>
                <a href="home.php?rental_type=<?= h($rental_type) ?>" class="mt-4 inline-block text-blue-600 hover:text-blue-800">
                    <i class="fas fa-undo mr-2"></i> Reset filters
                </a>
            </div>
        <?php endif; ?>

        <!-- Pagination -->
        <?php
        if ($rental_type === 'short_term') {
            $count_sql = "SELECT COUNT(*) as total FROM short_term_rooms s JOIN locations l ON s.location_id = l.id WHERE " . implode(' AND ', $where);
        } else {
            $count_sql = "SELECT COUNT(*) as total FROM rooms r JOIN locations l ON r.location_id = l.id WHERE " . implode(' AND ', $where);
        }

        $count_result = $conn->query($count_sql);
        $total_rooms = $count_result ? $count_result->fetch_assoc()['total'] : 0;
        $total_pages = ceil($total_rooms / $rooms_per_page);

        if ($total_pages > 1): ?>
        <div class="mt-12 flex justify-center">
            <nav class="inline-flex rounded-md shadow">
                <?php if ($page > 1): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" 
                       class="px-3 py-2 rounded-l-md border border-gray-300 bg-white text-gray-500 hover:bg-gray-50">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                       class="<?= $i == $page ? 'bg-blue-600 text-white' : 'bg-white text-gray-500 hover:bg-gray-50' ?> 
                              px-3 py-2 border-t border-b border-gray-300">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" 
                       class="px-3 py-2 rounded-r-md border border-gray-300 bg-white text-gray-500 hover:bg-gray-50">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include '../includes/footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const today = new Date().toISOString().split('T')[0];
        const checkInInput = document.querySelector('input[name="check_in"]');
        const checkOutInput = document.querySelector('input[name="check_out"]');
        
        if (checkInInput) {
            checkInInput.min = today;
            checkInInput.addEventListener('change', function() {
                if (this.value) {
                    const nextDay = new Date(this.value);
                    nextDay.setDate(nextDay.getDate() + 1);
                    checkOutInput.min = nextDay.toISOString().split('T')[0];
                    if (checkOutInput.value && new Date(checkOutInput.value) < nextDay) {
                        checkOutInput.value = '';
                    }
                }
            });
        }
    });
</script>
</body>
</html>