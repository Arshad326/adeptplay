<?php
require_once '../common/config.php';

// Redirect to login if not authenticated as admin
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $gameName = trim($_POST['game_name'] ?? '');
    $entryFee = floatval($_POST['entry_fee'] ?? 0);
    $prizePool = floatval($_POST['prize_pool'] ?? 0);
    $matchTime = $_POST['match_time'] ?? '';
    $commissionPercent = floatval($_POST['commission_percent'] ?? 5);
    
    if (!empty($title) && !empty($gameName) && $entryFee > 0 && $prizePool > 0 && !empty($matchTime)) {
        $stmt = $pdo->prepare("INSERT INTO tournaments (title, game_name, entry_fee, prize_pool, match_time, commission_percent) VALUES (?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([$title, $gameName, $entryFee, $prizePool, $matchTime, $commissionPercent])) {
            $message = 'Tournament created successfully!';
            $messageType = 'success';
        } else {
            $message = 'Error creating tournament';
            $messageType = 'error';
        }
    } else {
        $message = 'Please fill all fields with valid values';
        $messageType = 'error';
    }
}

// Handle tournament deletion
if (isset($_GET['delete'])) {
    $tournamentId = intval($_GET['delete']);
    
    $stmt = $pdo->prepare("DELETE FROM tournaments WHERE id = ?");
    if ($stmt->execute([$tournamentId])) {
        $message = 'Tournament deleted successfully!';
        $messageType = 'success';
    } else {
        $message = 'Error deleting tournament';
        $messageType = 'error';
    }
}

// Get all tournaments
$stmt = $pdo->query("SELECT * FROM tournaments ORDER BY created_at DESC");
$tournaments = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Tournament - Adept Play Web</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-900 text-white">
    <?php include 'common/header.php'; ?>
    
    <main class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold mb-8">Tournament Management</h1>
        
        <?php if ($message): ?>
        <div class="<?= $messageType === 'success' ? 'bg-green-800 text-green-200' : 'bg-red-800 text-red-200' ?> p-4 rounded mb-6">
            <?= $message ?>
        </div>
        <?php endif; ?>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Create Tournament Form -->
            <div class="bg-gray-800 rounded-lg p-6 shadow-lg">
                <h2 class="text-xl font-bold mb-4">Create New Tournament</h2>
                <form method="POST">
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Tournament Title</label>
                        <input type="text" name="title" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Game Name</label>
                        <input type="text" name="game_name" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Entry Fee (₹)</label>
                            <input type="number" name="entry_fee" min="0" step="0.01" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium mb-1">Prize Pool (₹)</label>
                            <input type="number" name="prize_pool" min="0" step="0.01" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Match Time</label>
                        <input type="datetime-local" name="match_time" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Commission (%)</label>
                        <input type="number" name="commission_percent" min="0" max="100" step="0.01" value="5" class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded">
                        <i class="fas fa-plus mr-2"></i> Create Tournament
                    </button>
                </form>
            </div>
            
            <!-- Tournament List -->
            <div class="bg-gray-800 rounded-lg p-6 shadow-lg">
                <h2 class="text-xl font-bold mb-4">All Tournaments</h2>
                
                <?php if (empty($tournaments)): ?>
                <div class="text-center py-8 text-gray-400">
                    <i class="fas fa-trophy text-4xl mb-2"></i>
                    <p>No tournaments created yet</p>
                </div>
                <?php else: ?>
                <div class="overflow-y-auto max-h-96">
                    <?php foreach ($tournaments as $tournament): ?>
                    <div class="bg-gray-700 p-4 rounded-lg mb-3">
                        <div class="flex justify-between items-start">
                            <div>
                                <h3 class="font-bold"><?= htmlspecialchars($tournament['title']) ?></h3>
                                <p class="text-sm text-gray-400"><?= htmlspecialchars($tournament['game_name']) ?></p>
                            </div>
                            <span class="px-2 py-1 rounded text-xs font-medium 
                                <?= $tournament['status'] === 'upcoming' ? 'bg-blue-600' : 
                                   ($tournament['status'] === 'live' ? 'bg-red-600' : 'bg-green-600') ?>">
                                <?= ucfirst($tournament['status']) ?>
                            </span>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-2 mt-2 text-sm">
                            <div>
                                <span class="text-gray-400">Entry:</span>
                                <span>₹<?= number_format($tournament['entry_fee'], 2) ?></span>
                            </div>
                            <div>
                                <span class="text-gray-400">Prize:</span>
                                <span class="text-green-400">₹<?= number_format($tournament['prize_pool'], 2) ?></span>
                            </div>
                        </div>
                        
                        <div class="mt-2 text-sm">
                            <span class="text-gray-400">Time:</span>
                            <span><?= date('M j, Y g:i A', strtotime($tournament['match_time'])) ?></span>
                        </div>
                        
                        <div class="mt-3 flex space-x-2">
                            <a href="manage_tournament.php?id=<?= $tournament['id'] ?>" class="text-sm bg-blue-600 hover:bg-blue-700 px-2 py-1 rounded">Manage</a>
                            <a href="?delete=<?= $tournament['id'] ?>" onclick="return confirm('Are you sure you want to delete this tournament?')" class="text-sm bg-red-600 hover:bg-red-700 px-2 py-1 rounded">Delete</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <?php include 'common/footer.php'; ?>
</body>
</html>