<?php
// ==============================================
// HELPER FUNCTIONS
// ==============================================

function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function getFraudTypes() {
    return [
        'phishing' => 'Phishing Attack',
        'identity_theft' => 'Identity Theft',
        'online_shopping' => 'Online Shopping Fraud',
        'investment' => 'Investment Scam',
        'lottery' => 'Lottery Scam',
        'tech_support' => 'Tech Support Scam',
        'romance' => 'Romance Scam',
        'ransomware' => 'Ransomware Attack',
        'credit_card' => 'Credit Card Fraud',
        'banking' => 'Banking Fraud',
        'other' => 'Other'
    ];
}

function getStatusBadge($status) {
    $badges = [
        'pending' => '<span style="background:#ffc107; color:#000; padding:5px 12px; border-radius:20px; font-size:12px;">📋 Pending</span>',
        'investigating' => '<span style="background:#17a2b8; color:#fff; padding:5px 12px; border-radius:20px; font-size:12px;">🔍 Investigating</span>',
        'resolved' => '<span style="background:#28a745; color:#fff; padding:5px 12px; border-radius:20px; font-size:12px;">✅ Resolved</span>',
        'dismissed' => '<span style="background:#6c757d; color:#fff; padding:5px 12px; border-radius:20px; font-size:12px;">❌ Dismissed</span>'
    ];
    return $badges[$status] ?? $badges['pending'];
}

function getPriorityBadge($priority) {
    $badges = [
        'low' => '<span style="background:#28a745; color:#fff; padding:5px 12px; border-radius:20px; font-size:12px;">🟢 Low</span>',
        'medium' => '<span style="background:#ffc107; color:#000; padding:5px 12px; border-radius:20px; font-size:12px;">🟡 Medium</span>',
        'high' => '<span style="background:#fd7e14; color:#fff; padding:5px 12px; border-radius:20px; font-size:12px;">🟠 High</span>',
        'critical' => '<span style="background:#dc3545; color:#fff; padding:5px 12px; border-radius:20px; font-size:12px;">🔴 Critical</span>'
    ];
    return $badges[$priority] ?? $badges['medium'];
}

function formatCurrency($amount, $currency = 'USD') {
    if (!$amount) return 'N/A';
    $symbols = ['USD' => '$', 'EUR' => '€', 'GBP' => '£', 'INR' => '₹'];
    $symbol = $symbols[$currency] ?? '$';
    return $symbol . number_format($amount, 2);
}

function timeAgo($timestamp) {
    $time_ago = strtotime($timestamp);
    $current_time = time();
    $time_difference = $current_time - $time_ago;
    $seconds = $time_difference;
    
    $minutes = round($seconds / 60);
    $hours = round($seconds / 3600);
    $days = round($seconds / 86400);
    $weeks = round($seconds / 604800);
    $months = round($seconds / 2629440);
    $years = round($seconds / 31553280);
    
    if ($seconds <= 60) {
        return "Just Now";
    } else if ($minutes <= 60) {
        return ($minutes == 1) ? "1 minute ago" : "$minutes minutes ago";
    } else if ($hours <= 24) {
        return ($hours == 1) ? "1 hour ago" : "$hours hours ago";
    } else if ($days <= 7) {
        return ($days == 1) ? "yesterday" : "$days days ago";
    } else if ($weeks <= 4.3) {
        return ($weeks == 1) ? "1 week ago" : "$weeks weeks ago";
    } else if ($months <= 12) {
        return ($months == 1) ? "1 month ago" : "$months months ago";
    } else {
        return ($years == 1) ? "1 year ago" : "$years years ago";
    }
}

function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}
?>