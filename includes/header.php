<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Define $baseUrl and $cssPath if not already defined
$baseUrl = $baseUrl ?? '/RoomRental/'; // Modify according to your folder structure
$cssPath = $cssPath ?? $baseUrl . 'assets/css/style.css';

// Get current page and request URI
$currentPage = basename($_SERVER['PHP_SELF']);
$requestUri = $_SERVER['REQUEST_URI'];

// Navigation items configuration
$navItems = [
    'index.php' => [
        'title' => 'Home',
        'url' => $baseUrl . 'index.php',
        'match' => ['index.php', '']
    ],
    'home.php' => [
        'title' => 'Rooms',
        'url' => $baseUrl . 'user/home.php',
        'match' => ['home.php', 'user/home.php']
    ],
    'About.php' => [
        'title' => 'About',
        'url' => $baseUrl . 'components/About.php',
        'match' => ['About.php', 'components/About.php']
    ],
    'contact.php' => [
        'title' => 'Contact',
        'url' => $baseUrl . 'components/contact.php',
        'match' => ['contact.php', 'components/contact.php']
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RoomRental - Find Your Perfect Room</title>
    <link rel="stylesheet" href="<?php echo $cssPath; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>assets/css/header.css">
</head>
<body>

<header>
    <div class="container header-content">
        <a href="<?php echo $baseUrl; ?>index.php" class="logo-link">
            <div class="logo"><span>Room</span>Rental</div>
        </a>

        <button class="mobile-menu-btn" id="mobileMenuBtn">
            <i class="fas fa-bars"></i>
        </button>

        <nav class="navbar" id="navbar">
            <ul>
                <?php foreach ($navItems as $page => $item): ?>
                    <li>
                        <a href="<?php echo $item['url']; ?>" 
                           class="<?php echo in_array($currentPage, $item['match']) || strpos($requestUri, $item['match'][0]) !== false ? 'active' : ''; ?>">
                            <?php echo $item['title']; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="auth-buttons">
                <?php if (isset($_SESSION['username']) || isset($_SESSION['email'])): ?>
                    <div class="user-profile">
                        <div class="profile-icon">
                            <?php
                            $initial = strtoupper(substr($_SESSION['username'] ?? $_SESSION['email'], 0, 1));
                            echo $initial;
                            ?>
                        </div>
                        <span>
                            <?php echo htmlspecialchars($_SESSION['username'] ?? $_SESSION['email']); ?>
                        </span>
                        <div class="profile-dropdown">
                            <?php if ($_SESSION['role'] == 'owner'): ?>
                                <a href="<?php echo $baseUrl; ?>owner/dashboard.php"><i class="fas fa-home"></i> Owner Dashboard</a>
                            <?php elseif ($_SESSION['role'] == 'admin'): ?>
                                <a href="<?php echo $baseUrl; ?>admin/dashboard.php"><i class="fas fa-cog"></i> Admin Panel</a>
                            <?php else: ?>
                                <a href="<?php echo $baseUrl; ?>user/user_profile.php"><i class="fas fa-user"></i> My Profile</a>
                            <?php endif; ?>
                            <a href="<?php echo $baseUrl; ?>logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?php echo $baseUrl; ?>login.php" class="btn btn-login">Login</a>
                    <!-- <a href="<?php echo $baseUrl; ?>register.php" class="btn btn-register">Register</a> -->
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>

<script>
    // Mobile menu toggle
    document.getElementById('mobileMenuBtn').addEventListener('click', function () {
        document.getElementById('navbar').classList.toggle('active');
    });

    // Close mobile menu when clicking outside
    document.addEventListener('click', function (e) {
        const navbar = document.getElementById('navbar');
        const menuBtn = document.getElementById('mobileMenuBtn');
        if (!navbar.contains(e.target) && e.target !== menuBtn) {
            navbar.classList.remove('active');
        }
    });

    // Add immediate active class on click (for visual feedback)
    document.querySelectorAll('.navbar ul li a').forEach(link => {
        link.addEventListener('click', function() {
            document.querySelectorAll('.navbar ul li a').forEach(el => {
                el.classList.remove('active');
            });
            this.classList.add('active');
        });
    });
</script>