<?php
require_once '../config/db.php';
require_once '../config/auth.php';

if(!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../public/login.php');
    exit();
}

// Get statistics
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_reports = $pdo->query("SELECT COUNT(*) FROM fraud_reports")->fetchColumn();
$total_loss = $pdo->query("SELECT COALESCE(SUM(amount_lost), 0) FROM fraud_reports")->fetchColumn();
$avg_loss = $pdo->query("SELECT COALESCE(AVG(amount_lost), 0) FROM fraud_reports")->fetchColumn();

// Reports by type
$reports_by_type = $pdo->query("SELECT fraud_type, COUNT(*) as count FROM fraud_reports GROUP BY fraud_type ORDER BY count DESC")->fetchAll();

// Reports by status
$reports_by_status = $pdo->query("SELECT status, COUNT(*) as count FROM fraud_reports GROUP BY status")->fetchAll();

// Monthly trends (last 12 months)
$monthly_trends = $pdo->query("SELECT DATE_FORMAT(reported_at, '%Y-%m') as month, COUNT(*) as count, COALESCE(SUM(amount_lost), 0) as total_loss FROM fraud_reports WHERE reported_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) GROUP BY DATE_FORMAT(reported_at, '%Y-%m') ORDER BY month ASC")->fetchAll();

// Top users by reports
$top_users = $pdo->query("SELECT u.username, COUNT(fr.id) as report_count FROM users u LEFT JOIN fraud_reports fr ON u.id = fr.user_id GROUP BY u.id ORDER BY report_count DESC LIMIT 10")->fetchAll();

// Activity logs
$recent_activities = $pdo->query("SELECT u.username, al.* FROM user_activity_logs al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT 20")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Admin Panel</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 15px; padding: 20px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-card h3 { font-size: 32px; color: #667eea; }
        .stat-card p { color: #666; margin-top: 5px; }
        
        .card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .card-header { margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .card-header h3 { color: #333; }
        
        .chart-container { height: 300px; margin-bottom: 20px; }
        .charts-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; font-weight: 600; }
        
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } .charts-grid { grid-template-columns: 1fr; } }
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
                <a href="manage-alerts.php">⚠️ Manage Alerts</a>
                <a href="analytics.php" class="active">📈 Analytics</a>
                <a href="../public/logout.php">🚪 Logout</a>
            </div>
        </div>
        
        <div class="main-content">
            <div class="top-bar"><h1>📈 Analytics Dashboard</h1></div>
            
            <div class="stats-grid">
                <div class="stat-card"><h3><?php echo number_format($total_users); ?></h3><p>Total Users</p></div>
                <div class="stat-card"><h3><?php echo number_format($total_reports); ?></h3><p>Total Reports</p></div>
                <div class="stat-card"><h3>$<?php echo number_format($total_loss, 0); ?></h3><p>Total Loss</p></div>
                <div class="stat-card"><h3>$<?php echo number_format($avg_loss, 0); ?></h3><p>Average Loss per Report</p></div>
            </div>
            
            <div class="charts-grid">
                <div class="card">
                    <div class="card-header"><h3>Reports by Fraud Type</h3></div>
                    <div class="chart-container"><canvas id="typeChart"></canvas></div>
                </div>
                <div class="card">
                    <div class="card-header"><h3>Reports by Status</h3></div>
                    <div class="chart-container"><canvas id="statusChart"></canvas></div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header"><h3>Monthly Report Trends</h3></div>
                <div class="chart-container" style="height: 350px;"><canvas id="trendChart"></canvas></div>
            </div>
            
            <div class="charts-grid">
                <div class="card">
                    <div class="card-header"><h3>Top Reporters</h3></div>
                    <div class="table-responsive">
                        <table>
                            <thead><tr><th>User</th><th>Reports Filed</th></tr></thead>
                            <tbody>
                                <?php foreach($top_users as $user): ?>
                                <tr><td><?php echo htmlspecialchars($user['username']); ?></td><td><?php echo $user['report_count']; ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h3>Recent Activity Logs</h3></div>
                    <div class="table-responsive">
                        <table>
                            <thead><tr><th>User</th><th>Activity</th><th>Date</th></tr></thead>
                            <tbody>
                                <?php foreach($recent_activities as $activity): ?>
                                <tr><td><?php echo htmlspecialchars($activity['username']); ?></td><td><?php echo htmlspecialchars($activity['activity_type']); ?></td><td><?php echo date('M d, H:i', strtotime($activity['created_at'])); ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Fraud Types Chart
        const typeLabels = [<?php foreach($reports_by_type as $t) { echo "'" . ucfirst($t['fraud_type']) . "', "; } ?>];
        const typeData = [<?php foreach($reports_by_type as $t) { echo $t['count'] . ", "; } ?>];
        new Chart(document.getElementById('typeChart'), {
            type: 'bar',
            data: { labels: typeLabels, datasets: [{ label: 'Number of Reports', data: typeData, backgroundColor: '#667eea', borderRadius: 5 }] },
            options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'top' } } }
        });
        
        // Status Chart
        const statusLabels = [<?php foreach($reports_by_status as $s) { echo "'" . ucfirst($s['status']) . "', "; } ?>];
        const statusData = [<?php foreach($reports_by_status as $s) { echo $s['count'] . ", "; } ?>];
        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: { labels: statusLabels, datasets: [{ data: statusData, backgroundColor: ['#ffc107', '#17a2b8', '#28a745', '#6c757d', '#dc3545'] }] },
            options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'bottom' } } }
        });
        
        // Monthly Trend Chart
        const months = [<?php foreach($monthly_trends as $m) { echo "'" . $m['month'] . "', "; } ?>];
        const counts = [<?php foreach($monthly_trends as $m) { echo $m['count'] . ", "; } ?>];
        const losses = [<?php foreach($monthly_trends as $m) { echo $m['total_loss'] . ", "; } ?>];
        new Chart(document.getElementById('trendChart'), {
            type: 'line',
            data: {
                labels: months,
                datasets: [
                    { label: 'Number of Reports', data: counts, borderColor: '#667eea', backgroundColor: 'rgba(102,126,234,0.1)', borderWidth: 3, fill: true, tension: 0.4, yAxisID: 'y' },
                    { label: 'Total Loss ($)', data: losses, borderColor: '#dc3545', backgroundColor: 'rgba(220,53,69,0.1)', borderWidth: 3, fill: true, tension: 0.4, yAxisID: 'y1' }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: true,
                plugins: { tooltip: { callbacks: { label: function(context) { return context.dataset.label + ': ' + (context.dataset.label.includes('Loss') ? '$' + context.raw.toLocaleString() : context.raw); } } } },
                scales: { y: { beginAtZero: true, title: { display: true, text: 'Number of Reports' } }, y1: { position: 'right', beginAtZero: true, title: { display: true, text: 'Total Loss ($)' }, grid: { drawOnChartArea: false } } }
            }
        });
    </script>
</body>
</html>