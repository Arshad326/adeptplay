<?php
require_once 'common/config.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$messageType = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $upiId = trim($_POST['upi_id'] ?? '');
    
    if (!empty($username) && !empty($email)) {
        // Check if username or email already exists (excluding current user)
        $stmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $stmt->execute([$username, $email, $_SESSION['user_id']]);
        
        if ($stmt->rowCount() > 0) {
            $message = 'Username or email already exists';
            $messageType = 'error';
        } else {
            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, upi_id = ? WHERE id = ?");
            
            if ($stmt->execute([$username, $email, $upiId, $_SESSION['user_id']])) {
                // Update session variables
                $_SESSION['username'] = $username;
                $_SESSION['email'] = $email;
                
                $message = 'Profile updated successfully!';
                $messageType = 'success';
            } else {
                $message = 'Error updating profile';
                $messageType = 'error';
            }
        }
    } else {
        $message = 'Username and email are required';
        $messageType = 'error';
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (!empty($currentPassword) && !empty($newPassword) && $newPassword === $confirmPassword) {
        // Verify current password
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($currentPassword, $user['password'])) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            
            if ($stmt->execute([$hashedPassword, $_SESSION['user_id']])) {
                $message = 'Password changed successfully!';
                $messageType = 'success';
            } else {
                $message = 'Error changing password';
                $messageType = 'error';
            }
        } else {
            $message = 'Current password is incorrect';
            $messageType = 'error';
        }
    } else {
        if ($newPassword !== $confirmPassword) {
            $message = 'New passwords do not match';
        } else {
            $message = 'Please fill all password fields';
        }
        $messageType = 'error';
    }
}

// Get current user data
$stmt = $pdo->prepare("SELECT username, email, upi_id FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Adept Play Web</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-900 text-white">
    <?php include 'common/header.php'; ?>
    
    <main class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold mb-8">My Profile</h1>
        
        <?php if ($message): ?>
        <div class="<?= $messageType === 'success' ? 'bg-green-800 text-green-200' : 'bg-red-800 text-red-200' ?> p-4 rounded mb-6">
            <?= $message ?>
        </div>
        <?php endif; ?>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Profile Update Form -->
            <div class="bg-gray-800 rounded-lg p-6 shadow-lg">
                <h2 class="text-xl font-bold mb-4">Profile Information</h2>
                <form method="POST">
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Username</label>
                        <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Email</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">UPI ID (for withdrawals)</label>
                        <input type="text" name="upi_id" value="<?= htmlspecialchars($user['upi_id'] ?? '') ?>" class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="yourname@upi">
                    </div>
                    
                    <button type="submit" name="update_profile" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded">
                        <i class="fas fa-save mr-2"></i> Update Profile
                    </button>
                </form>
            </div>
            
            <!-- Password Change Form -->
            <div class="bg-gray-800 rounded-lg p-6 shadow-lg">
                <h2 class="text-xl font-bold mb-4">Change Password</h2>
                <form method="POST">
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Current Password</label>
                        <input type="password" name="current_password" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">New Password</label>
                        <input type="password" name="new_password" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Confirm New Password</label>
                        <input type="password" name="confirm_password" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <button type="submit" name="change_password" class="w-full bg-green-600 hover:bg-green-700 text-white py-2 rounded">
                        <i class="fas fa-key mr-2"></i> Change Password
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Logout Button -->
        <div class="mt-8 text-center">
            <a href="logout.php" class="inline-block bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded">
                <i class="fas fa-sign-out-alt mr-2"></i> Logout
            </a>
        </div>
    </main>
    
    <?php include 'common/footer.php'; ?>
</body>
</html>