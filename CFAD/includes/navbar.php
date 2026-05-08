<nav style="background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%); padding: 15px 0; position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 20px rgba(0,0,0,0.2);">
    <div class="container" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
        <!-- Logo -->
        <a href="index.php" style="display: flex; align-items: center; gap: 10px; text-decoration: none;">
            <div style="background: linear-gradient(135deg, #667eea, #764ba2); width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px;">🛡️</div>
            <div>
                <span style="font-size: 20px; font-weight: bold; color: white;">Cyber<span style="background: linear-gradient(135deg, #667eea, #764ba2); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Safe</span></span>
                <span style="font-size: 10px; color: #888; display: block;">Fraud Awareness</span>
            </div>
        </a>
        
        <!-- Desktop Navigation -->
        <div style="display: flex; gap: 5px; flex-wrap: wrap;">
            <a href="index.php" style="color: #ccc; text-decoration: none; padding: 8px 15px; transition: all 0.3s; border-radius: 8px;">🏠 Home</a>
            <a href="awareness.php" style="color: #ccc; text-decoration: none; padding: 8px 15px; transition: all 0.3s; border-radius: 8px;">📚 Awareness</a>
            <a href="scam-checker.php" style="color: #ccc; text-decoration: none; padding: 8px 15px; transition: all 0.3s; border-radius: 8px;">🔍 Scam Checker</a>
            <a href="alerts.php" style="color: #ccc; text-decoration: none; padding: 8px 15px; transition: all 0.3s; border-radius: 8px;">⚠️ Alerts</a>
            <a href="quiz.php" style="color: #ccc; text-decoration: none; padding: 8px 15px; transition: all 0.3s; border-radius: 8px;">🎯 Quiz</a>
            
            <?php if(isset($_SESSION['user_id'])): ?>
                <div style="position: relative; display: inline-block;">
                    <a href="dashboard.php" style="color: #ccc; text-decoration: none; padding: 8px 15px; transition: all 0.3s; border-radius: 8px;">📊 Dashboard</a>
                </div>
                <a href="profile.php" style="color: #ccc; text-decoration: none; padding: 8px 15px; transition: all 0.3s; border-radius: 8px;">👤 Profile</a>
                <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                    <a href="../admin/dashboard.php" style="color: #ff6b6b; text-decoration: none; padding: 8px 15px; transition: all 0.3s; border-radius: 8px;">🔧 Admin</a>
                <?php endif; ?>
                <div style="display: inline-block; margin-left: 10px;">
                    <a href="logout.php" style="background: linear-gradient(135deg, #dc3545, #c82333); color: white; text-decoration: none; padding: 8px 20px; border-radius: 8px; transition: all 0.3s;">🚪 Logout</a>
                </div>
            <?php else: ?>
                <a href="login.php" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white; text-decoration: none; padding: 8px 20px; border-radius: 8px;">🔐 Login</a>
                <a href="register.php" style="border: 1px solid #667eea; color: #667eea; text-decoration: none; padding: 8px 20px; border-radius: 8px;">📝 Register</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<?php if(isset($_SESSION['user_id'])): ?>
<script>
// Update notification count periodically
function updateNotifications() {
    fetch('ajax-notifications.php')
        .then(response => response.json())
        .then(data => {
            const badge = document.getElementById('notification-badge');
            if (badge && data.count > 0) {
                badge.style.display = 'inline';
                badge.textContent = data.count;
            } else if (badge) {
                badge.style.display = 'none';
            }
        });
}
setInterval(updateNotifications, 30000);
</script>
<?php endif; ?>