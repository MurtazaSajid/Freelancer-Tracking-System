<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getUserId();
$message = '';
$error = '';

// Handle Add Payment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_payment'])) {
    $project_id = intval($_POST['project_id']);
    $amount = floatval($_POST['amount']);
    $payment_date = sanitize($_POST['payment_date']);
    $payment_method = sanitize($_POST['payment_method']);
    $transaction_id = sanitize($_POST['transaction_id']);
    $notes = sanitize($_POST['notes']);
    
    if ($amount <= 0) {
        $error = "Payment amount must be greater than zero";
    } else {
        $stmt = $conn->prepare("INSERT INTO payments (project_id, user_id, amount, payment_date, payment_method, transaction_id, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iidssss", $project_id, $user_id, $amount, $payment_date, $payment_method, $transaction_id, $notes);
        
        if ($stmt->execute()) {
            $message = "Payment recorded successfully!";
        } else {
            $error = "Error recording payment: " . $conn->error;
        }
        $stmt->close();
    }
}

// Handle Delete Payment
if (isset($_GET['delete'])) {
    $payment_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM payments WHERE payment_id=? AND user_id=?");
    $stmt->bind_param("ii", $payment_id, $user_id);
    
    if ($stmt->execute()) {
        $message = "Payment deleted successfully!";
    } else {
        $error = "Error deleting payment: " . $conn->error;
    }
    $stmt->close();
}

// Get all projects for dropdown
$projects_query = "SELECT project_id, project_name FROM projects WHERE user_id = ? ORDER BY project_name";
$stmt = $conn->prepare($projects_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$projects = $stmt->get_result();
$stmt->close();

// Get all payments
$payments_query = "SELECT * FROM view_payment_details WHERE payment_id IN (SELECT payment_id FROM payments WHERE user_id = ?) ORDER BY payment_date DESC, payment_id DESC";
$stmt = $conn->prepare($payments_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$payments = $stmt->get_result();
$stmt->close();

// Calculate total earnings
$total_earnings = 0;
$payments->data_seek(0);
while ($payment = $payments->fetch_assoc()) {
    $total_earnings += $payment['amount'];
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - Freelancer Hub</title>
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
            background: linear-gradient(135deg, #2e7d32 0%, #4caf50 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: white;
            box-shadow: 0 5px 20px rgba(46, 125, 50, 0.3);
        }
        
        .stats-info h3 {
            font-size: 18px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .stats-info .big-number {
            font-size: 42px;
            font-weight: bold;
            color: #4caf50;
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
        
        .amount-badge {
            background: linear-gradient(135deg, #2e7d32 0%, #4caf50 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 16px;
            display: inline-block;
        }
        
        .method-badge {
            background: #e3f2fd;
            color: #1976d2;
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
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
                min-width: 700px;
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
            <a href="payments.php" class="nav-link active">💰 Payments</a>
            <a href="reports.php" class="nav-link">📈 Reports</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="page-header">
            <h2 class="page-title">Payment Tracking</h2>
            <button onclick="document.getElementById('paymentForm').scrollIntoView({behavior: 'smooth'})" class="btn-primary">
                ➕ Record Payment
            </button>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success">✅ <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Total Earnings Card -->
        <div class="stats-card">
            <div class="stats-icon">💰</div>
            <div class="stats-info">
                <h3>Total Earnings</h3>
                <div class="big-number">$<?php echo number_format($total_earnings, 2); ?></div>
            </div>
        </div>
        
        <!-- Payment Form -->
        <div class="form-card" id="paymentForm">
            <h3 class="form-title">➕ Record Payment</h3>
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
                        <label>Amount ($) *</label>
                        <input type="number" name="amount" step="0.01" min="0.01" required placeholder="1000.00">
                    </div>
                    
                    <div class="form-group">
                        <label>Payment Date *</label>
                        <input type="date" name="payment_date" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Payment Method</label>
                        <select name="payment_method">
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="paypal">PayPal</option>
                            <option value="cash">Cash</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Transaction ID</label>
                        <input type="text" name="transaction_id" placeholder="TXN12345678">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" placeholder="Add any additional notes about this payment"></textarea>
                </div>
                
                <button type="submit" name="add_payment" class="btn-primary">
                    💾 Save Payment
                </button>
            </form>
        </div>
        
        <!-- Payments Table -->
        <?php if ($payments->num_rows > 0): ?>
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Project</th>
                            <th>Client</th>
                            <th>Method</th>
                            <th>Transaction ID</th>
                            <th style="text-align: right;">Amount</th>
                            <th style="text-align: center;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $payments->data_seek(0);
                        while ($payment = $payments->fetch_assoc()): 
                        ?>
                            <tr>
                                <td><?php echo formatDate($payment['payment_date']); ?></td>
                                <td><strong><?php echo htmlspecialchars($payment['project_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($payment['client_name']); ?></td>
                                <td>
                                    <span class="method-badge">
                                        <?php echo str_replace('_', ' ', $payment['payment_method']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($payment['transaction_id']); ?></td>
                                <td style="text-align: right;">
                                    <span class="amount-badge">$<?php echo number_format($payment['amount'], 2); ?></span>
                                </td>
                                <td style="text-align: center;">
                                    <a href="?delete=<?php echo $payment['payment_id']; ?>" 
                                       class="btn-delete-small"
                                       onclick="return confirm('Delete this payment record?')">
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
                <div class="empty-state-icon">💰</div>
                <h3>No Payments Recorded</h3>
                <p>Start recording your payments using the form above!</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>