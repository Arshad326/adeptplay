<?php
require_once '../common/config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_deposit'])) {
    $depositId = intval($_POST['deposit_id']);
    
    $stmt = $pdo->prepare("SELECT d.*, u.wallet_balance, u.username FROM deposits d JOIN users u ON d.user_id = u.id WHERE d.id = ? AND d.status = 'pending'");
    $stmt->execute([$depositId]);
    $deposit = $stmt->fetch();
    
    if ($deposit) {
        $pdo->beginTransaction();
        
        try {
            $stmt = $pdo->prepare("UPDATE deposits SET status = 'completed', approved_at = datetime('now') WHERE id = ?");
            $stmt->execute([$depositId]);
            
            $newBalance = $deposit['wallet_balance'] + $deposit['amount'];
            $stmt = $pdo->prepare("UPDATE users SET wallet_balance = ? WHERE id = ?");
            $stmt->execute([$newBalance, $deposit['user_id']]);
            
            $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, 'credit', ?)");
            $stmt->execute([
                $deposit['user_id'], 
                $deposit['amount'],
                "Wallet deposit approved - UTR: " . ($deposit['utr_number'] ?? 'N/A')
            ]);
            
            $pdo->commit();
            
            $message = 'Deposit approved! ' . number_format($deposit['amount'], 2) . ' added to ' . $deposit['username'] . "'s wallet";
            $messageType = 'success';
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = 'Error approving deposit: ' . $e->getMessage();
            $messageType = 'error';
        }
    } else {
        $message = 'Deposit request not found or already processed';
        $messageType = 'error';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_deposit'])) {
    $depositId = intval($_POST['deposit_id']);
    
    $stmt = $pdo->prepare("UPDATE deposits SET status = 'failed' WHERE id = ? AND status = 'pending'");
    if ($stmt->execute([$depositId]) && $stmt->rowCount() > 0) {
        $message = 'Deposit request rejected';
        $messageType = 'success';
    } else {
        $message = 'Deposit request not found or already processed';
        $messageType = 'error';
    }
}

$filter = $_GET['filter'] ?? 'pending';
$whereClause = match($filter) {
    'completed' => "WHERE d.status = 'completed'",
    'failed' => "WHERE d.status = 'failed'",
    'all' => "",
    default => "WHERE d.status = 'pending'"
};

$stmt = $pdo->query("SELECT d.*, u.username, u.email FROM deposits d JOIN users u ON d.user_id = u.id $whereClause ORDER BY d.created_at DESC");
$deposits = $stmt->fetchAll();

$pendingCount = $pdo->query("SELECT COUNT(*) FROM deposits WHERE status = 'pending'")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Deposits - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-900 text-white">
    <?php include 'common/header.php'; ?>
    
    <main class="container mx-auto px-4 py-8">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold">Manage Deposits</h1>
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
        
        <?php if (empty($deposits)): ?>
        <div class="bg-gray-800 rounded-lg p-8 text-center">
            <i class="fas fa-inbox text-4xl text-gray-500 mb-4"></i>
            <h2 class="text-xl font-medium mb-2">No deposit requests</h2>
            <p class="text-gray-400">No <?= $filter !== 'all' ? $filter : '' ?> deposit requests found</p>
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
                            <th class="py-3 px-4 text-left">UTR Number</th>
                            <th class="py-3 px-4 text-left">Status</th>
                            <th class="py-3 px-4 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700">
                        <?php foreach ($deposits as $deposit): ?>
                        <tr>
                            <td class="py-3 px-4"><?= date('M j, Y g:i A', strtotime($deposit['created_at'])) ?></td>
                            <td class="py-3 px-4">
                                <div class="font-medium"><?= htmlspecialchars($deposit['username']) ?></div>
                                <div class="text-sm text-gray-400"><?= htmlspecialchars($deposit['email']) ?></div>
                            </td>
                            <td class="py-3 px-4 font-bold text-green-400"><?= number_format($deposit['amount'], 2) ?></td>
                            <td class="py-3 px-4 font-mono text-yellow-400"><?= htmlspecialchars($deposit['utr_number'] ?? 'N/A') ?></td>
                            <td class="py-3 px-4">
                                <?php
                                $statusClass = match($deposit['status']) {
                                    'completed' => 'bg-green-600',
                                    'failed' => 'bg-red-600',
                                    default => 'bg-yellow-600'
                                };
                                ?>
                                <span class="px-2 py-1 rounded text-xs font-medium <?= $statusClass ?>">
                                    <?= ucfirst($deposit['status']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <?php if ($deposit['status'] === 'pending'): ?>
                                <div class="flex space-x-2">
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="deposit_id" value="<?= $deposit['id'] ?>">
                                        <button type="submit" name="approve_deposit" class="bg-green-600 hover:bg-green-700 px-3 py-1 rounded text-sm" onclick="return confirm('Approve this deposit and add money to user wallet?')">
                                            <i class="fas fa-check mr-1"></i> Approve
                                        </button>
                                    </form>
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="deposit_id" value="<?= $deposit['id'] ?>">
                                        <button type="submit" name="reject_deposit" class="bg-red-600 hover:bg-red-700 px-3 py-1 rounded text-sm" onclick="return confirm('Reject this deposit request?')">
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
