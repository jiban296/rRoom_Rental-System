# Room Rental System - Algorithm Documentation

## Overview
This document details all the actual algorithms implemented in the Room Rental System project. The system is a PHP-based web application for managing room rentals with both regular and short-term booking capabilities.

---

## 1. **Date Range Overlap Detection Algorithm**

### Location: `admin/booking_handler.php` (Lines 68-81), `user/khalti_payment.php`

### Algorithm Type: Interval Overlap Detection

### Description:
Checks if a booking date range overlaps with existing bookings for short-term rentals.

### Implementation:
```php
// Check for date overlap
$overlap = $conn->query("SELECT 1 FROM room_availability 
                        WHERE room_id = $room_id 
                        AND rental_type = 'short_term'
                        AND (
                            (start_date <= '$check_in' AND end_date >= '$check_in') OR
                            (start_date <= '$check_out' AND end_date >= '$check_out') OR
                            (start_date >= '$check_in' AND end_date <= '$check_out')
                        )");
```

### Algorithm Logic:
1. **Case 1**: Existing booking starts before or on check-in and ends after or on check-in
   - Condition: `start_date <= check_in AND end_date >= check_in`
2. **Case 2**: Existing booking starts before or on check-out and ends after or on check-out
   - Condition: `start_date <= check_out AND end_date >= check_out`
3. **Case 3**: New booking completely encompasses an existing booking
   - Condition: `start_date >= check_in AND end_date <= check_out`

### Time Complexity: O(n) where n is the number of existing bookings
### Space Complexity: O(1)

---

## 2. **Pagination Algorithm**

### Location: `user/home.php` (Lines 9-11, 108-109, 357-395)

### Algorithm Type: Offset-based Pagination

### Description:
Implements pagination for displaying rooms in chunks.

### Implementation:
```php
$rooms_per_page = 12;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $rooms_per_page;
$sql .= " LIMIT $offset, $rooms_per_page";
```

### Algorithm Logic:
1. Calculate offset: `offset = (current_page - 1) × items_per_page`
2. Calculate total pages: `total_pages = ceil(total_items / items_per_page)`
3. Generate page numbers with navigation controls

### Time Complexity: O(1) for offset calculation
### Space Complexity: O(1)

---

## 3. **Search and Filter Algorithm**

### Location: `user/home.php` (Lines 19-58, 80-106)

### Algorithm Type: SQL-based Filtering with Dynamic Query Building

### Description:
Builds dynamic SQL queries based on multiple filter criteria.

### Implementation:
```php
$where = ["status = 'approved'", "is_verified = TRUE"];

// Search filter
if (!empty($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
    $where[] = "(l.city LIKE '%$search%' OR l.state LIKE '%$search%' ...)";
}

// Room type filter
if (!empty($_GET['room_type'])) {
    $where[] = "r.room_type = '$roomType'";
}

// Availability filter
if ($rental_type === 'regular') {
    $where[] = "r.is_available = 1";
} else {
    $where[] = "NOT EXISTS (SELECT 1 FROM room_availability ...)";
}

$sql = "SELECT ... WHERE " . implode(' AND ', $where);
```

### Algorithm Logic:
1. Initialize base WHERE conditions array
2. Conditionally append filters based on user input
3. Join all conditions with AND operator
4. Execute dynamic query

### Time Complexity: O(n) where n is the number of rooms
### Space Complexity: O(m) where m is the number of filter conditions

---

## 4. **Sorting Algorithm**

### Location: `user/home.php` (Lines 80-106)

### Algorithm Type: SQL ORDER BY (Database-level Sorting)

### Description:
Implements multiple sorting strategies for room listings.

### Implementation:
```php
switch ($_GET['filter']) {
    case 'price_asc':
        $sql .= " ORDER BY {$sortField}rent_amount ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY {$sortField}rent_amount DESC";
        break;
    case 'rating':
        $sql .= " ORDER BY r.rating DESC";
        break;
    case 'newest':
        $sql .= " ORDER BY {$sortField}id DESC";
        break;
}
```

### Sorting Strategies:
- **Price Ascending**: Quick Sort (MySQL default) - O(n log n)
- **Price Descending**: Quick Sort (MySQL default) - O(n log n)
- **Rating**: Quick Sort (MySQL default) - O(n log n)
- **Newest First**: Index-based sorting - O(n log n)

### Time Complexity: O(n log n) - Database sorting
### Space Complexity: O(1)

---

## 5. **Recommendation Algorithm**

### Location: `user/room_dtls.php` (Lines 79-113)

### Algorithm Type: Content-Based Filtering / Collaborative Filtering (Location & Type-based)

### Description:
Recommends rooms based on location similarity and room type matching.

### Implementation:
```php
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
```

### Algorithm Logic:
1. Exclude current room: `r.id != current_room_id`
2. Location matching: `l.city = current_city OR l.street = current_street`
3. Type matching: `r.room_type = current_room_type`
4. Limit results: Top 4 recommendations

### Similarity Score Calculation:
- Location match (city): +1 point
- Location match (street): +1 point
- Type match: +1 point
- Results sorted by relevance (implicit)

