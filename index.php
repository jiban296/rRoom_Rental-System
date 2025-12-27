<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

include ('./database/config.php'); 

// Include your configuration file
 include('./includes/header.php'); 
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Room Finder | Find Your Perfect Rental</title>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="assets/css/style.css"/>
  <link rel="stylesheet" href="assets/css/header.css"/>
  <link rel="stylesheet" href="assets/css/footer.css"/>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body>

<main>
  <!-- Hero Section -->
  <section class="hero">
    <div class="hero-content">
      <h1>Find Your Ideal Room Today</h1>
      <p>We help you find affordable and comfortable rooms in your preferred location.</p>
      <a href="services.html" class="cta-button">Explore Listings</a>
    </div>
  </section>

  <!-- Property Showcase Section -->
  <div class="property-showcase">
    <div class="property-content">
            <h2>Your Next Home Is Waiting For You Here</h2>
            <div class="property-grid">
                <div class="property-card">
                <img src="https://images.unsplash.com/photo-1560448204-e02f11c3d0e2" alt="Modern Apartment">
                </div>
            <div class="property-card">
                <img src="https://images.unsplash.com/photo-1512917774080-9991f1c4c750" alt="Cozy Studio">

                </div>
            <div class="property-card">
                <img src ="./assets/images/modern-luxary.jpg" alt="Luxury Room">
            </div>
                <!-- <div class="property-card">
                <img src="./assets/images/room-design5.jpg" alt="Spacious Room">
                </div> -->
            </div>

    </div>
  </div>

  <!-- Rental Experience Section -->
<section class="rental-experience">
      <div class="experience-content">
         <h2>Unleash the Full Potential of Your Rental Experience</h2>

          <div class="experience-features">

                <div class="feature-item">
                  <img src="https://img.icons8.com/ios-filled/50/000000/verified-account.png" alt="Verified">
                  <h3>Verified Listings</h3>
                  <p>All properties are personally verified by our team</p>
                 </div>

                <div class="feature-item">
                  <img src="https://img.icons8.com/ios-filled/50/000000/map-marker.png" alt="Location">
                  <h3>Prime Locations</h3>
                  <p>Find properties in the most desirable neighborhoods</p>
                </div>

                <div class="feature-item">
                  <img src="https://img.icons8.com/ios-filled/50/000000/security-checked.png" alt="Secure">
                  <h3>Secure Process</h3>
                  <p>Safe and transparent rental agreements</p>
                </div>
            </div>
       </div>
</section>

    <!-- Role Selection -->
  <section class="role-selection">
    
    <div class="role-container">
      <a href="./user/home.php" class="role-link">
        <div class="role-card">
          <img src="https://img.icons8.com/ios-filled/64/007bff/search.png" alt="Room Seeker" />
          <h3>Room Seeker</h3>
          <p>I'm looking for a room or property to rent</p>
          <button class="btn-seeker">Find a Room</button>
        </div>
      </a>
      <a href="./owner/room_owner.php" class="role-link">
        <div class="role-card">
          <img src="https://img.icons8.com/ios-filled/64/4CAF50/key.png" alt="Room Owner" />
          <h3>Room Owner</h3>
          <p>I have a room or property to list and want to find tenants</p>
          <button class="btn-owner">List Your Room</button>
        </div>
      </a>
    </div>
  </section>


  <!-- Testimonials -->
  <section class="testimonials">
    <h2>What Our Users Say</h2>
    <div class="testimonial">
      <p>"Room Finder helped me find the perfect place within a day. Absolutely love the experience!"</p>
      <strong>- Aayush, Student</strong>
    </div>
  </section>
</main>

<?php include './includes/footer.php'; ?>

</body>
</html>