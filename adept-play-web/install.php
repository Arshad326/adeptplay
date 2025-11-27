<?php
// Database setup script
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adept Play Web - Installation</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-900 text-white min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full bg-gray-800 p-8 rounded-lg shadow-lg">
        <h1 class="text-2xl font-bold text-center mb-6">Adept Play Web Installation</h1>
        
        <?php
        // Check if already installed
        if (file_exists('common/config.php')) {
            echo '<div class="bg-yellow-800 text-yellow-200 p-4 rounded mb-4">System appears to be already installed.</div>';
            echo '<a href="index.php" class="block w-full bg-blue-600 hover:bg-blue-700 text-white text-center py-2 rounded">Go to Homepage</a>';
            exit();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $db_host = $_POST['db_host'] ?? 'localhost';
            $db_name = $_POST['db_name'] ?? 'adeptplay';
            $db_user = $_POST['db_user'] ?? 'root';
            $db_pass = $_POST['db_pass'] ?? '';
            
            // Test connection
            try {
                $pdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Create database if not exists
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name`");
                $pdo->exec("USE `$db_name`");
                
                // Create tables
                $tables = [
                    "CREATE TABLE IF NOT EXISTS users (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        username VARCHAR(50) NOT NULL UNIQUE,
                        email VARCHAR(100) NOT NULL UNIQUE,
                        password VARCHAR(255) NOT NULL,
                        wallet_balance DECIMAL(10,2) DEFAULT 0.00,
                        upi_id VARCHAR(100) DEFAULT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    )",
                    
                    "CREATE TABLE IF NOT EXISTS admin (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        username VARCHAR(50) NOT NULL UNIQUE,
                        password VARCHAR(255) NOT NULL,
                        upi_id VARCHAR(100) DEFAULT NULL,
                        qr_code VARCHAR(255) DEFAULT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    )",
                    
                    "CREATE TABLE IF NOT EXISTS tournaments (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        title VARCHAR(100) NOT NULL,
                        game_name VARCHAR(100) NOT NULL,
                        entry_fee DECIMAL(10,2) NOT NULL,
                        prize_pool DECIMAL(10,2) NOT NULL,
                        match_time DATETIME NOT NULL,
                        room_id VARCHAR(100) DEFAULT NULL,
                        room_password VARCHAR(100) DEFAULT NULL,
                        commission_percent DECIMAL(5,2) DEFAULT 5.00,
                        status ENUM('upcoming', 'live', 'completed') DEFAULT 'upcoming',
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    )",
                    
                    "CREATE TABLE IF NOT EXISTS participants (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        user_id INT NOT NULL,
                        tournament_id INT NOT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                        FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
                        UNIQUE KEY unique_participation (user_id, tournament_id)
                    )",
                    
                    "CREATE TABLE IF NOT EXISTS transactions (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        user_id INT NOT NULL,
                        amount DECIMAL(10,2) NOT NULL,
                        type ENUM('credit', 'debit') NOT NULL,
                        description TEXT NOT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                    )",
                    
                    "CREATE TABLE IF NOT EXISTS deposits (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        user_id INT NOT NULL,
                        amount DECIMAL(10,2) NOT NULL,
                        transaction_id VARCHAR(100) DEFAULT NULL,
                        status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                    )",
                    
                    "CREATE TABLE IF NOT EXISTS withdrawals (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        user_id INT NOT NULL,
                        amount DECIMAL(10,2) NOT NULL,
                        status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                    )"
                ];
                
                foreach ($tables as $table) {
                    $pdo->exec($table);
                }
                
                // Create default admin user (admin/admin123)
                $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO admin (username, password) VALUES (?, ?)");
                $stmt->execute(['admin', $hashedPassword]);
                
                // Create config file
                $configContent = "<?php
// Database configuration
define('DB_HOST', '$db_host');
define('DB_NAME', '$db_name');
define('DB_USER', '$db_user');
define('DB_PASS', '$db_pass');

// Start session
session_start();

// Create database connection
try {
    \$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS);
    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException \$e) {
    die('Database connection failed: ' . \$e->getMessage());
}
?>";
                
                // Create common directory if it doesn't exist
                if (!is_dir('common')) {
                    mkdir('common', 0755, true);
                }
                
                file_put_contents('common/config.php', $configContent);
                
                echo '<div class="bg-green-800 text-green-200 p-4 rounded mb-4">Installation completed successfully!</div>';
                echo '<p class="mb-4">Default admin credentials: admin / admin123</p>';
                echo '<a href="index.php" class="block w-full bg-blue-600 hover:bg-blue-700 text-white text-center py-2 rounded">Go to Homepage</a>';
                
            } catch (PDOException $e) {
                echo '<div class="bg-red-800 text-red-200 p-4 rounded mb-4">Database Error: ' . $e->getMessage() . '</div>';
            }
        } else {
        ?>
        
        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium mb-1">Database Host</label>
                <input type="text" name="db_host" value="localhost" class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-1">Database Name</label>
                <input type="text" name="db_name" value="adeptplay" class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-1">Database User</label>
                <input type="text" name="db_user" value="root" class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-1">Database Password</label>
                <input type="password" name="db_pass" class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded">Install</button>
        </form>
        
        <?php } ?>
    </div>
</body>
</html>