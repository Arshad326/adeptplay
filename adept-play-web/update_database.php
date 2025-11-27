<?php
// Database update script - run this after updating the codebase
require_once 'common/config.php';

// Check if user is admin (simple protection)
session_start();
if (!isset($_SESSION['admin_id'])) {
    die('Access denied. Admin authentication required.');
}

// List of updates to apply
$updates = [
    // Example update - add a new column to users table
    // "ALTER TABLE users ADD COLUMN last_login DATETIME AFTER upi_id",
    
    // Add more updates as needed for future versions
];

// Apply updates
$successCount = 0;
$errorCount = 0;

foreach ($updates as $index => $sql) {
    try {
        $pdo->exec($sql);
        $successCount++;
        echo "<div class='bg-green-800 text-green-200 p-2 rounded mb-2'>Update #" . ($index+1) . " applied successfully: $sql</div>";
    } catch (PDOException $e) {
        $errorCount++;
        echo "<div class='bg-red-800 text-red-200 p-2 rounded mb-2'>Error applying update #" . ($index+1) . ": " . $e->getMessage() . "</div>";
    }
}

echo "<div class='p-4 bg-gray-800 rounded mt-4'>Update process completed. Success: $successCount, Errors: $errorCount</div>";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Database</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white p-6">
    <h1 class="text-2xl font-bold mb-6">Database Update Script</h1>
</body>
</html>