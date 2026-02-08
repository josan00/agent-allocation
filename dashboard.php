<?php
require_once 'config.php';

// Check if user is logged in and is main manager
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'main_manager') {
    header('Location: index.php');
    exit();
}

$conn = getDBConnection();

// Get pending requests
$pending_requests = $conn->query("SELECT * FROM requests WHERE status = 'pending' ORDER BY created_at DESC");

// Get all agents
$agents = $conn->query("SELECT * FROM agents ORDER BY schedule, name");

// Handle agent allocation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['allocate'])) {
    $request_id = $_POST['request_id'] ?? 0;
    $selected_agents = $_POST['agents'] ?? [];
    
    if ($request_id && count($selected_agents) > 0) {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Insert allocations
            $stmt = $conn->prepare("INSERT INTO allocations (request_id, agent_id) VALUES (?, ?)");
            foreach ($selected_agents as $agent_id) {
                $stmt->bind_param("ii", $request_id, $agent_id);
                $stmt->execute();
            }
            
            // Update request status
            $stmt = $conn->prepare("UPDATE requests SET status = 'fulfilled', fulfilled_at = NOW() WHERE id = ?");
            $stmt->bind_param("i", $request_id);
            $stmt->execute();
            
            $conn->commit();
            $success_msg = "Request fulfilled successfully!";
        } catch (Exception $e) {
            $conn->rollback();
            $error_msg = "Error allocating agents: " . $e->getMessage();
        }
        
        // Refresh pending requests
        $pending_requests = $conn->query("SELECT * FROM requests WHERE status = 'pending' ORDER BY created_at DESC");
    }
}

// Get agents grouped by schedule
$agents_morning = [];
$agents_mid = [];
$agents_night = [];

