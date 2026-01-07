<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getUserId();
$message = '';
$error = '';

// Handle Add Client
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_client'])) {
    $client_name = sanitize($_POST['client_name']);
    $company_name = sanitize($_POST['company_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    
    if (empty($client_name) || empty($email)) {
        $error = "Client name and email are required";
    } else {
        $stmt = $conn->prepare("INSERT INTO clients (user_id, client_name, company_name, email, phone, address) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $user_id, $client_name, $company_name, $email, $phone, $address);
        
        if ($stmt->execute()) {
            $message = "Client added successfully!";
        } else {
            $error = "Error adding client: " . $conn->error;
        }
        $stmt->close();
    }
}

// Handle Edit Client
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_client'])) {
    $client_id = intval($_POST['client_id']);
    $client_name = sanitize($_POST['client_name']);
    $company_name = sanitize($_POST['company_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    
    $stmt = $conn->prepare("UPDATE clients SET client_name=?, company_name=?, email=?, phone=?, address=? WHERE client_id=? AND user_id=?");
    $stmt->bind_param("sssssii", $client_name, $company_name, $email, $phone, $address, $client_id, $user_id);
    
    if ($stmt->execute()) {
        $message = "Client updated successfully!";
    } else {
        $error = "Error updating client: " . $conn->error;
    }
    $stmt->close();
}

// Handle Delete Client
if (isset($_GET['delete'])) {
    $client_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM clients WHERE client_id=? AND user_id=?");
    $stmt->bind_param("ii", $client_id, $user_id);
    
    if ($stmt->execute()) {
        $message = "Client deleted successfully!";
    } else {
        $error = "Error deleting client: " . $conn->error;
    }
    $stmt->close();
}

// Get all clients
$clients_query = "SELECT * FROM clients WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($clients_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$clients = $stmt->get_result();
$stmt->close();

// Get client for editing
$edit_client = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM clients WHERE client_id=? AND user_id=?");
    $stmt->bind_param("ii", $edit_id, $user_id);
    $stmt->execute();
    $edit_client = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clients - Freelancer Hub</title>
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
            font-weight: bold;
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
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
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
        .form-group textarea {
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            font-family: inherit;
        }
        
        .form-group input:focus,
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
        
        .clients-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        
        .client-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
            animation: fadeIn 0.8s ease-out;
            animation-fill-mode: both;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .client-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
        }
        
        .client-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
        }
        
        .client-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #2e7d32 0%, #4caf50 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: white;
            box-shadow: 0 5px 15px rgba(46, 125, 50, 0.3);
        }
        
        .client-actions {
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
        
        .client-name {
            font-size: 22px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        
        .client-company {
            font-size: 14px;
            color: #666;
            margin-bottom: 15px;
        }
        
        .client-info {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #666;
            font-size: 14px;
        }
        
        .info-icon {
            width: 20px;
            text-align: center;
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
        
        .empty-state h3 {
            font-size: 24px;
            color: #666;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #999;
            font-size: 16px;
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            
            .nav-content {
                overflow-x: auto;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .clients-grid {
                grid-template-columns: 1fr;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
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
            <a href="clients.php" class="nav-link active">👥 Clients</a>
            <a href="projects.php" class="nav-link">💼 Projects</a>
            <a href="time_logs.php" class="nav-link">⏱️ Time Logs</a>
            <a href="payments.php" class="nav-link">💰 Payments</a>
            <a href="reports.php" class="nav-link">📈 Reports</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="page-header">
            <h2 class="page-title">Client Management</h2>
            <button onclick="document.getElementById('clientForm').scrollIntoView({behavior: 'smooth'})" class="btn-primary">
                ➕ Add New Client
            </button>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success">✅ <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Client Form -->
        <div class="form-card" id="clientForm">
            <h3 class="form-title"><?php echo $edit_client ? '✏️ Edit Client' : '➕ Add New Client'; ?></h3>
            <form method="POST" action="">
                <?php if ($edit_client): ?>
                    <input type="hidden" name="client_id" value="<?php echo $edit_client['client_id']; ?>">
                <?php endif; ?>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Client Name *</label>
                        <input type="text" name="client_name" required 
                               value="<?php echo $edit_client ? htmlspecialchars($edit_client['client_name']) : ''; ?>"
                               placeholder="Enter client name">
                    </div>
                    
                    <div class="form-group">
                        <label>Company Name</label>
                        <input type="text" name="company_name" 
                               value="<?php echo $edit_client ? htmlspecialchars($edit_client['company_name']) : ''; ?>"
                               placeholder="Enter company name">
                    </div>
                    
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" required 
                               value="<?php echo $edit_client ? htmlspecialchars($edit_client['email']) : ''; ?>"
                               placeholder="client@example.com">
                    </div>
                    
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" 
                               value="<?php echo $edit_client ? htmlspecialchars($edit_client['phone']) : ''; ?>"
                               placeholder="+1-234-567-8900">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" placeholder="Enter client address"><?php echo $edit_client ? htmlspecialchars($edit_client['address']) : ''; ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="<?php echo $edit_client ? 'edit_client' : 'add_client'; ?>" class="btn-primary">
                        💾 <?php echo $edit_client ? 'Update Client' : 'Save Client'; ?>
                    </button>
                    <?php if ($edit_client): ?>
                        <a href="clients.php" class="btn-cancel">❌ Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Clients List -->
        <?php if ($clients->num_rows > 0): ?>
            <div class="clients-grid">
                <?php while ($client = $clients->fetch_assoc()): ?>
                    <div class="client-card" style="animation-delay: <?php echo rand(0, 500); ?>ms">
                        <div class="client-header">
                            <div class="client-icon">👤</div>
                            <div class="client-actions">
                                <a href="?edit=<?php echo $client['client_id']; ?>" class="btn-icon btn-edit" title="Edit">✏️</a>
                                <a href="?delete=<?php echo $client['client_id']; ?>" 
                                   class="btn-icon btn-delete" 
                                   title="Delete"
                                   onclick="return confirm('Are you sure you want to delete this client?')">🗑️</a>
                            </div>
                        </div>
                        
                        <div class="client-name"><?php echo htmlspecialchars($client['client_name']); ?></div>
                        <?php if ($client['company_name']): ?>
                            <div class="client-company">🏢 <?php echo htmlspecialchars($client['company_name']); ?></div>
                        <?php endif; ?>
                        
                        <div class="client-info">
                            <div class="info-item">
                                <span class="info-icon">📧</span>
                                <span><?php echo htmlspecialchars($client['email']); ?></span>
                            </div>
                            <?php if ($client['phone']): ?>
                                <div class="info-item">
                                    <span class="info-icon">📱</span>
                                    <span><?php echo htmlspecialchars($client['phone']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($client['address']): ?>
                                <div class="info-item">
                                    <span class="info-icon">📍</span>
                                    <span><?php echo htmlspecialchars($client['address']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">👥</div>
                <h3>No Clients Yet</h3>
                <p>Start by adding your first client using the form above!</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>