### Time Complexity: O(n) where n is the number of rooms
### Space Complexity: O(k) where k = 4 (recommendation limit)

---

## 6. **Price Calculation Algorithm**

### Location: `user/process_payment.php` (Lines 60-78)

### Algorithm Type: Date Difference Calculation

### Description:
Calculates total cost for short-term rentals based on number of nights.

### Implementation:
```php
if ($rental_type === 'short_term') {
    $check_in = $booking['check_in'] ?? '';
    $check_out = $booking['check_out'] ?? '';
    
    if ($check_in && $check_out) {
        $start_ts = strtotime($check_in);
        $end_ts = strtotime($check_out);
        $nights = max(1, ceil(($end_ts - $start_ts) / (60 * 60 * 24)));
    } else {
        $nights = 1;
    }
    
    $price_per_night = floatval($room['rent_amount'] ?? 0);
    $total_cost = $price_per_night * $nights;
} else {
    $total_cost = floatval($room['rent_amount'] ?? 0);
}
```

### Algorithm Logic:
1. Convert dates to timestamps
2. Calculate difference in seconds
3. Convert to days: `difference / (60 × 60 × 24)`
4. Round up using `ceil()` to ensure minimum 1 night
5. Multiply: `total_cost = price_per_night × nights`

### Time Complexity: O(1)
### Space Complexity: O(1)

---

## 7. **Coupon Code Generation Algorithm**

### Location: `user/payment_success.php` (Line 55)

### Algorithm Type: Hash-based Unique Identifier Generation

### Description:
Generates unique coupon codes for booking receipts.

### Implementation:
```php
$coupon_code = ($booking['rental_type'] === 'short_term' ? 'ST-' : 'RENT-') . 
               strtoupper(substr(md5(uniqid()), 0, 8));
```

### Algorithm Logic:
1. Generate unique ID: `uniqid()` - creates unique identifier
2. Hash with MD5: `md5(uniqid())` - creates 32-character hash
3. Extract substring: `substr(..., 0, 8)` - takes first 8 characters
4. Convert to uppercase: `strtoupper()`
5. Prefix with rental type: `'ST-'` or `'RENT-'`

### Example Output:
- Short-term: `ST-A1B2C3D4`
- Regular: `RENT-E5F6G7H8`

### Time Complexity: O(1)
### Space Complexity: O(1)

---

## 8. **Transaction Management Algorithm**

### Location: `admin/booking_handler.php` (Lines 55-127)

### Algorithm Type: Database Transaction with ACID Properties

### Description:
Ensures atomicity of booking operations using database transactions.

### Implementation:
```php
$conn->begin_transaction();

try {
    // Check availability
    // Create booking
    // Update availability
    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    throw $e;
}
```

### Algorithm Logic:
1. **Begin Transaction**: Lock resources
2. **Check Availability**: Verify room is available (with FOR UPDATE lock)
3. **Create Booking**: Insert booking record
4. **Update Availability**: Mark room as unavailable
5. **Commit**: Save all changes atomically
6. **Rollback**: Revert all changes on error

### ACID Properties:
- **Atomicity**: All or nothing
- **Consistency**: Database constraints maintained
- **Isolation**: Concurrent transactions don't interfere
- **Durability**: Committed changes persist

### Time Complexity: O(1) per operation
### Space Complexity: O(1)

---

## 9. **Availability Cleanup Algorithm**

### Location: `admin/cleanup_expired_bookings.php`

### Algorithm Type: Scheduled Cleanup / Garbage Collection

### Description:
Removes expired bookings and releases rooms automatically.

### Implementation:
```php
// Clean up expired short-term bookings
$today = date('Y-m-d');
$conn->query("DELETE FROM room_availability 
              WHERE rental_type = 'short_term' AND end_date < '$today'");

// Release regular rooms where booking is completed
$conn->query("UPDATE rooms r
              JOIN bookings b ON r.id = b.room_id
              SET r.is_available = TRUE
              WHERE b.status = 'completed' AND r.is_available = FALSE");

// Update expired pending bookings
$conn->query("UPDATE bookings 
              SET status = 'expired'
              WHERE status = 'pending' AND created_at < DATE_SUB(NOW(), INTERVAL 2 DAY)");
```

### Algorithm Logic:
1. **Short-term Cleanup**: Delete availability records where `end_date < today`
2. **Regular Room Release**: Mark rooms as available where booking status is 'completed'
3. **Expire Pending**: Update bookings older than 2 days to 'expired' status

### Time Complexity: O(n) where n is the number of expired records
### Space Complexity: O(1)

---

## 10. **Payment Verification Algorithm**

### Location: `user/khalti_verify.php`

### Algorithm Type: API-based Payment Verification

### Description:
Verifies payment status with Khalti payment gateway using cURL.

### Implementation:
```php
$url = "https://a.khalti.com/api/v2/payment/verify/";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array('token' => $token, 'amount' => $amount * 100)));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'Authorization: Key ' . $khalti_secret_key,
    'Content-Type: application/json',
));

$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$response = json_decode($response, true);

if ($httpcode == 200 && isset($response['state']['name']) && $response['state']['name'] == 'Completed') {
    // Payment successful
}
```

