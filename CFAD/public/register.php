<?php
require_once '../config/db.php';
require_once '../config/auth.php';

if($auth->isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = $_POST['full_name'];
    $phone = $_POST['phone'] ?? '';
    
    if($password !== $confirm_password) {
        $error = 'Passwords do not match!';
    } else if(strlen($password) < 6) {
        $error = 'Password must be at least 6 characters!';
    } else {
        $result = $auth->register($username, $email, $password, $full_name, $phone);
        if($result['success']) {
            $success = $result['message'];
            header('refresh:2;url=login.php');
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - CyberSafe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .register-container { background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); width: 100%; max-width: 500px; overflow: hidden; animation: fadeIn 0.5s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
        .register-header { background: linear-gradient(135deg, #667eea, #764ba2); padding: 30px; text-align: center; color: white; }
        .register-header h1 { font-size: 28px; margin-bottom: 10px; }
        .register-body { padding: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-control { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 14px; transition: all 0.3s; }
        .form-control:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        .btn-register { width: 100%; padding: 14px; background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; border-radius: 10px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-register:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(102,126,234,0.4); }
        .alert-error { padding: 12px; border-radius: 8px; margin-bottom: 20px; background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-success { padding: 12px; border-radius: 8px; margin-bottom: 20px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .login-link { text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee; }
        .login-link a { color: #667eea; text-decoration: none; }
        .back-home { text-align: center; margin-top: 20px; }
        .back-home a { color: #999; text-decoration: none; }
        .password-strength { margin-top: 5px; font-size: 12px; }
        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header"><h1>Create Account</h1><p>Join CyberSafe to stay protected</p></div>
        <div class="register-body">
            <?php if($error): ?><div class="alert-error"><?php echo $error; ?></div><?php endif; ?>
            <?php if($success): ?><div class="alert-success"><?php echo $success; ?></div><?php endif; ?>
            <form method="POST" id="registerForm">
                <div class="form-group"><label>Full Name</label><input type="text" name="full_name" class="form-control" required></div>
                <div class="form-group"><label>Username</label><input type="text" name="username" class="form-control" required></div>
                <div class="form-group"><label>Email Address</label><input type="email" name="email" class="form-control" required></div>
                <div class="form-group"><label>Phone Number</label><input type="tel" name="phone" class="form-control"></div>
                <div class="form-group"><label>Password</label><input type="password" name="password" id="password" class="form-control" required><div class="password-strength" id="passwordStrength"></div></div>
                <div class="form-group"><label>Confirm Password</label><input type="password" name="confirm_password" class="form-control" required></div>
                <button type="submit" class="btn-register">Create Account</button>
            </form>
            <div class="login-link">Already have an account? <a href="login.php">Login here</a></div>
            <div class="back-home"><a href="index.php">← Back to Home</a></div>
        </div>
    </div>
    <script>
        const password = document.getElementById('password');
        const strengthDiv = document.getElementById('passwordStrength');
        password.addEventListener('input', function() {
            const val = this.value;
            let strength = 0;
            if(val.length >= 6) strength++;
            if(val.match(/[a-z]/)) strength++;
            if(val.match(/[A-Z]/)) strength++;
            if(val.match(/[0-9]/)) strength++;
            if(val.match(/[^a-zA-Z0-9]/)) strength++;
            if(val.length === 0) { strengthDiv.innerHTML = ''; return; }
            if(strength <= 2) { strengthDiv.innerHTML = 'Weak password'; strengthDiv.className = 'password-strength strength-weak'; }
            else if(strength <= 4) { strengthDiv.innerHTML = 'Medium password'; strengthDiv.className = 'password-strength strength-medium'; }
            else { strengthDiv.innerHTML = 'Strong password!'; strengthDiv.className = 'password-strength strength-strong'; }
        });
    </script>
</body>
</html>