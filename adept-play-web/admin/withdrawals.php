<?php
require_once '../common/config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_withdrawal'])) {
    $withdrawalId = intval($_POST['withdrawal_id']);
    
    $stmt = $pdo->prepare("UPDATE withdrawals SET status = 'completed', processed_at = datetime('now') WHERE id = ? AND status = 'pending'");
    if ($stmt->execute([$withdrawalId]) && $stmt->rowCount() > 0) {
        $message = 'Withdrawal marked as completed';
        $messageType = 'success';
    } else {
        $message = 'Withdrawal not found or already processed';
        $messageType = 'error';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_withdrawal'])) {
    $withdrawalId = intval($_POST['withdrawal_id']);
    
    $stmt = $pdo->prepare("SELECT * FROM withdrawals WHERE id = ? AND status = 'pending'");
    $stmt->execute([$withdrawalId]);
    $withdrawal = $stmt->fetch();
    
    if ($withdrawal) {
        $pdo->beginTransaction();
        
        try {
            $stmt = $pdo->prepare("UPDATE withdrawals SET status = 'failed', processed_at = datetime('now') WHERE id = ?");
            $stmt->execute([$withdrawalId]);
            
            $stmt = $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?");
            $stmt->execute([$withdrawal['amount'], $withdrawal['user_id']]);
            
            $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, 'credit', ?)");
            $stmt->execute([
                $withdrawal['user_id'], 
                $withdrawal['amount'],
                "Withdrawal request rejected - amount refunded"
            ]);
            
            $pdo->commit();
            
            $message = 'Withdrawal rejected and amount refunded to user';
            $messageType = 'success';
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = 'Error processing rejection: ' . $e->getMessage();
            $messageType = 'error';
        }
    } else {
        $message = 'Withdrawal not found or already processed';
        $messageType = 'error';
    }
}

$filter = $_GET['filter'] ?? 'pending';
$whereClause = match($filter) {
    'completed' => "WHERE w.status = 'completed'",
    'failed' => "WHERE w.status = 'failed'",
    'all' => "",
    default => "WHERE w.status = 'pending'"
};

$stmt = $pdo->query("SELECT w.*, u.username, u.email FROM withdrawals w JOIN users u ON w.user_id = u.id $whereClause ORDER BY w.created_at DESC");
$withdrawals = $stmt->fetchAll();

$pendingCount = $pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status = 'pending'")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Withdrawals - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-900 text-white">
    <?php include 'common/header.php'; ?>
    
    <main class="container mx-auto px-4 py-8">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold">Manage Withdrawals</h1>
            <?php if ($pendingCount > 0): ?>
            <span class="bg-yellow-600 px-4 py-2 rounded-full font-bold">
                <?= $pendingCount ?> Pending
            </span>
            <?php endif; ?>
        </div>
        
        <?php if ($message): ?>
        <div class="<?= $messageType === 'success' ? 'bg-green-800 text-green-200' : 'bg-red-800 text-red-200' ?> p-4 rounded mb-6">
            <?= $message ?>
        </div>
        <?php endif; ?>
        
        <div class="mb-6 flex space-x-2">
            <a href="?filter=pending" class="px-4 py-2 rounded <?= $filter === 'pending' ? 'bg-yellow-600' : 'bg-gray-700 hover:bg-gray-600' ?>">
                Pending
            </a>
            <a href="?filter=completed" class="px-4 py-2 rounded <?= $filter === 'completed' ? 'bg-green-600' : 'bg-gray-700 hover:bg-gray-600' ?>">
                Completed
            </a>
            <a href="?filter=failed" class="px-4 py-2 rounded <?= $filter === 'failed' ? 'bg-red-600' : 'bg-gray-700 hover:bg-gray-600' ?>">
                Rejected
            </a>
            <a href="?filter=all" class="px-4 py-2 rounded <?= $filter === 'all' ? 'bg-blue-600' : 'bg-gray-700 hover:bg-gray-600' ?>">
                All
            </a>
        </div>
        
        <?php if (empty($withdrawals)): ?>
        <div class="bg-gray-800 rounded-lg p-8 text-center">
            <i class="fas fa-inbox text-4xl text-gray-500 mb-4"></i>
            <h2 class="text-xl font-medium mb-2">No withdrawal requests</h2>
            <p class="text-gray-400">No <?= $filter !== 'all' ? $filter : '' ?> withdrawal requests found</p>
        </div>
        <?php else: ?>
        <div class="bg-gray-800 rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-700">
                        <tr>
                            <th class="py-3 px-4 text-left">Date</th>
                            <th class="py-3 px-4 text-left">User</th>
                            <th class="py-3 px-4 text-left">Amount</th>
                            <th class="py-3 px-4 text-left">UPI ID</th>
                            <th class="py-3 px-4 text-left">Status</th>
                            <th class="py-3 px-4 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700">
                        <?php foreach ($withdrawals as $withdrawal): ?>
                        <tr>
                            <td class="py-3 px-4"><?= date('M j, Y g:i A', strtotime($withdrawal['created_at'])) ?></td>
                            <td class="py-3 px-4">
                                <div class="font-medium"><?= htmlspecialchars($withdrawal['username']) ?></div>
                                <div class="text-sm text-gray-400"><?= htmlspecialchars($withdrawal['email']) ?></div>
                            </td>
                            <td class="py-3 px-4 font-bold text-red-400"><?= number_format($withdrawal['amount'], 2) ?></td>
                            <td class="py-3 px-4 font-mono text-green-400"><?= htmlspecialchars($withdrawal['upi_id']) ?></td>
                            <td class="py-3 px-4">
                                <?php
                                $statusClass = match($withdrawal['status']) {
                                    'completed' => 'bg-green-600',
                                    'failed' => 'bg-red-600',
                                    default => 'bg-yellow-600'
                                };
                                ?>
                                <span class="px-2 py-1 rounded text-xs font-medium <?= $statusClass ?>">
                                    <?= ucfirst($withdrawal['status']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <?php if ($withdrawal['status'] === 'pending'): ?>
                                <div class="flex space-x-2">
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="withdrawal_id" value="<?= $withdrawal['id'] ?>">
                                        <button type="submit" name="complete_withdrawal" class="bg-green-600 hover:bg-green-700 px-3 py-1 rounded text-sm" onclick="return confirm('Mark this withdrawal as completed? (Payment sent to user)')">
                                            <i class="fas fa-check mr-1"></i> Complete
                                        </button>
                                    </form>
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="withdrawal_id" value="<?= $withdrawal['id'] ?>">
                                        <button type="submit" name="reject_withdrawal" class="bg-red-600 hover:bg-red-700 px-3 py-1 rounded text-sm" onclick="return confirm('Reject this withdrawal? Amount will be refunded to user.')">
                                            <i class="fas fa-times mr-1"></i> Reject
                                        </button>
                                    </form>
                                </div>
                                <?php else: ?>
                                <span class="text-gray-500">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </main>
    
    <?php include 'common/footer.php'; ?>
</body>
</html>
