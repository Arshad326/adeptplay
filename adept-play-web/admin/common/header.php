<?php
$isAdminLoggedIn = isset($_SESSION['admin_id']);
$adminUsername = $isAdminLoggedIn ? $_SESSION['admin_username'] : '';
?>
<header class="bg-gray-800 text-white shadow-lg">
    <div class="container mx-auto px-4 py-3 flex justify-between items-center">
        <div class="flex items-center space-x-2">
            <i class="fas fa-trophy text-yellow-400 text-2xl"></i>
            <a href="index.php" class="text-xl font-bold">Adept Play Web Admin</a>
        </div>
        
        <nav class="hidden md:flex space-x-6">
            <a href="index.php" class="hover:text-blue-400 transition"><i class="fas fa-home mr-1"></i> Dashboard</a>
            <a href="tournament.php" class="hover:text-blue-400 transition"><i class="fas fa-trophy mr-1"></i> Tournaments</a>
            <a href="manage_tournament.php" class="hover:text-blue-400 transition"><i class="fas fa-cog mr-1"></i> Manage</a>
            <a href="deposits.php" class="hover:text-blue-400 transition"><i class="fas fa-plus-circle mr-1"></i> Deposits</a>
            <a href="withdrawals.php" class="hover:text-blue-400 transition"><i class="fas fa-money-bill-wave mr-1"></i> Withdrawals</a>
            <a href="users.php" class="hover:text-blue-400 transition"><i class="fas fa-users mr-1"></i> Users</a>
            <a href="settings.php" class="hover:text-blue-400 transition"><i class="fas fa-cogs mr-1"></i> Settings</a>
        </nav>
        
        <?php if ($isAdminLoggedIn): ?>
        <div class="flex items-center space-x-4">
            <div class="text-sm text-gray-300">
                <i class="fas fa-user-shield mr-1"></i> <?= htmlspecialchars($adminUsername) ?>
            </div>
            <a href="../index.php" class="text-sm bg-blue-600 hover:bg-blue-700 px-3 py-1 rounded transition" target="_blank">
                <i class="fas fa-external-link-alt mr-1"></i> View Site
            </a>
            <a href="logout.php" class="bg-red-600 hover:bg-red-700 px-3 py-1 rounded transition">
                <i class="fas fa-sign-out-alt mr-1"></i> Logout
            </a>
        </div>
        <?php endif; ?>
        
        <button id="mobile-menu-button" class="md:hidden text-xl">
            <i class="fas fa-bars"></i>
        </button>
    </div>
    
    <div id="mobile-menu" class="hidden md:hidden bg-gray-800 px-4 py-2">
        <div class="flex flex-col space-y-3">
            <a href="index.php" class="hover:text-blue-400 transition"><i class="fas fa-home mr-2"></i> Dashboard</a>
            <a href="tournament.php" class="hover:text-blue-400 transition"><i class="fas fa-trophy mr-2"></i> Tournaments</a>
            <a href="manage_tournament.php" class="hover:text-blue-400 transition"><i class="fas fa-cog mr-2"></i> Manage</a>
            <a href="deposits.php" class="hover:text-blue-400 transition"><i class="fas fa-plus-circle mr-2"></i> Deposits</a>
            <a href="withdrawals.php" class="hover:text-blue-400 transition"><i class="fas fa-money-bill-wave mr-2"></i> Withdrawals</a>
            <a href="users.php" class="hover:text-blue-400 transition"><i class="fas fa-users mr-2"></i> Users</a>
            <a href="settings.php" class="hover:text-blue-400 transition"><i class="fas fa-cogs mr-2"></i> Settings</a>
        </div>
    </div>
</header>

<script>
document.getElementById('mobile-menu-button').addEventListener('click', function() {
    const menu = document.getElementById('mobile-menu');
    menu.classList.toggle('hidden');
});
</script>
