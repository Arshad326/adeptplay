<?php
require_once '../common/config.php';

// Redirect to login if not authenticated as admin
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$messageType = '';

// Get admin details
$stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $username = trim($_POST['username'] ?? '');
        
        if (!empty($username)) {
            $stmt = $pdo->prepare("UPDATE admin SET username = ? WHERE id = ?");
            
            if ($stmt->execute([$username, $_SESSION['admin_id']])) {
                $_SESSION['admin_username'] = $username;
                $message = 'Profile updated successfully!';
                $messageType = 'success';
            } else {
                $message = 'Error updating profile';
                $messageType = 'error';
            }
        } else {
            $message = 'Username is required';
            $messageType = 'error';
        }
    } elseif (isset($_POST['change_password'])) {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (!empty($currentPassword) && !empty($newPassword) && $newPassword === $confirmPassword) {
            // Verify current password
            if (password_verify($currentPassword, $admin['password'])) {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE id = ?");
                
                if ($stmt->execute([$hashedPassword, $_SESSION['admin_id']])) {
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
    } elseif (isset($_POST['update_upi'])) {
        $upiId = trim($_POST['upi_id'] ?? '');
        
        $stmt = $pdo->prepare("UPDATE admin SET upi_id = ? WHERE id = ?");
        
        if ($stmt->execute([$upiId, $_SESSION['admin_id']])) {
            $message = 'UPI ID updated successfully!';
            $messageType = 'success';
        } else {
            $message = 'Error updating UPI ID';
            $messageType = 'error';
        }
    }
    
    // Refresh admin data
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Settings - Adept Play Web</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-900 text-white">
    <?php include 'common/header.php'; ?>
    
    <main class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold mb-8">Admin Settings</h1>
        
        <?php if ($message): ?>
        <div class="<?= $messageType === 'success' ? 'bg-green-800 text-green-200' : 'bg-red-800 text-red-200' ?> p-4 rounded mb-6">
            <?= $message ?>
        </div>
        <?php endif; ?>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Profile Update -->
            <div class="bg-gray-800 rounded-lg p-6 shadow-lg">
                <h2 class="text-xl font-bold mb-4">Profile Information</h2>
                <form method="POST">
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Username</label>
                        <input type="text" name="username" value="<?= htmlspecialchars($admin['username']) ?>" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <button type="submit" name="update_profile" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded">
                        <i class="fas fa-save mr-2"></i> Update Profile
                    </button>
                </form>
            </div>
            
            <!-- Password Change -->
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
        
        <!-- UPI Settings -->
        <div class="bg-gray-800 rounded-lg p-6 mt-8 shadow-lg">
            <h2 class="text-xl font-bold mb-4">UPI Settings</h2>
            <form method="POST">
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Admin UPI ID</label>
                    <input type="text" name="upi_id" value="<?= htmlspecialchars($admin['upi_id'] ?? '') ?>" class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="admin@upi">
                    <p class="text-sm text-gray-400 mt-1">This UPI ID will be shown to users for withdrawals</p>
                </div>
                
                <button type="submit" name="update_upi" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded">
                    <i class="fas fa-save mr-2"></i> Update UPI ID
                </button>
            </form>
        </div>
    </main>
    
    <?php include 'common/footer.php'; ?>
</body>
</html>