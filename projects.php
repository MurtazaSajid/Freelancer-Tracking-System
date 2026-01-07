<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getUserId();
$message = '';
$error = '';

// Handle Add Project
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_project'])) {
    $client_id = intval($_POST['client_id']);
    $project_name = sanitize($_POST['project_name']);
    $description = sanitize($_POST['description']);
    $hourly_rate = floatval($_POST['hourly_rate']);
    $status = sanitize($_POST['status']);
    $start_date = sanitize($_POST['start_date']);
    
    if (empty($project_name) || $hourly_rate <= 0) {
        $error = "Project name and valid hourly rate are required";
    } else {
        $stmt = $conn->prepare("INSERT INTO projects (client_id, user_id, project_name, description, hourly_rate, status, start_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iissdss", $client_id, $user_id, $project_name, $description, $hourly_rate, $status, $start_date);
        
        if ($stmt->execute()) {
            $message = "Project added successfully!";
        } else {
            $error = "Error adding project: " . $conn->error;
        }
        $stmt->close();
    }
}

// Handle Edit Project
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_project'])) {
    $project_id = intval($_POST['project_id']);
    $client_id = intval($_POST['client_id']);
    $project_name = sanitize($_POST['project_name']);
    $description = sanitize($_POST['description']);
    $hourly_rate = floatval($_POST['hourly_rate']);
    $status = sanitize($_POST['status']);
    $start_date = sanitize($_POST['start_date']);
    
    $stmt = $conn->prepare("UPDATE projects SET client_id=?, project_name=?, description=?, hourly_rate=?, status=?, start_date=? WHERE project_id=? AND user_id=?");
    $stmt->bind_param("issdssi", $client_id, $project_name, $description, $hourly_rate, $status, $start_date, $project_id, $user_id);
    
    if ($stmt->execute()) {
        $message = "Project updated successfully!";
    } else {
        $error = "Error updating project: " . $conn->error;
    }
    $stmt->close();
}

// Handle Delete Project
if (isset($_GET['delete'])) {
    $project_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM projects WHERE project_id=? AND user_id=?");
    $stmt->bind_param("ii", $project_id, $user_id);
    
    if ($stmt->execute()) {
        $message = "Project deleted successfully!";
    } else {
        $error = "Error deleting project: " . $conn->error;
    }
    $stmt->close();
}

