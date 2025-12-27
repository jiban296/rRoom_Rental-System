<!-- Add this section to display user's coupons -->
<div class="bg-white p-6 rounded-lg shadow-md mb-6">
    <h2 class="text-xl font-bold mb-4 text-gray-800 border-b pb-2">My Booking Coupons</h2>
    
    <?php
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("
        SELECT uc.*, r.title AS room_title, b.created_at AS booking_date
        FROM user_coupons uc
        JOIN rooms r ON uc.room_id = r.id
        JOIN bookings b ON uc.booking_id = b.id
        WHERE uc.user_id = ?
        ORDER BY uc.created_at DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $coupons = $stmt->get_result();
    
    if ($coupons->num_rows > 0): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php while ($coupon = $coupons->fetch_assoc()): ?>
                <div class="border rounded-lg p-4 hover:bg-gray-50">
                    <div class="flex justify-between items-start">
                        <div>
                            <h3 class="font-semibold"><?= htmlspecialchars($coupon['room_title']) ?></h3>
                            <p class="text-sm text-gray-600"><?= date('M d, Y', strtotime($coupon['booking_date'])) ?></p>
                        </div>
                        <span class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded">
                            <?= $coupon['coupon_code'] ?>
                        </span>
                    </div>
                    <div class="mt-2 flex justify-between items-center">
                        <span class="font-bold">NPR <?= number_format($coupon['amount'], 2) ?></span>
                        <button onclick="downloadCoupon('<?= $coupon['coupon_code'] ?>')" 
                                class="text-sm text-blue-600 hover:underline">
                            Download
                        </button>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <p class="text-gray-500">You don't have any booking coupons yet.</p>
    <?php endif; ?>
</div>