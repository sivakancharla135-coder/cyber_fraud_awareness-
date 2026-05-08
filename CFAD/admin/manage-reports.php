<?php
require_once '../config/db.php';
require_once '../config/auth.php';

if(!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../public/login.php');
    exit();
}

// Handle status update
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $report_id = $_POST['report_id'];
    $status = $_POST['status'];
    $resolution_notes = $_POST['resolution_notes'] ?? '';
    
    $stmt = $pdo->prepare("UPDATE fraud_reports SET status = ?, resolution_notes = ?, resolved_at = CASE WHEN ? = 'resolved' THEN NOW() ELSE resolved_at END WHERE id = ?");
    $stmt->execute([$status, $resolution_notes, $status, $report_id]);
    $message = "Report status updated successfully!";
}

// Delete report
if(isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM fraud_reports WHERE id = ?");
    $stmt->execute([$id]);
    $message = "Report deleted successfully!";
}

// Search and filter
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$type_filter = $_GET['type'] ?? '';

$sql = "SELECT fr.*, u.username, u.email FROM fraud_reports fr LEFT JOIN users u ON fr.user_id = u.id WHERE 1=1";
$params = [];

if($search) {
    $sql .= " AND (fr.title LIKE ? OR fr.description LIKE ? OR fr.report_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if($status_filter) {
    $sql .= " AND fr.status = ?";
    $params[] = $status_filter;
}
if($type_filter) {
    $sql .= " AND fr.fraud_type = ?";
    $params[] = $type_filter;
}

$sql .= " ORDER BY fr.reported_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

// Get fraud types for filter
$fraud_types = $pdo->query("SELECT DISTINCT fraud_type FROM fraud_reports")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reports - Admin Panel</title>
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
        .top-bar { background: white; border-radius: 15px; padding: 20px; margin-bottom: 20px; }
        .top-bar h1 { font-size: 24px; color: #333; }
        
        .card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .filter-bar { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .filter-input { padding: 10px 15px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; flex: 1; }
        .filter-select { padding: 10px 15px; border: 2px solid #e0e0e0; border-radius: 8px; background: white; cursor: pointer; }
        .btn-search { padding: 10px 25px; background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; border-radius: 8px; cursor: pointer; }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; font-weight: 600; color: #555; }
        .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 11px; display: inline-block; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-investigating { background: #d1ecf1; color: #0c5460; }
        .status-resolved { background: #d4edda; color: #155724; }
        .status-dismissed { background: #e2e3e5; color: #383d41; }
        
        .action-buttons { display: flex; gap: 5px; flex-wrap: wrap; }
        .action-btn { padding: 4px 10px; border-radius: 5px; text-decoration: none; font-size: 11px; }
        .btn-view { background: #17a2b8; color: white; }
        .btn-edit { background: #ffc107; color: #000; }
        .btn-delete { background: #dc3545; color: white; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center; }
        .modal.show { display: flex; }
        .modal-content { background: white; border-radius: 15px; max-width: 500px; width: 90%; }
        .modal-header { padding: 20px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; }
        .modal-body { padding: 20px; }
        .modal-footer { padding: 20px; border-top: 1px solid #eee; display: flex; justify-content: flex-end; gap: 10px; }
        .form-control { width: 100%; padding: 10px; border: 2px solid #e0e0e0; border-radius: 8px; margin-top: 5px; }
        textarea.form-control { resize: vertical; min-height: 80px; }
        
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; }
        
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } .table-responsive { overflow-x: auto; } }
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
            <div class="top-bar"><h1>📋 Manage Fraud Reports</h1></div>
            
            <?php if(isset($message)): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
            
            <div class="card">
                <form method="GET" class="filter-bar">
                    <input type="text" name="search" class="filter-input" placeholder="Search by title, description..." value="<?php echo htmlspecialchars($search); ?>">
                    <select name="status" class="filter-select"><option value="">All Status</option><option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option><option value="investigating" <?php echo $status_filter == 'investigating' ? 'selected' : ''; ?>>Investigating</option><option value="resolved" <?php echo $status_filter == 'resolved' ? 'selected' : ''; ?>>Resolved</option><option value="dismissed" <?php echo $status_filter == 'dismissed' ? 'selected' : ''; ?>>Dismissed</option></select>
                    <select name="type" class="filter-select"><option value="">All Types</option><?php foreach($fraud_types as $type): ?><option value="<?php echo $type['fraud_type']; ?>" <?php echo $type_filter == $type['fraud_type'] ? 'selected' : ''; ?>><?php echo ucfirst($type['fraud_type']); ?></option><?php endforeach; ?></select>
                    <button type="submit" class="btn-search">Filter</button>
                    <a href="manage-reports.php" class="btn-search" style="background:#6c757d;">Reset</a>
                </form>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr><th>ID</th><th>Report #</th><th>User</th><th>Title</th><th>Type</th><th>Amount</th><th>Status</th><th>Date</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php if(count($reports) > 0): ?>
                                <?php foreach($reports as $report): ?>
                                <tr>
                                    <td>#<?php echo $report['id']; ?></td>
                                    <td><?php echo htmlspecialchars($report['report_number']); ?></td>
                                    <td><?php echo htmlspecialchars($report['username']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($report['title'], 0, 30)); ?>...</td>
                                    <td><?php echo ucfirst(str_replace('_', ' ', $report['fraud_type'])); ?></td>
                                    <td><?php echo $report['amount_lost'] ? '$' . number_format($report['amount_lost'], 2) : 'N/A'; ?></td>
                                    <td><span class="status-badge status-<?php echo $report['status']; ?>"><?php echo ucfirst($report['status']); ?></span></td>
                                    <td><?php echo date('M d, Y', strtotime($report['reported_at'])); ?></td>
                                    <td class="action-buttons">
                                        <a href="view-report.php?id=<?php echo $report['id']; ?>" class="action-btn btn-view">View</a>
                                        <button onclick="openStatusModal(<?php echo $report['id']; ?>, '<?php echo $report['status']; ?>', '<?php echo addslashes($report['resolution_notes']); ?>')" class="action-btn btn-edit">Update Status</button>
                                        <a href="?delete=<?php echo $report['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Delete this report?')">Delete</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="9" style="text-align:center; padding:40px;">No reports found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Status Update Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h3>Update Report Status</h3><span onclick="closeModal()" style="cursor:pointer; font-size:24px;">&times;</span></div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="report_id" id="report_id">
                    <div class="form-group"><label>Status</label><select name="status" id="status" class="form-control" required><option value="pending">Pending</option><option value="investigating">Investigating</option><option value="resolved">Resolved</option><option value="dismissed">Dismissed</option></select></div>
                    <div class="form-group"><label>Resolution Notes</label><textarea name="resolution_notes" id="resolution_notes" class="form-control" placeholder="Add notes about resolution..."></textarea></div>
                </div>
                <div class="modal-footer"><button type="button" onclick="closeModal()" class="btn-search" style="background:#6c757d;">Cancel</button><button type="submit" name="update_status" class="btn-search">Update Status</button></div>
            </form>
        </div>
    </div>
    
    <script>
        function openStatusModal(id, status, notes) {
            document.getElementById('report_id').value = id;
            document.getElementById('status').value = status;
            document.getElementById('resolution_notes').value = notes;
            document.getElementById('statusModal').classList.add('show');
        }
        function closeModal() {
            document.getElementById('statusModal').classList.remove('show');
        }
    </script>
</body>
</html>