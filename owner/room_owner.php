<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../database/config.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'owner') {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header("Location: owner_login.php");
    exit;
}

$owner_name = htmlspecialchars($_SESSION['user']['name'] ?? 'Owner');
$owner_id = (int)($_SESSION['user']['id'] ?? 0);
if (!$owner_id) {
    header("Location: owner_login.php?error=invalid_session");
    exit;
}

$default_page = 'owner_dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Room Owner Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .sidebar-link.active {
            background-color: #4B5563;
            font-weight: 600;
        }
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: 16rem;
            overflow-y: auto;
        }
        .main-content {
            margin-left: 16rem;
            width: calc(100% - 16rem);
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-800">
<div class="flex min-h-screen">
    <!-- Fixed Sidebar -->
    <aside class="sidebar bg-gray-800 text-white p-6 flex flex-col">
        <h2 class="text-2xl font-bold mb-4">Welcome,</h2>
        <p class="mb-6 text-lg font-semibold"><?= $owner_name ?></p>
        <ul class="space-y-3">
            <li><a href="#" data-page="owner_dashboard" class="sidebar-link block py-2 px-4 rounded hover:bg-gray-700">Dashboard</a></li>
            <li><a href="#" data-page="add_room" class="sidebar-link block py-2 px-4 rounded hover:bg-gray-700">Add Room</a></li>
            <li><a href="#" data-page="manage_rooms" class="sidebar-link block py-2 px-4 rounded hover:bg-gray-700">Manage Rooms</a></li>
            <li><a href="#" data-page="bookings" class="sidebar-link block py-2 px-4 rounded hover:bg-gray-700">Bookings</a></li>
            <li><a href="owner_logout.php" class="block py-2 px-4 rounded hover:bg-gray-700">Logout</a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content flex-1 p-6 bg-white overflow-y-auto" id="main-content">
        <p class="text-gray-500">Loading dashboard...</p>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const defaultPage = '<?= $default_page ?>';
    const mainContent = document.getElementById('main-content');
    const allowedPages = ['owner_dashboard', 'manage_rooms', 'bookings', 'add_room'];

    async function loadPage(page) {
        if (!allowedPages.includes(page)) {
            mainContent.innerHTML = `<p class="text-red-600 font-semibold">Page not allowed.</p>`;
            return;
        }

        try {
            mainContent.innerHTML = `<p class="text-gray-500">Loading ${page.replace('_', ' ')}...</p>`;
            const response = await fetch(`${page}.php`, { 
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (response.redirected) {
                window.location.href = response.url;
                return;
            }

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const html = await response.text();
            mainContent.innerHTML = html;

            document.querySelectorAll('.sidebar-link').forEach(link => link.classList.remove('active'));
            document.querySelector(`.sidebar-link[data-page="${page}"]`)?.classList.add('active');

            sessionStorage.setItem('currentPage', page);
            
            // Update browser history without page reload
            history.pushState({ page: page }, '', `?page=${page}`);
        } catch (err) {
            mainContent.innerHTML = `<p class="text-red-600 font-semibold">Failed to load page: ${err.message}</p>`;
            console.error("Load Error:", err);
        }
    }

    // Handle browser back/forward navigation
    window.addEventListener('popstate', function(event) {
        if (event.state && event.state.page) {
            loadPage(event.state.page);
        } else {
            loadPage(defaultPage);
        }
    });

    // Load page based on URL parameter or saved page or default
    const urlParams = new URLSearchParams(window.location.search);
    const urlPage = urlParams.get('page');
    const savedPage = sessionStorage.getItem('currentPage') || urlPage || defaultPage;
    loadPage(savedPage);

    // Handle sidebar link clicks
    document.querySelectorAll('.sidebar-link').forEach(link => {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            const page = this.dataset.page;
            if (page) loadPage(page);
        });
    });
});
</script>
</body>
</html>