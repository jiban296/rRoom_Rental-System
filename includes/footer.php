<!-- footer.php -->
<footer class="bg-gray-900 text-white pt-16 pb-1">
  <div class="container mx-auto px-4">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 mb-10">

      <!-- Brand & Description -->
      <div class="lg:col-span-2">
        <a href="index.php" class="flex items-center text-3xl font-bold mb-4">
          <span class="text-blue-500">Room</span><span class="text-white">Rental</span>
        </a>
        <p class="text-gray-400 text-sm leading-relaxed">
          RoomFinder is your trusted platform for finding affordable and secure room rentals. Whether you're relocating for education or work, we make it easy to find your ideal living space.
        </p>
        <div class="flex mt-4 space-x-4">
          <!-- Social Icons -->
          <a href="#" class="hover:text-blue-400 transition">
            <i class="fab fa-facebook-f"></i>
          </a>
          <a href="#" class="hover:text-blue-400 transition">
            <i class="fab fa-twitter"></i>
          </a>
          <a href="#" class="hover:text-blue-400 transition">
            <i class="fab fa-instagram"></i>
          </a>
        </div>
      </div>

      <!-- Quick Links -->
      <div>
        <h3 class="text-lg font-semibold mb-4">Quick Links</h3>
        <ul class="space-y-2 text-sm">
          <li><a href="index.php" class="hover:text-blue-400 transition">Home</a></li>
          <li><a href="about.php" class="hover:text-blue-400 transition">About Us</a></li>
          <li><a href="contact.php" class="hover:text-blue-400 transition">Contact</a></li>
          <li><a href="privacy.php" class="hover:text-blue-400 transition">Privacy Policy</a></li>
          <li><a href="terms.php" class="hover:text-blue-400 transition">Terms of Service</a></li>
        </ul>
      </div>

      <!-- Contact Info -->
      <div>
        <h3 class="text-lg font-semibold mb-4">Contact Us</h3>
        <ul class="text-sm text-gray-400 space-y-3">
          <li class="flex items-start">
            <i class="fas fa-map-marker-alt text-blue-400 mr-3 mt-1"></i>
            Rental Street, City, Nepal
          </li>
          <li class="flex items-center">
            <i class="fas fa-phone-alt text-blue-400 mr-3"></i>
            <a href="tel:+9779800000000" class="hover:text-blue-400 transition">+977-9800000000</a>
          </li>
          <li class="flex items-center">
            <i class="fas fa-envelope text-blue-400 mr-3"></i>
            <a href="mailto:info@roomrental.com" class="hover:text-blue-400 transition">info@roomrental.com</a>
          </li>
        </ul>
      </div>

      <!-- Newsletter -->
      <div class="lg:col-span-1">
        <h3 class="text-lg font-semibold mb-4">Subscribe</h3>
        <p class="text-gray-400 text-sm mb-4">Get updates on the latest room listings and offers.</p>
        <form class="flex">
          <input type="email" placeholder="Your email" class="w-full px-4 py-2 rounded-l-md text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
          <button type="submit" class="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-r-md text-white">
            <i class="fas fa-paper-plane"></i>
          </button>
        </form>
      </div>
    </div>

    <!-- Copyright -->
    <div class="border-t border-gray-800 pt-6 text-center text-sm text-gray-500">
      &copy; <?php echo date('Y'); ?> RoomFinder. All rights reserved.
    </div>
  </div>
</footer>

<!-- Font Awesome CDN (if not already included) -->
<script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>


</body>
</html>
