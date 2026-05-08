<?php
require_once '../config/db.php';
require_once '../config/auth.php';
require_once '../includes/functions.php';

$result = null;
$check_type = '';
$checked_value = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $check_type = $_POST['check_type'];
    $checked_value = sanitize($_POST['checked_value']);
    $user_id = $auth->isLoggedIn() ? $_SESSION['user_id'] : null;
    $ip = getUserIP();
    
    // Simulate scam detection (in real system, integrate with API)
    $is_scam = false;
    $risk_score = 0;
    $risk_level = 'safe';
    $reason = '';
    
    // Common scam indicators
    $scam_keywords = ['verify', 'confirm', 'update', 'suspended', 'unusual', 'security alert', 'click here', 'urgent action', 'account locked', 'verify now'];
    $scam_domains = ['secure-update.com', 'verify-account.net', 'bank-alert.org', 'paypal-security.com', 'apple-id-verify.com', 'amazon-security.com'];
    $scam_phone_prefixes = ['+1-888', '+1-877', '+44', '+91', '1-800-FAKE'];
    $scam_email_domains = ['@secure-mail.com', '@verify-now.net', '@security-check.org'];
    
    if($check_type == 'url' || $check_type == 'website') {
        foreach($scam_domains as $domain) {
            if(stripos($checked_value, $domain) !== false) {
                $risk_score += 40;
                $reason .= "⚠️ Matches known scam domain: $domain. ";
            }
        }
        if(!preg_match('/^https:\/\//', $checked_value) && $check_type == 'website') {
            $risk_score += 15;
            $reason .= "⚠️ Website does not use HTTPS security. ";
        }
    }
    
    if($check_type == 'email') {
        foreach($scam_email_domains as $domain) {
            if(stripos($checked_value, $domain) !== false) {
                $risk_score += 50;
                $reason .= "⚠️ Suspicious email domain: $domain. ";
            }
        }
        if(!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $checked_value)) {
            $risk_score += 20;
            $reason .= "⚠️ Invalid email format. ";
        }
    }
    
    if($check_type == 'phone') {
        foreach($scam_phone_prefixes as $prefix) {
            if(stripos($checked_value, $prefix) !== false) {
                $risk_score += 30;
                $reason .= "⚠️ Suspicious phone number prefix. ";
            }
        }
    }
    
    foreach($scam_keywords as $keyword) {
        if(stripos($checked_value, $keyword) !== false) {
            $risk_score += 15;
            $reason .= "⚠️ Contains suspicious keyword: '$keyword'. ";
            break;
        }
    }
    
    if($risk_score >= 60) {
        $is_scam = true;
        $risk_level = 'high';
        $reason .= "This appears to be a scam! Do not engage.";
    } else if($risk_score >= 35) {
        $is_scam = true;
        $risk_level = 'medium';
        $reason .= "This is potentially suspicious. Exercise caution.";
    } else if($risk_score >= 15) {
        $risk_level = 'low';
        $reason .= "Low risk detected. Stay alert.";
    } else {
        $risk_level = 'safe';
        $reason .= "No scam indicators found. Seems safe.";
    }
    
    // Save to database
    $stmt = $pdo->prepare("INSERT INTO scam_checker_logs (user_id, check_type, checked_value, is_scam, risk_score, risk_level, reason, user_ip) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $check_type, $checked_value, $is_scam, $risk_score, $risk_level, $reason, $ip]);
    
    $result = ['is_scam' => $is_scam, 'risk_score' => $risk_score, 'risk_level' => $risk_level, 'reason' => $reason];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scam Checker - CyberSafe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 20px; padding: 40px; text-align: center; color: white; margin-bottom: 30px; }
        .header h1 { font-size: 32px; margin-bottom: 10px; }
        .header p { opacity: 0.9; }
        .checker-card { background: white; border-radius: 20px; padding: 30px; margin-bottom: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .type-selector { display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap; }
        .type-btn { flex: 1; padding: 12px; text-align: center; background: #f0f0f0; border: 2px solid transparent; border-radius: 10px; cursor: pointer; transition: all 0.3s; }
        .type-btn.active { background: linear-gradient(135deg, #667eea, #764ba2); color: white; border-color: #667eea; }
        .form-control { width: 100%; padding: 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 16px; transition: all 0.3s; }
        .form-control:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        .btn-check { width: 100%; padding: 15px; background: linear-gradient(135deg, #28a745, #20c997); color: white; border: none; border-radius: 10px; font-size: 18px; font-weight: bold; cursor: pointer; transition: all 0.3s; }
        .btn-check:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(40,167,69,0.4); }
        .result-card { background: white; border-radius: 20px; padding: 30px; text-align: center; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .result-icon { font-size: 80px; margin-bottom: 15px; }
        .result-title { font-size: 24px; font-weight: bold; margin-bottom: 10px; }
        .result-score { font-size: 36px; font-weight: bold; margin: 15px 0; }
        .risk-level { display: inline-block; padding: 8px 20px; border-radius: 30px; font-weight: bold; margin: 15px 0; }
        .risk-safe { background: #d4edda; color: #155724; }
        .risk-low { background: #fff3cd; color: #856404; }
        .risk-medium { background: #ffe5b4; color: #cc7000; }
        .risk-high { background: #f8d7da; color: #721c24; }
        .reason { background: #f8f9fa; padding: 15px; border-radius: 10px; margin-top: 20px; color: #666; text-align: left; }
        .tips { background: #e7f3ff; padding: 20px; border-radius: 15px; margin-top: 20px; }
        .tips h3 { margin-bottom: 10px; color: #004085; }
        .tips ul { padding-left: 20px; }
        .tips li { margin-bottom: 8px; color: #004085; }
        @media (max-width: 768px) { .container { padding: 15px; } .type-btn { font-size: 12px; } }
    </style>
</head>
<body>
    <?php require_once '../includes/navbar.php'; ?>
    <div class="container">
        <div class="header">
            <h1>🔍 Scam Checker Tool</h1>
            <p>Verify suspicious links, emails, or phone numbers before interacting with them</p>
        </div>
        
        <div class="checker-card">
            <form method="POST" id="scamCheckerForm">
                <div class="form-group">
                    <label>What would you like to check?</label>
                    <div class="type-selector">
                        <div class="type-btn" data-type="url">🔗 URL / Website</div>
                        <div class="type-btn" data-type="email">📧 Email Address</div>
                        <div class="type-btn" data-type="phone">📞 Phone Number</div>
                    </div>
                    <input type="hidden" name="check_type" id="checkType" value="url">
                </div>
                <div class="form-group">
                    <label>Enter the suspicious content</label>
                    <input type="text" name="checked_value" id="checkedValue" class="form-control" placeholder="e.g., https://suspicious-site.com, email@example.com, or +1234567890" required>
                </div>
                <button type="submit" class="btn-check">🚨 Check for Scam</button>
            </form>
        </div>
        
        <?php if($result): ?>
        <div class="result-card">
            <div class="result-icon"><?php echo $result['is_scam'] ? '⚠️' : '✅'; ?></div>
            <div class="result-title"><?php echo $result['is_scam'] ? 'Potential Scam Detected!' : 'Seems Safe'; ?></div>
            <div class="risk-level risk-<?php echo $result['risk_level']; ?>">
                Risk Level: <?php echo ucfirst($result['risk_level']); ?> (<?php echo $result['risk_score']; ?>/100)
            </div>
            <div class="reason">
                <strong>Analysis Result:</strong><br>
                <?php echo $result['reason']; ?>
            </div>
            <?php if($result['is_scam']): ?>
                <div style="background: #f8d7da; padding: 15px; border-radius: 10px; margin-top: 15px;">
                    <strong>🚨 What to do next:</strong><br>
                    1. Do not click any links or reply<br>
                    2. Block the sender/number<br>
                    3. Report this scam to authorities<br>
                    4. Inform others about this scam
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <div class="tips">
            <h3>💡 Tips to Stay Safe Online</h3>
            <ul>
                <li>Always verify the sender's email address before clicking links</li>
                <li>Legitimate companies never ask for passwords or OTP via email/phone</li>
                <li>Check for spelling errors and suspicious domain names</li>
                <li>Use a password manager to avoid fake login pages</li>
                <li>Enable two-factor authentication (2FA) on all important accounts</li>
                <li>Never share personal information with unknown callers</li>
            </ul>
        </div>
    </div>
    
    <script>
        const typeBtns = document.querySelectorAll('.type-btn');
        const checkTypeInput = document.getElementById('checkType');
        const checkedValueInput = document.getElementById('checkedValue');
        const placeholders = {
            'url': 'https://example.com or www.suspicious-site.com',
            'email': 'suspicious@email.com',
            'phone': '+1-234-567-8900 or 1234567890'
        };
        
        typeBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                typeBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                const type = this.dataset.type;
                checkTypeInput.value = type;
                checkedValueInput.placeholder = placeholders[type] || 'Enter value to check';
            });
        });
    </script>
    
    <?php require_once '../includes/footer.php'; ?>
</body>
</html>