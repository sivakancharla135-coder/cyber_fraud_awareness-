<?php
// ==============================================
// AUTHENTICATION SYSTEM
// ==============================================

require_once __DIR__ . '/db.php';

class Auth {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function register($username, $email, $password, $full_name, $phone = null) {
        if (empty($username) || empty($email) || empty($password) || empty($full_name)) {
            return ['success' => false, 'message' => 'All fields are required'];
        }
        
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $stmt->execute([$email, $username]);
        if ($stmt->rowCount() > 0) {
            return ['success' => false, 'message' => 'Email or username already exists'];
        }
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $verification_token = bin2hex(random_bytes(32));
        
        $stmt = $this->pdo->prepare("
            INSERT INTO users (username, email, password, full_name, phone, verification_token) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$username, $email, $hashed_password, $full_name, $phone, $verification_token])) {
            return ['success' => true, 'message' => 'Registration successful! Please login.'];
        }
        
        return ['success' => false, 'message' => 'Registration failed. Please try again.'];
    }
    
    public function login($email, $password, $remember = false) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM users 
            WHERE email = ? AND status = 'active'
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['logged_in'] = true;
            
            $update = $this->pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $update->execute([$user['id']]);
            
            return ['success' => true, 'user' => $user];
        }
        
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    public function isAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }
    
    public function logout() {
        session_destroy();
        return true;
    }
    
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    }
    
    public function getUserStats($user_id) {
        $stats = [];
        
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM fraud_reports WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stats['total_reports'] = $stmt->fetch()['total'];
        
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as pending FROM fraud_reports WHERE user_id = ? AND status = 'pending'");
        $stmt->execute([$user_id]);
        $stats['pending_reports'] = $stmt->fetch()['pending'];
        
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as resolved FROM fraud_reports WHERE user_id = ? AND status = 'resolved'");
        $stmt->execute([$user_id]);
        $stats['resolved_reports'] = $stmt->fetch()['resolved'];
        
        $stmt = $this->pdo->prepare("SELECT SUM(amount_lost) as total_loss FROM fraud_reports WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stats['total_loss'] = $stmt->fetch()['total_loss'] ?? 0;
        
        $stmt = $this->pdo->prepare("SELECT AVG(percentage) as avg_score FROM quiz_attempts WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stats['avg_quiz_score'] = round($stmt->fetch()['avg_score'] ?? 0);
        
        return $stats;
    }
}

$auth = new Auth($pdo);
?>