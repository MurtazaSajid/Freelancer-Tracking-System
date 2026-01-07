<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getUserId();
$message = '';
$error = '';

// Handle Add Time Log
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_log'])) {
    $project_id = intval($_POST['project_id']);
    $work_date = sanitize($_POST['work_date']);
    $hours_worked = floatval($_POST['hours_worked']);
    $description = sanitize($_POST['description']);
    
    if ($hours_worked <= 0) {
        $error = "Hours worked must be greater than zero";
    } else {
        $stmt = $conn->prepare("INSERT INTO time_logs (project_id, user_id, work_date, hours_worked, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisds", $project_id, $user_id, $work_date, $hours_worked, $description);
        
        if ($stmt->execute()) {
            $message = "Time log added successfully!";
        } else {
            $error = "Error adding time log: " . $conn->error;
        }
        $stmt->close();
    }
}

// Handle Delete Time Log
if (isset($_GET['delete'])) {
    $log_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM time_logs WHERE log_id=? AND user_id=?");
    $stmt->bind_param("ii", $log_id, $user_id);
    
    if ($stmt->execute()) {
        $message = "Time log deleted successfully!";
    } else {
        $error = "Error deleting time log: " . $conn->error;
    }
    $stmt->close();
}

// Get all projects for dropdown
$projects_query = "SELECT project_id, project_name FROM projects WHERE user_id = ? AND status = 'active' ORDER BY project_name";
$stmt = $conn->prepare($projects_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$projects = $stmt->get_result();
$stmt->close();

// Get all time logs
$logs_query = "SELECT * FROM view_time_logs_detail WHERE log_id IN (SELECT log_id FROM time_logs WHERE user_id = ?) ORDER BY work_date DESC, log_id DESC";
$stmt = $conn->prepare($logs_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$time_logs = $stmt->get_result();
$stmt->close();

// Calculate total hours
$total_hours = 0;
$time_logs->data_seek(0);
while ($log = $time_logs->fetch_assoc()) {
    $total_hours += $log['hours_worked'];
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Time Logs - Freelancer Hub</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #e8f5e9 0%, #ffffff 50%, #e8f5e9 100%);
            min-height: 100vh;
        }
        
        header {
            background: white;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            border-bottom: 4px solid #4caf50;
        }
        
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .logo-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #2e7d32 0%, #4caf50 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
        }
        
        .logo-text h1 {
            font-size: 28px;
            background: linear-gradient(135deg, #2e7d32 0%, #4caf50 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .logo-text p {
            font-size: 14px;
            color: #666;
        }
        
        .logout-btn {
            background: linear-gradient(135deg, #d32f2f 0%, #f44336 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(211, 47, 47, 0.3);
        }
        
        nav {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .nav-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            padding: 0 15px;
        }
        
        .nav-link {
            padding: 18px 25px;
            color: #666;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            border-bottom: 3px solid transparent;
        }
        
        .nav-link:hover, .nav-link.active {
            color: #4caf50;
            background: #e8f5e9;
            border-bottom-color: #4caf50;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 30px;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            animation: slideDown 0.6s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .page-title {
            font-size: 32px;
            color: #333;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #2e7d32 0%, #4caf50 100%);
            color: white;
            padding: 12px 30px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(46, 125, 50, 0.3);
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            animation: slideDown 0.5s ease-out;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #4caf50;
        }
        
        .alert-error {
            background: #ffebee;
            color: #c62828;
            border-left: 4px solid #f44336;
        }
        
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 20px;
            animation: slideUp 0.6s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .stats-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #7b1fa2 0%, #9c27b0 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: white;
            box-shadow: 0 5px 20px rgba(123, 31, 162, 0.3);
        }
        
        .stats-info h3 {
            font-size: 18px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .stats-info .big-number {
            font-size: 42px;
            font-weight: bold;
            color: #9c27b0;
        }
        
        .form-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }
        
        .form-title {
            font-size: 24px;
            color: #333;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e8f5e9;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #4caf50;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .table-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            animation: fadeIn 0.8s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: linear-gradient(135deg, #2e7d32 0%, #4caf50 100%);
        }
        
        thead th {
            padding: 18px 20px;
            text-align: left;
            color: white;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
        }
        
        tbody tr {
            border-bottom: 1px solid #e8f5e9;
            transition: all 0.3s;
        }
        
        tbody tr:hover {
            background: #e8f5e9;
        }
        
        tbody td {
            padding: 18px 20px;
            color: #333;
        }
        
        .hours-badge {
            background: linear-gradient(135deg, #7b1fa2 0%, #9c27b0 100%);
            color: white;
            padding: 6px 15px;
            border-radius: 20px;
            font-weight: bold;
            display: inline-block;
        }
        
        .btn-delete-small {
            background: #ffebee;
            color: #d32f2f;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-delete-small:hover {
            background: #d32f2f;
            color: white;
            transform: scale(1.05);
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }
        
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .table-card {
                overflow-x: auto;
            }
            
            table {
                min-width: 600px;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">
                <div class="logo-icon">💼</div>
                <div class="logo-text">
                    <h1>Freelancer Hub</h1>
                    <p>Project & Time Tracking System</p>
                </div>
            </div>
            <div class="user-info">
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </header>
    
    <nav>
        <div class="nav-content">
            <a href="dashboard.php" class="nav-link">📊 Dashboard</a>
            <a href="clients.php" class="nav-link">👥 Clients</a>
            <a href="projects.php" class="nav-link">💼 Projects</a>
            <a href="time_logs.php" class="nav-link active">⏱️ Time Logs</a>
            <a href="payments.php" class="nav-link">💰 Payments</a>
            <a href="reports.php" class="nav-link">📈 Reports</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="page-header">
            <h2 class="page-title">Time Tracking</h2>
            <button onclick="document.getElementById('logForm').scrollIntoView({behavior: 'smooth'})" class="btn-primary">
                ➕ Log Time
            </button>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success">✅ <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Total Hours Card -->
        <div class="stats-card">
            <div class="stats-icon">⏱️</div>
            <div class="stats-info">
                <h3>Total Hours Logged</h3>
                <div class="big-number"><?php echo number_format($total_hours, 1); ?>h</div>
            </div>
        </div>
        
        <!-- Time Log Form -->
        <div class="form-card" id="logForm">
            <h3 class="form-title">➕ Log Your Time</h3>
            <form method="POST" action="">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Project *</label>
                        <select name="project_id" required>
                            <option value="">Select Project</option>
                                                    
                            
                            <option value="web_development">Web Development</option>
                             <option value="mobile_app">Mobile App Development</option>
                             <option value="graphic_design">Graphic Design</option>
                             <option value="ui_ux">UI / UX Design</option>
                             <option value="content_writing">Content Writing</option>
                             <option value="seo">SEO Optimization</option>
                             <option value="digital_marketing">Digital Marketing</option>
                             <option value="video_editing">Video Editing</option>
                             <option value="data_entry">Data Entry</option>
                             <option value="database_design">Database Design</option>
                             <option value="software_testing">Software Testing</option>
                             <option value="wordpress">WordPress Development</option>
                             <option value="ecommerce">E-commerce Development</option>
                             <option value="ai_ml">AI / Machine Learning</option>
                             <option value="other">Other</option>

                            <?php 
                            $projects->data_seek(0);
                            while ($project = $projects->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $project['project_id']; ?>">
                                    <?php echo htmlspecialchars($project['project_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Date *</label>
                        <input type="date" name="work_date" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Hours Worked *</label>
                        <input type="number" name="hours_worked" step="0.5" min="0.5" required placeholder="8.0">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" placeholder="What did you work on?"></textarea>
                </div>
                
                <button type="submit" name="add_log" class="btn-primary">
                    💾 Save Time Log
                </button>
            </form>
        </div>
        
        <!-- Time Logs Table -->
        <?php if ($time_logs->num_rows > 0): ?>
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Project</th>
                            <th>Client</th>
                            <th>Description</th>
                            <th style="text-align: center;">Hours</th>
                            <th style="text-align: center;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $time_logs->data_seek(0);
                        while ($log = $time_logs->fetch_assoc()): 
                        ?>
                            <tr>
                                <td><?php echo formatDate($log['work_date']); ?></td>
                                <td><strong><?php echo htmlspecialchars($log['project_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($log['client_name']); ?></td>
                                <td><?php echo htmlspecialchars($log['description']); ?></td>
                                <td style="text-align: center;">
                                    <span class="hours-badge"><?php echo $log['hours_worked']; ?>h</span>
                                </td>
                                <td style="text-align: center;">
                                    <a href="?delete=<?php echo $log['log_id']; ?>" 
                                       class="btn-delete-small"
                                       onclick="return confirm('Delete this time log?')">
                                        🗑️ Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">⏱️</div>
                <h3>No Time Logs Yet</h3>
                <p>Start tracking your work hours using the form above!</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>