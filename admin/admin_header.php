<header class="bg-white shadow-sm border-b">
    <div class="flex justify-between items-center p-4">

        <!-- Left Side -->
        <div class="flex items-center">
            <button id="sidebarToggle" class="md:hidden mr-4 text-gray-600 hover:text-gray-800 transition">
                <i class="fas fa-bars text-xl"></i>
            </button>
            <h2 class="text-lg font-semibold text-gray-800 tracking-wide">
                Dashboard Overview
            </h2>
        </div>

        <!-- Right Side -->
        <div class="flex items-center space-x-6">

            <!-- Profile Dropdown -->
            <div class="relative">
                <button id="profileBtn" class="flex items-center focus:outline-none">

                    <!-- Admin Icon -->
                    <i class="fas fa-user-circle text-3xl text-gray-700"></i>

                    <span class="text-sm font-medium text-gray-700 ml-2">
                        Admin
                    </span>

                    <i class="fas fa-chevron-down ml-1 text-gray-600 text-sm"></i>
                </button>

                <!-- Dropdown -->
                <div id="profileDropdown" 
                     class="hidden absolute right-0 mt-2 w-44 bg-white shadow-lg rounded-lg border border-gray-200 z-50">

                    <a href="admin_profile.php" 
                       class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition">
                        <i class="fas fa-user mr-2 text-gray-500"></i> Profile
                    </a>

                    <a href="change_password.php" 
                       class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition">
                        <i class="fas fa-key mr-2 text-gray-500"></i> Change Password
                    </a>

                    <a href="logout.php" 
                       class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition">
                        <i class="fas fa-sign-out-alt mr-2 text-red-500"></i> Logout
                    </a>

                </div>
            </div>
        </div>
    </div>
</header>

<!-- JS for dropdown -->
<script>
    const profileBtn = document.getElementById("profileBtn");
    const dropdown = document.getElementById("profileDropdown");

    // Toggle dropdown
    profileBtn.addEventListener("click", (event) => {
        event.stopPropagation();  
        dropdown.classList.toggle("hidden");
    });

    // Close dropdown when clicking outside
    window.addEventListener("click", function(event) {
        if (!dropdown.classList.contains("hidden")) {
            dropdown.classList.add("hidden");
        }
    });
</script>
