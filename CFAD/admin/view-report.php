<?php
require_once '../config/db.php';
require_once '../config/auth.php';

if(!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../public/login.php');
    exit();
}

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT fr.*, u.username, u.email, u.phone FROM fraud_reports fr LEFT JOIN users u ON fr.user_id = u.id WHERE fr.id = ?");
$stmt->execute([$id]);
$report = $stmt->fetch();

if(!$report) {
    header('Location: manage-reports.php');
    exit();
}

// Update status if posted
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $status = $_POST['status'];
    $resolution_notes = $_POST['resolution_notes'];
    $stmt = $pdo->prepare("UPDATE fraud_reports SET status = ?, resolution_notes = ?, resolved_at = CASE WHEN ? = 'resolved' THEN NOW() ELSE resolved_at END WHERE id = ?");
    $stmt->execute([$status, $resolution_notes, $status, $id]);
    header("Location: view-report.php?id=$id&updated=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Report - Admin Panel</title>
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
        .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .info-item { margin-bottom: 15px; }
        .info-label { font-weight: 600; color: #666; margin-bottom: 5px; }
        .info-value { color: #333; }
        .status-badge { padding: 5px 15px; border-radius: 20px; font-size: 12px; display: inline-block; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-investigating { background: #d1ecf1; color: #0c5460; }
        .status-resolved { background: #d4edda; color: #155724; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; }
        .form-control { width: 100%; padding: 10px; border: 2px solid #e0e0e0; border-radius: 8px; }
        textarea.form-control { resize: vertical; min-height: 100px; }
        .btn { padding: 10px 25px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-primary { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 20px; background: #d4edda; color: #155724; }
        
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } .info-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <div class="sidebar">
            <div class="sidebar-header"><div class="sidebar-logo">🛡️ CyberSafe</div><p>Admin Panel</p></div>
            <div class="sidebar-menu">
                <a href="dashboard.php">📊 Dashboard</a>
                <a href="manage-users.php">👥 Manage Users</a>
                <a href="manage-reports.php" class="active">📋 Manage Reports</a>
                <a href="manage-alerts.php">⚠️ Manage Alerts</a>
                <a href="analytics.php">📈 Analytics</a>
                <a href="../public/logout.php">🚪 Logout</a>
            </div>
        </div>
        
        <div class="main-content">
            <div class="top-bar"><h1>📋 Report Details</h1><a href="manage-reports.php" class="btn btn-primary">← Back to Reports</a></div>
            
            <?php if(isset($_GET['updated'])): ?><div class="alert">Report status updated successfully!</div><?php endif; ?>
            
            <div class="card">
                <div class="info-grid">
                    <div class="info-item"><div class="info-label">Report Number</div><div class="info-value"><?php echo htmlspecialchars($report['report_number']); ?></div></div>
                    <div class="info-item"><div class="info-label">Report Date</div><div class="info-value"><?php echo date('F j, Y g:i A', strtotime($report['reported_at'])); ?></div></div>
                    <div class="info-item"><div class="info-label">Reported By</div><div class="info-value"><?php echo htmlspecialchars($report['username']); ?> (<?php echo htmlspecialchars($report['email']); ?>)</div></div>
                    <div class="info-item"><div class="info-label">Current Status</div><div class="info-value"><span class="status-badge status-<?php echo $report['status']; ?>"><?php echo ucfirst($report['status']); ?></span></div></div>
                    <div class="info-item"><div class="info-label">Fraud Type</div><div class="info-value"><?php echo ucfirst(str_replace('_', ' ', $report['fraud_type'])); ?></div></div>
                    <div class="info-item"><div class="info-label">Priority</div><div class="info-value"><?php echo ucfirst($report['priority']); ?></div></div>
                    <div class="info-item"><div class="info-label">Title</div><div class="info-value"><?php echo htmlspecialchars($report['title']); ?></div></div>
                    <div class="info-item"><div class="info-label">Incident Date</div><div class="info-value"><?php echo $report['incident_date'] ? date('F j, Y', strtotime($report['incident_date'])) : 'Not specified'; ?></div></div>
                    <div class="info-item"><div class="info-label">Amount Lost</div><div class="info-value"><?php echo $report['amount_lost'] ? '$' . number_format($report['amount_lost'], 2) : 'Not specified'; ?></div></div>
                    <?php if($report['scammer_name']): ?><div class="info-item"><div class="info-label">Scammer Name</div><div class="info-value"><?php echo htmlspecialchars($report['scammer_name']); ?></div></div><?php endif; ?>
                    <?php if($report['scammer_email']): ?><div class="info-item"><div class="info-label">Scammer Email</div><div class="info-value"><?php echo htmlspecialchars($report['scammer_email']); ?></div></div><?php endif; ?>
                    <?php if($report['scammer_phone']): ?><div class="info-item"><div class="info-label">Scammer Phone</div><div class="info-value"><?php echo htmlspecialchars($report['scammer_phone']); ?></div></div><?php endif; ?>
                    <?php if($report['scammer_website']): ?><div class="info-item"><div class="info-label">Scammer Website</div><div class="info-value"><a href="<?php echo htmlspecialchars($report['scammer_website']); ?>" target="_blank"><?php echo htmlspecialchars($report['scammer_website']); ?></a></div></div><?php endif; ?>
                    <?php if($report['transaction_id']): ?><div class="info-item"><div class="info-label">Transaction ID</div><div class="info-value"><?php echo htmlspecialchars($report['transaction_id']); ?></div></div><?php endif; ?>
                </div>
                
                <div class="info-item"><div class="info-label">Description</div><div class="info-value"><?php echo nl2br(htmlspecialchars($report['description'])); ?></div></div>
            </div>
            
            <div class="card">
                <h3 style="margin-bottom: 20px;">✏️ Update Report Status</h3>
                <form method="POST">
                    <div class="form-group"><label>Status</label><select name="status" class="form-control"><option value="pending" <?php echo $report['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option><option value="investigating" <?php echo $report['status'] == 'investigating' ? 'selected' : ''; ?>>Investigating</option><option value="resolved" <?php echo $report['status'] == 'resolved' ? 'selected' : ''; ?>>Resolved</option><option value="dismissed" <?php echo $report['status'] == 'dismissed' ? 'selected' : ''; ?>>Dismissed</option></select></div>
                    <div class="form-group"><label>Resolution Notes</label><textarea name="resolution_notes" class="form-control" placeholder="Add investigation notes or resolution details..."><?php echo htmlspecialchars($report['resolution_notes']); ?></textarea></div>
                    <button type="submit" class="btn btn-primary">Update Status</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>