<?php
require_once '../common/config.php';

// Redirect to login if not authenticated as admin
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Get all users
$stmt = $pdo->query("SELECT id, username, email, wallet_balance, created_at FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Adept Play Web</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-900 text-white">
    <?php include 'common/header.php'; ?>
    
    <main class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold mb-8">User Management</h1>
        
        <div class="bg-gray-800 rounded-lg p-6 shadow-lg">
            <h2 class="text-xl font-bold mb-4">All Users (<?= count($users) ?>)</h2>
            
            <?php if (empty($users)): ?>
            <div class="text-center py-8 text-gray-400">
                <i class="fas fa-users text-4xl mb-2"></i>
                <p>No users registered yet</p>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-700">
                            <th class="py-3 px-4 text-left">ID</th>
                            <th class="py-3 px-4 text-left">Username</th>
                            <th class="py-3 px-4 text-left">Email</th>
                            <th class="py-3 px-4 text-left">Wallet Balance</th>
                            <th class="py-3 px-4 text-left">Joined</th>
                            <th class="py-3 px-4 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700">
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td class="py-3 px-4"><?= $user['id'] ?></td>
                            <td class="py-3 px-4"><?= htmlspecialchars($user['username']) ?></td>
                            <td class="py-3 px-4"><?= htmlspecialchars($user['email']) ?></td>
                            <td class="py-3 px-4">₹<?= number_format($user['wallet_balance'], 2) ?></td>
                            <td class="py-3 px-4"><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                            <td class="py-3 px-4">
                                <a href="#" class="text-blue-400 hover:text-blue-300 mr-2">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="#" class="text-red-400 hover:text-red-300">
                                    <i class="fas fa-ban"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include 'common/footer.php'; ?>
</body>
</html>