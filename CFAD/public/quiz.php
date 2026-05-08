<?php
require_once '../config/db.php';
require_once '../config/auth.php';

if(!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$questions = $pdo->query("SELECT * FROM quiz_questions WHERE is_active = 1 ORDER BY RAND() LIMIT 10")->fetchAll();

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_quiz'])) {
    $score = 0;
    $total = count($questions);
    $answers = [];
    
    foreach($questions as $q) {
        $user_answer = $_POST['q' . $q['id']] ?? '';
        $correct = $user_answer == $q['correct_answer'];
        if($correct) $score++;
        $answers[] = ['id' => $q['id'], 'user_answer' => $user_answer, 'correct' => $correct, 'correct_answer' => $q['correct_answer'], 'explanation' => $q['explanation']];
    }
    
    $percentage = ($score / $total) * 100;
    
    $stmt = $pdo->prepare("INSERT INTO quiz_attempts (user_id, score, total_questions, percentage, correct_answers, wrong_answers) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $score, $total, $percentage, $score, $total - $score]);
    
    $_SESSION['quiz_result'] = ['score' => $score, 'total' => $total, 'percentage' => $percentage, 'answers' => $answers];
    header('Location: quiz-result.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cyber Security Quiz - CyberSafe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; padding: 20px; }
        .quiz-header { background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 20px; padding: 30px; text-align: center; color: white; margin-bottom: 30px; }
        .quiz-header h1 { font-size: 32px; margin-bottom: 10px; }
        .quiz-info { display: flex; justify-content: center; gap: 30px; margin-top: 15px; }
        .quiz-info span { background: rgba(255,255,255,0.2); padding: 5px 15px; border-radius: 20px; }
        .question-card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .question-number { color: #667eea; font-weight: bold; margin-bottom: 15px; }
        .question-text { font-size: 18px; color: #333; margin-bottom: 20px; }
        .options { display: grid; gap: 12px; }
        .option { display: flex; align-items: center; gap: 12px; padding: 12px; border: 2px solid #e0e0e0; border-radius: 10px; cursor: pointer; transition: all 0.3s; }
        .option:hover { border-color: #667eea; background: #f8f9ff; }
        .option input[type="radio"] { width: 20px; height: 20px; cursor: pointer; }
        .option label { cursor: pointer; flex: 1; }
        .btn-submit { width: 100%; padding: 15px; background: linear-gradient(135deg, #28a745, #20c997); color: white; border: none; border-radius: 10px; font-size: 18px; font-weight: bold; cursor: pointer; transition: all 0.3s; margin-top: 20px; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(40,167,69,0.4); }
        .progress-bar { background: #e0e0e0; border-radius: 10px; height: 8px; margin-bottom: 20px; }
        .progress-fill { background: linear-gradient(90deg, #667eea, #764ba2); border-radius: 10px; height: 100%; width: 0%; transition: width 0.3s; }
        @media (max-width: 768px) { .container { padding: 15px; } .quiz-header { padding: 20px; } }
    </style>
</head>
<body>
    <?php require_once '../includes/navbar.php'; ?>
    <div class="container">
        <div class="quiz-header">
            <h1>📝 Cybersecurity Awareness Quiz</h1>
            <p>Test your knowledge and earn a certificate</p>
            <div class="quiz-info">
                <span>📋 <?php echo count($questions); ?> Questions</span>
                <span>⏱️ No Time Limit</span>
                <span>🏆 Pass: 70%</span>
            </div>
        </div>
        <div class="progress-bar"><div class="progress-fill" id="progressFill"></div></div>
        <form method="POST" id="quizForm">
            <?php $index = 1; foreach($questions as $q): ?>
            <div class="question-card" data-qid="<?php echo $q['id']; ?>">
                <div class="question-number">Question <?php echo $index; ?> of <?php echo count($questions); ?></div>
                <div class="question-text"><?php echo htmlspecialchars($q['question']); ?></div>
                <div class="options">
                    <label class="option"><input type="radio" name="q<?php echo $q['id']; ?>" value="A"> <span><?php echo htmlspecialchars($q['option_a']); ?></span></label>
                    <label class="option"><input type="radio" name="q<?php echo $q['id']; ?>" value="B"> <span><?php echo htmlspecialchars($q['option_b']); ?></span></label>
                    <label class="option"><input type="radio" name="q<?php echo $q['id']; ?>" value="C"> <span><?php echo htmlspecialchars($q['option_c']); ?></span></label>
                    <label class="option"><input type="radio" name="q<?php echo $q['id']; ?>" value="D"> <span><?php echo htmlspecialchars($q['option_d']); ?></span></label>
                </div>
            </div>
            <?php $index++; endforeach; ?>
            <button type="submit" name="submit_quiz" class="btn-submit">✅ Submit Quiz</button>
        </form>
    </div>
    <script>
        const radios = document.querySelectorAll('input[type="radio"]');
        const progressFill = document.getElementById('progressFill');
        function updateProgress() {
            const total = <?php echo count($questions); ?>;
            let answered = 0;
            for(let i = 1; i <= total; i++) {
                const checked = document.querySelector(`input[name="q${i}"]:checked`);
                if(checked) answered++;
            }
            const percent = (answered / total) * 100;
            progressFill.style.width = percent + '%';
        }
        radios.forEach(radio => radio.addEventListener('change', updateProgress));
        updateProgress();
    </script>
    <?php require_once '../includes/footer.php'; ?>
</body>
</html>