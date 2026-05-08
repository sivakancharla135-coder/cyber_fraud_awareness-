<?php
require_once '../config/db.php';
require_once '../config/auth.php';
require_once '../includes/functions.php';

if(!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$fraud_types = getFraudTypes();
$success = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fraud_type = sanitize($_POST['fraud_type']);
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $incident_date = $_POST['incident_date'];
    $amount_lost = !empty($_POST['amount_lost']) ? floatval($_POST['amount_lost']) : null;
    $scammer_name = sanitize($_POST['scammer_name'] ?? '');
    $scammer_email = sanitize($_POST['scammer_email'] ?? '');
    $scammer_phone = sanitize($_POST['scammer_phone'] ?? '');
    $scammer_website = sanitize($_POST['scammer_website'] ?? '');
    $payment_method = sanitize($_POST['payment_method'] ?? '');
    $transaction_id = sanitize($_POST['transaction_id'] ?? '');
    $bank_name = sanitize($_POST['bank_name'] ?? '');
    $account_number = sanitize($_POST['account_number'] ?? '');
    
    $stmt = $pdo->prepare("INSERT INTO fraud_reports (user_id, fraud_type, title, description, incident_date, amount_lost, scammer_name, scammer_email, scammer_phone, scammer_website, payment_method, transaction_id, bank_name, account_number, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
    
    if($stmt->execute([$_SESSION['user_id'], $fraud_type, $title, $description, $incident_date, $amount_lost, $scammer_name, $scammer_email, $scammer_phone, $scammer_website, $payment_method, $transaction_id, $bank_name, $account_number])) {
        $success = 'Report submitted successfully! Our team will investigate.';
        createNotification($_SESSION['user_id'], 'Report Submitted', 'Your fraud report has been received and is under review.', 'success');
    } else {
        $error = 'Failed to submit report. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Fraud - CyberSafe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .card { background: white; border-radius: 20px; padding: 30px; margin: 20px 0; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .card-header { border-bottom: 2px solid #f0f0f0; padding-bottom: 15px; margin-bottom: 25px; }
        .card-header h1 { color: #333; }
        .card-header p { color: #666; margin-top: 5px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group label.required:after { content: " *"; color: #dc3545; }
        .form-control { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 14px; transition: all 0.3s; }
        .form-control:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        select.form-control { cursor: pointer; }
        textarea.form-control { resize: vertical; min-height: 100px; }
        .row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .btn { display: inline-block; padding: 12px 28px; border: none; border-radius: 30px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-primary { background: linear-gradient(135deg, #667eea, #764ba2); color: white; width: 100%; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102,126,234,0.4); }
        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        @media (max-width: 768px) { .row { grid-template-columns: 1fr; gap: 0; } .container { padding: 15px; } }
    </style>
</head>
<body>
    <?php require_once '../includes/navbar.php'; ?>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h1>🚨 Report Cyber Fraud</h1>
                <p>Provide detailed information about the scam you encountered. Your report helps protect others.</p>
            </div>
            <?php if($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
            <?php if($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
            <form method="POST">
                <div class="form-group"><label class="required">Type of Fraud</label><select name="fraud_type" class="form-control" required><option value="">Select fraud type</option><?php foreach($fraud_types as $key => $value): ?><option value="<?php echo $key; ?>"><?php echo $value; ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label class="required">Report Title</label><input type="text" name="title" class="form-control" required placeholder="e.g., Fake Amazon Order Scam"></div>
                <div class="form-group"><label class="required">Description of Incident</label><textarea name="description" class="form-control" required placeholder="Describe what happened, when it occurred, and any other relevant details..."></textarea></div>
                <div class="row">
                    <div class="form-group"><label>Incident Date</label><input type="date" name="incident_date" class="form-control"></div>
                    <div class="form-group"><label>Amount Lost</label><input type="number" step="0.01" name="amount_lost" class="form-control" placeholder="0.00"></div>
                </div>
                <div class="form-group"><label>Scammer Name</label><input type="text" name="scammer_name" class="form-control" placeholder="Name used by scammer"></div>
                <div class="row">
                    <div class="form-group"><label>Scammer Email</label><input type="email" name="scammer_email" class="form-control" placeholder="scammer@example.com"></div>
                    <div class="form-group"><label>Scammer Phone</label><input type="text" name="scammer_phone" class="form-control" placeholder="+1234567890"></div>
                </div>
                <div class="form-group"><label>Scammer Website</label><input type="url" name="scammer_website" class="form-control" placeholder="https://fake-website.com"></div>
                <div class="row">
                    <div class="form-group"><label>Payment Method</label><input type="text" name="payment_method" class="form-control" placeholder="Credit Card, Bank Transfer, Cryptocurrency"></div>
                    <div class="form-group"><label>Transaction ID</label><input type="text" name="transaction_id" class="form-control" placeholder="Transaction reference number"></div>
                </div>
                <div class="row">
                    <div class="form-group"><label>Bank Name</label><input type="text" name="bank_name" class="form-control" placeholder="Bank involved"></div>
                    <div class="form-group"><label>Account Number (Last 4 digits)</label><input type="text" name="account_number" class="form-control" placeholder="****1234"></div>
                </div>
                <button type="submit" class="btn btn-primary">Submit Report</button>
            </form>
        </div>
    </div>
    <?php require_once '../includes/footer.php'; ?>
</body>
</html>