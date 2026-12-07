<?php
require_once 'includes/functions.php';
require_login();

$quizId = (int)($_GET['id'] ?? 0);
$quiz = db_one('SELECT q.*, m.title material_title, m.description material_description FROM quizzes q JOIN materials m ON m.id=q.material_id WHERE q.id=?', [$quizId]);
if (!$quiz) redirect('explore.php');
$questions = db_all('SELECT * FROM quiz_questions WHERE quiz_id=? ORDER BY id', [$quizId]);
if (!$questions) {
    flash('error', 'Quiz untuk materi ini belum tersedia.');
    redirect('learn.php?id='.(int)$quiz['material_id']);
}
$last = db_one('SELECT * FROM quiz_attempts WHERE quiz_id=? AND user_id=? ORDER BY id DESC LIMIT 1', [$quizId, user()['id']]);
$error = null;
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf();
        $answers = $_POST['answer'] ?? [];
        $correct = 0;
        foreach ($questions as $question) {
            $answer = strtoupper(trim((string)($answers[$question['id']] ?? '')));
            if ($answer !== '' && $answer === strtoupper($question['correct_answer'])) $correct++;
        }
        $score = (int)round(($correct / count($questions)) * 100);
        $passed = $score >= (int)$quiz['passing_score'] ? 1 : 0;
        db_exec('INSERT INTO quiz_attempts(quiz_id,user_id,score,correct_answers,total_questions,passed,attempted_at) VALUES(?,?,?,?,?,?,NOW())', [$quizId,user()['id'],$score,$correct,count($questions),$passed]);
        $materialQuizProgress = db_one('SELECT COUNT(*) quiz_count,SUM(CASE WHEN EXISTS (SELECT 1 FROM quiz_attempts qa WHERE qa.quiz_id=q.id AND qa.user_id=? AND qa.passed=1) THEN 1 ELSE 0 END) passed_quiz_count FROM quizzes q WHERE q.material_id=? AND EXISTS (SELECT 1 FROM quiz_questions qq WHERE qq.quiz_id=q.id)', [user()['id'],$quiz['material_id']]);
        $progressPercent = (int)$materialQuizProgress['quiz_count']
            ? (int)round((int)$materialQuizProgress['passed_quiz_count'] / (int)$materialQuizProgress['quiz_count'] * 100)
            : 0;
        $completedAt = $progressPercent === 100 ? date('Y-m-d H:i:s') : null;
        db_exec('INSERT INTO progress(user_id,material_id,percent,completed_at) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE percent=VALUES(percent),completed_at=VALUES(completed_at)', [user()['id'],$quiz['material_id'],$progressPercent,$completedAt]);
        if ($passed && $progressPercent === 100) {
            notify((int)user()['id'], 'Materi selesai', 'Kamu lulus quiz "'.$quiz['material_title'].'".', 'success');
        }
        if ($passed) {
            sync_user_achievements((int)user()['id']);
        }
        $result = ['score'=>$score,'passed'=>$passed,'correct'=>$correct,'total'=>count($questions)];
        $last = db_one('SELECT * FROM quiz_attempts WHERE quiz_id=? AND user_id=? ORDER BY id DESC LIMIT 1', [$quizId, user()['id']]);
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
$page_title = 'Quiz — '.$quiz['material_title'];
include 'includes/header.php'; ?>
<div class="page-head">
    <div>
        <a class="back-link" href="learn.php?id=<?= (int)$quiz['material_id'] ?>">← Kembali ke materi</a>
        <span class="eyebrow">QUIZ MATERI</span>
        <h1><?= e($quiz['title']) ?></h1>
        <p class="muted"><?= e($quiz['material_title']) ?> · Nilai lulus <?= (int)$quiz['passing_score'] ?></p>
    </div>
</div>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<?php if ($result): ?>
<section class="panel quiz-result <?= $result['passed'] ? 'passed' : 'failed' ?>">
    <span class="eyebrow"><?= $result['passed'] ? 'LULUS' : 'BELUM LULUS' ?></span>
    <h2>Nilai kamu: <?= $result['score'] ?></h2>
    <p><?= $result['correct'] ?> dari <?= $result['total'] ?> jawaban benar.</p>
    <?php if ($result['passed']): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                setTimeout(function() {
                    if (window.celebrateFireworks) window.celebrateFireworks();
                }, 400);
            });
        </script>
        <p class="muted">Materi ini sekarang tercatat <strong>100% selesai</strong>.</p>
        <a class="btn btn-primary" href="progress.php">Lihat progress</a>
    <?php else: ?>
        <p class="muted">Kamu belum mencapai nilai minimal. Silakan pelajari materi lagi lalu coba kembali.</p>
        <a class="btn btn-primary" href="learn.php?id=<?= (int)$quiz['material_id'] ?>">Kembali belajar</a>
    <?php endif; ?>
</section>
<?php endif; ?>
<section class="panel quiz-panel">
    <div class="panel-head"><div><span class="eyebrow">SOAL</span><h2><?= count($questions) ?> pertanyaan</h2></div></div>
    <form method="post">
        <?= csrf_field() ?>
        <?php foreach ($questions as $i => $q): ?>
        <div class="quiz-question">
            <b><?= $i+1 ?>. <?= e($q['question']) ?></b>
            <?php foreach (['A','B','C','D'] as $letter): ?>
            <label class="quiz-option"><input type="radio" name="answer[<?= (int)$q['id'] ?>]" value="<?= $letter ?>" required> <span><strong><?= $letter ?>.</strong> <?= e($q['option_'.strtolower($letter)]) ?></span></label>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        <button class="btn btn-primary btn-block" type="submit">Kirim Jawaban <i class="fa-solid fa-check"></i></button>
    </form>
</section>
<?php include 'includes/footer.php'; ?>
