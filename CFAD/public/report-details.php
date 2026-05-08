<?php
require_once '../config/db.php';
require_once '../config/auth.php';
require_once '../includes/functions.php';

if(!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$report_id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM fraud_reports WHERE id = ? AND user_id = ?");
$stmt->execute([$report_id, $_SESSION['user_id']]);
$report = $stmt->fetch();

if(!$report) {
    header('Location: my-reports.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Details - CyberSafe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; padding: 20px; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #667eea; text-decoration: none; }
        .card { background: white; border-radius: 20px; padding: 30px; margin-bottom: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .card-header { border-bottom: 2px solid #f0f0f0; padding-bottom: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .card-header h1 { font-size: 24px; color: #333; }
        .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .info-item { margin-bottom: 15px; }
        .info-label { font-weight: 600; color: #666; margin-bottom: 5px; }
        .info-value { color: #333; }
        .status-section { text-align: center; padding: 20px; background: #f8f9fa; border-radius: 15px; margin-top: 20px; }
        .timeline { margin-top: 20px; }
        .timeline-item { display: flex; margin-bottom: 20px; }
        .timeline-icon { width: 40px; height: 40px; background: #e0e0e0; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 15px; }
        .timeline-content { flex: 1; }
        .timeline-title { font-weight: bold; color: #333; }
        .timeline-date { font-size: 12px; color: #999; }
        @media (max-width: 768px) { .container { padding: 15px; } .info-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <?php require_once '../includes/navbar.php'; ?>
    <div class="container">
        <a href="my-reports.php" class="back-link">← Back to My Reports</a>
        
        <div class="card">
            <div class="card-header">
                <h1>Report #<?php echo $report['id']; ?></h1>
                <div><?php echo getStatusBadge($report['status']); ?></div>
            </div>
            
            <div class="info-grid">
                <div class="info-item"><div class="info-label">Report Title</div><div class="info-value"><?php echo htmlspecialchars($report['title']); ?></div></div>
                <div class="info-item"><div class="info-label">Fraud Type</div><div class="info-value"><?php echo ucfirst(str_replace('_', ' ', $report['fraud_type'])); ?></div></div>
                <div class="info-item"><div class="info-label">Report Date</div><div class="info-value"><?php echo date('F j, Y g:i A', strtotime($report['reported_at'])); ?></div></div>
                <div class="info-item"><div class="info-label">Incident Date</div><div class="info-value"><?php echo $report['incident_date'] ? date('F j, Y', strtotime($report['incident_date'])) : 'Not specified'; ?></div></div>
                <div class="info-item"><div class="info-label">Amount Lost</div><div class="info-value"><?php echo $report['amount_lost'] ? '$' . number_format($report['amount_lost'], 2) : 'Not specified'; ?></div></div>
                <div class="info-item"><div class="info-label">Priority Level</div><div class="info-value"><?php echo getPriorityBadge($report['priority']); ?></div></div>
                <?php if($report['scammer_name']): ?><div class="info-item"><div class="info-label">Scammer Name</div><div class="info-value"><?php echo htmlspecialchars($report['scammer_name']); ?></div></div><?php endif; ?>
                <?php if($report['scammer_email']): ?><div class="info-item"><div class="info-label">Scammer Email</div><div class="info-value"><?php echo htmlspecialchars($report['scammer_email']); ?></div></div><?php endif; ?>
                <?php if($report['scammer_phone']): ?><div class="info-item"><div class="info-label">Scammer Phone</div><div class="info-value"><?php echo htmlspecialchars($report['scammer_phone']); ?></div></div><?php endif; ?>
                <?php if($report['scammer_website']): ?><div class="info-item"><div class="info-label">Scammer Website</div><div class="info-value"><a href="<?php echo htmlspecialchars($report['scammer_website']); ?>" target="_blank"><?php echo htmlspecialchars($report['scammer_website']); ?></a></div></div><?php endif; ?>
            </div>
            
            <div class="info-item"><div class="info-label">Description of Incident</div><div class="info-value"><?php echo nl2br(htmlspecialchars($report['description'])); ?></div></div>
            
            <?php if($report['resolution_notes']): ?>
            <div class="status-section">
                <h3>📝 Resolution Notes</h3>
                <p><?php echo nl2br(htmlspecialchars($report['resolution_notes'])); ?></p>
                <?php if($report['resolved_at']): ?>
                <p style="margin-top: 10px; font-size: 12px; color: #666;">Resolved on: <?php echo date('F j, Y', strtotime($report['resolved_at'])); ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php require_once '../includes/footer.php'; ?>
</body>
</html>