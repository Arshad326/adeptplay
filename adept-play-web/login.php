<?php
require_once 'common/config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if ($action === 'login') {
        // Login process
        if (!empty($username) && !empty($password)) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['wallet_balance'] = $user['wallet_balance'];
                
                header('Location: index.php');
                exit();
            } else {
                $error = 'Invalid username or password';
            }
        } else {
            $error = 'Please fill all fields';
        }
    } elseif ($action === 'signup') {
        // Signup process
        if (!empty($username) && !empty($email) && !empty($password)) {
            // Check if username or email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->rowCount() > 0) {
                $error = 'Username or email already exists';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                
                if ($stmt->execute([$username, $email, $hashedPassword])) {
                    $success = 'Account created successfully. Please login.';
                } else {
                    $error = 'Error creating account. Please try again.';
                }
            }
        } else {
            $error = 'Please fill all fields';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Adept Play Web</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-900 text-white">
    <?php include 'common/header.php'; ?>
    
    <main class="container mx-auto px-4 py-8">
        <div class="max-w-md mx-auto bg-gray-800 rounded-lg shadow-lg overflow-hidden">
            <div class="flex border-b border-gray-700">
                <button id="login-tab" class="flex-1 py-4 font-medium text-center border-b-2 border-blue-500">Login</button>
                <button id="signup-tab" class="flex-1 py-4 font-medium text-center">Sign Up</button>
            </div>
            
            <div class="p-6">
                <?php if ($error): ?>
                <div class="bg-red-800 text-red-200 p-3 rounded mb-4"><?= $error ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="bg-green-800 text-green-200 p-3 rounded mb-4"><?= $success ?></div>
                <?php endif; ?>
                
                <form id="login-form" method="POST">
                    <input type="hidden" name="action" value="login">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Username</label>
                        <input type="text" name="username" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Password</label>
                        <input type="password" name="password" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded">Login</button>
                </form>
                
                <form id="signup-form" method="POST" class="hidden">
                    <input type="hidden" name="action" value="signup">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Username</label>
                        <input type="text" name="username" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Email</label>
                        <input type="email" name="email" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-1">Password</label>
                        <input type="password" name="password" required class="w-full bg-gray-700 border border-gray-600 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded">Sign Up</button>
                </form>
            </div>
        </div>
    </main>
    
    <?php include 'common/footer.php'; ?>
    
    <script>
    // Tab switching functionality
    const loginTab = document.getElementById('login-tab');
    const signupTab = document.getElementById('signup-tab');
    const loginForm = document.getElementById('login-form');
    const signupForm = document.getElementById('signup-form');
    
    loginTab.addEventListener('click', () => {
        loginTab.classList.add('border-blue-500');
        signupTab.classList.remove('border-blue-500');
        loginForm.classList.remove('hidden');
        signupForm.classList.add('hidden');
    });
    
    signupTab.addEventListener('click', () => {
        signupTab.classList.add('border-blue-500');
        loginTab.classList.remove('border-blue-500');
        signupForm.classList.remove('hidden');
        loginForm.classList.add('hidden');
    });
    </script>
</body>
</html>