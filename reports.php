<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getUserId();

// Get dashboard statistics
$stmt = $conn->prepare("CALL sp_get_dashboard_stats(?)");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$stats = $result->fetch_assoc();
$stmt->close();

// Close and reconnect
$conn->close();
$conn = getDBConnection();

// Get project financials
$financials_query = "SELECT * FROM view_project_financials WHERE project_id IN (SELECT project_id FROM projects WHERE user_id = ?) ORDER BY pending_amount DESC";
$stmt = $conn->prepare($financials_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$project_financials = $stmt->get_result();
$stmt->close();

// Get monthly earnings (last 6 months)
$monthly_query = "SELECT 
                    DATE_FORMAT(payment_date, '%Y-%m') as month,
                    DATE_FORMAT(payment_date, '%b %Y') as month_name,
                    SUM(amount) as total 
                  FROM payments 
                  WHERE user_id = ? AND payment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                  GROUP BY DATE_FORMAT(payment_date, '%Y-%m')
                  ORDER BY month DESC";
$stmt = $conn->prepare($monthly_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$monthly_earnings = $stmt->get_result();
$stmt->close();

// Get top clients by revenue
$top_clients_query = "SELECT 
                        c.client_name,
                        COUNT(DISTINCT p.project_id) as project_count,
                        COALESCE(SUM(pay.amount), 0) as total_paid
                      FROM clients c
                      LEFT JOIN projects p ON c.client_id = p.client_id
                      LEFT JOIN payments pay ON p.project_id = pay.project_id
                      WHERE c.user_id = ?
                      GROUP BY c.client_id, c.client_name
                      HAVING total_paid > 0
                      ORDER BY total_paid DESC
                      LIMIT 5";
$stmt = $conn->prepare($top_clients_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$top_clients = $stmt->get_result();
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Freelancer Hub</title>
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
        
        .page-title {
            font-size: 32px;
            color: #333;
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
        
        .report-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
            animation: fadeIn 0.8s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .report-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e8f5e9;
        }
        
        .report-header h3 {
            font-size: 22px;
            color: #333;
        }
        
        .report-header-icon {
            font-size: 28px;
        }
        
        .project-financial-item {
            padding: 20px;
            background: #f5f5f5;
            border-radius: 10px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        
        .project-financial-item:hover {
            background: #e8f5e9;
            transform: translateX(5px);
        }
        
        .project-name-header {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin-bottom: 15px;
        }
        
        .financial-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }
        
        .financial-stat {
            text-align: center;
        }
        
        .financial-stat-label {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .financial-stat-value {
            font-size: 18px;
            font-weight: bold;
        }
        
        .financial-stat-value.hours { color: #9c27b0; }
        .financial-stat-value.expected { color: #2196f3; }
        .financial-stat-value.paid { color: #4caf50; }
        .financial-stat-value.pending { color: #ff9800; }
        
        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 10px;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #2e7d32 0%, #4caf50 100%);
            border-radius: 10px;
            transition: width 1s ease-out;
        }
        
        .monthly-earnings-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .monthly-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: #f5f5f5;
            border-radius: 10px;
            transition: all 0.3s;
        }
        
        .monthly-item:hover {
            background: #e8f5e9;
        }
        
        .month-name {
            font-weight: 600;
            color: #333;
        }
        
        .month-amount {
            font-size: 20px;
            font-weight: bold;
            color: #4caf50;
        }
        
        .top-clients-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .client-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: #f5f5f5;
            border-radius: 10px;
        }
        
        .client-info {
            flex: 1;
        }
        
        .client-name-report {
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        
        .client-projects {
            font-size: 14px;
            color: #666;
        }
        
        .client-revenue {
            font-size: 20px;
            font-weight: bold;
            color: #4caf50;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        
        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .financial-stats {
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
            <a href="projects.php" class="nav-link">💼 Projects</a>
            <a href="time_logs.php" class="nav-link">⏱️ Time Logs</a>
            <a href="payments.php" class="nav-link">💰 Payments</a>
            <a href="reports.php" class="nav-link active">📈 Reports</a>
        </div>
    </nav>
    
    <div class="container">
        <h2 class="page-title">Reports & Analytics</h2>
        
        <!-- Summary Statistics -->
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
        
        <!-- Project Financial Overview -->
        <div class="report-card">
            <div class="report-header">
                <span class="report-header-icon">💼</span>
                <h3>Project Financial Overview</h3>
            </div>
            
            <?php if ($project_financials->num_rows > 0): ?>
                <?php while ($project = $project_financials->fetch_assoc()): ?>
                    <div class="project-financial-item">
                        <div class="project-name-header"><?php echo htmlspecialchars($project['project_name']); ?></div>
                        <div style="font-size: 14px; color: #666; margin-bottom: 15px;">
                            Client: <?php echo htmlspecialchars($project['client_name']); ?>
                        </div>
                        
                        <div class="financial-stats">
                            <div class="financial-stat">
                                <div class="financial-stat-label">Hourly Rate</div>
                                <div class="financial-stat-value hours">$<?php echo number_format($project['hourly_rate'], 2); ?></div>
                            </div>
                            <div class="financial-stat">
                                <div class="financial-stat-label">Total Hours</div>
                                <div class="financial-stat-value hours"><?php echo number_format($project['total_hours'], 1); ?>h</div>
                            </div>
                            <div class="financial-stat">
                                <div class="financial-stat-label">Expected</div>
                                <div class="financial-stat-value expected">$<?php echo number_format($project['expected_amount'], 2); ?></div>
                            </div>
                            <div class="financial-stat">
                                <div class="financial-stat-label">Paid</div>
                                <div class="financial-stat-value paid">$<?php echo number_format($project['total_paid'], 2); ?></div>
                            </div>
                            <div class="financial-stat">
                                <div class="financial-stat-label">Pending</div>
                                <div class="financial-stat-value pending">$<?php echo number_format($project['pending_amount'], 2); ?></div>
                            </div>
                        </div>
                        
                        <div class="progress-bar">
                            <?php 
                            $percentage = $project['expected_amount'] > 0 ? 
                                         ($project['total_paid'] / $project['expected_amount']) * 100 : 0;
                            ?>
                            <div class="progress-fill" style="width: <?php echo min($percentage, 100); ?>%"></div>
                        </div>
                        <div style="text-align: right; font-size: 12px; color: #666; margin-top: 5px;">
                            <?php echo number_format($percentage, 1); ?>% Paid
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">💼</div>
                    <p>No project data available</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(500px, 1fr)); gap: 30px;">
            <!-- Monthly Earnings -->
            <div class="report-card">
                <div class="report-header">
                    <span class="report-header-icon">📅</span>
                    <h3>Monthly Earnings</h3>
                </div>
                
                <?php if ($monthly_earnings->num_rows > 0): ?>
                    <div class="monthly-earnings-list">
                        <?php while ($month = $monthly_earnings->fetch_assoc()): ?>
                            <div class="monthly-item">
                                <span class="month-name"><?php echo $month['month_name']; ?></span>
                                <span class="month-amount">$<?php echo number_format($month['total'], 2); ?></span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📅</div>
                        <p>No earnings data for the last 6 months</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Top Clients -->
            <div class="report-card">
                <div class="report-header">
                    <span class="report-header-icon">🏆</span>
                    <h3>Top Clients by Revenue</h3>
                </div>
                
                <?php if ($top_clients->num_rows > 0): ?>
                    <div class="top-clients-list">
                        <?php while ($client = $top_clients->fetch_assoc()): ?>
                            <div class="client-item">
                                <div class="client-info">
                                    <div class="client-name-report"><?php echo htmlspecialchars($client['client_name']); ?></div>
                                    <div class="client-projects"><?php echo $client['project_count']; ?> project(s)</div>
                                </div>
                                <div class="client-revenue">$<?php echo number_format($client['total_paid'], 2); ?></div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">🏆</div>
                        <p>No client data available</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>