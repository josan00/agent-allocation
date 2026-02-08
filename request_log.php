<?php
require_once 'config.php';

// Check if user is logged in and is main manager
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'main_manager') {
    header('Location: index.php');
    exit();
}

$conn = getDBConnection();

// Get all requests with allocated agents
$query = "
    SELECT 
        r.*,
        GROUP_CONCAT(a.name SEPARATOR ', ') as allocated_agents
    FROM requests r
    LEFT JOIN allocations al ON r.id = al.request_id
    LEFT JOIN agents a ON al.agent_id = a.id
    GROUP BY r.id
    ORDER BY r.created_at DESC
";

$requests = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Log - Agent Allocation System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen p-6">
        <!-- Header -->
        <div class="max-w-7xl mx-auto mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 mb-1">Request Log & History</h1>
                <p class="text-gray-600">View all requests and their status</p>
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

        <div class="max-w-7xl mx-auto">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Request #</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Manager</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Goal</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Agents Needed</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Allocated Agents</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Created</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fulfilled</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if ($requests->num_rows > 0): ?>
                                <?php while ($request = $requests->fetch_assoc()): ?>
                                    <tr>
                                        <td class="px-4 py-3 text-sm font-medium"><?php echo htmlspecialchars($request['request_number']); ?></td>
                                        <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($request['manager_name']); ?></td>
                                        <td class="px-4 py-3 text-sm">
                                            <span class="<?php echo $request['request_type'] === 'emergency' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800'; ?> px-2 py-1 rounded text-xs">
                                                <?php echo ucfirst($request['request_type']); ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($request['goal']); ?></td>
                                        <td class="px-4 py-3 text-sm"><?php echo $request['agents_needed']; ?></td>
                                        <td class="px-4 py-3 text-sm"><?php echo $request['allocated_agents'] ? htmlspecialchars($request['allocated_agents']) : '-'; ?></td>
                                        <td class="px-4 py-3 text-sm">
                                            <span class="<?php 
                                                echo $request['status'] === 'fulfilled' ? 'bg-blue-100 text-blue-800' : 
                                                    ($request['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800'); 
                                            ?> px-2 py-1 rounded text-xs">
                                                <?php echo ucfirst($request['status']); ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-sm"><?php echo date('m/d/Y g:i A', strtotime($request['created_at'])); ?></td>
                                        <td class="px-4 py-3 text-sm"><?php echo $request['fulfilled_at'] ? date('m/d/Y g:i A', strtotime($request['fulfilled_at'])) : '-'; ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="px-4 py-8 text-center text-gray-500">No requests found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
