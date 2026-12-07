<?php
require_once 'includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$m = db_one('SELECT m.*,c.name category,c.icon FROM materials m JOIN skill_categories c ON c.id=m.category_id WHERE m.id=?', [$id]);
if (!$m) redirect('explore.php');
$page_title = $m['title'];
$me = user();
ensure_material_comments_schema();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_comment') {
    verify_csrf();
    $comment = trim($_POST['comment'] ?? '');
    if ($comment === '') {
        flash('error', 'Komentar diskusi tidak boleh kosong.');
    } else {
        db_exec('INSERT INTO material_comments(material_id, user_id, comment) VALUES(?,?,?)', [$id, (int)$me['id'], $comment]);
        flash('success', 'Pertanyaan / diskusi berhasil dikirim.');
    }
    redirect('learn.php?id=' . $id . '#diskusi');
}
$comments = db_all(
    'SELECT mc.*, u.name AS author_name, u.role AS author_role, COALESCE(u.avatar, u.photo) AS author_avatar FROM material_comments mc JOIN users u ON u.id=mc.user_id WHERE mc.material_id=? ORDER BY mc.created_at DESC LIMIT 30',
    [$id]
);
$quizzes = db_all('SELECT q.*,(SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id=q.id) question_count,(SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id=q.id AND qa.user_id=? AND qa.passed=1) passed_attempts,(SELECT qa.score FROM quiz_attempts qa WHERE qa.quiz_id=q.id AND qa.user_id=? ORDER BY qa.id DESC LIMIT 1) last_score FROM quizzes q WHERE q.material_id=? ORDER BY q.id', [$me['id'],$me['id'],$id]);
$quizCount = 0;
$passedQuizCount = 0;
foreach ($quizzes as $quiz) {
    if ((int)$quiz['question_count'] === 0) continue;
    $quizCount++;
    if ((int)$quiz['passed_attempts'] > 0) $passedQuizCount++;
}
$percent = $quizCount ? (int)round($passedQuizCount / $quizCount * 100) : 0;
include 'includes/header.php'; ?>
<div class="learn-layout">
    <section class="learn-main">
        <a class="back-link" href="explore.php">← Kembali ke eksplorasi</a>
        <div class="learn-hero">
            <div class="learn-icon"><i class="fa-solid <?= e($m['icon']) ?>"></i></div>
            <span class="pill"><?= e($m['level']) ?></span>
            <h1><?= e($m['title']) ?></h1>
            <p><?= e($m['description']) ?></p>
        </div>
        <div class="panel lesson">
            <span class="eyebrow">MATERI</span>
            <h2>Pelajari materi terlebih dahulu</h2>
            <p>Pelajari konsep, praktikkan, lalu selesaikan quiz. Progress tidak bisa diubah secara manual.</p>
            <div class="lesson-points">
                <div><i class="fa-solid fa-circle-check"></i><span>Buat catatan singkat tentang konsep utama.</span></div>
                <div><i class="fa-solid fa-circle-check"></i><span>Praktikkan dengan mini project sederhana.</span></div>
                <div><i class="fa-solid fa-circle-check"></i><span>Kerjakan quiz untuk membuka status selesai.</span></div>
            </div>
        </div>
        <section class="panel quiz-list-panel">
            <div class="panel-head"><div><span class="eyebrow">PILIH QUIZ</span><h2>Quiz untuk materi ini</h2><small><?= $quizCount ?> quiz siap dikerjakan</small></div></div>
            <?php if (!$quizzes): ?>
                <div class="empty-state">Quiz untuk materi ini belum dibuat oleh admin.</div>
            <?php else: ?>
                <div class="quiz-choice-list">
                    <?php foreach ($quizzes as $index => $quiz): ?>
                        <?php $hasQuestions = (int)$quiz['question_count'] > 0; $passed = (int)$quiz['passed_attempts'] > 0; ?>
                        <article class="quiz-choice <?= $passed ? 'is-passed' : '' ?> <?= !$hasQuestions ? 'is-unavailable' : '' ?>">
                            <span class="quiz-choice-number"><?= $index + 1 ?></span>
                            <div class="quiz-choice-info">
                                <div class="quiz-choice-title"><h3><?= e($quiz['title']) ?></h3><span class="quiz-status <?= $passed ? 'is-passed' : '' ?>"><?= !$hasQuestions ? 'Belum siap' : ($passed ? 'Lulus' : ($quiz['last_score'] !== null ? 'Belum lulus' : 'Belum dikerjakan')) ?></span></div>
                                <small><?= (int)$quiz['question_count'] ?> soal · Nilai lulus <?= (int)$quiz['passing_score'] ?><?= $quiz['last_score'] !== null ? ' · Percobaan terakhir '.(int)$quiz['last_score'] : '' ?></small>
                            </div>
                            <?php if ($hasQuestions): ?>
                                <a class="btn <?= $passed ? 'btn-outline' : 'btn-primary' ?>" href="quiz.php?id=<?= (int)$quiz['id'] ?>"><?= $passed ? 'Ulangi quiz' : 'Kerjakan quiz' ?></a>
                            <?php else: ?>
                                <span class="quiz-unavailable-label">Menunggu soal</span>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        <section class="panel" id="diskusi" style="margin-top:20px;">
            <div class="yk-panel-head">
                <div>
                    <span class="eyebrow">TANYA JAWAB</span>
                    <h2>Diskusi Materi (<?= count($comments) ?>)</h2>
                </div>
            </div>
            <form method="post" style="margin-bottom:18px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_comment">
                <textarea name="comment" rows="3" required placeholder="Tulis pertanyaan atau tips seputar materi ini..." style="width:100%;margin-bottom:10px;"></textarea>
                <button class="btn btn-primary btn-sm" type="submit"><i class="fa-regular fa-paper-plane"></i> Kirim Diskusi</button>
            </form>
            <?php if (empty($comments)): ?>
                <div class="empty-state">Belum ada diskusi. Jadilah yang pertama bertanya!</div>
            <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:12px;">
                    <?php foreach ($comments as $cm): ?>
                        <article class="learn-discussion-item">
                            <div class="learn-discussion-head">
                                <b><?= e($cm['author_name']) ?> <?= $cm['author_role'] === 'admin' ? '<span class="pill purple" style="font-size:10px;">Mentor/Admin</span>' : '' ?></b>
                                <small class="muted"><?= e(fmt_date($cm['created_at'])) ?></small>
                            </div>
                            <p style="margin:0;"><?= nl2br(e($cm['comment'])) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </section>
    <aside class="learn-side panel">
        <span class="eyebrow">YOUR STATUS</span>
        <div class="big-score"><?= $percent ?><span>%</span></div>
        <div class="bar"><i style="width:<?= $percent ?>%"></i></div>
        <p><?= $percent >= 100 ? 'Semua quiz materi ini lulus. Hebat!' : ($quizCount ? $passedQuizCount.' dari '.$quizCount.' quiz lulus.' : 'Belum ada quiz yang siap dikerjakan.') ?></p>
        <a class="btn btn-outline btn-block" href="works.php?upload=1">Buat karya dari skill ini</a>
    </aside>
</div>
<?php include 'includes/footer.php'; ?>
