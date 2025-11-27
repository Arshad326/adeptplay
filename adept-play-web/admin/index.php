<?php
require_once '../common/config.php';

// Redirect to login if not authenticated as admin
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Get stats
$usersStmt = $pdo->query("SELECT COUNT(*) as count FROM users");
$usersCount = $usersStmt->fetch()['count'];

$tournamentsStmt = $pdo->query("SELECT COUNT(*) as count FROM tournaments");
$tournamentsCount = $tournamentsStmt->fetch()['count'];

$prizeStmt = $pdo->query("SELECT SUM(prize_pool) as total FROM tournaments WHERE status = 'completed'");
$prizeTotal = $prizeStmt->fetch()['total'] ?? 0;

$revenueStmt = $pdo->query("
    SELECT SUM(t.entry_fee * t.commission_percent / 100) as revenue 
    FROM tournaments t 
    JOIN participants p ON t.id = p.tournament_id 
    WHERE t.status = 'completed'
");
$revenueTotal = $revenueStmt->fetch()['revenue'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Adept Play Web</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-900 text-white">
    <?php include 'common/header.php'; ?>
    
    <main class="container mx-auto px-4 py-8">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold">Admin Dashboard</h1>
            <a href="tournament.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">
                <i class="fas fa-plus mr-2"></i> Create Tournament
            </a>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Users Card -->
            <div class="bg-gray-800 rounded-lg p-6 shadow-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold"><?= $usersCount ?></div>
                        <div class="text-gray-400">Total Users</div>
                    </div>
                    <div class="bg-blue-600 p-3 rounded-full">
                        <i class="fas fa-users text-xl"></i>
                    </div>
                </div>
            </div>
            
            <!-- Tournaments Card -->
            <div class="bg-gray-800 rounded-lg p-6 shadow-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold"><?= $tournamentsCount ?></div>
                        <div class="text-gray-400">Total Tournaments</div>
                    </div>
                    <div class="bg-green-600 p-3 rounded-full">
                        <i class="fas fa-trophy text-xl"></i>
                    </div>
                </div>
            </div>
            
            <!-- Prize Card -->
            <div class="bg-gray-800 rounded-lg p-6 shadow-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold">₹<?= number_format($prizeTotal, 2) ?></div>
                        <div class="text-gray-400">Prize Distributed</div>
                    </div>
                    <div class="bg-yellow-600 p-3 rounded-full">
                        <i class="fas fa-money-bill-wave text-xl"></i>
                    </div>
                </div>
            </div>
            
            <!-- Revenue Card -->
            <div class="bg-gray-800 rounded-lg p-6 shadow-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold">₹<?= number_format($revenueTotal, 2) ?></div>
                        <div class="text-gray-400">Total Revenue</div>
                    </div>
                    <div class="bg-purple-600 p-3 rounded-full">
                        <i class="fas fa-chart-line text-xl"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="bg-gray-800 rounded-lg p-6 mb-8">
            <h2 class="text-xl font-bold mb-4">Quick Actions</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="tournament.php" class="bg-blue-600 hover:bg-blue-700 text-white p-4 rounded-lg text-center">
                    <i class="fas fa-plus text-2xl mb-2"></i>
                    <div>Create Tournament</div>
                </a>
                
                <a href="manage_tournament.php" class="bg-green-600 hover:bg-green-700 text-white p-4 rounded-lg text-center">
                    <i class="fas fa-cog text-2xl mb-2"></i>
                    <div>Manage Tournaments</div>
                </a>
                
                <a href="users.php" class="bg-purple-600 hover:bg-purple-700 text-white p-4 rounded-lg text-center">
                    <i class="fas fa-users text-2xl mb-2"></i>
                    <div>User Management</div>
                </a>
            </div>
        </div>
        
        <!-- Recent Activity -->
        <div class="bg-gray-800 rounded-lg p-6">
            <h2 class="text-xl font-bold mb-4">Recent Activity</h2>
            
            <?php
            // Get recent tournaments
            $stmt = $pdo->query("SELECT * FROM tournaments ORDER BY created_at DESC LIMIT 5");
            $recentTournaments = $stmt->fetchAll();
            ?>
            
            <?php if (empty($recentTournaments)): ?>
            <div class="text-center py-8 text-gray-400">
                <i class="fas fa-trophy text-4xl mb-2"></i>
                <p>No tournaments yet</p>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-700">
                            <th class="py-2 px-4 text-left">Tournament</th>
                            <th class="py-2 px-4 text-left">Game</th>
                            <th class="py-2 px-4 text-left">Entry Fee</th>
                            <th class="py-2 px-4 text-left">Status</th>
                            <th class="py-2 px-4 text-left">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700">
                        <?php foreach ($recentTournaments as $tournament): ?>
                        <tr>
                            <td class="py-3 px-4"><?= htmlspecialchars($tournament['title']) ?></td>
                            <td class="py-3 px-4"><?= htmlspecialchars($tournament['game_name']) ?></td>
                            <td class="py-3 px-4">₹<?= number_format($tournament['entry_fee'], 2) ?></td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 rounded text-xs font-medium 
                                    <?= $tournament['status'] === 'upcoming' ? 'bg-blue-600' : 
                                       ($tournament['status'] === 'live' ? 'bg-red-600' : 'bg-green-600') ?>">
                                    <?= ucfirst($tournament['status']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4"><?= date('M j, Y', strtotime($tournament['created_at'])) ?></td>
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