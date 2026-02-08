<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_type = $_POST['request_type'] ?? '';
    $agents_needed = $_POST['agents_needed'] ?? 0;
    $goal = $_POST['goal'] ?? '';
    $schedule = $_POST['schedule'] ?? '';
    $coverage_type = $_POST['coverage_type'] ?? '';
    $additional_details = $_POST['additional_details'] ?? '';
    
    if ($request_type && $agents_needed > 0 && $goal && $schedule && $coverage_type) {
        $conn = getDBConnection();
        
        // Generate unique request number
        $request_number = 'REQ-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        $stmt = $conn->prepare("INSERT INTO requests (request_number, manager_id, manager_name, request_type, agents_needed, goal, schedule, coverage_type, additional_details) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sisssssss", 
            $request_number,
            $_SESSION['user_id'],
            $_SESSION['full_name'],
            $request_type,
            $agents_needed,
            $goal,
            $schedule,
            $coverage_type,
            $additional_details
        );
        
        if ($stmt->execute()) {
            $success = 'Request submitted successfully! Request Number: ' . $request_number;
            
            // Send email notification to main manager
            $to = 'main_manager@hostpapa.com';
            $subject = 'New Agent Allocation Request: ' . $request_number;
            
            $message = "A new agent allocation request has been submitted.\n\n";
            $message .= "Request Number: " . $request_number . "\n";
            $message .= "Request Type: " . ucfirst($request_type) . "\n";
            $message .= "Submitted By: " . $_SESSION['full_name'] . "\n";
            $message .= "Agents Needed: " . $agents_needed . "\n";
            $message .= "Goal: " . $goal . "\n";
            $message .= "Schedule: " . $schedule . "\n";
            $message .= "Coverage Type: " . $coverage_type . "\n";
            if ($additional_details) {
                $message .= "Additional Details: " . $additional_details . "\n";
            }
            $message .= "\nPlease log in to the dashboard to review and allocate agents.";
            
            $headers = "From: no-reply@allocate-system.local\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            
            // Send email (errors are logged but don't block the success message)
            if (!mail($to, $subject, $message, $headers)) {
                error_log("Failed to send notification email for request: " . $request_number);
            }
        } else {
            $error = 'Error submitting request. Please try again.';
        }
        
        $stmt->close();
        $conn->close();
    } else {
        $error = 'Please fill in all required fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Request - Agent Allocation System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen p-6">
        <!-- Header -->
        <div class="max-w-3xl mx-auto mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 mb-1">Agent Allocation System</h1>
                <p class="text-gray-600">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <a href="logout.php" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition">
                Logout
            </a>
        </div>

        <!-- Submit Request Form -->
        <div class="max-w-3xl mx-auto">
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-2xl font-bold text-gray-900 mb-6">New Agent Request</h2>
                
                <?php if ($success): ?>
                    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded mb-6">
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-6">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="space-y-6">
                    <!-- Request Type -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Request Type *</label>
                        <div class="space-y-2">
                            <label class="flex items-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50">
                                <input type="radio" name="request_type" value="regular" required class="mr-3">
                                <span>Regular Request</span>
                            </label>
                            <label class="flex items-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50 border-red-300 bg-red-50">
                                <input type="radio" name="request_type" value="emergency" class="mr-3">
                                <span class="font-medium text-red-700">🚨 Emergency Support Needed (Outage/Critical Issue)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Number of Agents -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">How many agents needed? *</label>
                        <input type="number" name="agents_needed" min="1" max="10" required 
                               class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>

                    <!-- Goal -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">What is the goal? *</label>
                        <select name="goal" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Select goal...</option>
                            <option value="chat-support">Chat Support</option>
                            <option value="project-work">Project Work</option>
                            <option value="mixed">Mixed (Support + Projects)</option>
                            <option value="training">Training/Onboarding</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <!-- Schedule -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Schedule Needed *</label>
                        <select name="schedule" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Select schedule...</option>
                            <option value="morning">Morning Shift (6am-2pm)</option>
                            <option value="mid">Mid Shift (2pm-10pm)</option>
                            <option value="night">Night Shift (10pm-6am)</option>
                            <option value="custom">Custom Hours</option>
                        </select>
                    </div>

                    <!-- Coverage Type -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Coverage Type *</label>
                        <select name="coverage_type" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Select coverage...</option>
                            <option value="full-shift">Full Shift Coverage</option>
                            <option value="partial">Partial Hours Only</option>
                        </select>
                    </div>

                    <!-- Additional Details -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Additional Details</label>
                        <textarea name="additional_details" rows="4" 
                                  class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                                  placeholder="Any specific requirements, skills needed, or additional context..."></textarea>
                    </div>

                    <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg font-medium hover:bg-blue-700 transition">
                        Submit Request
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Auto-fill form when emergency is selected
        document.querySelectorAll('input[name="request_type"]').forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.value === 'emergency') {
                    // Set agents_needed to maximum (10)
                    document.querySelector('input[name="agents_needed"]').value = 10;
                    
                    // Set goal to chat-support
                    document.querySelector('select[name="goal"]').value = 'chat-support';
                    
                    // Set schedule to custom
                    document.querySelector('select[name="schedule"]').value = 'custom';
                    
                    // Set coverage_type to full-shift
                    document.querySelector('select[name="coverage_type"]').value = 'full-shift';
                }
            });
        });
    </script>
</body>
</html>