$agents->data_seek(0);
while ($agent = $agents->fetch_assoc()) {
    if ($agent['schedule'] === 'morning') {
        $agents_morning[] = $agent;
    } elseif ($agent['schedule'] === 'mid') {
        $agents_mid[] = $agent;
    } elseif ($agent['schedule'] === 'night') {
        $agents_night[] = $agent;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard - Agent Allocation System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .agent-card {
            transition: all 0.2s;
        }
        .agent-card:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen p-6">
        <!-- Header -->
        <div class="max-w-7xl mx-auto mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 mb-1">Main Manager Dashboard</h1>
                <p class="text-gray-600">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <div class="flex gap-3">
                <a href="manage_users.php" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                    Manage Users
                </a>
                <a href="request_log.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                    View Log
                </a>
                <a href="logout.php" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition">
                    Logout
                </a>
            </div>
        </div>

        <?php if (isset($success_msg)): ?>
            <div class="max-w-7xl mx-auto mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded">
                <?php echo htmlspecialchars($success_msg); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_msg)): ?>
            <div class="max-w-7xl mx-auto mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
                <?php echo htmlspecialchars($error_msg); ?>
            </div>
        <?php endif; ?>

        <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Pending Requests -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Pending Requests</h2>
                    <div class="space-y-3" id="pending-requests">
                        <?php if ($pending_requests->num_rows > 0): ?>
                            <?php while ($request = $pending_requests->fetch_assoc()): ?>
                                <div class="border rounded-lg p-4 <?php echo $request['request_type'] === 'emergency' ? 'border-red-300 bg-red-50' : ''; ?> cursor-pointer hover:bg-blue-50 transition" 
                                     onclick="selectRequest(<?php echo $request['id']; ?>, '<?php echo htmlspecialchars($request['schedule']); ?>')">
                                    <div class="flex justify-between items-start mb-2">
                                        <span class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($request['request_number']); ?></span>
                                        <span class="text-xs <?php echo $request['request_type'] === 'emergency' ? 'bg-red-600 text-white' : 'bg-green-100 text-green-800'; ?> px-2 py-1 rounded">
                                            <?php echo $request['request_type'] === 'emergency' ? 'EMERGENCY' : 'Regular'; ?>
                                        </span>
                                    </div>
                                    <p class="text-sm text-gray-600 mb-1">Manager: <?php echo htmlspecialchars($request['manager_name']); ?></p>
                                    <p class="text-sm text-gray-600 mb-1">Agents needed: <?php echo $request['agents_needed']; ?></p>
                                    <p class="text-sm text-gray-600 mb-1">Goal: <?php echo htmlspecialchars($request['goal']); ?></p>
                                    <p class="text-sm text-gray-600">Schedule: <?php echo htmlspecialchars($request['schedule']); ?></p>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-gray-500 text-sm">No pending requests</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Available Agents -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Available Agents</h2>
                    
                    <form method="POST" action="" id="allocation-form">
                        <input type="hidden" name="request_id" id="selected-request-id">
                        
                        <!-- Filter -->
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Filter by Schedule:</label>
                            <select id="schedule-filter" onchange="filterAgents()" class="px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="all">All Schedules</option>
                                <option value="morning">Morning Shift</option>
                                <option value="mid">Mid Shift</option>
                                <option value="night">Night Shift</option>
                            </select>
                        </div>

                        <!-- Morning Shift -->
                        <div class="mb-6 schedule-group" data-schedule="morning">
                            <h3 class="font-semibold text-gray-700 mb-3 flex items-center">
                                <span class="w-3 h-3 bg-yellow-400 rounded-full mr-2"></span>
                                Morning Shift (6am-2pm)
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <?php foreach ($agents_morning as $agent): ?>
                                    <label class="agent-card border rounded-lg p-3 cursor-pointer hover:shadow-md">
                                        <input type="checkbox" name="agents[]" value="<?php echo $agent['id']; ?>" class="mr-2">
                                        <div class="inline-flex justify-between items-start flex-1">
                                            <div>
                                                <p class="font-medium text-gray-900"><?php echo htmlspecialchars($agent['name']); ?></p>
                                                <p class="text-xs text-gray-500">Subgroup: <?php echo htmlspecialchars($agent['subgroup']); ?></p>
                                            </div>
                                            <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded ml-2"><?php echo ucfirst($agent['status']); ?></span>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Mid Shift -->
                        <div class="mb-6 schedule-group" data-schedule="mid">
                            <h3 class="font-semibold text-gray-700 mb-3 flex items-center">
                                <span class="w-3 h-3 bg-orange-400 rounded-full mr-2"></span>
                                Mid Shift (2pm-10pm)
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <?php foreach ($agents_mid as $agent): ?>
                                    <label class="agent-card border rounded-lg p-3 cursor-pointer hover:shadow-md">
                                        <input type="checkbox" name="agents[]" value="<?php echo $agent['id']; ?>" class="mr-2">
                                        <div class="inline-flex justify-between items-start flex-1">
                                            <div>
                                                <p class="font-medium text-gray-900"><?php echo htmlspecialchars($agent['name']); ?></p>
                                                <p class="text-xs text-gray-500">Subgroup: <?php echo htmlspecialchars($agent['subgroup']); ?></p>
                                            </div>
                                            <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded ml-2"><?php echo ucfirst($agent['status']); ?></span>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Night Shift -->
                        <div class="mb-6 schedule-group" data-schedule="night">
                            <h3 class="font-semibold text-gray-700 mb-3 flex items-center">
                                <span class="w-3 h-3 bg-blue-400 rounded-full mr-2"></span>
                                Night Shift (10pm-6am)
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <?php foreach ($agents_night as $agent): ?>
                                    <label class="agent-card border rounded-lg p-3 cursor-pointer hover:shadow-md">
                                        <input type="checkbox" name="agents[]" value="<?php echo $agent['id']; ?>" class="mr-2">
                                        <div class="inline-flex justify-between items-start flex-1">
                                            <div>
                                                <p class="font-medium text-gray-900"><?php echo htmlspecialchars($agent['name']); ?></p>
                                                <p class="text-xs text-gray-500">Subgroup: <?php echo htmlspecialchars($agent['subgroup']); ?></p>
                                            </div>
                                            <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded ml-2"><?php echo ucfirst($agent['status']); ?></span>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="mt-6 pt-6 border-t flex gap-3">
                            <button type="submit" name="allocate" class="flex-1 bg-blue-600 text-white py-2 rounded-lg font-medium hover:bg-blue-700 transition">
                                Allocate Selected Agents
                            </button>
                            <button type="button" onclick="clearSelection()" class="px-6 bg-gray-200 text-gray-700 py-2 rounded-lg font-medium hover:bg-gray-300 transition">
                                Clear Selection
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        const pendingCount = <?php echo (int) $pending_requests->num_rows; ?>;

        function showNoPendingModal() {
            // Clear any selected agents and request selection before showing modal
            document.querySelectorAll('input[name="agents[]"]').forEach(cb => cb.checked = false);
            document.getElementById('selected-request-id').value = '';
            document.querySelectorAll('#pending-requests > div').forEach(div => {
                div.classList.remove('ring-2', 'ring-blue-500');
            });

            document.getElementById('no-pending-modal').classList.remove('hidden');
        }

        function closeNoPendingModal() {
            document.getElementById('no-pending-modal').classList.add('hidden');
        }

        function selectRequest(requestId, schedule) {
            document.getElementById('selected-request-id').value = requestId;
            
            // Highlight selected request
            document.querySelectorAll('#pending-requests > div').forEach(div => {
                div.classList.remove('ring-2', 'ring-blue-500');
            });
            event.currentTarget.classList.add('ring-2', 'ring-blue-500');
            
            // Auto-filter agents by schedule
            if (schedule && schedule !== 'custom') {
                document.getElementById('schedule-filter').value = schedule;
                filterAgents();
            }
            
            alert('Request selected. Please select agents below and click "Allocate Selected Agents"');
        }

        function filterAgents() {
            const filter = document.getElementById('schedule-filter').value;
            const scheduleGroups = document.querySelectorAll('.schedule-group');
            
            scheduleGroups.forEach(group => {
                if (filter === 'all' || group.dataset.schedule === filter) {
                    group.style.display = 'block';
                } else {
                    group.style.display = 'none';
                }
            });
        }

        function clearSelection() {
            document.querySelectorAll('input[name="agents[]"]').forEach(checkbox => {
                checkbox.checked = false;
            });
        }

        // Intercept allocation form submit: if there are no pending requests, show modal and prevent submit
        document.getElementById('allocation-form').addEventListener('submit', function(e) {
            if (pendingCount === 0) {
                e.preventDefault();
                showNoPendingModal();
            }
        });
    </script>

    <!-- No Pending Requests Modal (no overlay/dim) -->
    <div id="no-pending-modal" class="hidden fixed inset-0 z-60 flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-lg max-w-md w-full p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-3">No pending requests</h3>
            <p class="text-sm text-gray-600 mb-4">No pending requests at the moment</p>
            <div class="flex justify-end">
                <button onclick="closeNoPendingModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">OK</button>
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
