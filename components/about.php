<?php
include ('../database/config.php'); 

// Include your configuration file
 include('../includes/header.php');

 ?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>About Us | Room Finder</title>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="assets/css/style.css"/>
  <link rel="stylesheet" href="assets/css/header.css"/>
  <link rel="stylesheet" href="assets/css/footer.css"/>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .about-hero {
      background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('https://images.unsplash.com/photo-1564013799919-ab600027ffc6');
      background-size: cover;
      background-position: center;
      color: white;
      padding: 100px 20px;
      text-align: center;
    }
    
    .property-highlight {
      background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1512917774080-9991f1c4c750');
      background-size: cover;
      background-position: center;
    }
    
    .amenity-icon {
      width: 24px;
      height: 24px;
      margin-right: 8px;
    }
  </style>
</head>
<body>


  <main>
    <!-- Hero Section -->
    <section class="about-hero">
      <div class="max-w-4xl mx-auto">
        <h1 class="text-4xl md:text-5xl font-bold mb-6">Our Story</h1>
        <p class="text-xl mb-8">Your trusted partner in finding affordable rooms when moving for study or work. </p>
      </div>
    </section>

    <!-- Mission Section -->
    <section class="py-16 px-4 bg-gray-50">
      <div class="max-w-6xl mx-auto">
        <div class="flex flex-col md:flex-row items-center gap-12">
          <div class="md:w-1/2">
            <h2 class="text-3xl font-bold mb-6 text-gray-800">Our Mission</h2>
            <p class="text-lg text-gray-600 mb-6">
              At Room Finder, our mission is to make it easy and reliable for students and working professionals to find safe, affordable rooms when moving to a new city. 
              We aim to bridge the gap between room seekers and property owners through a trusted, user-friendly platform that simplifies the entire rental process.
            </p>
            <p class="text-lg text-gray-600">
              Our goal is to ensure that renting or offering a room is a smooth and reliable experience for everyone.
            </p>
          </div>
          <div class="md:w-1/2">
            <img src="https://images.unsplash.com/photo-1560448204-603b3fc33ddc" alt="Comfortable living space" 
            class="rounded-lg shadow-xl w-full h-auto">
          </div>
        </div>
      </div>
    </section>

    <!-- Property Highlight Section -->
    <section class="property-highlight text-white py-16 px-4">
      <div class="max-w-4xl mx-auto">
        <div class="bg-white bg-opacity-20 backdrop-blur-sm rounded-lg p-8 md:p-12">
          <p class="text-xl mb-6 italic">
            "Whether you're moving for studies or work, our rooms offer you a safe, affordable, and comfortable space to settle in and focus on your goals."
          </p>
          
          <h3 class="text-2xl font-bold mb-6">Find your ideal rental space with all the essentials—perfect for students and professionals starting a new chapter.</h3>
          
          <!-- <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
                <div class="flex items-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="amenity-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                <span>Bedroom</span>
                </div>
                <div class="flex items-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="amenity-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Kitchen</span>
                </div>
          </div> -->
          
          <button class="bg-white text-blue-600 px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition duration-300">
            Contact us
          </button>
        </div>
      </div>
    </section>

    <!-- Values Section -->
    <section class="py-16 bg-gray-50">
      <div class="max-w-6xl mx-auto px-4">
        <h2 class="text-3xl font-bold mb-12 text-center text-gray-800">Our Core Values</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
          <div class="bg-white p-8 rounded-lg shadow-md">
            <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mb-4 mx-auto">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
              </svg>
            </div>
            <h3 class="text-xl font-semibold mb-4 text-center">Trust</h3>
            <p class="text-gray-600 text-center">
              We verify every listing and maintain transparency in all transactions to build lasting trust.
            </p>
          </div>
          <div class="bg-white p-8 rounded-lg shadow-md">
            <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mb-4 mx-auto">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
              </svg>
            </div>
            <h3 class="text-xl font-semibold mb-4 text-center">Innovation</h3>
            <p class="text-gray-600 text-center">
              Continuously improving our platform to deliver the best rental experience possible.
            </p>
          </div>
          <div class="bg-white p-8 rounded-lg shadow-md">
            <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mb-4 mx-auto">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
              </svg>
            </div>
            <h3 class="text-xl font-semibold mb-4 text-center">Community</h3>
            <p class="text-gray-600 text-center">
              Building connections between renters and owners to create thriving rental communities.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- CTA Section -->
    <section class="py-16 bg-blue-600 text-white">
      <div class="max-w-4xl mx-auto text-center px-4">
        <h2 class="text-3xl font-bold mb-6">Ready to find your perfect space?</h2>
        <p class="text-xl mb-8">Join thousands of happy renters and property owners today</p>
        <div class="flex flex-col sm:flex-row justify-center gap-4">
          <a href="./user/home.php" class="bg-white text-blue-600 px-8 py-3 rounded-lg font-semibold hover:bg-gray-100 transition duration-300">
            Find a Room
          </a>
          <a href="./owner/room_owner.php" class="bg-transparent border-2 border-white px-8 py-3 rounded-lg font-semibold hover:bg-white hover:text-blue-600 transition duration-300">
            List Your Property
          </a>
        </div>
      </div>
    </section>
  </main>

  <?php include '../includes/footer.php'; ?>
</body>
</html>