<?php
require_once 'includes/functions.php';
require_login();
$me = user();
$task = db_one('SELECT * FROM final_project_tasks WHERE is_active=1 ORDER BY id DESC LIMIT 1');
if (!$task) { flash('error','Tugas akhir belum tersedia.'); redirect('progress.php'); }
$materialsTotal = (int)db_one('SELECT COUNT(*) c FROM materials')['c'];
$materialsDone = (int)db_one('SELECT COUNT(DISTINCT q.material_id) c FROM quizzes q JOIN quiz_attempts qa ON qa.quiz_id=q.id WHERE qa.user_id=? AND qa.passed=1', [$me['id']])['c'];
$submission = db_one('SELECT * FROM final_project_submissions WHERE task_id=? AND user_id=? ORDER BY id DESC LIMIT 1', [$task['id'],$me['id']]);
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf();
        if ($materialsDone < $materialsTotal) throw new RuntimeException('Selesaikan semua quiz materi terlebih dahulu.');
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $github = trim($_POST['github_url'] ?? '');
        $demo = trim($_POST['demo_url'] ?? '');
        if ($title === '' || $description === '') throw new RuntimeException('Judul dan deskripsi project wajib diisi.');
        if ($github !== '' && !filter_var($github,FILTER_VALIDATE_URL)) throw new RuntimeException('Link GitHub tidak valid.');
        if ($demo !== '' && !filter_var($demo,FILTER_VALIDATE_URL)) throw new RuntimeException('Link demo tidak valid.');
        $file = upload_project_file('project_file');
        if (!$file && !$submission) throw new RuntimeException('Upload file project wajib diisi.');
        if ($submission && $submission['status'] === 'graded') throw new RuntimeException('Submission yang sudah dinilai tidak dapat dikirim ulang.');
        if ($submission && $file) { /* keep old file for history; latest row is updated below */ }
        if ($submission) {
            db_exec('UPDATE final_project_submissions SET title=?,description=?,github_url=?,demo_url=?,project_file=COALESCE(?,project_file),status="submitted",score=NULL,admin_feedback=NULL,submitted_at=NOW(),graded_at=NULL WHERE id=?', [$title,$description,$github,$demo,$file,$submission['id']]);
        } else {
            db_exec('INSERT INTO final_project_submissions(task_id,user_id,title,description,github_url,demo_url,project_file,status,submitted_at) VALUES(?,?,?,?,?,?,?,?,NOW())', [$task['id'],$me['id'],$title,$description,$github,$demo,$file,'submitted']);
        }
        notify((int)$me['id'],'Tugas akhir terkirim','Project kamu sudah dikirim dan menunggu penilaian admin.','success');
        flash('success','Tugas akhir berhasil dikirim.');
        redirect('final-project.php');
    } catch (Throwable $e) { $error = $e->getMessage(); }
}
$page_title='Tugas Akhir'; include 'includes/header.php'; ?>
<div class="final-project-page">
<div class="page-head"><div><span class="eyebrow">FINAL PROJECT</span><h1><?= e($task['title']) ?></h1><p class="muted">Tugas akhir nyata sebagai bukti seluruh proses belajar.</p></div></div>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<section class="panel final-task"><div class="task-status"><span class="pill <?= $materialsDone >= $materialsTotal ? 'accent' : '' ?>">Materi <?= $materialsDone ?>/<?= $materialsTotal ?> selesai</span><?php if ($submission): ?><span class="pill"><?= e(strtoupper($submission['status'])) ?></span><?php endif; ?></div><h2>Instruksi</h2><p><?= nl2br(e($task['description'])) ?></p><?php if ($task['requirements']): ?><h3>Ketentuan</h3><p><?= nl2br(e($task['requirements'])) ?></p><?php endif; ?></section>
<?php if ($materialsDone >= $materialsTotal): ?>
<section class="panel">
    <div class="panel-head"><div><span class="eyebrow">SUBMISSION</span><h2><?= $submission ? ($submission['status'] === 'graded' ? 'Status Project' : 'Perbarui project') : 'Kirim project' ?></h2></div></div>
    <?php if ($submission && $submission['score'] !== null): ?>
        <div class="quiz-result passed">
            <h2>Nilai admin: <?= (int)$submission['score'] ?></h2>
            <p><?= e($submission['admin_feedback'] ?? '') ?></p>
        </div>
    <?php elseif ($submission): ?>
        <div class="alert success">Project sudah dikirim dan menunggu penilaian admin.</div>
    <?php endif; ?>

    <?php if (!$submission || $submission['status'] !== 'graded'): ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label>Judul Project<input name="title" required value="<?= e($submission['title'] ?? '') ?>"></label>
        <label>Deskripsi<textarea name="description" rows="5" required><?= e($submission['description'] ?? '') ?></textarea></label>
        <div class="two-col">
            <label>GitHub URL<input type="url" name="github_url" value="<?= e($submission['github_url'] ?? '') ?>" placeholder="https://github.com/..."></label>
            <label>Demo URL<input type="url" name="demo_url" value="<?= e($submission['demo_url'] ?? '') ?>" placeholder="https://..."></label>
        </div>
        <label>File Project (ZIP/PDF/DOC/DOCX, maks. 20 MB)<input type="file" name="project_file" accept=".zip,.pdf,.doc,.docx" <?= $submission ? '' : 'required' ?>></label>
        <button class="btn btn-primary btn-block" type="submit"><?= $submission ? 'Perbarui Project' : 'Kirim Project' ?> <i class="fa-solid fa-paper-plane"></i></button>
    </form>
    <?php else: ?>
        <div class="cert-gold-banner reveal" style="margin-top:16px;">
            <div class="cert-gold-left">
                <div class="cert-gold-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                <div>
                    <h3 style="margin:0 0 4px;font-size:1.15rem;font-weight:800;color:#78350f;">Selamat! Kamu Berhasil Lulus.</h3>
                    <p style="margin:0;font-size:12.5px;color:#92400e;">Tugas akhirmu telah dinilai resmi dan memenuhi syarat kelulusan. E-Sertifikat kompetensi digitalmu siap diunduh.</p>
                </div>
            </div>
            <a href="certificate.php" class="btn btn-primary cert-banner-btn">
                <i class="fa-solid fa-award"></i> Buka E-Sertifikat Kelulusan →
            </a>
        </div>
    <?php endif; ?>
</section>
<?php else: ?><section class="panel locked-card"><i class="fa-solid fa-lock"></i><h2>Tugas akhir belum terbuka</h2><p>Selesaikan semua <?= $materialsTotal ?> quiz materi terlebih dahulu.</p><a class="btn btn-primary" href="explore.php">Lanjut Belajar</a></section><?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
