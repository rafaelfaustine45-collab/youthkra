<?php
require_once 'includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$c = db_one('SELECT * FROM challenges WHERE id=?', [$id]);
if (!$c) {
    redirect('explore.php');
}

$submitted = db_one(
    'SELECT * FROM challenge_submissions WHERE challenge_id=? AND user_id=?',
    [$id, user()['id']]
);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
if (!$submitted) {
        db_exec(
            'INSERT INTO challenge_submissions(challenge_id, user_id, status) VALUES(?,?,\'submitted\')',
            [$id, user()['id']]
        );
flash('success', 'Submission challenge tercatat.');
}

    redirect('challenge.php?id=' . $id);
}

$page_title = $c['title'];
include 'includes/header.php'; ?>
<div class="single-page">
    
    <a class="back-link" href="explore.php">← Kembali</a>

    
    <section class="challenge-hero panel">
        <div class="challenge-mark">
            
            <i class="fa-solid fa-trophy"></i>
        
        </div>
        

        <span class="eyebrow">CHALLENGE #<?= str_pad($id, 2, '0', STR_PAD_LEFT) ?></span>
        
        <h1>
            <?= e($c['title']) ?>
        </h1>
        <p>
            <?= e($c['description']) ?>
        </p>
        <div class="challenge-info">
            
            <span><b>Deadline</b><?= !empty($c['deadline']) ? e(fmt_date($c['deadline'])) : 'Fleksibel' ?></span>
            <span><b>Reward</b><?= e(!empty($c['reward']) ? $c['reward'] : ('+' . (int)($c['points'] ?? 100) . ' XP')) ?></span>
        
        </div>
<?php
if ($submitted): ?>
<div class="alert success">
    Kamu sudah submit challenge ini.
</div>
<?php
else: ?>
<form method="post">
    
                <?= csrf_field() ?>
                
    <button class="btn btn-dark btn-lg">
        
                    Ikut challenge <i class="fa-solid fa-arrow-right"></i>
                
    </button>
</form>
<?php
endif; ?>
</section>
</div>
<?php
include 'includes/footer.php'; ?>
