<?php
include 'database/config.php';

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

echo "Cleanup completed at " . date('Y-m-d H:i:s');
?>