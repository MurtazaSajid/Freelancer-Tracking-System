<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getUserId();

// Get dashboard statistics using stored procedure
$stmt = $conn->prepare("CALL sp_get_dashboard_stats(?)");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$stats = $result->fetch_assoc();
$stmt->close();

// Close and reconnect (stored procedure closes connection)
$conn->close();
$conn = getDBConnection();

// Get recent time logs
$recent_logs_query = "SELECT t.log_id, t.work_date, t.hours_worked, t.description, p.project_name 
                      FROM time_logs t 
                      JOIN projects p ON t.project_id = p.project_id 
                      WHERE t.user_id = ? 
                      ORDER BY t.work_date DESC 
                      LIMIT 5";
$stmt = $conn->prepare($recent_logs_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_logs = $stmt->get_result();
$stmt->close();

// Get recent payments
$recent_payments_query = "SELECT pay.payment_id, pay.amount, pay.payment_date, p.project_name 
                          FROM payments pay 
                          JOIN projects p ON pay.project_id = p.project_id 
                          WHERE pay.user_id = ? 
                          ORDER BY pay.payment_date DESC 
                          LIMIT 5";
$stmt = $conn->prepare($recent_payments_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_payments = $stmt->get_result();
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Freelancer Hub</title>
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
        
        /* Header */
        header {
            background: white;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            border-bottom: 4px solid #4caf50;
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
            font-weight: bold;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
        }
        
        .logo-text h1 {
            font-size: 28px;
            background: linear-gradient(135deg, #2e7d32 0%, #4caf50 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .logo-text p {
            font-size: 14px;
            color: #666;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-name {
            text-align: right;
        }
        
        .user-name strong {
            color: #2e7d32;
            font-size: 16px;
        }
        
        .user-name span {
            display: block;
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
        
        /* Navigation */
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
        
        /* Main Content */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 30px;
        }
        
        .page-title {
            font-size: 32px;
            color: #333;
            margin-bottom: 30px;
            animation: fadeIn 0.8s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
            animation: slideUp 0.6s ease-out;
            animation-fill-mode: both;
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
        
        .stat-card:nth-child(1) { animation-delay: 0s; }
        .stat-card:nth-child(2) { animation-delay: 0.1s; }
        .stat-card:nth-child(3) { animation-delay: 0.2s; }
        .stat-card:nth-child(4) { animation-delay: 0.3s; }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin-bottom: 15px;
        }
        
        .stat-icon.blue { background: linear-gradient(135deg, #1976d2 0%, #2196f3 100%); color: white; }
        .stat-icon.green { background: linear-gradient(135deg, #2e7d32 0%, #4caf50 100%); color: white; }
        .stat-icon.purple { background: linear-gradient(135deg, #7b1fa2 0%, #9c27b0 100%); color: white; }
        .stat-icon.orange { background: linear-gradient(135deg, #f57c00 0%, #ff9800 100%); color: white; }
        
        .stat-label {
            color: #666;
            font-size: 14px;
            margin-bottom: 8px;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: #333;
        }
        
        /* Activity Cards */
        .activity-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 30px;
        }
        
        .activity-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            animation: fadeIn 1s ease-out;
        }
        
        .activity-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e8f5e9;
        }
        
        .activity-header h3 {
            font-size: 20px;
            color: #333;
        }
        
        .activity-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: #f5f5f5;
            border-radius: 10px;
            margin-bottom: 12px;
            transition: all 0.3s;
        }
        
        .activity-item:hover {
            background: #e8f5e9;
            transform: translateX(5px);
        }
        
        .activity-info strong {
            color: #333;
            display: block;
            margin-bottom: 5px;
        }
        
        .activity-info span {
            color: #666;
            font-size: 14px;
        }
        
        .activity-value {
            background: linear-gradient(135deg, #2e7d32 0%, #4caf50 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            
            .activity-grid {
                grid-template-columns: 1fr;
            }
            
            .nav-content {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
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
                <div class="user-name">
                    <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong>
                    <span>@<?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </header>
    
    <!-- Navigation -->
    <nav>
        <div class="nav-content">
            <a href="dashboard.php" class="nav-link active">📊 Dashboard</a>
            <a href="clients.php" class="nav-link">👥 Clients</a>
            <a href="projects.php" class="nav-link">💼 Projects</a>
            <a href="time_logs.php" class="nav-link">⏱️ Time Logs</a>
            <a href="payments.php" class="nav-link">💰 Payments</a>
            <a href="reports.php" class="nav-link">📈 Reports</a>
        </div>
    </nav>
    
    <!-- Main Content -->
    <div class="container">
        <h2 class="page-title">Dashboard Overview</h2>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">👥</div>
                <div class="stat-label">Total Clients</div>
                <div class="stat-value"><?php echo $stats['total_clients']; ?></div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon green">💼</div>
                <div class="stat-label">Active Projects</div>
                <div class="stat-value"><?php echo $stats['active_projects']; ?></div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon purple">⏱️</div>
                <div class="stat-label">Total Hours</div>
                <div class="stat-value"><?php echo number_format($stats['total_hours'], 1); ?>h</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon orange">💰</div>
                <div class="stat-label">Total Earnings</div>
                <div class="stat-value"><?php echo formatCurrency($stats['total_earnings']); ?></div>
            </div>
        </div>
        
        <!-- Activity Cards -->
        <div class="activity-grid">
            <!-- Recent Time Logs -->
            <div class="activity-card">
                <div class="activity-header">
                    <span style="font-size: 24px;">⏱️</span>
                    <h3>Recent Time Logs</h3>
                </div>
                <?php if ($recent_logs->num_rows > 0): ?>
                    <?php while ($log = $recent_logs->fetch_assoc()): ?>
                        <div class="activity-item">
                            <div class="activity-info">
                                <strong><?php echo htmlspecialchars($log['project_name']); ?></strong>
                                <span><?php echo formatDate($log['work_date']); ?></span>
                            </div>
                            <div class="activity-value"><?php echo $log['hours_worked']; ?>h</div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No time logs yet. Start tracking your hours!</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Recent Payments -->
            <div class="activity-card">
                <div class="activity-header">
                    <span style="font-size: 24px;">💰</span>
                    <h3>Recent Payments</h3>
                </div>
                <?php if ($recent_payments->num_rows > 0): ?>
                    <?php while ($payment = $recent_payments->fetch_assoc()): ?>
                        <div class="activity-item">
                            <div class="activity-info">
                                <strong><?php echo htmlspecialchars($payment['project_name']); ?></strong>
                                <span><?php echo formatDate($payment['payment_date']); ?></span>
                            </div>
                            <div class="activity-value"><?php echo formatCurrency($payment['amount']); ?></div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No payments recorded yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>