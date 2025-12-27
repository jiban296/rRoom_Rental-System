<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Room - Room Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #3B82F6;
            --primary-dark: #2563EB;
            --secondary: #10B981;
            --secondary-dark: #059669;
            --light: #F3F4F6;
            --dark: #1F2937;
        }
        
        body {
            background: linear-gradient(135deg, #F3F4F6 0%, #E5E7EB 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .card-hover {
            transition: all 0.3s ease;
            border-top: 4px solid transparent;
        }
        
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }
        
        .regular-card:hover {
            border-top-color: #3B82F6;
        }
        
        .short-term-card:hover {
            border-top-color: #10B981;
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">
    <div class="w-full max-w-4xl">
        <!-- Header -->
        <!-- <div class="flex items-center justify-between mb-8 p-4 bg-white rounded-lg shadow-sm">

             <div>
                <h1 class="text-2xl font-bold text-gray-800">Room Management Dashboard</h1>
                <p class="text-gray-600">Welcome, <?php echo $_SESSION['user']['username'] ?? 'Owner'; ?></p>
            </div>


            <div class="flex items-center space-x-4">
                <a href="../dashboard.php" class="text-gray-600 hover:text-blue-500 transition">
                    <i class="fas fa-home mr-1"></i> Dashboard
                </a>
                <a href="../logout.php" class="text-gray-600 hover:text-red-500 transition">
                    <i class="fas fa-sign-out-alt mr-1"></i> Logout
                </a>
            </div>
        </div> -->
        
        <!-- Main Content -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="p-6 border-b border-gray-100">
                <h2 class="text-3xl font-semibold text-gray-800">Add New Room</h2>
                <p class="text-gray-600">Select the type of room you want to add to your property</p>
            </div>
            
            <div class="p-8 grid md:grid-cols-2 gap-6">
                <!-- Regular Room Card -->
                <a href="regular_rooms.php" class="block">
                    <div class="card-hover regular-card h-full bg-white rounded-lg border border-gray-200 p-6 flex flex-col items-center text-center">
                        <div class="w-16 h-16 rounded-full bg-blue-100 flex items-center justify-center mb-4">
                            <i class="fas fa-bed text-blue-500 text-2xl"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-2">Regular Room</h3>
                        <p class="text-gray-600 mb-4">For long-term rentals with monthly billing cycles</p>
                        <div class="mt-auto w-full">
                            <div class="bg-blue-500 text-white py-2 px-4 rounded-lg font-medium hover:bg-blue-600 transition">
                                Add Regular Room
                            </div>
                        </div>
                    </div>
                </a>
                
                <!-- Short Term Room Card -->
                <a href="short_term_room.php" class="block">
                    <div class="card-hover short-term-card h-full bg-white rounded-lg border border-gray-200 p-6 flex flex-col items-center text-center">
                        <div class="w-16 h-16 rounded-full bg-green-100 flex items-center justify-center mb-4">
                            <i class="fas fa-calendar-day text-green-500 text-2xl"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-2">Short Term Room</h3>
                        <p class="text-gray-600 mb-4">For daily or weekly rentals with flexible pricing</p>
                        <div class="mt-auto w-full">
                            <div class="bg-green-500 text-white py-2 px-4 rounded-lg font-medium hover:bg-green-600 transition">
                                Add Short Term Room
                            </div>
                        </div>
                    </div>
                </a>
            </div>
            
            <!-- Info Section -->
            <div class="bg-gray-50 p-6 border-t border-gray-200">
                <div class="flex items-start">
                    <div class="mr-3 mt-1 text-blue-500">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <div class="text-gray-600">
                        <p class="text-sm">Regular rooms are ideal for long-term tenants with standard monthly rental agreements. Short term rooms are perfect for travelers and temporary stays with flexible booking options.</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <!-- <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white p-4 rounded-lg shadow-sm flex items-center">
                <div class="w-10 h-10 rounded-full bg-indigo-100 flex items-center justify-center mr-3">
                    <i class="fas fa-door-open text-indigo-500"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Total Rooms</p>
                    <p class="font-semibold text-gray-800">24</p>
                </div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow-sm flex items-center">
                <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center mr-3">
                    <i class="fas fa-bed text-blue-500"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Regular Rooms</p>
                    <p class="font-semibold text-gray-800">18</p>
                </div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow-sm flex items-center">
                <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center mr-3">
                    <i class="fas fa-calendar text-green-500"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Short Term Rooms</p>
                    <p class="font-semibold text-gray-800">6</p>
                </div>
            </div>
        </div> -->
        
    </div>
</body>
</html>