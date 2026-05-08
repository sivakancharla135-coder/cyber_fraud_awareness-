<?php
require_once '../config/db.php';
require_once '../config/auth.php';
require_once '../includes/functions.php';

if(!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$status = $_GET['status'] ?? 'all';
$sql = "SELECT * FROM fraud_reports WHERE user_id = ?";
$params = [$_SESSION['user_id']];

if($status != 'all') {
    $sql .= " AND status = ?";
    $params[] = $status;
}
$sql .= " ORDER BY reported_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reports - CyberSafe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .page-header { background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 20px; padding: 30px; color: white; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .page-header h1 { font-size: 28px; }
        .filter-bar { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .filter-btn { padding: 8px 20px; background: white; border: 2px solid #e0e0e0; border-radius: 25px; text-decoration: none; color: #666; transition: all 0.3s; }
        .filter-btn:hover, .filter-btn.active { background: linear-gradient(135deg, #667eea, #764ba2); color: white; border-color: transparent; }
        .reports-table { background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; color: #333; font-weight: 600; }
        tr:hover { background: #f8f9fa; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; display: inline-block; font-weight: 500; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-investigating { background: #d1ecf1; color: #0c5460; }
        .status-resolved { background: #d4edda; color: #155724; }
        .status-dismissed { background: #e2e3e5; color: #383d41; }
        .view-btn { padding: 5px 12px; background: #667eea; color: white; border-radius: 5px; text-decoration: none; font-size: 12px; }
        .no-reports { text-align: center; padding: 60px; }
        .priority-high { color: #dc3545; font-weight: bold; }
        .priority-medium { color: #fd7e14; }
        .priority-low { color: #28a745; }
        @media (max-width: 768px) { .container { padding: 15px; } th, td { padding: 10px; font-size: 12px; } }
    </style>
</head>
<body>
    <?php require_once '../includes/navbar.php'; ?>
    <div class="container">
        <div class="page-header">
            <h1>📋 My Fraud Reports</h1>
            <a href="report-fraud.php" class="btn" style="background: white; color: #667eea; padding: 10px 20px; border-radius: 10px; text-decoration: none; font-weight: bold;">+ New Report</a>
        </div>
        
        <div class="filter-bar">
            <a href="my-reports.php" class="filter-btn <?php echo $status == 'all' ? 'active' : ''; ?>">All Reports (<?php echo count($reports); ?>)</a>
            <a href="my-reports.php?status=pending" class="filter-btn <?php echo $status == 'pending' ? 'active' : ''; ?>">Pending</a>
            <a href="my-reports.php?status=investigating" class="filter-btn <?php echo $status == 'investigating' ? 'active' : ''; ?>">Investigating</a>
            <a href="my-reports.php?status=resolved" class="filter-btn <?php echo $status == 'resolved' ? 'active' : ''; ?>">Resolved</a>
        </div>
        
        <div class="reports-table">
            <?php if(count($reports) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Report #</th>
                        <th>Title</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($reports as $report): ?>
                    <tr>
                        <td>#<?php echo $report['id']; ?></td>
                        <td><?php echo htmlspecialchars(substr($report['title'], 0, 40)); ?></td>
                        <td><?php echo ucfirst(str_replace('_', ' ', $report['fraud_type'])); ?></td>
                        <td><?php echo $report['amount_lost'] ? '$' . number_format($report['amount_lost'], 2) : 'N/A'; ?></td>
                        <td class="priority-<?php echo $report['priority']; ?>"><?php echo ucfirst($report['priority']); ?></td>
                        <td><?php echo getStatusBadge($report['status']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($report['reported_at'])); ?></td>
                        <td><a href="report-details.php?id=<?php echo $report['id']; ?>" class="view-btn">View</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="no-reports">
                    <div style="font-size: 60px; margin-bottom: 20px;">📭</div>
                    <h3>No Reports Found</h3>
                    <p>You haven't filed any fraud reports yet.</p>
                    <a href="report-fraud.php" class="btn-primary" style="display: inline-block; margin-top: 20px;">File Your First Report</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php require_once '../includes/footer.php'; ?>
</body>
</html>