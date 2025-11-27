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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_deposit'])) {
    $amount = floatval($_POST['amount']);
    $utrNumber = trim($_POST['utr_number'] ?? '');
    
    if ($amount >= 10) {
        if (!empty($utrNumber)) {
            $checkStmt = $pdo->prepare("SELECT id FROM deposits WHERE utr_number = ? AND status != 'failed'");
            $checkStmt->execute([$utrNumber]);
            
            if ($checkStmt->rowCount() > 0) {
                $message = 'This UTR/Transaction ID has already been used';
                $messageType = 'error';
            } else {
                $stmt = $pdo->prepare("INSERT INTO deposits (user_id, amount, utr_number, status) VALUES (?, ?, ?, 'pending')");
                
                if ($stmt->execute([$_SESSION['user_id'], $amount, $utrNumber])) {
                    $message = 'Deposit request submitted! Admin will verify and add money to your wallet within 24 hours.';
                    $messageType = 'success';
                } else {
                    $message = 'Error submitting deposit request';
                    $messageType = 'error';
                }
            }
        } else {
            $message = 'Please enter the UTR/Transaction ID after making payment';
            $messageType = 'error';
        }
    } else {
        $message = 'Minimum deposit amount is 10';
        $messageType = 'error';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['withdraw'])) {
    $amount = floatval($_POST['amount']);
    $upiId = trim($_POST['upi_id']);
    
    if ($amount >= 10 && $amount <= $_SESSION['wallet_balance'] && !empty($upiId)) {
        $pdo->beginTransaction();
        
        try {
            $newBalance = $_SESSION['wallet_balance'] - $amount;
            $stmt = $pdo->prepare("UPDATE users SET wallet_balance = ? WHERE id = ?");
            $stmt->execute([$newBalance, $_SESSION['user_id']]);
            
            $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, 'debit', ?)");
            $stmt->execute([
                $_SESSION['user_id'], 
                $amount,
                "Withdrawal request to UPI: $upiId"
            ]);
            
            $stmt = $pdo->prepare("INSERT INTO withdrawals (user_id, amount, upi_id, status) VALUES (?, ?, ?, 'pending')");
            $stmt->execute([$_SESSION['user_id'], $amount, $upiId]);
            
            $pdo->commit();
            
            $_SESSION['wallet_balance'] = $newBalance;
            
            $message = 'Withdrawal request submitted! Amount will be sent to your UPI within 24 hours.';
            $messageType = 'success';
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = 'Error processing withdrawal: ' . $e->getMessage();
            $messageType = 'error';
        }
    } else {
        if ($amount > $_SESSION['wallet_balance']) {
            $message = 'Insufficient balance';
        } else if ($amount < 10) {
            $message = 'Minimum withdrawal amount is 10';
        } else if (empty($upiId)) {
            $message = 'UPI ID is required';
        } else {
            $message = 'Invalid amount';
        }
        $messageType = 'error';
    }
}

$stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$_SESSION['user_id']]);
$transactions = $stmt->fetchAll();

