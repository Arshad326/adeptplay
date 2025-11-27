<?php
$isLoggedIn = isset($_SESSION['user_id']);
$username = $isLoggedIn ? $_SESSION['username'] : '';
$walletBalance = 0;

if ($isLoggedIn && isset($pdo)) {
    try {
        $balanceStmt = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ?");
        $balanceStmt->execute([$_SESSION['user_id']]);
        $userData = $balanceStmt->fetch();
        $walletBalance = $userData['wallet_balance'] ?? 0;
        $_SESSION['wallet_balance'] = $walletBalance;
    } catch (Exception $e) {
        $walletBalance = $_SESSION['wallet_balance'] ?? 0;
    }
} elseif ($isLoggedIn) {
    $walletBalance = $_SESSION['wallet_balance'] ?? 0;
}
?>
<header class="bg-gray-800 text-white shadow-lg">
    <div class="container mx-auto px-4 py-3 flex justify-between items-center">
        <div class="flex items-center space-x-2">
            <i class="fas fa-trophy text-yellow-400 text-2xl"></i>
            <a href="index.php" class="text-xl font-bold">Adept Play Web</a>
        </div>
        
        <nav class="hidden md:flex space-x-6">
            <a href="index.php" class="hover:text-blue-400 transition"><i class="fas fa-home mr-1"></i> Home</a>
            
            <?php if ($isLoggedIn): ?>
            <a href="my_tournaments.php" class="hover:text-blue-400 transition"><i class="fas fa-gamepad mr-1"></i> My Tournaments</a>
            <a href="wallet.php" class="hover:text-blue-400 transition"><i class="fas fa-wallet mr-1"></i> Wallet</a>
            <a href="profile.php" class="hover:text-blue-400 transition"><i class="fas fa-user mr-1"></i> Profile</a>
            <?php else: ?>
            <a href="login.php" class="hover:text-blue-400 transition"><i class="fas fa-sign-in-alt mr-1"></i> Login</a>
            <?php endif; ?>
        </nav>
        
        <?php if ($isLoggedIn): ?>
        <div class="flex items-center space-x-4">
            <div class="bg-gray-700 px-3 py-1 rounded-full">
                <i class="fas fa-coins text-yellow-400 mr-1"></i> <?= number_format($walletBalance, 2) ?>
            </div>
            <a href="logout.php" class="bg-red-600 hover:bg-red-700 px-3 py-1 rounded transition"><i class="fas fa-sign-out-alt mr-1"></i> Logout</a>
        </div>
        <?php else: ?>
        <div>
            <a href="login.php" class="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded transition">Login / Sign Up</a>
        </div>
        <?php endif; ?>
        
        <button id="mobile-menu-button" class="md:hidden text-xl">
            <i class="fas fa-bars"></i>
        </button>
    </div>
    
    <div id="mobile-menu" class="hidden md:hidden bg-gray-800 px-4 py-2">
        <div class="flex flex-col space-y-3">
            <a href="index.php" class="hover:text-blue-400 transition"><i class="fas fa-home mr-2"></i> Home</a>
            
            <?php if ($isLoggedIn): ?>
            <a href="my_tournaments.php" class="hover:text-blue-400 transition"><i class="fas fa-gamepad mr-2"></i> My Tournaments</a>
            <a href="wallet.php" class="hover:text-blue-400 transition"><i class="fas fa-wallet mr-2"></i> Wallet</a>
            <a href="profile.php" class="hover:text-blue-400 transition"><i class="fas fa-user mr-2"></i> Profile</a>
            <?php else: ?>
            <a href="login.php" class="hover:text-blue-400 transition"><i class="fas fa-sign-in-alt mr-2"></i> Login</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<script>
document.getElementById('mobile-menu-button').addEventListener('click', function() {
    const menu = document.getElementById('mobile-menu');
    menu.classList.toggle('hidden');
});
</script>
