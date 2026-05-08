<?php
require_once '../config/db.php';
require_once '../config/auth.php';

if(!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../public/login.php');
    exit();
}

// Add new alert
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_alert'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $alert_type = $_POST['alert_type'];
    $severity = $_POST['severity'];
    $prevention_tips = $_POST['prevention_tips'];
    $affected_platforms = $_POST['affected_platforms'];
    $expires_days = $_POST['expires_days'];
    $expires_at = $expires_days ? date('Y-m-d H:i:s', strtotime("+$expires_days days")) : null;
    
    $stmt = $pdo->prepare("INSERT INTO alerts (title, description, alert_type, severity, prevention_tips, affected_platforms, expires_at, created_by, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
    $stmt->execute([$title, $description, $alert_type, $severity, $prevention_tips, $affected_platforms, $expires_at, $_SESSION['user_id']]);
    $message = "Alert added successfully!";
}

// Delete alert
if(isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM alerts WHERE id = ?");
    $stmt->execute([$id]);
    $message = "Alert deleted successfully!";
}

// Toggle alert status
if(isset($_GET['toggle'])) {
    $id = $_GET['toggle'];
    $stmt = $pdo->prepare("UPDATE alerts SET is_active = NOT is_active WHERE id = ?");
    $stmt->execute([$id]);
    $message = "Alert status updated!";
}