$depositStmt = $pdo->prepare("SELECT * FROM deposits WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$depositStmt->execute([$_SESSION['user_id']]);
$pendingDeposits = $depositStmt->fetchAll();

$adminStmt = $pdo->prepare("SELECT upi_id, qr_code FROM admin LIMIT 1");
$adminStmt->execute();
$admin = $adminStmt->fetch();
$adminUpi = $admin['upi_id'] ?? 'Not set by admin';
$adminQr = $admin['qr_code'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wallet - Adept Play Web</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-900 text-white">
    <?php include 'common/header.php'; ?>
    
    <main class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold mb-8">My Wallet</h1>
        
        <?php if ($message): ?>
        <div class="<?= $messageType === 'success' ? 'bg-green-800 text-green-200' : 'bg-red-800 text-red-200' ?> p-4 rounded mb-6">
            <?= $message ?>
        </div>
        <?php endif; ?>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <div class="bg-gradient-to-br from-blue-600 to-purple-600 rounded-lg p-6 shadow-lg">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-bold">Current Balance</h2>
                    <i class="fas fa-wallet text-2xl"></i>
                </div>
                <div class="text-4xl font-bold"><?= number_format($_SESSION['wallet_balance'], 2) ?></div>
            </div>
            
            <div class="bg-gray-800 rounded-lg p-6 shadow-lg">
                <h2 class="text-xl font-bold mb-4">Withdraw Money</h2>
                <form method="POST">
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Amount</label>
                        <input type="number" name="amount" min="10" step="1" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Min. 10">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Your UPI ID</label>
                        <input type="text" name="upi_id" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="yourname@upi">
                    </div>
                    <button type="submit" name="withdraw" class="w-full bg-green-600 hover:bg-green-700 text-white py-2 rounded">
                        <i class="fas fa-money-bill-wave mr-2"></i> Request Withdrawal
                    </button>
                </form>
            </div>
        </div>
        
        <div class="bg-gray-800 rounded-lg p-6 mb-8">
            <h2 class="text-xl font-bold mb-4"><i class="fas fa-plus-circle text-green-400 mr-2"></i>Add Money to Wallet</h2>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-gray-700 p-4 rounded-lg">
                    <h3 class="font-bold mb-3 text-yellow-400"><i class="fas fa-info-circle mr-2"></i>How to Add Money:</h3>
                    <ol class="list-decimal list-inside space-y-2 text-sm text-gray-300">
                        <li>Pay to the UPI ID shown below</li>
                        <li>Note down the UTR/Transaction ID from your payment app</li>
                        <li>Enter the amount and UTR number in the form</li>
                        <li>Submit and wait for admin approval (within 24 hours)</li>
                    </ol>
                    
                    <div class="mt-4 p-3 bg-gray-800 rounded">
                        <div class="text-sm text-gray-400 mb-1">Pay to this UPI ID:</div>
                        <div class="text-lg font-mono font-bold text-green-400"><?= htmlspecialchars($adminUpi) ?></div>
                    </div>
                    
                    <?php if (!empty($adminQr)): ?>
                    <div class="mt-4">
                        <div class="text-sm text-gray-400 mb-2">Or scan QR Code:</div>
                        <img src="<?= htmlspecialchars($adminQr) ?>" alt="Payment QR" class="w-48 h-48 bg-white p-2 rounded">
                    </div>
                    <?php endif; ?>
                </div>
                
                <div>
                    <form method="POST" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Amount Paid</label>
                            <input type="number" name="amount" min="10" step="1" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Min. 10">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">UTR / Transaction ID</label>
                            <input type="text" name="utr_number" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Enter UTR from payment app">
                            <p class="text-xs text-gray-400 mt-1">Find this in your UPI app payment history</p>
                        </div>
                        <button type="submit" name="request_deposit" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 rounded font-bold">
                            <i class="fas fa-paper-plane mr-2"></i> Submit Deposit Request
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <?php if (!empty($pendingDeposits)): ?>
        <div class="bg-gray-800 rounded-lg p-6 mb-8">
            <h2 class="text-xl font-bold mb-4">Your Deposit Requests</h2>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-700">
                        <tr>
                            <th class="py-2 px-4 text-left">Date</th>
                            <th class="py-2 px-4 text-left">Amount</th>
                            <th class="py-2 px-4 text-left">UTR Number</th>
                            <th class="py-2 px-4 text-left">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700">
                        <?php foreach ($pendingDeposits as $deposit): ?>
                        <tr>
                            <td class="py-2 px-4"><?= date('M j, Y g:i A', strtotime($deposit['created_at'])) ?></td>
                            <td class="py-2 px-4"><?= number_format($deposit['amount'], 2) ?></td>
                            <td class="py-2 px-4 font-mono"><?= htmlspecialchars($deposit['utr_number'] ?? 'N/A') ?></td>
                            <td class="py-2 px-4">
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
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        
        <div>
            <h2 class="text-2xl font-bold mb-4">Recent Transactions</h2>
            
            <?php if (empty($transactions)): ?>
            <div class="bg-gray-800 rounded-lg p-8 text-center">
                <i class="fas fa-exchange-alt text-4xl text-yellow-400 mb-4"></i>
                <h3 class="text-xl font-medium mb-2">No transactions yet</h3>
                <p class="text-gray-400">Your transactions will appear here</p>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full bg-gray-800 rounded-lg overflow-hidden">
                    <thead class="bg-gray-700">
                        <tr>
                            <th class="py-3 px-4 text-left">Date</th>
                            <th class="py-3 px-4 text-left">Description</th>
                            <th class="py-3 px-4 text-left">Amount</th>
                            <th class="py-3 px-4 text-left">Type</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700">
                        <?php foreach ($transactions as $transaction): ?>
                        <tr>
                            <td class="py-3 px-4"><?= date('M j, Y g:i A', strtotime($transaction['created_at'])) ?></td>
                            <td class="py-3 px-4"><?= htmlspecialchars($transaction['description']) ?></td>
                            <td class="py-3 px-4 <?= $transaction['type'] === 'credit' ? 'text-green-400' : 'text-red-400' ?>">
                                <?= $transaction['type'] === 'credit' ? '+' : '-' ?><?= number_format($transaction['amount'], 2) ?>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 rounded text-xs font-medium <?= $transaction['type'] === 'credit' ? 'bg-green-600' : 'bg-red-600' ?>">
                                    <?= ucfirst($transaction['type']) ?>
                                </span>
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