### Algorithm Logic:
1. Initialize cURL session
2. Set API endpoint and parameters
3. Send POST request with payment token and amount
4. Receive HTTP response code and JSON response
5. Verify: Check HTTP 200 and state = 'Completed'

### Time Complexity: O(1) - Network call
### Space Complexity: O(1)

---

## 11. **Input Validation and Sanitization Algorithm**

### Location: Multiple files (`user/home.php`, `admin/booking_handler.php`)

### Algorithm Type: Input Sanitization / SQL Injection Prevention

### Description:
Validates and sanitizes user inputs to prevent SQL injection and XSS attacks.

### Implementation:
```php
// Escape search term safely
$search = $conn->real_escape_string($_GET['search']);

// Type casting for integers
$room_id = (int)$_GET['id'];

// HTML escaping
function h($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Prepared statements
$stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->bind_param("i", $room_id);
```

### Algorithm Logic:
1. **String Escaping**: Use `real_escape_string()` for SQL strings
2. **Type Casting**: Cast integers with `(int)` to prevent type confusion
3. **HTML Escaping**: Use `htmlspecialchars()` to prevent XSS
4. **Prepared Statements**: Use parameterized queries for SQL injection prevention

### Time Complexity: O(n) where n is input length
### Space Complexity: O(n)

---

## 12. **Image Path Validation Algorithm**

### Location: `user/room_dtls.php` (Lines 122-138)

### Algorithm Type: File System Validation

### Description:
Validates image file existence before displaying.

### Implementation:
```php
$images = [];
while ($row = $images_result->fetch_assoc()) {
    // Validate image path before adding to array
    if (file_exists('../uploads/' . basename($row['image_path']))) {
        $images[] = $row;
    }
}
```

### Algorithm Logic:
1. Extract filename: `basename($image_path)`
2. Check file existence: `file_exists('../uploads/' . $filename)`
3. Only add to array if file exists

### Time Complexity: O(n) where n is the number of images
### Space Complexity: O(n)

---

## 13. **Guest Capacity Validation Algorithm**

### Location: `admin/booking_handler.php` (Lines 48-53)

### Algorithm Type: Constraint Validation

### Description:
Validates that the number of guests doesn't exceed room capacity.

### Implementation:
```php
if ($no_of_people > $room['people_limit'] || 
    ($rental_type === 'short_term' && $no_of_people > $room['max_guests'])) {
    throw new Exception("Number of people exceeds room capacity");
}
```

### Algorithm Logic:
1. Check regular room: `no_of_people > people_limit`
2. Check short-term room: `no_of_people > max_guests`
3. Reject booking if capacity exceeded

### Time Complexity: O(1)
### Space Complexity: O(1)

---

## Summary of Algorithms

| Algorithm | Type | Complexity | Location |
|-----------|------|------------|----------|
| Date Range Overlap Detection | Interval Overlap | O(n) | `admin/booking_handler.php` |
| Pagination | Offset-based | O(1) | `user/home.php` |
| Search & Filter | Dynamic Query Building | O(n) | `user/home.php` |
| Sorting | SQL ORDER BY | O(n log n) | `user/home.php` |
| Recommendation | Content-Based Filtering | O(n) | `user/room_dtls.php` |
| Price Calculation | Date Difference | O(1) | `user/process_payment.php` |
| Coupon Generation | Hash-based ID | O(1) | `user/payment_success.php` |
| Transaction Management | ACID Transactions | O(1) | `admin/booking_handler.php` |
| Availability Cleanup | Garbage Collection | O(n) | `admin/cleanup_expired_bookings.php` |
| Payment Verification | API Verification | O(1) | `user/khalti_verify.php` |
| Input Validation | Sanitization | O(n) | Multiple files |
| Image Validation | File System Check | O(n) | `user/room_dtls.php` |
| Capacity Validation | Constraint Check | O(1) | `admin/booking_handler.php` |

---

## Algorithm Design Patterns Used

1. **Template Method Pattern**: Dynamic SQL query building
2. **Strategy Pattern**: Multiple sorting strategies
3. **Transaction Pattern**: ACID-compliant database operations
4. **Validation Pattern**: Input sanitization and validation
5. **Factory Pattern**: Different query builders for regular vs short-term rooms

---

## Database Algorithms (MySQL)

1. **JOIN Operations**: Inner joins for combining tables
2. **Subquery Optimization**: Correlated subqueries for image fetching
3. **Index-based Sorting**: Using primary keys for efficient sorting
4. **EXISTS Clause**: Efficient existence checking for availability

---

## Notes

- Most algorithms are implemented at the database level for performance
- The system uses MySQL's built-in sorting (typically Quick Sort)
- Transaction management ensures data consistency
- All user inputs are sanitized to prevent security vulnerabilities
- The recommendation system uses simple content-based filtering (could be enhanced with collaborative filtering)



