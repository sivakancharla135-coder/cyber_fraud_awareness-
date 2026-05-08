<?php
require_once '../config/db.php';
require_once '../config/auth.php';

if(!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user = $auth->getCurrentUser();
$stats = $auth->getUserStats($_SESSION['user_id']);

$stmt = $pdo->prepare("SELECT * FROM fraud_reports WHERE user_id = ? ORDER BY reported_at DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$recent_reports = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM quiz_attempts WHERE user_id = ? ORDER BY completed_at DESC LIMIT 3");
$stmt->execute([$_SESSION['user_id']]);
$recent_quizzes = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$_SESSION['user_id']]);
$unread_notifications = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CyberSafe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .dashboard-wrapper { display: flex; min-height: 100vh; }
        .sidebar { width: 280px; background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%); color: white; position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-header { padding: 30px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .avatar { width: 80px; height: 80px; background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 40px; margin: 0 auto 15px; }
        .sidebar-header h3 { margin-bottom: 5px; }
        .sidebar-menu { padding: 20px 0; }
        .sidebar-menu a { display: flex; align-items: center; gap: 12px; padding: 12px 25px; color: #ccc; text-decoration: none; transition: all 0.3s; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding-left: 35px; }
        .main-content { flex: 1; margin-left: 280px; padding: 20px; }
        .top-bar { background: white; padding: 20px; border-radius: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 15px; padding: 20px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-info h3 { font-size: 28px; color: #333; }
        .stat-info p { color: #666; font-size: 14px; }
        .stat-icon { font-size: 40px; opacity: 0.5; }
        .card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .btn { display: inline-block; padding: 8px 20px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600; transition: all 0.3s; }
        .btn-primary { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .btn-sm { padding: 6px 15px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { color: #666; font-weight: 600; }
        .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 12px; display: inline-block; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-investigating { background: #d1ecf1; color: #0c5460; }
        .status-resolved { background: #d4edda; color: #155724; }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); z-index: 1000; } .sidebar.open { transform: translateX(0); } .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <div class="sidebar">
            <div class="sidebar-header"><div class="avatar">👤</div><h3><?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?></h3><p>Member since <?php echo date('M Y', strtotime($user['created_at'])); ?></p></div>
            <div class="sidebar-menu">
                <a href="dashboard.php" class="active">📊 Dashboard</a>
                <a href="report-fraud.php">🚨 Report Fraud</a>
                <a href="my-reports.php">📋 My Reports</a>
                <a href="profile.php">👤 Profile Settings</a>
                <a href="quiz.php">📝 Take Quiz</a>
                <a href="quiz-result.php">🏆 Quiz History</a>
                <a href="scam-checker.php">🔍 Scam Checker</a>
                <a href="alerts.php">⚠️ Alerts</a>
                <a href="logout.php">🚪 Logout</a>
            </div>
        </div>
        <div class="main-content">
            <div class="top-bar"><div class="welcome"><h2>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?>!</h2><p>Here's what's happening with your fraud reports.</p></div><div class="notification-icon">🔔<?php if($unread_notifications > 0): ?><span style="position:absolute; background:#dc3545; border-radius:50%; width:18px; height:18px; font-size:10px; display:flex; align-items:center; justify-content:center;"><?php echo $unread_notifications; ?></span><?php endif; ?></div></div>
            <div class="stats-grid">
                <div class="stat-card"><div class="stat-info"><h3><?php echo $stats['total_reports']; ?></h3><p>Total Reports</p></div><div class="stat-icon">📋</div></div>
                <div class="stat-card"><div class="stat-info"><h3><?php echo $stats['pending_reports']; ?></h3><p>Pending Review</p></div><div class="stat-icon">⏳</div></div>
                <div class="stat-card"><div class="stat-info"><h3><?php echo $stats['resolved_reports']; ?></h3><p>Resolved Cases</p></div><div class="stat-icon">✅</div></div>
                <div class="stat-card"><div class="stat-info"><h3>$<?php echo number_format($stats['total_loss'], 0); ?></h3><p>Total Loss Reported</p></div><div class="stat-icon">💰</div></div>
            </div>
            <div class="card"><div class="card-header"><h3>📋 Recent Fraud Reports</h3><a href="report-fraud.php" class="btn btn-primary btn-sm">+ New Report</a></div>
            <?php if(count($recent_reports) > 0): ?>
            <table><thead><tr><th>Report #</th><th>Title</th><th>Type</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
            <tbody><?php foreach($recent_reports as $report): ?><tr><td>#<?php echo $report['id']; ?></td><td><?php echo htmlspecialchars(substr($report['title'], 0, 30)); ?></td><td><?php echo ucfirst($report['fraud_type']); ?></td><td><?php echo $report['amount_lost'] ? '$' . number_format($report['amount_lost'], 2) : 'N/A'; ?></td><td><span class="status-badge status-<?php echo $report['status']; ?>"><?php echo ucfirst($report['status']); ?></span></td><td><?php echo date('M d, Y', strtotime($report['reported_at'])); ?></td></tr><?php endforeach; ?></tbody></table>
            <div style="margin-top:15px;text-align:center;"><a href="my-reports.php" style="color:#667eea;">View All Reports →</a></div>
            <?php else: ?><p style="text-align:center;padding:40px;">No reports filed yet. <a href="report-fraud.php">File your first report</a></p><?php endif; ?></div>
            <div class="card"><div class="card-header"><h3>🏆 Recent Quiz Attempts</h3><a href="quiz.php" class="btn btn-primary btn-sm">Take New Quiz</a></div>
            <?php if(count($recent_quizzes) > 0): ?>
            <table><thead><tr><th>Date</th><th>Score</th><th>Percentage</th><th>Certificate</th></tr></thead>
            <tbody><?php foreach($recent_quizzes as $quiz): ?><tr><td><?php echo date('M d, Y', strtotime($quiz['completed_at'])); ?></td><td><?php echo $quiz['score'] . '/' . $quiz['total_questions']; ?></td><td><?php echo $quiz['percentage']; ?>%</td><td><?php if($quiz['percentage'] >= 70): ?><span style="color:#28a745;">🏅 Eligible</span><?php else: ?><span style="color:#999;">Try Again</span><?php endif; ?></td></tr><?php endforeach; ?></tbody></table>
            <?php else: ?><p style="text-align:center;padding:40px;">No quiz attempts yet. <a href="quiz.php">Take your first quiz</a></p><?php endif; ?></div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:15px;">
                <a href="scam-checker.php" style="background:linear-gradient(135deg,#667eea,#764ba2);color:white;padding:15px;text-align:center;border-radius:10px;text-decoration:none;">🔍 Check for Scams</a>
                <a href="awareness.php" style="background:linear-gradient(135deg,#11998e,#38ef7d);color:white;padding:15px;text-align:center;border-radius:10px;text-decoration:none;">📚 Learn More</a>
                <a href="alerts.php" style="background:linear-gradient(135deg,#f093fb,#f5576c);color:white;padding:15px;text-align:center;border-radius:10px;text-decoration:none;">⚠️ View Alerts</a>
            </div>
        </div>
    </div>
</body>
</html>