// Get all clients for dropdown
$clients_query = "SELECT client_id, client_name FROM clients WHERE user_id = ? ORDER BY client_name";
$stmt = $conn->prepare($clients_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$clients = $stmt->get_result();
$stmt->close();

// Get all projects with financial data
$projects_query = "SELECT * FROM view_project_financials WHERE project_id IN (SELECT project_id FROM projects WHERE user_id = ?) ORDER BY project_id DESC";
$stmt = $conn->prepare($projects_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$projects = $stmt->get_result();
$stmt->close();

// Get project for editing
$edit_project = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM projects WHERE project_id=? AND user_id=?");
    $stmt->bind_param("ii", $edit_id, $user_id);
    $stmt->execute();
    $edit_project = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projects - Freelancer Hub</title>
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
        
        .form-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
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
            min-height: 100px;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }
        
        .btn-cancel {
            background: #f5f5f5;
            color: #666;
            padding: 12px 30px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }
        
        .btn-cancel:hover {
            background: #e0e0e0;
        }
        
        .projects-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .project-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
            animation: fadeIn 0.8s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .project-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
        }
        
        .project-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
        }
        
        .project-title-section {
            flex: 1;
        }
        
        .project-name {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin-bottom: 8px;
        }
        
        .project-client {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-active {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .status-completed {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .status-on_hold {
            background: #fff3e0;
            color: #f57c00;
        }
        
        .project-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        
        .btn-edit {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .btn-edit:hover {
            background: #1976d2;
            color: white;
            transform: scale(1.1);
        }
        
        .btn-delete {
            background: #ffebee;
            color: #d32f2f;
        }
        
        .btn-delete:hover {
            background: #d32f2f;
            color: white;
            transform: scale(1.1);
        }
        
        .project-description {
            color: #666;
            line-height: 1.6;
            margin-bottom: 20px;
            padding: 15px;
            background: #f5f5f5;
            border-radius: 10px;
        }
        
        .project-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            padding-top: 20px;
            border-top: 2px solid #e8f5e9;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
            background: linear-gradient(135deg, #f5f5f5 0%, #fafafa 100%);
            border-radius: 10px;
        }
        
        .stat-label {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .stat-value {
            font-size: 20px;
            font-weight: bold;
        }
        
        .stat-value.green { color: #4caf50; }
        .stat-value.blue { color: #2196f3; }
        .stat-value.orange { color: #ff9800; }
        .stat-value.purple { color: #9c27b0; }
        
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
            
            .project-header {
                flex-direction: column;
                gap: 15px;
            }
            
            .project-stats {
                grid-template-columns: repeat(2, 1fr);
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
            <a href="projects.php" class="nav-link active">💼 Projects</a>
            <a href="time_logs.php" class="nav-link">⏱️ Time Logs</a>
            <a href="payments.php" class="nav-link">💰 Payments</a>
            <a href="reports.php" class="nav-link">📈 Reports</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="page-header">
            <h2 class="page-title">Project Management</h2>
            <button onclick="document.getElementById('projectForm').scrollIntoView({behavior: 'smooth'})" class="btn-primary">
                ➕ Add New Project
            </button>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success">✅ <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Project Form -->
        <div class="form-card" id="projectForm">
            <h3 class="form-title"><?php echo $edit_project ? '✏️ Edit Project' : '➕ Add New Project'; ?></h3>
            <form method="POST" action="">
                <?php if ($edit_project): ?>
                    <input type="hidden" name="project_id" value="<?php echo $edit_project['project_id']; ?>">
                <?php endif; ?>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Client *</label>
                        <select name="client_id" required>
                            <option value="">Select Client</option>
                            <?php 
                            $clients->data_seek(0);
                            while ($client = $clients->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $client['client_id']; ?>"
                                        <?php echo ($edit_project && $edit_project['client_id'] == $client['client_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($client['client_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Project Name *</label>
                        <input type="text" name="project_name" required 
                               value="<?php echo $edit_project ? htmlspecialchars($edit_project['project_name']) : ''; ?>"
                               placeholder="Enter project name">
                    </div>
                    
                    <div class="form-group">
                        <label>Hourly Rate ($) *</label>
                        <input type="number" name="hourly_rate" step="0.01" min="0.01" required 
                               value="<?php echo $edit_project ? $edit_project['hourly_rate'] : ''; ?>"
                               placeholder="50.00">
                    </div>
                    
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="active" <?php echo ($edit_project && $edit_project['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="completed" <?php echo ($edit_project && $edit_project['status'] == 'completed') ? 'selected' : ''; ?>>Completed</option>
                            <option value="on_hold" <?php echo ($edit_project && $edit_project['status'] == 'on_hold') ? 'selected' : ''; ?>>On Hold</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Start Date</label>
                        <input type="date" name="start_date" 
                               value="<?php echo $edit_project ? $edit_project['start_date'] : date('Y-m-d'); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" placeholder="Enter project description"><?php echo $edit_project ? htmlspecialchars($edit_project['description']) : ''; ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="<?php echo $edit_project ? 'edit_project' : 'add_project'; ?>" class="btn-primary">
                        💾 <?php echo $edit_project ? 'Update Project' : 'Save Project'; ?>
                    </button>
                    <?php if ($edit_project): ?>
                        <a href="projects.php" class="btn-cancel">❌ Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Projects List -->
        <?php if ($projects->num_rows > 0): ?>
            <div class="projects-list">
                <?php while ($project = $projects->fetch_assoc()): ?>
                    <div class="project-card">
                        <div class="project-header">
                            <div class="project-title-section">
                                <div class="project-name"><?php echo htmlspecialchars($project['project_name']); ?></div>
                                <div class="project-client">👤 Client: <?php echo htmlspecialchars($project['client_name']); ?></div>
                                <span class="status-badge status-<?php echo $project['status']; ?>">
                                    <?php echo str_replace('_', ' ', $project['status']); ?>
                                </span>
                            </div>
                            <div class="project-actions">
                                <a href="?edit=<?php echo $project['project_id']; ?>" class="btn-icon btn-edit" title="Edit">✏️</a>
                                <a href="?delete=<?php echo $project['project_id']; ?>" 
                                   class="btn-icon btn-delete" 
                                   title="Delete"
                                   onclick="return confirm('Are you sure? This will delete all time logs and payments!')">🗑️</a>
                            </div>
                        </div>
                        
                      <?php if (!empty($project['description'])): ?>
    <div class="project-description">
        <?php echo nl2br(htmlspecialchars($project['description'])); ?>
    </div>
<?php endif; ?>

                        
                        <div class="project-stats">
                            <div class="stat-item">
                                <div class="stat-label">Hourly Rate</div>
                                <div class="stat-value purple">$<?php echo number_format($project['hourly_rate'], 2); ?></div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-label">Total Hours</div>
                                <div class="stat-value blue"><?php echo number_format($project['total_hours'], 1); ?>h</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-label">Expected</div>
                                <div class="stat-value blue">$<?php echo number_format($project['expected_amount'], 2); ?></div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-label">Total Paid</div>
                                <div class="stat-value green">$<?php echo number_format($project['total_paid'], 2); ?></div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-label">Pending</div>
                                <div class="stat-value orange">$<?php echo number_format($project['pending_amount'], 2); ?></div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">💼</div>
                <h3>No Projects Yet</h3>
                <p>Create your first project to start tracking time and payments!</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>