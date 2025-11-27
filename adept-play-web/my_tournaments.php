<?php
require_once 'common/config.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get user's tournaments
$upcomingStmt = $pdo->prepare("
    SELECT t.* FROM tournaments t
    JOIN participants p ON t.id = p.tournament_id
    WHERE p.user_id = ? AND t.status IN ('upcoming', 'live')
    ORDER BY t.match_time ASC
");
$upcomingStmt->execute([$_SESSION['user_id']]);
$upcomingTournaments = $upcomingStmt->fetchAll();

$completedStmt = $pdo->prepare("
    SELECT t.* FROM tournaments t
    JOIN participants p ON t.id = p.tournament_id
    WHERE p.user_id = ? AND t.status = 'completed'
    ORDER BY t.match_time DESC
");
$completedStmt->execute([$_SESSION['user_id']]);
$completedTournaments = $completedStmt->fetchAll();

// Determine active tab
$activeTab = $_GET['tab'] ?? 'upcoming';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Tournaments - Adept Play Web</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-900 text-white">
    <?php include 'common/header.php'; ?>
    
    <main class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold mb-8">My Tournaments</h1>
        
        <div class="border-b border-gray-700 mb-6">
            <div class="flex">
                <a href="?tab=upcoming" class="<?= $activeTab === 'upcoming' ? 'border-b-2 border-blue-500 text-blue-400' : 'text-gray-400' ?> px-4 py-2 font-medium">Upcoming/Live</a>
                <a href="?tab=completed" class="<?= $activeTab === 'completed' ? 'border-b-2 border-blue-500 text-blue-400' : 'text-gray-400' ?> px-4 py-2 font-medium">Completed</a>
            </div>
        </div>
        
        <?php if ($activeTab === 'upcoming'): ?>
            <?php if (empty($upcomingTournaments)): ?>
            <div class="bg-gray-800 rounded-lg p-8 text-center">
                <i class="fas fa-calendar-times text-4xl text-yellow-400 mb-4"></i>
                <h2 class="text-xl font-medium mb-2">No upcoming tournaments</h2>
                <p class="text-gray-400">Join tournaments from the homepage to see them here</p>
                <a href="index.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">Browse Tournaments</a>
            </div>
            <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <?php foreach ($upcomingTournaments as $tournament): ?>
                <div class="bg-gray-800 rounded-lg overflow-hidden shadow-lg">
                    <div class="p-6">
                        <div class="flex justify-between items-start mb-4">
                            <h3 class="text-xl font-bold"><?= htmlspecialchars($tournament['title']) ?></h3>
                            <span class="px-2 py-1 rounded text-xs font-medium <?= $tournament['status'] === 'live' ? 'bg-red-600' : 'bg-blue-600' ?>">
                                <?= ucfirst($tournament['status']) ?>
                            </span>
                        </div>
                        
                        <div class="flex items-center text-gray-400 mb-4">
                            <i class="fas fa-gamepad mr-2"></i>
                            <span><?= htmlspecialchars($tournament['game_name']) ?></span>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div>
                                <div class="text-sm text-gray-400">Entry Fee</div>
                                <div class="font-medium">₹<?= number_format($tournament['entry_fee'], 2) ?></div>
                            </div>
                            <div>
                                <div class="text-sm text-gray-400">Prize Pool</div>
                                <div class="font-medium text-green-400">₹<?= number_format($tournament['prize_pool'], 2) ?></div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="text-sm text-gray-400">Match Time</div>
                            <div class="font-medium">
                                <i class="far fa-clock mr-1"></i>
                                <?= date('M j, Y g:i A', strtotime($tournament['match_time'])) ?>
                            </div>
                        </div>
                        
                        <?php if ($tournament['status'] === 'live' && !empty($tournament['room_id'])): ?>
                        <div class="bg-gray-700 p-4 rounded mb-4">
                            <h4 class="font-medium mb-2">Room Details</h4>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <div class="text-sm text-gray-400">Room ID</div>
                                    <div class="font-medium"><?= htmlspecialchars($tournament['room_id']) ?></div>
                                </div>
                                <div>
                                    <div class="text-sm text-gray-400">Password</div>
                                    <div class="font-medium"><?= htmlspecialchars($tournament['room_password']) ?></div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        <?php else: ?>
            <?php if (empty($completedTournaments)): ?>
            <div class="bg-gray-800 rounded-lg p-8 text-center">
                <i class="fas fa-history text-4xl text-yellow-400 mb-4"></i>
                <h2 class="text-xl font-medium mb-2">No completed tournaments</h2>
                <p class="text-gray-400">Your tournament history will appear here</p>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full bg-gray-800 rounded-lg overflow-hidden">
                    <thead class="bg-gray-700">
                        <tr>
                            <th class="py-3 px-4 text-left">Tournament</th>
                            <th class="py-3 px-4 text-left">Game</th>
                            <th class="py-3 px-4 text-left">Entry Fee</th>
                            <th class="py-3 px-4 text-left">Prize Pool</th>
                            <th class="py-3 px-4 text-left">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700">
                        <?php foreach ($completedTournaments as $tournament): ?>
                        <tr>
                            <td class="py-3 px-4"><?= htmlspecialchars($tournament['title']) ?></td>
                            <td class="py-3 px-4"><?= htmlspecialchars($tournament['game_name']) ?></td>
                            <td class="py-3 px-4">₹<?= number_format($tournament['entry_fee'], 2) ?></td>
                            <td class="py-3 px-4 text-green-400">₹<?= number_format($tournament['prize_pool'], 2) ?></td>
                            <td class="py-3 px-4"><?= date('M j, Y', strtotime($tournament['match_time'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
    
    <?php include 'common/footer.php'; ?>
</body>
</html>