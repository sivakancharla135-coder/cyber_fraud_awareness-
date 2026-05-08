<?php
require_once '../config/db.php';
require_once '../config/auth.php';

if(!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user = $auth->getCurrentUser();
$success = '';
$error = '';

// Handle profile update
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = sanitize($_POST['full_name']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    
    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?");
    if($stmt->execute([$full_name, $phone, $address, $_SESSION['user_id']])) {
        $success = 'Profile updated successfully!';
        $_SESSION['full_name'] = $full_name;
        $user = $auth->getCurrentUser();
    } else {
        $error = 'Failed to update profile.';
    }
}

// Handle password change
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if($new_password !== $confirm_password) {
        $error = 'New passwords do not match!';
    } else if(strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters!';
    } else {
        $result = $auth->changePassword($_SESSION['user_id'], $current_password, $new_password);
        if($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    }
}

// Get user stats
$stats = $auth->getUserStats($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - CyberSafe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; padding: 20px; }
        .profile-header { background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 20px; padding: 30px; text-align: center; color: white; margin-bottom: 30px; }
        .avatar { width: 100px; height: 100px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 50px; margin: 0 auto 15px; color: #667eea; }
        .profile-name { font-size: 24px; margin-bottom: 5px; }
        .profile-email { opacity: 0.9; }
        .profile-stats { display: flex; justify-content: center; gap: 30px; margin-top: 20px; flex-wrap: wrap; }
        .stat { text-align: center; }
        .stat-value { font-size: 24px; font-weight: bold; }
        .stat-label { font-size: 12px; opacity: 0.8; }
        .content-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        .card { background: white; border-radius: 20px; padding: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .card h2 { margin-bottom: 20px; color: #333; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-control { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 14px; transition: all 0.3s; }
        .form-control:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        .btn { padding: 12px 25px; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-primary { background: linear-gradient(135deg, #667eea, #764ba2); color: white; width: 100%; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102,126,234,0.4); }
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info-row { display: flex; padding: 10px 0; border-bottom: 1px solid #eee; }
        .info-label { width: 120px; font-weight: 600; color: #666; }
        .info-value { flex: 1; color: #333; }
        @media (max-width: 768px) { .content-grid { grid-template-columns: 1fr; } .container { padding: 15px; } }
    </style>
</head>
<body>
    <?php require_once '../includes/navbar.php'; ?>
    <div class="container">
        <div class="profile-header">
            <div class="avatar">👤</div>
            <div class="profile-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
            <div class="profile-email"><?php echo htmlspecialchars($user['email']); ?></div>
            <div class="profile-stats">
                <div class="stat"><div class="stat-value"><?php echo $stats['total_reports']; ?></div><div class="stat-label">Reports</div></div>
                <div class="stat"><div class="stat-value"><?php echo $stats['avg_quiz_score']; ?>%</div><div class="stat-label">Quiz Avg</div></div>
                <div class="stat"><div class="stat-value">$<?php echo number_format($stats['total_loss'], 0); ?></div><div class="stat-label">Loss Reported</div></div>
            </div>
        </div>
        
        <div class="content-grid">
            <div class="card">
                <h2>👤 Personal Information</h2>
                <?php if($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
                <?php if($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
                <form method="POST">
                    <div class="form-group"><label>Full Name</label><input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required></div>
                    <div class="form-group"><label>Username</label><input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled style="background:#f5f5f5"></div>
                    <div class="form-group"><label>Email Address</label><input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled style="background:#f5f5f5"></div>
                    <div class="form-group"><label>Phone Number</label><input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>"></div>
                    <div class="form-group"><label>Address</label><textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($user['address']); ?></textarea></div>
                    <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                </form>
            </div>
            
            <div class="card">
                <h2>🔐 Change Password</h2>
                <form method="POST">
                    <div class="form-group"><label>Current Password</label><input type="password" name="current_password" class="form-control" required></div>
                    <div class="form-group"><label>New Password</label><input type="password" name="new_password" class="form-control" required></div>
                    <div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_password" class="form-control" required></div>
                    <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
                </form>
                
                <div style="margin-top: 30px;">
                    <h2>📋 Account Information</h2>
                    <div class="info-row"><div class="info-label">Member Since:</div><div class="info-value"><?php echo date('F j, Y', strtotime($user['created_at'])); ?></div></div>
                    <div class="info-row"><div class="info-label">Last Login:</div><div class="info-value"><?php echo $user['last_login'] ? date('F j, Y g:i A', strtotime($user['last_login'])) : 'First login'; ?></div></div>
                    <div class="info-row"><div class="info-label">Account Status:</div><div class="info-value"><span style="color:#28a745;">✓ Active</span></div></div>
                    <div class="info-row"><div class="info-label">Account Type:</div><div class="info-value"><?php echo ucfirst($user['role']); ?></div></div>
                </div>
            </div>
        </div>
        
        <div class="card" style="margin-top: 20px;">
            <h2>📊 Recent Activity</h2>
            <?php
            $stmt = $pdo->prepare("SELECT * FROM user_activity_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
            $stmt->execute([$_SESSION['user_id']]);
            $activities = $stmt->fetchAll();
            ?>
            <?php if(count($activities) > 0): ?>
                <table style="width:100%; border-collapse: collapse;">
                    <thead><tr><th>Activity</th><th>Date & Time</th></tr></thead>
                    <tbody>
                        <?php foreach($activities as $activity): ?>
                        <tr><td style="padding: 10px; border-bottom:1px solid #eee;"><?php echo htmlspecialchars($activity['activity_type']); ?></td><td style="padding: 10px; border-bottom:1px solid #eee;"><?php echo date('M d, Y g:i A', strtotime($activity['created_at'])); ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align:center; padding:20px;">No recent activity found.</p>
            <?php endif; ?>
        </div>
    </div>
    <?php require_once '../includes/footer.php'; ?>
</body>
</html>