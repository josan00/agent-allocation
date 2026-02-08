<?php
require_once 'config.php';

// If already logged in, redirect to appropriate page
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'main_manager') {
        header('Location: dashboard.php');
    } else {
        header('Location: submit_request.php');
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    error_log("Login attempt with username: " . $username);
    
    if ($username && $password) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT id, username, password, full_name, role FROM users WHERE username = ?");
        
        if (!$stmt) {
            error_log("Prepare failed: " . $conn->error);
            $error = 'Database error: ' . htmlspecialchars($conn->error);
        } else {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            
            if ($stmt->errno) {
                error_log("Execute failed: " . $stmt->error);
                $error = 'Database error: ' . htmlspecialchars($stmt->error);
            } else {
                $result = $stmt->get_result();
                error_log("Query returned " . $result->num_rows . " rows");
                
                if ($user = $result->fetch_assoc()) {
                    error_log("User found: " . $user['username']);
                    error_log("Password stored in DB: " . substr($user['password'], 0, 20) . "...");
                    
                    // Check if password is bcrypt hash (starts with $2y$) or plain text
                    $password_valid = false;
                    
                    if (strpos($user['password'], '$2y$') === 0) {
                        // It's a bcrypt hash
                        $password_valid = password_verify($password, $user['password']);
                        error_log("Using bcrypt verification");
                    } else {
                        // It's plain text - compare directly
                        $password_valid = ($password === $user['password']);
                        error_log("Using plain text comparison (consider hashing passwords!)");
                    }
                    
                    if ($password_valid) {
                        error_log("Password verified successfully");
                        // Login successful
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['full_name'] = $user['full_name'];
                        $_SESSION['role'] = $user['role'];
                        
                        // Redirect based on role
                        if ($user['role'] === 'main_manager') {
                            header('Location: dashboard.php');
                        } else {
                            header('Location: submit_request.php');
                        }
                        exit();
                    } else {
                        error_log("Password verification failed for user: " . $username);
                        $error = 'Invalid username or password';
                    }
                } else {
                    error_log("No user found with username: " . $username);
                    $error = 'Invalid username or password';
                }
            }
        }
        
        if (isset($stmt)) {
            $stmt->close();
        }
        $conn->close();
    } else {
        $error = 'Please enter both username and password';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Agent Allocation System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center p-6">
        <div class="bg-white rounded-lg shadow-lg p-8 w-full max-w-md">
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-gray-900 mb-2">Agent Allocation System</h1>
                <p class="text-gray-600">Please sign in to continue</p>
            </div>
            
            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">Username</label>
                    <input type="text" name="username" required 
                           class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div class="mb-6">
                    <label class="block text-gray-700 font-medium mb-2">Password</label>
                    <input type="password" name="password" required 
                           class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <button type="submit" 
                        class="w-full bg-blue-600 text-white py-3 rounded-lg font-medium hover:bg-blue-700 transition">
                    Sign In
                </button>
            </form>
            
            <div class="mt-6 p-4 bg-gray-50 rounded-lg text-sm text-gray-600">
                <p class="font-medium mb-2">Default Login Credentials:</p>
                <p><strong>Main Manager:</strong> admin / admin123</p>
                <p><strong>Manager:</strong> sarah.johnson / manager123</p>
                <p class="mt-2 text-xs text-red-600">⚠️ Change default passwords after first login!</p>
            </div>
        </div>
    </div>
</body>
</html>
