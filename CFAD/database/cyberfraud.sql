-- ==============================================
-- CYBER FRAUD AWARENESS SYSTEM DATABASE
-- ==============================================

-- Create Database
CREATE DATABASE IF NOT EXISTS cyber_fraud_db;
USE cyber_fraud_db;

-- Table: users
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    profile_image VARCHAR(255) DEFAULT 'default-avatar.png',
    role ENUM('user', 'admin') DEFAULT 'user',
    status ENUM('active', 'inactive', 'banned') DEFAULT 'active',
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(100),
    reset_token VARCHAR(100),
    reset_expires DATETIME,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table: fraud_reports
CREATE TABLE fraud_reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    report_number VARCHAR(20) UNIQUE,
    fraud_type VARCHAR(50) NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    incident_date DATE,
    amount_lost DECIMAL(12,2),
    currency VARCHAR(3) DEFAULT 'USD',
    scammer_name VARCHAR(100),
    scammer_email VARCHAR(100),
    scammer_phone VARCHAR(20),
    scammer_website VARCHAR(255),
    payment_method VARCHAR(50),
    transaction_id VARCHAR(100),
    status ENUM('pending', 'investigating', 'resolved', 'dismissed') DEFAULT 'pending',
    priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    resolution_notes TEXT,
    resolved_at DATETIME,
    reported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Table: alerts
CREATE TABLE alerts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    alert_type ENUM('warning', 'danger', 'info', 'success') DEFAULT 'info',
    severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    prevention_tips TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    expires_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: quiz_questions
CREATE TABLE quiz_questions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    question TEXT NOT NULL,
    option_a VARCHAR(255) NOT NULL,
    option_b VARCHAR(255) NOT NULL,
    option_c VARCHAR(255) NOT NULL,
    option_d VARCHAR(255) NOT NULL,
    correct_answer CHAR(1) NOT NULL,
    explanation TEXT,
    category VARCHAR(50),
    difficulty ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
    points INT DEFAULT 10,
    is_active BOOLEAN DEFAULT TRUE
);

-- Table: quiz_attempts
CREATE TABLE quiz_attempts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    score INT NOT NULL,
    total_questions INT NOT NULL,
    percentage DECIMAL(5,2),
    correct_answers INT,
    wrong_answers INT,
    completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Table: scam_checker_logs
CREATE TABLE scam_checker_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    check_type ENUM('url', 'email', 'phone') NOT NULL,
    checked_value VARCHAR(500) NOT NULL,
    is_scam BOOLEAN DEFAULT FALSE,
    risk_score INT DEFAULT 0,
    risk_level ENUM('safe', 'low', 'medium', 'high') DEFAULT 'safe',
    reason TEXT,
    checked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert Admin User (password: Admin@123)
INSERT INTO users (username, email, password, full_name, role, email_verified, status) VALUES
('admin', 'admin@cybersafe.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin', TRUE, 'active');

-- Insert Sample User (password: password123)
INSERT INTO users (username, email, password, full_name, phone, role, email_verified) VALUES
('john_doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Doe', '+1234567890', 'user', TRUE);

-- Insert Sample Quiz Questions
INSERT INTO quiz_questions (question, option_a, option_b, option_c, option_d, correct_answer, explanation, category) VALUES
('What is phishing?', 'A type of computer virus', 'A fraudulent attempt to obtain sensitive information', 'A security software', 'A networking protocol', 'B', 'Phishing is a cyber attack where attackers disguise themselves as legitimate entities.', 'Email Security'),
('Which is a strong password?', '123456', 'password123', 'P@ssw0rd!2024', 'qwerty', 'C', 'A strong password contains uppercase, lowercase, numbers, and special characters.', 'Password Security'),
('What does 2FA stand for?', 'Two Factor Authentication', 'Second File Access', 'Dual Firewall Attack', 'Double Frequency', 'A', '2FA adds an extra layer of security by requiring two different authentication factors.', 'Account Security');

-- Insert Sample Alert
INSERT INTO alerts (title, description, alert_type, severity, prevention_tips, is_active) VALUES
('⚠️ New Phishing Campaign', 'Cybercriminals are sending fake banking emails asking for login details.', 'danger', 'high', 'Never click suspicious links. Always verify sender email address.', 1);