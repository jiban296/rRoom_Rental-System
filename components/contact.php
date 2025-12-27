<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Contact Us | Room Finder</title>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="assets/css/header.css"/>
  <link rel="stylesheet" href="assets/css/footer.css"/>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .contact-hero {
      background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('https://images.unsplash.com/photo-1564013799919-ab600027ffc6');
      background-size: cover;
      background-position: center;
      color: white;
      padding: 100px 20px;
      text-align: center;
    }
    
    .contact-card {
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .contact-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }
    
    .contact-icon {
      width: 40px;
      height: 40px;
      margin-bottom: 16px;
    }
    
    .form-input {
      transition: border-color 0.3s ease;
    }
    
    .form-input:focus {
      border-color: #3B82F6;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
    }
  </style>
</head>
<body>
  <?php include('../includes/header.php'); ?>

  <main>
    <!-- Hero Section -->
    <section class="contact-hero">
      <div class="max-w-4xl mx-auto">
        <h1 class="text-4xl md:text-5xl font-bold mb-6">Get In Touch</h1>
        <p class="text-xl mb-8">We're here to help you find your perfect rental rooms</p>
      </div>
    </section>

    <!-- Contact Methods Section -->
    <section class="py-16 px-4 bg-gray-50">
      <div class="max-w-6xl mx-auto">
        <h2 class="text-3xl font-bold mb-12 text-center text-gray-800">Contact Us</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
          <div class="bg-white p-8 rounded-lg shadow-md text-center contact-card">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-blue-600 mx-auto contact-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
            </svg>
            <h3 class="text-xl font-semibold mb-2">Call Us</h3>
            <p class="text-gray-600 mb-2">Available 10AM-6PM, Sun-Fri</p>
            <a href="tel:+977" class="text-blue-600 font-medium hover:underline">+977-9800000000</a>
          </div>
          
          <div class="bg-white p-8 rounded-lg shadow-md text-center contact-card">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-blue-600 mx-auto contact-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
            <h3 class="text-xl font-semibold mb-2">Email Us</h3>
            <p class="text-gray-600 mb-2">We'll respond within 24 hours</p>
            <a href="mailto:info@roomfinder.com" class="text-blue-600 font-medium hover:underline">info@roomrental.com</a>
          </div>
          
          <div class="bg-white p-8 rounded-lg shadow-md text-center contact-card">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-blue-600 mx-auto contact-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <h3 class="text-xl font-semibold mb-2">Visit Us</h3>
            <p class="text-gray-600 mb-2">Come say hello at our office</p>
            <address class="not-italic text-blue-600 font-medium">Rental street,<br>City, Nepal</address>
          </div>
        </div>
      </div>
    </section>

    <!-- Contact Form Section -->
    <section class="py-16 px-4">
      <div class="max-w-4xl mx-auto bg-white rounded-lg shadow-lg overflow-hidden">
        <div class="md:flex">
          <div class="md:w-1/2 bg-blue-600 text-white p-8 md:p-12">
            <h2 class="text-3xl font-bold mb-6">Send Us a Message</h2>
            <p class="mb-6">Have questions about our listings or want to list your property? Fill out the form and our team will get back to you shortly.</p>
            <div class="space-y-4">
              <div class="flex items-start">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mr-3 mt-1 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <p>For urgent inquiries, please call us directly at +977-9800000000</p>
              </div>


              <!-- <div class="flex items-start">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mr-3 mt-1 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p>Average response time: 4 hours during business hours</p>
              </div> -->
            
            </div>
          </div>
          <div class="md:w-1/2 p-8 md:p-12">
            <form class="space-y-6">
              <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                <input type="text" id="name" name="name" class="w-full px-4 py-3 rounded-lg border border-gray-300 form-input focus:outline-none focus:ring-2 focus:ring-blue-500" required>
              </div>
              <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                <input type="email" id="email" name="email" class="w-full px-4 py-3 rounded-lg border border-gray-300 form-input focus:outline-none focus:ring-2 focus:ring-blue-500" required>
              </div>
              <div>
                <label for="subject" class="block text-sm font-medium text-gray-700 mb-1">Subject</label>
                <select id="subject" name="subject" class="w-full px-4 py-3 rounded-lg border border-gray-300 form-input focus:outline-none focus:ring-2 focus:ring-blue-500">
                  <option value="" disabled selected>Select a topic</option>
                  <option value="renting">I want to rent a room</option>
                  <option value="listing">I want to list my property</option>
                  <option value="general">General inquiry</option>
                  <option value="support">Technical support</option>
                </select>
              </div>
              <div>
                <label for="message" class="block text-sm font-medium text-gray-700 mb-1">Message</label>
                <textarea id="message" name="message" rows="4" class="w-full px-4 py-3 rounded-lg border border-gray-300 form-input focus:outline-none focus:ring-2 focus:ring-blue-500" required></textarea>
              </div>
              <button type="submit" class="w-full bg-blue-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-blue-700 transition duration-300 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                Send Message
              </button>
            </form>
          </div>
        </div>
      </div>
    </section>

    <!-- FAQ Section -->
    <!-- <section class="py-16 px-4 bg-gray-50">
    <div class="max-w-4xl mx-auto">
        <h2 class="text-3xl font-bold mb-12 text-center text-gray-800">Frequently Asked Questions</h2>
        <div class="space-y-4">
          <div class="bg-white p-6 rounded-lg shadow-md">
            <button class="flex justify-between items-center w-full text-left font-semibold text-gray-800">
              <span>How do I list my property on Room Finder?</span>
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-600" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
              </svg>
            </button>
            <div class="mt-2 text-gray-600">
              You can list your property by signing up as a property owner and filling out our simple listing form. It takes less than 10 minutes to create your listing with photos and details.
            </div>
          </div>
          
          <div class="bg-white p-6 rounded-lg shadow-md">
            <button class="flex justify-between items-center w-full text-left font-semibold text-gray-800">
              <span>What's the verification process for properties?</span>
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-600" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
              </svg>
            </button>
            <div class="mt-2 text-gray-600">
              Our team personally verifies each property listing by checking documentation, visiting the property (when possible), and confirming all details with the owner before approval.
            </div>
          </div>
          
          <div class="bg-white p-6 rounded-lg shadow-md">
            <button class="flex justify-between items-center w-full text-left font-semibold text-gray-800">
              <span>How can I schedule a property viewing?</span>
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-600" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
              </svg>
            </button>
            <div class="mt-2 text-gray-600">
              You can request a viewing directly through the property listing page. The owner will receive your request and contact you to schedule a convenient time.
            </div> -->
<!-- 
          </div>
        </div>
      </div>
    </section> -->

    <!-- Map Section -->
    <section class="bg-white py-8 px-4">
      <div class="max-w-6xl mx-auto">
        <div class="rounded-lg overflow-hidden shadow-lg">
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d113060.48476287493!2d83.43253605!3d27.68206295!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3996864275d9755f%3A0x2b1e92d89d4bb3ae!2sButwal!5e0!3m2!1sen!2snp!4v1754291274766!5m2!1sen!2snp" width="1000px" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
      </div>
    </section>
  </main>

  <?php include ('../includes/footer.php'); ?>

</body>
</html>