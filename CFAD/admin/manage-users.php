<?php
require_once '../config/db.php';
require_once '../config/auth.php';

if(!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../public/login.php');
    exit();
}

// Handle user actions
$message = '';
$error = '';

// Update user status
if(isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $action = $_GET['action'];
    
    if($action == 'activate') {
        $stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?");
        $stmt->execute([$id]);
        $message = "User activated successfully!";
    } elseif($action == 'deactivate') {
        $stmt = $pdo->prepare("UPDATE users SET status = 'inactive' WHERE id = ?");
        $stmt->execute([$id]);
        $message = "User deactivated successfully!";
    } elseif($action == 'make_admin') {
        $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
        $stmt->execute([$id]);
        $message = "User promoted to admin!";
    } elseif($action == 'remove_admin') {
        $stmt = $pdo->prepare("UPDATE users SET role = 'user' WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Admin privileges removed!";
    } elseif($action == 'delete') {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
        $stmt->execute([$id]);
        $message = "User deleted successfully!";
    }
}

// Search and filter
$search = $_GET['search'] ?? '';
$role = $_GET['role'] ?? '';
$status = $_GET['status'] ?? '';

$sql = "SELECT * FROM users WHERE 1=1";
$params = [];

if($search) {
    $sql .= " AND (username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if($role) {
    $sql .= " AND role = ?";
    $params[] = $role;
}
if($status) {
    $sql .= " AND status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Panel</title>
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
        .filter-bar { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .filter-input { padding: 10px 15px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; }
        .filter-select { padding: 10px 15px; border: 2px solid #e0e0e0; border-radius: 8px; background: white; cursor: pointer; }
        .btn-search { padding: 10px 25px; background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; border-radius: 8px; cursor: pointer; }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; font-weight: 600; color: #555; }
        .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 11px; display: inline-block; }
        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }
        .role-badge { padding: 4px 12px; border-radius: 20px; font-size: 11px; background: #667eea; color: white; }
        .role-user { background: #28a745; }
        .action-buttons { display: flex; gap: 5px; flex-wrap: wrap; }
        .action-btn { padding: 4px 10px; border-radius: 5px; text-decoration: none; font-size: 11px; }
        .btn-edit { background: #17a2b8; color: white; }
        .btn-activate { background: #28a745; color: white; }
        .btn-deactivate { background: #ffc107; color: #000; }
        .btn-admin { background: #667eea; color: white; }
        .btn-delete { background: #dc3545; color: white; }
        
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-danger { background: #f8d7da; color: #721c24; }
        
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } .table-responsive { overflow-x: auto; } }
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
            <div class="top-bar"><h1>👥 Manage Users</h1><a href="add-user.php" class="btn-search">+ Add New User</a></div>
            
            <?php if($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
            <?php if($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
            
            <div class="card">
                <form method="GET" class="filter-bar">
                    <input type="text" name="search" class="filter-input" placeholder="Search by name, email..." value="<?php echo htmlspecialchars($search); ?>" style="flex:1;">
                    <select name="role" class="filter-select"><option value="">All Roles</option><option value="admin" <?php echo $role == 'admin' ? 'selected' : ''; ?>>Admin</option><option value="user" <?php echo $role == 'user' ? 'selected' : ''; ?>>User</option></select>
                    <select name="status" class="filter-select"><option value="">All Status</option><option value="active" <?php echo $status == 'active' ? 'selected' : ''; ?>>Active</option><option value="inactive" <?php echo $status == 'inactive' ? 'selected' : ''; ?>>Inactive</option></select>
                    <button type="submit" class="btn-search">Filter</button>
                    <a href="manage-users.php" class="btn-search" style="background:#6c757d;">Reset</a>
                </form>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr><th>ID</th><th>Username</th><th>Full Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php if(count($users) > 0): ?>
                                <?php foreach($users as $user): ?>
                                <tr>
                                    <td>#<?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo $user['phone'] ?: 'N/A'; ?></td>
                                    <td><span class="role-badge <?php echo $user['role'] == 'user' ? 'role-user' : ''; ?>"><?php echo ucfirst($user['role']); ?></span></td>
                                    <td><span class="status-badge status-<?php echo $user['status']; ?>"><?php echo ucfirst($user['status']); ?></span></td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    <td class="action-buttons">
                                        <a href="edit-user.php?id=<?php echo $user['id']; ?>" class="action-btn btn-edit">Edit</a>
                                        <?php if($user['status'] == 'active'): ?>
                                            <a href="?action=deactivate&id=<?php echo $user['id']; ?>" class="action-btn btn-deactivate" onclick="return confirm('Deactivate this user?')">Deactivate</a>
                                        <?php else: ?>
                                            <a href="?action=activate&id=<?php echo $user['id']; ?>" class="action-btn btn-activate" onclick="return confirm('Activate this user?')">Activate</a>
                                        <?php endif; ?>
                                        <?php if($user['role'] == 'user'): ?>
                                            <a href="?action=make_admin&id=<?php echo $user['id']; ?>" class="action-btn btn-admin" onclick="return confirm('Make this user an admin?')">Make Admin</a>
                                        <?php else: ?>
                                            <a href="?action=remove_admin&id=<?php echo $user['id']; ?>" class="action-btn btn-admin" onclick="return confirm('Remove admin privileges?')">Remove Admin</a>
                                        <?php endif; ?>
                                        <?php if($user['role'] != 'admin'): ?>
                                            <a href="?action=delete&id=<?php echo $user['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Delete this user permanently?')">Delete</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="9" style="text-align:center; padding:40px;">No users found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>