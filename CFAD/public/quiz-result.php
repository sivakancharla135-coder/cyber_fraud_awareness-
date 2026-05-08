<?php
require_once '../config/db.php';
require_once '../config/auth.php';

if(!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

if(!isset($_SESSION['quiz_result'])) {
    header('Location: quiz.php');
    exit();
}

$result = $_SESSION['quiz_result'];
$passed = $result['percentage'] >= 70;
unset($_SESSION['quiz_result']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Result - CyberSafe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .result-card { background: white; border-radius: 20px; padding: 40px; text-align: center; margin-bottom: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .result-icon { font-size: 80px; margin-bottom: 20px; }
        .result-score { font-size: 48px; font-weight: bold; margin: 20px 0; }
        .result-message { font-size: 24px; margin-bottom: 20px; }
        .result-details { display: flex; justify-content: center; gap: 30px; margin: 30px 0; }
        .detail-item { text-align: center; }
        .detail-value { font-size: 28px; font-weight: bold; color: #667eea; }
        .detail-label { color: #666; }
        .btn { display: inline-block; padding: 12px 28px; border-radius: 30px; text-decoration: none; font-weight: 600; margin: 10px; transition: all 0.3s; }
        .btn-primary { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .btn-success { background: linear-gradient(135deg, #28a745, #20c997); color: white; }
        .answers-review { background: white; border-radius: 20px; padding: 30px; margin-top: 20px; }
        .answer-item { padding: 15px; margin-bottom: 15px; border-left: 4px solid; border-radius: 8px; background: #f8f9fa; }
        .answer-correct { border-left-color: #28a745; }
        .answer-wrong { border-left-color: #dc3545; }
        @media (max-width: 768px) { .result-card { padding: 20px; } .result-score { font-size: 36px; } }
    </style>
</head>
<body>
    <?php require_once '../includes/navbar.php'; ?>
    <div class="container">
        <div class="result-card">
            <div class="result-icon"><?php echo $passed ? '🎉' : '📚'; ?></div>
            <div class="result-message"><?php echo $passed ? 'Congratulations!' : 'Keep Learning!'; ?></div>
            <div class="result-score"><?php echo round($result['percentage']); ?>%</div>
            <div class="result-details">
                <div class="detail-item"><div class="detail-value"><?php echo $result['score']; ?>/<?php echo $result['total']; ?></div><div class="detail-label">Correct Answers</div></div>
                <div class="detail-item"><div class="detail-value"><?php echo $result['total'] - $result['score']; ?></div><div class="detail-label">Wrong Answers</div></div>
            </div>
            <?php if($passed): ?>
                <div style="background: #d4edda; padding: 15px; border-radius: 10px; margin: 20px 0;">
                    <p>🏅 You've earned a Certificate of Completion!</p>
                </div>
                <a href="certificate.php" class="btn btn-success">📜 Download Certificate</a>
            <?php else: ?>
                <div style="background: #fff3cd; padding: 15px; border-radius: 10px; margin: 20px 0;">
                    <p>⚠️ You need 70% to pass. Review the material and try again!</p>
                </div>
                <a href="quiz.php" class="btn btn-primary">📝 Try Again</a>
            <?php endif; ?>
            <a href="dashboard.php" class="btn btn-primary">📊 Go to Dashboard</a>
        </div>
        <div class="answers-review">
            <h3 style="margin-bottom: 20px;">📋 Review Your Answers</h3>
            <?php $index = 1; foreach($result['answers'] as $ans): ?>
            <div class="answer-item <?php echo $ans['correct'] ? 'answer-correct' : 'answer-wrong'; ?>">
                <strong>Question <?php echo $index; ?>:</strong> <?php echo htmlspecialchars($ans['explanation'] ?? ''); ?>
                <div style="margin-top: 8px; font-size: 14px;">
                    Your answer: Option <?php echo $ans['user_answer'] ?: 'Not answered'; ?> | 
                    Correct answer: Option <?php echo $ans['correct_answer']; ?>
                </div>
            </div>
            <?php $index++; endforeach; ?>
        </div>
    </div>
    <?php require_once '../includes/footer.php'; ?>
</body>
</html>