// Get all alerts
$alerts = $pdo->query("SELECT a.*, u.username FROM alerts a LEFT JOIN users u ON a.created_by = u.id ORDER BY a.created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Alerts - Admin Panel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; }
        
        .admin-wrapper { display: flex; min-height: 100vh; }
        .sidebar { width: 280px; background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%); color: white; position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-header { padding: 30px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-logo { font-size: 28px; font-weight: bold; background: linear-gradient(135deg, #667eea, #764ba2); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .sidebar-menu { padding: 20px 0; }
        .sidebar-menu a { display: flex; align-items: center; gap: 12px; padding: 12px 25px; color: #ccc; text-decoration: none; transition: all 0.3s; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding-left: 35px; }
        
        .main-content { flex: 1; margin-left: 280px; padding: 20px; }
        .top-bar { background: white; border-radius: 15px; padding: 20px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .top-bar h1 { font-size: 24px; color: #333; }
        
        .card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .alert-card { border-left: 4px solid; margin-bottom: 15px; padding: 15px; background: #f8f9fa; border-radius: 8px; }
        .alert-critical { border-left-color: #dc3545; }
        .alert-high { border-left-color: #fd7e14; }
        .alert-medium { border-left-color: #ffc107; }
        .alert-low { border-left-color: #28a745; }
        .alert-title { font-size: 18px; font-weight: bold; margin-bottom: 5px; }
        .alert-meta { font-size: 12px; color: #999; margin-top: 10px; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #333; }
        .form-control { width: 100%; padding: 10px; border: 2px solid #e0e0e0; border-radius: 8px; }
        .form-control:focus { outline: none; border-color: #667eea; }
        textarea.form-control { resize: vertical; min-height: 100px; }
        .btn { padding: 10px 25px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-primary { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-sm { padding: 4px 12px; font-size: 12px; }
        
        .status-badge { padding: 3px 10px; border-radius: 20px; font-size: 11px; display: inline-block; }
        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }
        
        .action-buttons { display: flex; gap: 5px; margin-top: 10px; }
        .action-btn { padding: 4px 10px; border-radius: 5px; text-decoration: none; font-size: 11px; }
        
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; }
        
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <div class="sidebar">
            <div class="sidebar-header"><div class="sidebar-logo">🛡️ CyberSafe</div><p>Admin Panel</p></div>
            <div class="sidebar-menu">
                <a href="dashboard.php">📊 Dashboard</a>
                <a href="manage-users.php">👥 Manage Users</a>
                <a href="manage-reports.php">📋 Manage Reports</a>
                <a href="manage-alerts.php" class="active">⚠️ Manage Alerts</a>
                <a href="analytics.php">📈 Analytics</a>
                <a href="../public/logout.php">🚪 Logout</a>
            </div>
        </div>
        
        <div class="main-content">
            <div class="top-bar"><h1>⚠️ Manage Security Alerts</h1><button onclick="document.getElementById('addForm').style.display='block'" class="btn btn-primary">+ Add New Alert</button></div>
            
            <?php if(isset($message)): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
            
            <!-- Add Alert Form -->
            <div id="addForm" class="card" style="display: none;">
                <h3 style="margin-bottom: 20px;">➕ Add New Security Alert</h3>
                <form method="POST">
                    <div class="form-group"><label>Alert Title</label><input type="text" name="title" class="form-control" required></div>
                    <div class="form-group"><label>Description</label><textarea name="description" class="form-control" required placeholder="Describe the threat or scam in detail..."></textarea></div>
                    <div class="form-group"><label>Alert Type</label><select name="alert_type" class="form-control"><option value="danger">Danger</option><option value="warning">Warning</option><option value="info">Info</option><option value="success">Success</option></select></div>
                    <div class="form-group"><label>Severity Level</label><select name="severity" class="form-control"><option value="critical">Critical</option><option value="high">High</option><option value="medium">Medium</option><option value="low">Low</option></select></div>
                    <div class="form-group"><label>Prevention Tips</label><textarea name="prevention_tips" class="form-control" placeholder="Tips to stay safe..."></textarea></div>
                    <div class="form-group"><label>Affected Platforms</label><input type="text" name="affected_platforms" class="form-control" placeholder="e.g., Gmail, Facebook, WhatsApp"></div>
                    <div class="form-group"><label>Expires After (Days)</label><input type="number" name="expires_days" class="form-control" placeholder="Leave empty for no expiry" value="30"></div>
                    <button type="submit" name="add_alert" class="btn btn-primary">Publish Alert</button>
                    <button type="button" onclick="document.getElementById('addForm').style.display='none'" class="btn" style="background:#6c757d; color:white; margin-left:10px;">Cancel</button>
                </form>
            </div>
            
            <!-- Alerts List -->
            <div class="card">
                <h3 style="margin-bottom: 20px;">📢 Current Alerts</h3>
                <?php if(count($alerts) > 0): ?>
                    <?php foreach($alerts as $alert): ?>
                    <div class="alert-card alert-<?php echo $alert['severity']; ?>">
                        <div class="alert-title">🔔 <?php echo htmlspecialchars($alert['title']); ?></div>
                        <p style="margin: 10px 0;"><?php echo htmlspecialchars(substr($alert['description'], 0, 150)); ?>...</p>
                        <div class="alert-meta">
                            Severity: <strong><?php echo ucfirst($alert['severity']); ?></strong> | 
                            Type: <?php echo ucfirst($alert['alert_type']); ?> | 
                            Created: <?php echo date('M d, Y', strtotime($alert['created_at'])); ?> |
                            Status: <span class="status-badge status-<?php echo $alert['is_active'] ? 'active' : 'inactive'; ?>"><?php echo $alert['is_active'] ? 'Active' : 'Inactive'; ?></span>
                            <?php if($alert['expires_at']): ?> | Expires: <?php echo date('M d, Y', strtotime($alert['expires_at'])); ?><?php endif; ?>
                        </div>
                        <div class="action-buttons">
                            <a href="edit-alert.php?id=<?php echo $alert['id']; ?>" class="action-btn btn-view" style="background:#17a2b8; color:white;">Edit</a>
                            <a href="?toggle=<?php echo $alert['id']; ?>" class="action-btn" style="background:<?php echo $alert['is_active'] ? '#ffc107' : '#28a745'; ?>; color:<?php echo $alert['is_active'] ? '#000' : '#fff'; ?>;" onclick="return confirm('Toggle alert status?')"><?php echo $alert['is_active'] ? 'Deactivate' : 'Activate'; ?></a>
                            <a href="?delete=<?php echo $alert['id']; ?>" class="action-btn btn-delete" style="background:#dc3545; color:white;" onclick="return confirm('Delete this alert?')">Delete</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align:center; padding:40px;">No alerts found. Add your first alert above.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>