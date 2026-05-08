<?php
require_once '../config/db.php';
require_once '../config/auth.php';
require_once '../includes/functions.php';

$severity = $_GET['severity'] ?? 'all';

$sql = "SELECT * FROM alerts WHERE is_active = 1 AND (expires_at IS NULL OR expires_at > NOW())";
if($severity != 'all') {
    $sql .= " AND severity = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$severity]);
} else {
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
}
$alerts = $stmt->fetchAll();

// Get alert statistics
$stats_sql = "SELECT severity, COUNT(*) as count FROM alerts WHERE is_active = 1 GROUP BY severity";
$stats = $pdo->query($stats_sql)->fetchAll();
$stats_map = [];
foreach($stats as $s) { $stats_map[$s['severity']] = $s['count']; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Alerts - CyberSafe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .container { max-width: 1100px; margin: 0 auto; padding: 20px; }
        .page-header { background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 20px; padding: 40px; text-align: center; color: white; margin-bottom: 30px; }
        .page-header h1 { font-size: 36px; margin-bottom: 10px; }
        .stats-bar { display: flex; gap: 15px; justify-content: center; margin-bottom: 30px; flex-wrap: wrap; }
        .stat-pill { padding: 10px 20px; border-radius: 30px; background: white; color: #333; text-decoration: none; font-weight: 600; transition: all 0.3s; }
        .stat-pill:hover, .stat-pill.active { background: linear-gradient(135deg, #667eea, #764ba2); color: white; transform: translateY(-2px); }
        .stat-pill.critical { border-left: 4px solid #dc3545; }
        .stat-pill.high { border-left: 4px solid #fd7e14; }
        .stat-pill.medium { border-left: 4px solid #ffc107; }
        .stat-pill.low { border-left: 4px solid #28a745; }
        .alert-card { background: white; border-radius: 15px; margin-bottom: 20px; overflow: hidden; transition: transform 0.3s, box-shadow 0.3s; }
        .alert-card:hover { transform: translateX(5px); box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .alert-header { padding: 20px 25px; display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
        .alert-severity { padding: 5px 15px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .severity-critical { background: #dc3545; color: white; }
        .severity-high { background: #fd7e14; color: white; }
        .severity-medium { background: #ffc107; color: #000; }
        .severity-low { background: #28a745; color: white; }
        .alert-title { font-size: 18px; font-weight: bold; color: #333; flex: 1; }
        .alert-date { color: #999; font-size: 12px; }
        .alert-body { padding: 0 25px 20px 25px; }
        .alert-description { color: #666; line-height: 1.6; margin-bottom: 15px; }
        .alert-tips { background: #e7f3ff; padding: 15px; border-radius: 10px; margin-top: 10px; }
        .alert-tips h4 { color: #004085; margin-bottom: 8px; }
        .alert-tips p { color: #004085; }
        .no-alerts { text-align: center; padding: 60px; background: white; border-radius: 20px; }
        .subscribe-box { background: linear-gradient(135deg, #1a1a2e, #16213e); border-radius: 20px; padding: 30px; text-align: center; color: white; margin-top: 30px; }
        .subscribe-box h3 { margin-bottom: 10px; }
        .subscribe-box p { margin-bottom: 20px; opacity: 0.8; }
        .subscribe-form { display: flex; gap: 10px; max-width: 400px; margin: 0 auto; }
        .subscribe-input { flex: 1; padding: 12px; border: none; border-radius: 8px; }
        .subscribe-btn { padding: 12px 25px; background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; border-radius: 8px; cursor: pointer; }
        @media (max-width: 768px) { .container { padding: 15px; } .alert-header { flex-direction: column; align-items: flex-start; } .subscribe-form { flex-direction: column; } }
    </style>
</head>
<body>
    <?php require_once '../includes/navbar.php'; ?>
    <div class="container">
        <div class="page-header">
            <h1>⚠️ Security Alerts & Advisories</h1>
            <p>Stay informed about the latest cyber threats and scams targeting users like you</p>
        </div>
        
        <div class="stats-bar">
            <a href="alerts.php" class="stat-pill <?php echo $severity == 'all' ? 'active' : ''; ?>">All Alerts (<?php echo count($alerts); ?>)</a>
            <a href="alerts.php?severity=critical" class="stat-pill <?php echo $severity == 'critical' ? 'active' : ''; ?>">🔴 Critical (<?php echo $stats_map['critical'] ?? 0; ?>)</a>
            <a href="alerts.php?severity=high" class="stat-pill <?php echo $severity == 'high' ? 'active' : ''; ?>">🟠 High (<?php echo $stats_map['high'] ?? 0; ?>)</a>
            <a href="alerts.php?severity=medium" class="stat-pill <?php echo $severity == 'medium' ? 'active' : ''; ?>">🟡 Medium (<?php echo $stats_map['medium'] ?? 0; ?>)</a>
            <a href="alerts.php?severity=low" class="stat-pill <?php echo $severity == 'low' ? 'active' : ''; ?>">🟢 Low (<?php echo $stats_map['low'] ?? 0; ?>)</a>
        </div>
        
        <?php if(count($alerts) > 0): ?>
            <?php foreach($alerts as $alert): ?>
            <div class="alert-card">
                <div class="alert-header">
                    <span class="alert-severity severity-<?php echo $alert['severity']; ?>">
                        <?php echo ucfirst($alert['severity']); ?> Priority
                    </span>
                    <span class="alert-title"><?php echo htmlspecialchars($alert['title']); ?></span>
                    <span class="alert-date">📅 <?php echo date('F j, Y', strtotime($alert['created_at'])); ?></span>
                </div>
                <div class="alert-body">
                    <div class="alert-description"><?php echo nl2br(htmlspecialchars($alert['description'])); ?></div>
                    <?php if($alert['prevention_tips']): ?>
                    <div class="alert-tips">
                        <h4>🛡️ Prevention Tips:</h4>
                        <p><?php echo nl2br(htmlspecialchars($alert['prevention_tips'])); ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if($alert['affected_platforms']): ?>
                    <div style="margin-top: 10px; font-size: 13px; color: #999;">
                        Affected: <?php echo htmlspecialchars($alert['affected_platforms']); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-alerts">
                <div style="font-size: 60px; margin-bottom: 20px;">✅</div>
                <h3>No Active Alerts</h3>
                <p>There are currently no active security alerts. Stay safe!</p>
                <a href="index.php" class="btn-primary" style="display: inline-block; margin-top: 20px;">Back to Home</a>
            </div>
        <?php endif; ?>
        
        <div class="subscribe-box">
            <h3>📧 Get Instant Alerts</h3>
            <p>Subscribe to receive real-time security alerts and scam warnings directly to your email</p>
            <?php if($auth->isLoggedIn()): ?>
                <p style="background: #28a745; display: inline-block; padding: 10px 20px; border-radius: 8px;">✓ You're logged in. Alerts will appear in your dashboard.</p>
            <?php else: ?>
                <form class="subscribe-form" method="POST" action="subscribe.php">
                    <input type="email" class="subscribe-input" placeholder="Enter your email address" required>
                    <button type="submit" class="subscribe-btn">Subscribe Now</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <?php require_once '../includes/footer.php'; ?>
</body>
</html>