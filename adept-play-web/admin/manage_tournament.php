<?php
require_once '../common/config.php';

// Redirect to login if not authenticated as admin
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$messageType = '';

// Get tournament ID from query string
$tournamentId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get tournament details
$tournament = null;
if ($tournamentId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM tournaments WHERE id = ?");
    $stmt->execute([$tournamentId]);
    $tournament = $stmt->fetch();
}

// Handle form submission for room details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_room'])) {
    $roomId = trim($_POST['room_id'] ?? '');
    $roomPassword = trim($_POST['room_password'] ?? '');
    
    if ($tournament) {
        $stmt = $pdo->prepare("UPDATE tournaments SET room_id = ?, room_password = ?, status = 'live' WHERE id = ?");
        
        if ($stmt->execute([$roomId, $roomPassword, $tournamentId])) {
            $message = 'Room details updated successfully!';
            $messageType = 'success';
            
            // Refresh tournament data
            $stmt = $pdo->prepare("SELECT * FROM tournaments WHERE id = ?");
            $stmt->execute([$tournamentId]);
            $tournament = $stmt->fetch();
        } else {
            $message = 'Error updating room details';
            $messageType = 'error';
        }
    }
}

// Handle winner declaration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['declare_winner'])) {
    $winnerId = intval($_POST['winner_id'] ?? 0);
    
    if ($tournament && $winnerId > 0) {
        $pdo->beginTransaction();
        
        try {
            // Update tournament status
            $stmt = $pdo->prepare("UPDATE tournaments SET status = 'completed' WHERE id = ?");
            $stmt->execute([$tournamentId]);
            
            // Add prize money to winner's wallet
            $stmt = $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?");
            $stmt->execute([$tournament['prize_pool'], $winnerId]);
            
            // Add transaction record for winner
            $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, 'credit', ?)");
            $stmt->execute([
                $winnerId, 
                $tournament['prize_pool'],
                "Prize money for winning tournament: " . $tournament['title']
            ]);
            
            $pdo->commit();
            
            $message = 'Winner declared and prize distributed successfully!';
            $messageType = 'success';
            
            // Refresh tournament data
            $stmt = $pdo->prepare("SELECT * FROM tournaments WHERE id = ?");
            $stmt->execute([$tournamentId]);
            $tournament = $stmt->fetch();
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = 'Error declaring winner: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get all tournaments for dropdown
$tournamentsStmt = $pdo->query("SELECT id, title FROM tournaments ORDER BY created_at DESC");
$allTournaments = $tournamentsStmt->fetchAll();

// Get participants for selected tournament
$participants = [];
if ($tournament) {
    $stmt = $pdo->prepare("
        SELECT u.id, u.username 
        FROM users u 
        JOIN participants p ON u.id = p.user_id 
        WHERE p.tournament_id = ?
    ");
    $stmt->execute([$tournamentId]);
    $participants = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Tournament - Adept Play Web</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-900 text-white">
    <?php include 'common/header.php'; ?>
    
    <main class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold mb-8">Manage Tournament</h1>
        
        <?php if ($message): ?>
        <div class="<?= $messageType === 'success' ? 'bg-green-800 text-green-200' : 'bg-red-800 text-red-200' ?> p-4 rounded mb-6">
            <?= $message ?>
        </div>
        <?php endif; ?>
        
        <!-- Tournament Selection -->
        <div class="bg-gray-800 rounded-lg p-6 mb-8">
            <h2 class="text-xl font-bold mb-4">Select Tournament</h2>
            <form method="GET" class="flex gap-4">
                <select name="id" class="flex-1 bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Select a tournament --</option>
                    <?php foreach ($allTournaments as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= $tournamentId == $t['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($t['title']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">Load</button>
            </form>
        </div>
        
        <?php if ($tournament): ?>
        <!-- Tournament Info -->
        <div class="bg-gray-800 rounded-lg p-6 mb-8">
            <h2 class="text-xl font-bold mb-4">Tournament Details</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <h3 class="text-lg font-bold"><?= htmlspecialchars($tournament['title']) ?></h3>
                    <p class="text-gray-400"><?= htmlspecialchars($tournament['game_name']) ?></p>
                </div>
                
                <div class="flex items-center">
                    <span class="px-3 py-1 rounded text-sm font-medium 
                        <?= $tournament['status'] === 'upcoming' ? 'bg-blue-600' : 
                           ($tournament['status'] === 'live' ? 'bg-red-600' : 'bg-green-600') ?>">
                        <?= ucfirst($tournament['status']) ?>
                    </span>
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mt-4">
                <div>
                    <div class="text-sm text-gray-400">Entry Fee</div>
                    <div class="font-medium">₹<?= number_format($tournament['entry_fee'], 2) ?></div>
                </div>
                <div>
                    <div class="text-sm text-gray-400">Prize Pool</div>
                    <div class="font-medium text-green-400">₹<?= number_format($tournament['prize_pool'], 2) ?></div>
                </div>
                <div>
                    <div class="text-sm text-gray-400">Match Time</div>
                    <div class="font-medium"><?= date('M j, Y g:i A', strtotime($tournament['match_time'])) ?></div>
                </div>
                <div>
                    <div class="text-sm text-gray-400">Commission</div>
                    <div class="font-medium"><?= $tournament['commission_percent'] ?>%</div>
                </div>
            </div>
        </div>
        
        <!-- Room Details Form -->
        <div class="bg-gray-800 rounded-lg p-6 mb-8">
            <h2 class="text-xl font-bold mb-4">Room Details</h2>
            <form method="POST">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Room ID</label>
                        <input type="text" name="room_id" value="<?= htmlspecialchars($tournament['room_id'] ?? '') ?>" class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Room Password</label>
                        <input type="text" name="room_password" value="<?= htmlspecialchars($tournament['room_password'] ?? '') ?>" class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                
                <button type="submit" name="update_room" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">
                    <i class="fas fa-save mr-2"></i> Update Room Details
                </button>
            </form>
        </div>
        
        <!-- Participants and Winner Declaration -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Participants List -->
            <div class="bg-gray-800 rounded-lg p-6">
                <h2 class="text-xl font-bold mb-4">Participants (<?= count($participants) ?>)</h2>
                
                <?php if (empty($participants)): ?>
                <div class="text-center py-4 text-gray-400">
                    <i class="fas fa-users text-3xl mb-2"></i>
                    <p>No participants yet</p>
                </div>
                <?php else: ?>
                <div class="overflow-y-auto max-h-80">
                    <?php foreach ($participants as $participant): ?>
                    <div class="bg-gray-700 p-3 rounded-lg mb-2">
                        <div class="flex items-center">
                            <i class="fas fa-user-circle mr-2 text-gray-400"></i>
                            <span><?= htmlspecialchars($participant['username']) ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Winner Declaration -->
            <div class="bg-gray-800 rounded-lg p-6">
                <h2 class="text-xl font-bold mb-4">Declare Winner</h2>
                
                <?php if (empty($participants)): ?>
                <div class="text-center py-4 text-gray-400">
                    <i class="fas fa-trophy text-3xl mb-2"></i>
                    <p>No participants to declare as winner</p>
                </div>
                <?php else: ?>
                <form method="POST">
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Select Winner</label>
                        <select name="winner_id" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Select winner --</option>
                            <?php foreach ($participants as $participant): ?>
                            <option value="<?= $participant['id'] ?>"><?= htmlspecialchars($participant['username']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="bg-yellow-800 text-yellow-200 p-3 rounded mb-4">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        This will distribute the prize pool of ₹<?= number_format($tournament['prize_pool'], 2) ?> to the winner and mark the tournament as completed.
                    </div>
                    
                    <button type="submit" name="declare_winner" class="w-full bg-green-600 hover:bg-green-700 text-white py-2 rounded">
                        <i class="fas fa-trophy mr-2"></i> Declare Winner & Distribute Prize
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </main>
    
    <?php include 'common/footer.php'; ?>
</body>
</html>