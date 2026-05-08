<?php
require_once '../config/db.php';
require_once '../config/auth.php';

// Check if user is admin
if(!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../public/login.php');
    exit();
}

// Get statistics
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_reports = $pdo->query("SELECT COUNT(*) FROM fraud_reports")->fetchColumn();
$pending_reports = $pdo->query("SELECT COUNT(*) FROM fraud_reports WHERE status = 'pending'")->fetchColumn();
$resolved_reports = $pdo->query("SELECT COUNT(*) FROM fraud_reports WHERE status = 'resolved'")->fetchColumn();
$total_alerts = $pdo->query("SELECT COUNT(*) FROM alerts WHERE is_active = 1")->fetchColumn();
$total_loss = $pdo->query("SELECT COALESCE(SUM(amount_lost), 0) FROM fraud_reports")->fetchColumn();

// Get recent reports
$recent_reports = $pdo->query("SELECT fr.*, u.username FROM fraud_reports fr LEFT JOIN users u ON fr.user_id = u.id ORDER BY fr.reported_at DESC LIMIT 5")->fetchAll();

// Get recent users
$recent_users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Get monthly report counts for chart
$monthly_reports = $pdo->query("SELECT DATE_FORMAT(reported_at, '%Y-%m') as month, COUNT(*) as count FROM fraud_reports WHERE reported_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY DATE_FORMAT(reported_at, '%Y-%m') ORDER BY month ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CyberSafe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; }
        
        /* Admin Layout */
        .admin-wrapper { display: flex; min-height: 100vh; }
        
        /* Sidebar */
        .sidebar { width: 280px; background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%); color: white; position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-header { padding: 30px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-logo { font-size: 28px; font-weight: bold; background: linear-gradient(135deg, #667eea, #764ba2); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .sidebar-header p { font-size: 12px; opacity: 0.7; margin-top: 5px; }
        .sidebar-menu { padding: 20px 0; }
        .sidebar-menu a { display: flex; align-items: center; gap: 12px; padding: 12px 25px; color: #ccc; text-decoration: none; transition: all 0.3s; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding-left: 35px; }
        
        /* Main Content */
        .main-content { flex: 1; margin-left: 280px; padding: 20px; }
        .top-bar { background: white; border-radius: 15px; padding: 20px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .welcome h2 { font-size: 20px; color: #333; }
        .welcome p { color: #666; font-size: 14px; margin-top: 5px; }
        .admin-badge { background: linear-gradient(135deg, #667eea, #764ba2); padding: 8px 20px; border-radius: 30px; color: white; font-weight: bold; }
        
        /* Stats Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 15px; padding: 20px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-info h3 { font-size: 28px; color: #333; }
        .stat-info p { color: #666; font-size: 14px; margin-top: 5px; }
        .stat-icon { font-size: 45px; opacity: 0.3; }
        
        /* Cards */
        .card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .card-header h3 { color: #333; }
        .btn { display: inline-block; padding: 8px 20px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600; transition: all 0.3s; }
        .btn-primary { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .btn-sm { padding: 5px 12px; font-size: 12px; }
        
        /* Tables */
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; font-weight: 600; color: #555; }
        .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 11px; display: inline-block; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-resolved { background: #d4edda; color: #155724; }
        .status-investigating { background: #d1ecf1; color: #0c5460; }
        
        .role-badge { padding: 4px 12px; border-radius: 20px; font-size: 11px; background: #667eea; color: white; }
        .role-user { background: #28a745; }
        
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); z-index: 1000; } .sidebar.open { transform: translateX(0); } .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">🛡️ CyberSafe</div>
                <p>Admin Panel</p>
            </div>
            <div class="sidebar-menu">
                <a href="dashboard.php" class="active">📊 Dashboard</a>
                <a href="manage-users.php">👥 Manage Users</a>
                <a href="manage-reports.php">📋 Manage Reports</a>
                <a href="manage-alerts.php">⚠️ Manage Alerts</a>
                <a href="analytics.php">📈 Analytics</a>
                <a href="../public/logout.php">🚪 Logout</a>
            </div>
        </div>
        
        <div class="main-content">
            <div class="top-bar">
                <div class="welcome">
                    <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h2>
                    <p>Here's what's happening with your platform today.</p>
                </div>
                <div class="admin-badge">Administrator</div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card"><div class="stat-info"><h3><?php echo number_format($total_users); ?></h3><p>Total Users</p></div><div class="stat-icon">👥</div></div>
                <div class="stat-card"><div class="stat-info"><h3><?php echo number_format($total_reports); ?></h3><p>Total Reports</p></div><div class="stat-icon">📋</div></div>
                <div class="stat-card"><div class="stat-info"><h3><?php echo number_format($pending_reports); ?></h3><p>Pending Reports</p></div><div class="stat-icon">⏳</div></div>
                <div class="stat-card"><div class="stat-info"><h3><?php echo number_format($resolved_reports); ?></h3><p>Resolved Cases</p></div><div class="stat-icon">✅</div></div>
                <div class="stat-card"><div class="stat-info"><h3><?php echo number_format($total_alerts); ?></h3><p>Active Alerts</p></div><div class="stat-icon">⚠️</div></div>
                <div class="stat-card"><div class="stat-info"><h3>$<?php echo number_format($total_loss, 0); ?></h3><p>Total Loss Reported</p></div><div class="stat-icon">💰</div></div>
            </div>
            
            <div class="card">
                <div class="card-header"><h3>📋 Recent Fraud Reports</h3><a href="manage-reports.php" class="btn btn-primary btn-sm">View All →</a></div>
                <?php if(count($recent_reports) > 0): ?>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>ID</th><th>User</th><th>Title</th><th>Type</th><th>Amount</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php foreach($recent_reports as $report): ?>
                            <tr>
                                <td>#<?php echo $report['id']; ?></td>
                                <td><?php echo htmlspecialchars($report['username']); ?></td>
                                <td><?php echo htmlspecialchars(substr($report['title'], 0, 30)); ?></td>
                                <td><?php echo ucfirst($report['fraud_type']); ?></td>
                                <td><?php echo $report['amount_lost'] ? '$' . number_format($report['amount_lost'], 2) : 'N/A'; ?></td>
                                <td><span class="status-badge status-<?php echo $report['status']; ?>"><?php echo ucfirst($report['status']); ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($report['reported_at'])); ?></td>
                                <td><a href="view-report.php?id=<?php echo $report['id']; ?>" class="btn btn-primary btn-sm">View</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p style="text-align:center; padding:40px;">No reports found.</p>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <div class="card-header"><h3>👥 Recent Users</h3><a href="manage-users.php" class="btn btn-primary btn-sm">Manage Users →</a></div>
                <?php if(count($recent_users) > 0): ?>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php foreach($recent_users as $user): ?>
                            <tr>
                                <td>#<?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><span class="role-badge <?php echo $user['role'] == 'admin' ? '' : 'role-user'; ?>"><?php echo ucfirst($user['role']); ?></span></td>
                                <td><span class="status-badge" style="background: <?php echo $user['status'] == 'active' ? '#d4edda' : '#f8d7da'; ?>; color: <?php echo $user['status'] == 'active' ? '#155724' : '#721c24'; ?>;"><?php echo ucfirst($user['status']); ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td><a href="edit-user.php?id=<?php echo $user['id']; ?>" class="btn btn-primary btn-sm">Edit</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p style="text-align:center; padding:40px;">No users found.</p>
                <?php endif; ?>
            </div>
            
            <!-- Chart Section -->
            <div class="card">
                <div class="card-header"><h3>📊 Monthly Report Trends</h3></div>
                <canvas id="reportChart" style="height: 300px; width: 100%;"></canvas>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const ctx = document.getElementById('reportChart').getContext('2d');
        const months = [<?php foreach($monthly_reports as $m) { echo "'" . $m['month'] . "', "; } ?>];
        const counts = [<?php foreach($monthly_reports as $m) { echo $m['count'] . ", "; } ?>];
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: months,
                datasets: [{
                    label: 'Fraud Reports',
                    data: counts,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#667eea',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: { backgroundColor: '#333', titleColor: '#fff', bodyColor: '#ccc' }
                },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#e0e0e0' } },
                    x: { grid: { display: false } }
                }
            }
        });
    </script>
</body>
</html>