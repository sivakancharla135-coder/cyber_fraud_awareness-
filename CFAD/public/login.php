<?php
require_once '../config/db.php';
require_once '../config/auth.php';

if($auth->isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    $result = $auth->login($email, $password, $remember);
    if($result['success']) {
        header('Location: dashboard.php');
        exit();
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CyberSafe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .login-container { background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); width: 100%; max-width: 450px; overflow: hidden; animation: fadeIn 0.5s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
        .login-header { background: linear-gradient(135deg, #667eea, #764ba2); padding: 30px; text-align: center; color: white; }
        .login-header h1 { font-size: 28px; margin-bottom: 10px; }
        .login-body { padding: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-control { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 14px; transition: all 0.3s; }
        .form-control:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        .checkbox { display: flex; align-items: center; gap: 10px; }
        .btn-login { width: 100%; padding: 14px; background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; border-radius: 10px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(102,126,234,0.4); }
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 20px; background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .links { text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee; }
        .links a { color: #667eea; text-decoration: none; margin: 0 10px; }
        .back-home { text-align: center; margin-top: 20px; }
        .back-home a { color: #999; text-decoration: none; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header"><h1>Welcome Back</h1><p>Login to your CyberSafe account</p></div>
        <div class="login-body">
            <?php if($error): ?><div class="alert"><?php echo $error; ?></div><?php endif; ?>
            <form method="POST">
                <div class="form-group"><label>Email Address</label><input type="email" name="email" class="form-control" required placeholder="Enter your email"></div>
                <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" required placeholder="Enter your password"></div>
                <div class="form-group checkbox"><input type="checkbox" name="remember" id="remember"><label for="remember" style="margin:0;">Remember me</label></div>
                <button type="submit" class="btn-login">Login</button>
            </form>
            <div class="links"><a href="forgot-password.php">Forgot Password?</a><span>|</span><a href="register.php">Create Account</a></div>
            <div class="back-home"><a href="index.php">← Back to Home</a></div>
        </div>
    </div>
</body>
</html>