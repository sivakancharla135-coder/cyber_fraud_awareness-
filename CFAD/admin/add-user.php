<?php
require_once '../config/db.php';
require_once '../config/auth.php';

if(!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../public/login.php');
    exit();
}

$message = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $full_name = $_POST['full_name'];
    $phone = $_POST['phone'];
    $role = $_POST['role'];
    
    // Check if user exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$email, $username]);
    if($stmt->rowCount() > 0) {
        $error = "Username or email already exists!";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, phone, role, email_verified) VALUES (?, ?, ?, ?, ?, ?, 1)");
        if($stmt->execute([$username, $email, $hashed_password, $full_name, $phone, $role])) {
            $message = "User added successfully!";
            header('refresh:2;url=manage-users.php');
        } else {
            $error = "Failed to add user.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add User - Admin Panel</title>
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
        .top-bar { background: white; border-radius: 15px; padding: 20px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .top-bar h1 { font-size: 24px; color: #333; }
        
        .card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group label.required:after { content: " *"; color: #dc3545; }
        .form-control { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; }
        .form-control:focus { outline: none; border-color: #667eea; }
        .btn { padding: 12px 30px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-primary { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-danger { background: #f8d7da; color: #721c24; }
        
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <div class="sidebar">
            <div class="sidebar-header"><div class="sidebar-logo">🛡️ CyberSafe</div><p>Admin Panel</p></div>
            <div class="sidebar-menu">
                <a href="dashboard.php">📊 Dashboard</a>
                <a href="manage-users.php" class="active">👥 Manage Users</a>
                <a href="manage-reports.php">📋 Manage Reports</a>
                <a href="manage-alerts.php">⚠️ Manage Alerts</a>
                <a href="analytics.php">📈 Analytics</a>
                <a href="../public/logout.php">🚪 Logout</a>
            </div>
        </div>
        
        <div class="main-content">
            <div class="top-bar"><h1>➕ Add New User</h1><a href="manage-users.php" class="btn btn-secondary">← Back to Users</a></div>
            
            <?php if($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
            <?php if($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
            
            <div class="card">
                <form method="POST">
                    <div class="form-group"><label class="required">Username</label><input type="text" name="username" class="form-control" required></div>
                    <div class="form-group"><label class="required">Email Address</label><input type="email" name="email" class="form-control" required></div>
                    <div class="form-group"><label class="required">Full Name</label><input type="text" name="full_name" class="form-control" required></div>
                    <div class="form-group"><label class="required">Password</label><input type="password" name="password" class="form-control" required></div>
                    <div class="form-group"><label>Phone Number</label><input type="tel" name="phone" class="form-control"></div>
                    <div class="form-group"><label>Role</label><select name="role" class="form-control"><option value="user">User</option><option value="admin">Admin</option></select></div>
                    <button type="submit" class="btn btn-primary">Add User</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>