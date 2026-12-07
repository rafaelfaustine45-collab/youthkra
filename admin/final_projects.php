<?php
$page_title = 'Tugas Akhir';
require_once '../includes/functions.php';
require_admin();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf();
        $action = $_POST['action'] ?? '';

        if ($action === 'save_task') {
            $id = (int)$_POST['id'];
            $title = trim($_POST['title']);
            $desc = trim($_POST['description']);
            $req = trim($_POST['requirements']);

            if ($id) {
                db_exec(
                    'UPDATE final_project_tasks
                     SET title = ?, description = ?, requirements = ?
                     WHERE id = ?',
                    [$title, $desc, $req, $id]
                );
            } else {
                db_exec(
                    'INSERT INTO final_project_tasks
                     (title, description, requirements, is_active)
                     VALUES (?, ?, ?, 1)',
                    [$title, $desc, $req]
                );
            }

            flash('success', 'Tugas akhir disimpan.');
            redirect('final_projects.php');
        }

        if ($action === 'grade') {
            $id = (int)$_POST['id'];
            $score = max(0, min(100, (int)$_POST['score']));
            $feedback = trim($_POST['feedback']);

            db_exec(
                'UPDATE final_project_submissions
                 SET score = ?, admin_feedback = ?, status = "graded",
                     graded_at = NOW()
                 WHERE id = ?',
                [$score, $feedback, $id]
            );

            $s = db_one(
                'SELECT user_id, title
                 FROM final_project_submissions
                 WHERE id = ?',
                [$id]
            );

            if ($s) {
                sync_user_achievements((int)$s['user_id']);
                notify(
                    (int)$s['user_id'],
                    'Tugas akhir dinilai',
                    'Project "' . $s['title']
                        . '" sudah dinilai admin dengan nilai ' . $score . '.',
                    'success'
                );
            }

            flash('success', 'Nilai berhasil disimpan.');
            redirect('final_projects.php');
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
$task = db_one('SELECT * FROM final_project_tasks ORDER BY id DESC LIMIT 1');
$subs = db_all(
    'SELECT s.*, u.name user_name, u.username
     FROM final_project_submissions s
     JOIN users u ON u.id = s.user_id
     ORDER BY s.submitted_at DESC'
);
include '_head.php';
?>
<div class="admin-page-head">
    <div>
        <span class="eyebrow purple">LEARNING MANAGEMENT</span>
        <h1>Tugas Akhir</h1>
        <p class="muted">
            Atur project akhir dan berikan nilai untuk submission peserta.
        </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-outline" href="export.php?type=final_projects"><i class="fa-solid fa-file-csv"></i> Export CSV</a>
        <button class="btn btn-primary" onclick="openModal('taskModal')">
            + <?= $task ? 'Edit' : 'Buat' ?> tugas
        </button>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert error"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($task): ?>
    <section class="panel">
        <div class="panel-head">
            <div>
                <span class="eyebrow purple">INSTRUKSI AKTIF</span>
                <h2><?= e($task['title']) ?></h2>
            </div>
        </div>
        <p><?= nl2br(e($task['description'])) ?></p>
        <h4>Ketentuan</h4>
        <p><?= nl2br(e($task['requirements'])) ?></p>
    </section>
<?php endif; ?>

<section class="panel<?= $task ? ' final-submissions-panel' : '' ?>">
    <div class="panel-head">
        <div>
            <span class="eyebrow purple">SUBMISSION</span>
            <h2>Project peserta</h2>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Peserta</th>
                    <th>Project</th>
                    <th>Status</th>
                    <th>Nilai</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subs as $s): ?>
                    <tr>
                        <td>
                            <b><?= e($s['user_name']) ?></b>
                            <small>@<?= e($s['username']) ?></small>
                        </td>
                        <td>
                            <b><?= e($s['title']) ?></b>
                            <small><?= e(fmt_date($s['submitted_at'])) ?></small>
                        </td>
                        <td>
                            <span class="pill">
                                <?= e(strtoupper($s['status'])) ?>
                            </span>
                        </td>
                        <td>
                            <?= $s['score'] !== null
                                ? '<b>' . (int)$s['score'] . '</b>'
                                : '—' ?>
                        </td>
                        <td>
                            <a
                                class="btn btn-outline btn-sm"
                                href="../project-file.php?id=<?= $s['id'] ?>"
                            >File</a>
                            <?php if ($s['github_url']): ?>
                                <a
                                    class="btn btn-outline btn-sm"
                                    href="<?= e($s['github_url']) ?>"
                                    target="_blank"
                                >GitHub</a>
                            <?php endif; ?>
                            <button
                                class="btn btn-primary btn-sm"
                                onclick='openGrade(<?= json_encode(
                                    $s,
                                    JSON_HEX_TAG
                                        | JSON_HEX_APOS
                                        | JSON_HEX_AMP
                                        | JSON_HEX_QUOT
                                ) ?>)'
                            >
                                <?= $s['score'] !== null ? 'Edit nilai' : 'Nilai' ?>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal" id="taskModal">
    <div class="modal-card task-modal-card">
        <button
            class="modal-close"
            type="button"
            onclick="closeModal('taskModal')"
            aria-label="Tutup"
        >×</button>
        <div class="grade-modal-head">
            <div class="grade-modal-head-icon" style="background: rgba(59, 130, 246, 0.15); color: #2563eb;">
                <i class="fa-solid fa-list-check"></i>
            </div>
            <div class="grade-modal-head-text">
                <span class="eyebrow blue">PENGATURAN TUGAS</span>
                <h2><?= $task ? 'Edit Tugas Akhir' : 'Buat Tugas Akhir' ?></h2>
                <p>Atur instruksi dan ketentuan proyek untuk peserta platform Youthkra.</p>
            </div>
        </div>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_task">
            <input
                type="hidden"
                name="id"
                value="<?= $task['id'] ?? 0 ?>"
            >
            <div class="form-group">
                <label>Judul Tugas Akhir</label>
                <input
                    name="title"
                    required
                    value="<?= e($task['title'] ?? 'Project Akhir YOUTHKRA') ?>"
                >
            </div>
            <div class="form-group">
                <label>Deskripsi & Instruksi</label>
                <textarea name="description" rows="4" required><?= e(
                    $task['description']
                        ?? 'Buat satu project nyata yang menerapkan skill dari seluruh materi.'
                ) ?></textarea>
            </div>
            <div class="form-group">
                <label>Ketentuan & Kriteria</label>
                <textarea name="requirements" rows="4"><?= e(
                    $task['requirements']
                        ?? 'Project harus karya sendiri. Sertakan link GitHub atau file project dan jelaskan fitur utama.'
                ) ?></textarea>
            </div>
            <div class="grade-modal-actions">
                <button type="button" class="btn btn-outline" onclick="closeModal('taskModal')">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Tugas
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="gradeModal">
    <div class="modal-card grade-modal-card">
        <button
            class="modal-close"
            type="button"
            onclick="closeModal('gradeModal')"
            aria-label="Tutup"
        >×</button>
        <div class="grade-modal-head">
            <div class="grade-modal-head-icon">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <div class="grade-modal-head-text">
                <span class="eyebrow purple">PENILAIAN RESMI</span>
                <h2>Beri Nilai Tugas Akhir</h2>
                <p>Evaluasi karya submission peserta dan berikan penilaian kompetensi.</p>
            </div>
        </div>

        <!-- Preview Ringkasan Submission Peserta -->
        <div class="grade-preview-box">
            <div class="grade-preview-row">
                <span class="grade-preview-label"><i class="fa-solid fa-user"></i> Peserta:</span>
                <span class="grade-preview-val" id="grade_user_name">—</span>
            </div>
            <div class="grade-preview-row">
                <span class="grade-preview-label"><i class="fa-solid fa-folder-open"></i> Project:</span>
                <span class="grade-preview-val" id="grade_project_title">—</span>
            </div>
            <div class="grade-preview-actions">
                <a id="grade_file_link" href="#" class="btn btn-outline btn-sm grade-preview-btn">
                    <i class="fa-solid fa-file-arrow-down"></i> Unduh File Proyek
                </a>
                <a id="grade_github_link" href="#" target="_blank" class="btn btn-outline btn-sm grade-preview-btn" style="display:none;">
                    <i class="fa-brands fa-github"></i> Buka GitHub
                </a>
            </div>
        </div>

        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="grade">
            <input type="hidden" name="id" id="grade_id">

            <!-- Input Nilai -->
            <div class="form-group" style="margin-bottom: 6px;">
                <div class="grade-score-header">
                    <label for="grade_score">Nilai Proyek (0–100)</label>
                    <span class="grade-score-hint"><i class="fa-solid fa-circle-check"></i> Min. 70 untuk Sertifikat</span>
                </div>
                <div class="grade-score-input-wrap">
                    <input
                        type="number"
                        name="score"
                        id="grade_score"
                        class="grade-score-input"
                        min="0"
                        max="100"
                        placeholder="Contoh: 85"
                        required
                    >
                </div>
            </div>

            <!-- Preset Nilai Cepat -->
            <div class="grade-presets-row">
                <span class="grade-preset-label">Preset Cepat:</span>
                <button type="button" class="grade-preset-chip" onclick="setQuickScore(75)">75 (Lulus)</button>
                <button type="button" class="grade-preset-chip" onclick="setQuickScore(85)">85 (Bagus)</button>
                <button type="button" class="grade-preset-chip" onclick="setQuickScore(90)">90 (Sangat Baik)</button>
                <button type="button" class="grade-preset-chip" onclick="setQuickScore(100)">100 (Sempurna)</button>
            </div>

            <!-- Catatan Admin -->
            <div class="form-group">
                <label for="grade_feedback">Catatan Evaluasi / Masukan Admin</label>
                <textarea
                    name="feedback"
                    id="grade_feedback"
                    rows="3"
                    placeholder="Berikan apresiasi dan masukan membangun untuk pengembangan skill peserta..."
                ></textarea>
            </div>

            <!-- Tombol Aksi -->
            <div class="grade-modal-actions">
                <button type="button" class="btn btn-outline" onclick="closeModal('gradeModal')">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary" style="flex:1;">
                    <i class="fa-solid fa-check"></i> Simpan Nilai & Terbitkan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openGrade(s) {
        document.getElementById('grade_id').value = s.id;
        document.getElementById('grade_score').value = (s.score !== null && s.score !== undefined) ? s.score : '';
        document.getElementById('grade_feedback').value = s.admin_feedback ?? '';
        
        const userNameEl = document.getElementById('grade_user_name');
        if (userNameEl) {
            userNameEl.textContent = (s.user_name || 'Peserta') + (s.username ? ' (@' + s.username + ')' : '');
        }

        const projectTitleEl = document.getElementById('grade_project_title');
        if (projectTitleEl) {
            projectTitleEl.textContent = s.title || 'Tugas Akhir';
        }

        const fileLinkEl = document.getElementById('grade_file_link');
        if (fileLinkEl) {
            fileLinkEl.href = '../project-file.php?id=' + s.id;
        }

        const githubLinkEl = document.getElementById('grade_github_link');
        if (githubLinkEl) {
            if (s.github_url && s.github_url.trim() !== '') {
                githubLinkEl.href = s.github_url;
                githubLinkEl.style.display = 'inline-flex';
            } else {
                githubLinkEl.style.display = 'none';
            }
        }

        openModal('gradeModal');
    }

    function setQuickScore(val) {
        const input = document.getElementById('grade_score');
        if (input) {
            input.value = val;
            input.focus();
        }
    }
</script>

<?php include '../includes/footer.php'; ?>
