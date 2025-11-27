<?php
require_once 'common/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$balanceStmt = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ?");
$balanceStmt->execute([$_SESSION['user_id']]);
$userData = $balanceStmt->fetch();
$_SESSION['wallet_balance'] = $userData['wallet_balance'] ?? 0;

$message = '';
$messageType = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['join_tournament'])) {
    $tournamentId = $_POST['tournament_id'];
    
    // Get tournament details
    $stmt = $pdo->prepare("SELECT * FROM tournaments WHERE id = ?");
    $stmt->execute([$tournamentId]);
    $tournament = $stmt->fetch();
    
    if ($tournament) {
        // Check if user has enough balance
        if ($_SESSION['wallet_balance'] >= $tournament['entry_fee']) {
            // Check if user is already registered
            $stmt = $pdo->prepare("SELECT id FROM participants WHERE user_id = ? AND tournament_id = ?");
            $stmt->execute([$_SESSION['user_id'], $tournamentId]);
            
            if ($stmt->rowCount() === 0) {
                // Deduct entry fee
                $newBalance = $_SESSION['wallet_balance'] - $tournament['entry_fee'];
                
                $pdo->beginTransaction();
                
                try {
                    // Update user balance
                    $stmt = $pdo->prepare("UPDATE users SET wallet_balance = ? WHERE id = ?");
                    $stmt->execute([$newBalance, $_SESSION['user_id']]);
                    
                    // Add transaction record
                    $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, 'debit', ?)");
                    $stmt->execute([
                        $_SESSION['user_id'], 
                        $tournament['entry_fee'],
                        "Entry fee for tournament: " . $tournament['title']
                    ]);
                    
                    // Register user for tournament
                    $stmt = $pdo->prepare("INSERT INTO participants (user_id, tournament_id) VALUES (?, ?)");
                    $stmt->execute([$_SESSION['user_id'], $tournamentId]);
                    
                    $pdo->commit();
                    
                    // Update session balance
                    $_SESSION['wallet_balance'] = $newBalance;
                    
                    $message = 'Successfully joined the tournament!';
                    $messageType = 'success';
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $message = 'Error joining tournament: ' . $e->getMessage();
                    $messageType = 'error';
                }
            } else {
                $message = 'You are already registered for this tournament';
                $messageType = 'error';
            }
        } else {
            $message = 'Insufficient balance to join this tournament';
            $messageType = 'error';
        }
    } else {
        $message = 'Tournament not found';
        $messageType = 'error';
    }
}

// Get upcoming tournaments
$stmt = $pdo->prepare("SELECT * FROM tournaments WHERE status = 'upcoming' ORDER BY match_time ASC");
$stmt->execute();
$tournaments = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - Adept Play Web</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-900 text-white">
    <?php include 'common/header.php'; ?>
    
    <main class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold mb-8">Upcoming Tournaments</h1>
        
        <?php if ($message): ?>
        <div class="<?= $messageType === 'success' ? 'bg-green-800 text-green-200' : 'bg-red-800 text-red-200' ?> p-4 rounded mb-6">
            <?= $message ?>
        </div>
        <?php endif; ?>
        
        <?php if (empty($tournaments)): ?>
        <div class="bg-gray-800 rounded-lg p-8 text-center">
            <i class="fas fa-trophy text-4xl text-yellow-400 mb-4"></i>
            <h2 class="text-xl font-medium mb-2">No tournaments available</h2>
            <p class="text-gray-400">Check back later for new tournaments</p>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($tournaments as $tournament): ?>
            <div class="bg-gray-800 rounded-lg overflow-hidden shadow-lg">
                <div class="p-6">
                    <h3 class="text-xl font-bold mb-2"><?= htmlspecialchars($tournament['title']) ?></h3>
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
                    
                    <form method="POST">
                        <input type="hidden" name="tournament_id" value="<?= $tournament['id'] ?>">
                        <button type="submit" name="join_tournament" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded flex items-center justify-center">
                            <i class="fas fa-sign-in-alt mr-2"></i> Join Now
                        </button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </main>
    
    <?php include 'common/footer.php'; ?>
</body>
</html>