<?php
// admin/admin_sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar -->
<div class="sidebar bg-blue-800 text-white w-64 flex-shrink-0">
    <div class="p-4 border-b border-blue-700">
        <h1 class="text-xl font-bold">Admin Dashboard</h1>
        <p class="text-blue-200 text-sm">Room Rental System</p>
    </div>
    <nav class="p-4">
        <ul class="space-y-2">
            <li>
                <a href="index.php" class="block py-2 px-4 rounded <?= $current_page == 'index.php' ? 'active-menu' : 'hover:bg-blue-700' ?>">
                    <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="manage_users.php" class="block py-2 px-4 rounded <?= $current_page == 'manage_users.php' ? 'active-menu' : 'hover:bg-blue-700' ?>">
                    <i class="fas fa-users mr-2"></i> Manage Users
                </a>
            </li>
            <li>
                <a href="manage_owners.php" class="block py-2 px-4 rounded <?= $current_page == 'manage_owners.php' ? 'active-menu' : 'hover:bg-blue-700' ?>">
                    <i class="fas fa-user-tie mr-2"></i> Manage Owners
                </a>
            </li>
            <li>
                <a href="manage_bookings.php" class="block py-2 px-4 rounded <?= $current_page == 'manage_bookings.php' ? 'active-menu' : 'hover:bg-blue-700' ?>">
                    <i class="fas fa-calendar-check mr-2"></i> Manage Bookings
                </a>
            </li>

            <li>
                <a href="rooms.php" class="block py-2 px-4 rounded <?= $current_page == 'rooms.php' ? 'active-menu' : 'hover:bg-blue-700' ?>">
                    <i class="fas fa-money-bill-wave mr-2"></i> Rooms
                </a>
            </li>

            <li>
                <a href="transactions.php" class="block py-2 px-4 rounded <?= $current_page == 'transactions.php' ? 'active-menu' : 'hover:bg-blue-700' ?>">
                    <i class="fas fa-money-bill-wave mr-2"></i> Transactions
                </a>
            </li>

             

            <li>
                <a href="reports.php" class="block py-2 px-4 rounded <?= $current_page == 'reports.php' ? 'active-menu' : 'hover:bg-blue-700' ?>">
                    <i class="fas fa-chart-bar mr-2"></i> Reports
                </a>
            </li>
            <li>
                <a href="settings.php" class="block py-2 px-4 rounded <?= $current_page == 'settings.php' ? 'active-menu' : 'hover:bg-blue-700' ?>">
                    <i class="fas fa-cog mr-2"></i> Settings
                </a>
            </li>
            <li>
                <a href="admin_logout.php" class="block py-2 px-4 rounded hover:bg-blue-700" <?= $current_page == 'admin_logout.php' ? 'active-menu' : 'hover:bg-blue-700' ?>  >
                    <i class="fas fa-sign-out-alt mr-2"></i> Logout
                </a>
            </li>
        </ul>
    </nav>
</div>