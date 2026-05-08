<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
require_once '../config/db.php';
require_once '../config/auth.php';
require_once '../includes/functions.php';

// Get statistics
try {
    $total_reports = $pdo->query("SELECT COUNT(*) FROM fraud_reports")->fetchColumn();
    $total_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
    $resolved = $pdo->query("SELECT COUNT(*) FROM fraud_reports WHERE status='resolved'")->fetchColumn();
    $total_loss = $pdo->query("SELECT COALESCE(SUM(amount_lost), 0) FROM fraud_reports")->fetchColumn();
    $alerts = $pdo->query("SELECT * FROM alerts WHERE is_active=1 AND (expires_at IS NULL OR expires_at > NOW()) ORDER BY created_at DESC LIMIT 5")->fetchAll();
} catch(PDOException $e) {
    $total_reports = 0;
    $total_users = 0;
    $resolved = 0;
    $total_loss = 0;
    $alerts = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CyberSafe - Protect Yourself from Cyber Fraud</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        
        .navbar { background: rgba(26,26,46,0.95); backdrop-filter: blur(10px); padding: 15px 0; position: sticky; top: 0; z-index: 1000; }
        .navbar .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .logo { display: flex; align-items: center; gap: 10px; text-decoration: none; }
        .logo-icon { background: linear-gradient(135deg, #667eea, #764ba2); width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .logo-text { font-size: 20px; font-weight: bold; color: white; }
        .logo-text span { background: linear-gradient(135deg, #667eea, #764ba2); -webkit-background-clip: text; background-clip: text; color: transparent; display: inline-block; }
        .nav-links { display: flex; gap: 10px; flex-wrap: wrap; }
        .nav-links a { color: #ccc; text-decoration: none; padding: 8px 15px; border-radius: 8px; transition: all 0.3s; }
        .nav-links a:hover { background: rgba(102,126,234,0.3); color: white; }
        .btn-login { background: linear-gradient(135deg, #667eea, #764ba2); color: white !important; }
        
        .hero { padding: 80px 0; text-align: center; color: white; }
        .hero h1 { font-size: 48px; margin-bottom: 20px; animation: fadeInUp 0.8s ease; }
        .hero p { font-size: 18px; margin-bottom: 30px; opacity: 0.9; animation: fadeInUp 1s ease; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        
        .btn { display: inline-block; padding: 12px 30px; border-radius: 30px; text-decoration: none; font-weight: 600; transition: all 0.3s; }
        .btn-primary { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .btn-outline { border: 2px solid white; color: white; background: transparent; }
        .btn-primary:hover, .btn-outline:hover { transform: translateY(-3px); box-shadow: 0 5px 20px rgba(0,0,0,0.2); }
        
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .section-title { text-align: center; font-size: 36px; color: white; margin: 50px 0 30px; }
        
        .features-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px; margin: 40px 0; }
        .feature-card { background: white; border-radius: 20px; padding: 30px; text-align: center; transition: all 0.3s; cursor: pointer; }
        .feature-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.2); }
        .feature-icon { font-size: 50px; margin-bottom: 20px; }
        .feature-card h3 { margin-bottom: 15px; color: #333; }
        .feature-card p { color: #666; line-height: 1.6; }
        .feature-card a { display: inline-block; margin-top: 15px; color: #667eea; text-decoration: none; font-weight: 600; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 40px 0; }
        .stat-card { background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border-radius: 15px; padding: 25px; text-align: center; color: white; transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); background: rgba(255,255,255,0.2); }
        .stat-number { font-size: 36px; font-weight: bold; margin-bottom: 10px; }
        
        .alerts-section { background: white; border-radius: 20px; padding: 30px; margin: 40px 0; }
        .alert-item { padding: 15px; border-left: 4px solid #dc3545; margin-bottom: 15px; background: #f8f9fa; border-radius: 8px; }
        
        .footer { background: #1a1a2e; color: #888; text-align: center; padding: 30px; margin-top: 50px; }
        
        @media (max-width: 768px) { 
            .hero h1 { font-size: 32px; } 
            .navbar .container { flex-direction: column; gap: 15px; } 
            .features-grid { grid-template-columns: 1fr; }
            .section-title { font-size: 28px; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="logo"><div class="logo-icon">🛡️</div><div class="logo-text">Cyber<span>Safe</span></div></a>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="awareness.php">Awareness</a>
                <a href="scam-checker.php">Scam Checker</a>
                <a href="alerts.php">Alerts</a>
                <a href="quiz.php">Quiz</a>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="dashboard.php">Dashboard</a>
                    <a href="profile.php">Profile</a>
                    <a href="logout.php" class="btn-login">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn-login">Login</a>
                    <a href="register.php">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    
    <section class="hero">
        <div class="container">
            <h1>Fight Against Cyber Fraud</h1>
            <p>Report scams, test your knowledge, and stay protected from online threats.<br>Together we can make the internet safer.</p>
            <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
                <a href="report-fraud.php" class="btn btn-primary">🚨 Report Fraud Now</a>
                <a href="scam-checker.php" class="btn btn-outline">🔍 Check for Scams</a>
            </div>
        </div>
    </section>
    
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-number"><?php echo number_format($total_reports); ?></div><div>Reports Filed</div></div>
            <div class="stat-card"><div class="stat-number"><?php echo number_format($total_users); ?></div><div>Active Users</div></div>
            <div class="stat-card"><div class="stat-number"><?php echo number_format($resolved); ?></div><div>Cases Resolved</div></div>
            <div class="stat-card"><div class="stat-number">$<?php echo number_format($total_loss, 0); ?></div><div>Money Saved</div></div>
        </div>
        
        <h2 class="section-title">How We Help You</h2>
        <div class="features-grid">
            <div class="feature-card"><div class="feature-icon">📢</div><h3>Report Fraud</h3><p>Submit detailed reports about suspicious activities or scams you've encountered online.</p><a href="report-fraud.php">Report Now →</a></div>
            <div class="feature-card"><div class="feature-icon">✅</div><h3>Take Quiz</h3><p>Test your cybersecurity awareness and earn certificates to prove your knowledge.</p><a href="quiz.php">Start Quiz →</a></div>
            <div class="feature-card"><div class="feature-icon">🔍</div><h3>Scam Checker</h3><p>Verify suspicious links, emails, or messages instantly before taking any action.</p><a href="scam-checker.php">Check Now →</a></div>
            <div class="feature-card"><div class="feature-icon">📚</div><h3>Awareness Hub</h3><p>Learn about different types of cyber frauds and how to protect yourself from them.</p><a href="awareness.php">Learn More →</a></div>
        </div>
        
        <?php if(count($alerts) > 0): ?>
        <div class="alerts-section">
            <h2 style="margin-bottom: 20px; color: #333;">⚠️ Latest Security Alerts</h2>
            <?php foreach($alerts as $alert): ?>
                <div class="alert-item">
                    <strong style="color: #dc3545;"><?php echo htmlspecialchars($alert['title']); ?></strong>
                    <p style="margin-top: 10px; color: #666;"><?php echo htmlspecialchars(substr($alert['description'], 0, 150)) . '...'; ?></p>
                    <small style="color: #999;">Posted: <?php echo date('F j, Y', strtotime($alert['created_at'])); ?></small>
                </div>
            <?php endforeach; ?>
            <a href="alerts.php" style="display: inline-block; margin-top: 15px; color: #667eea; text-decoration: none; font-weight: 600;">View All Alerts →</a>
        </div>
        <?php endif; ?>
        
        <div style="background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 20px; padding: 40px; text-align: center; color: white; margin: 40px 0;">
            <h2 style="margin-bottom: 15px;">🚨 Emergency Helpline</h2>
            <p style="font-size: 32px; font-weight: bold;">1-800-CYBER-SAFE</p>
            <p style="margin-top: 15px;">Available 24/7 for cyber crime reporting and assistance</p>
            <a href="report-fraud.php" class="btn btn-outline" style="margin-top: 20px; border-color: white;">Report Emergency →</a>
        </div>
    </div>
    
    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 CyberSafe - Cyber Fraud Awareness Platform. All rights reserved.</p>
            <p style="margin-top: 10px; font-size: 12px;">Stay Safe, Stay Aware | Report Frauds Immediately</p>
        </div>
    </footer>
</body>
</html>