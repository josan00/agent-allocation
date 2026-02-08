<?php
require_once 'config.php';

// Check if user is logged in and is main manager
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'main_manager') {
    header('Location: index.php');
    exit();
}

$conn = getDBConnection();
$success = '';
$error = '';

// Handle user creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $full_name = $_POST['full_name'] ?? '';
    $role = $_POST['role'] ?? '';
    
    if ($username && $password && $full_name && $role) {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $username, $hashed_password, $full_name, $role);
        
        if ($stmt->execute()) {
            $success = 'User created successfully!';
        } else {
            $error = 'Error creating user. Username might already exist.';
        }
        $stmt->close();
    } else {
        $error = 'Please fill in all fields.';
    }
}

// Handle agent creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_agent'])) {
    $name = $_POST['agent_name'] ?? '';
    $schedule = $_POST['agent_schedule'] ?? '';
    $subgroup = $_POST['agent_subgroup'] ?? '';
    
    if ($name && $schedule && $subgroup) {
        $stmt = $conn->prepare("INSERT INTO agents (name, schedule, subgroup) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $schedule, $subgroup);
        
        if ($stmt->execute()) {
            $success = 'Agent created successfully!';
        } else {
            $error = 'Error creating agent.';
        }
        $stmt->close();
    } else {
        $error = 'Please fill in all agent fields.';
    }
}

// Handle user deletion
if (isset($_GET['delete_user'])) {
    $user_id = $_GET['delete_user'];
    if ($user_id != $_SESSION['user_id']) { // Can't delete yourself
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $success = 'User deleted successfully!';
        } else {
            $error = 'Error deleting user.';
        }
        $stmt->close();
    }
}

// Handle agent deletion
if (isset($_GET['delete_agent'])) {
    $agent_id = $_GET['delete_agent'];
    $stmt = $conn->prepare("DELETE FROM agents WHERE id = ?");
    $stmt->bind_param("i", $agent_id);
    if ($stmt->execute()) {
        $success = 'Agent deleted successfully!';
    } else {
        $error = 'Error deleting agent.';
    }
    $stmt->close();
}

// Get all users
$users = $conn->query("SELECT * FROM users ORDER BY role, full_name");

// Get all agents
$agents = $conn->query("SELECT * FROM agents ORDER BY schedule, name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Agent Allocation System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen p-6">
        <!-- Header -->
        <div class="max-w-7xl mx-auto mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 mb-1">Manage Users & Agents</h1>
                <p class="text-gray-600">Create and manage managers and agents</p>
            </div>
            <div class="flex gap-3">
                <a href="dashboard.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                    Back to Dashboard
                </a>
                <a href="logout.php" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition">
                    Logout
                </a>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="max-w-7xl mx-auto mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="max-w-7xl mx-auto mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Create Manager/User -->
            <div>
                <div class="bg-white rounded-lg shadow p-6 mb-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Create New Manager</h2>
                    <form method="POST" action="" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Username *</label>
                            <input type="text" name="username" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Password *</label>
                            <input type="password" name="password" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                            <input type="text" name="full_name" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Role *</label>
                            <select name="role" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="manager">Manager</option>
                                <option value="main_manager">Main Manager</option>
                            </select>
                        </div>
                        <button type="submit" name="create_user" class="w-full bg-blue-600 text-white py-2 rounded-lg font-medium hover:bg-blue-700 transition">
                            Create Manager
                        </button>
                    </form>
                </div>

                <!-- Existing Managers -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Existing Managers</h2>
                    <div class="space-y-2">
                        <?php while ($user = $users->fetch_assoc()): ?>
                            <div class="flex justify-between items-center p-3 border rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-900"><?php echo htmlspecialchars($user['full_name']); ?></p>
                                    <p class="text-sm text-gray-600">@<?php echo htmlspecialchars($user['username']); ?> - <?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></p>
                                </div>
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <a href="?delete_user=<?php echo $user['id']; ?>" 
                                       onclick="return confirm('Are you sure you want to delete this user?')"
                                       class="text-red-600 hover:text-red-800 text-sm">
                                        Delete
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>

            <!-- Create Agent -->
            <div>
                <div class="bg-white rounded-lg shadow p-6 mb-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Create New Agent</h2>
                    <form method="POST" action="" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Agent Name *</label>
                            <input type="text" name="agent_name" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Schedule *</label>
                            <select name="agent_schedule" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="morning">Morning Shift (6am-2pm)</option>
                                <option value="mid">Mid Shift (2pm-10pm)</option>
                                <option value="night">Night Shift (10pm-6am)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Subgroup *</label>
                            <input type="text" name="agent_subgroup" required placeholder="e.g., Support Team A, Projects Team" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        <button type="submit" name="create_agent" class="w-full bg-green-600 text-white py-2 rounded-lg font-medium hover:bg-green-700 transition">
                            Create Agent
                        </button>
                    </form>
                </div>

                <!-- Existing Agents -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Existing Agents</h2>
                    <div class="space-y-2 max-h-96 overflow-y-auto">
                        <?php while ($agent = $agents->fetch_assoc()): ?>
                            <div class="flex justify-between items-center p-3 border rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-900"><?php echo htmlspecialchars($agent['name']); ?></p>
                                    <p class="text-sm text-gray-600">
                                        <?php echo ucfirst($agent['schedule']); ?> Shift - <?php echo htmlspecialchars($agent['subgroup']); ?>
                                    </p>
                                </div>
                                <a href="?delete_agent=<?php echo $agent['id']; ?>" 
                                   onclick="return confirm('Are you sure you want to delete this agent?')"
                                   class="text-red-600 hover:text-red-800 text-sm">
                                    Delete
                                </a>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
