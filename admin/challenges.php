<?php
$page_title = 'Manajemen Challenge';
require_once '../includes/functions.php';
require_admin();
ensure_challenges_schema();

$edit = (int)($_GET['edit'] ?? 0);
$editing = $edit ? db_one('SELECT * FROM challenges WHERE id=?', [$edit]) : null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $points = max(10, (int)($_POST['points'] ?? 100));
        $reward = trim($_POST['reward'] ?? '') ?: ('+' . $points . ' XP');
        $deadline = trim($_POST['deadline'] ?? '') ?: null;

        if ($title === '' || $description === '') {
            $error = 'Judul dan deskripsi challenge wajib diisi.';
        } elseif ($id) {
            db_exec(
                'UPDATE challenges SET title=?, description=?, points=?, reward=?, deadline=? WHERE id=?',
                [$title, $description, $points, $reward, $deadline, $id]
            );
            flash('success', 'Challenge diperbarui.');
            redirect('challenges.php');
        } else {
            db_exec(
                'INSERT INTO challenges(title, description, points, reward, deadline) VALUES(?,?,?,?,?)',
                [$title, $description, $points, $reward, $deadline]
            );
            flash('success', 'Challenge ditambahkan.');
            redirect('challenges.php');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        db_exec('DELETE FROM challenge_submissions WHERE challenge_id=?', [$id]);
        db_exec('DELETE FROM challenges WHERE id=?', [$id]);
        flash('success', 'Challenge dihapus.');
        redirect('challenges.php');
    } elseif ($action === 'review_submission') {
        $subId = (int)($_POST['submission_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (in_array($status, ['approved', 'rejected'], true)) {
            $sub = db_one(
                'SELECT cs.*, c.title AS challenge_title, c.points FROM challenge_submissions cs JOIN challenges c ON c.id=cs.challenge_id WHERE cs.id=?',
                [$subId]
            );
            if ($sub) {
                db_exec('UPDATE challenge_submissions SET status=? WHERE id=?', [$status, $subId]);
                if ($status === 'approved') {
                    notify((int)$sub['user_id'], 'Challenge Disetujui!', 'Submission kamu di "' . $sub['challenge_title'] . '" disetujui (+' . (int)$sub['points'] . ' XP).', 'success');
                } else {
                    notify((int)$sub['user_id'], 'Challenge Perlu Perbaikan', 'Submission kamu di "' . $sub['challenge_title'] . '" belum disetujui.', 'warning');
                }
                flash('success', 'Status submission challenge diperbarui.');
            }
        }
        redirect('challenges.php');
    }
}

$challenges = [];
$submissions = [];
try {
    $challenges = db_all(
        'SELECT c.*, (SELECT COUNT(*) FROM challenge_submissions cs WHERE cs.challenge_id=c.id) AS total_submissions FROM challenges c ORDER BY c.id DESC'
    );
    $submissions = db_all(
        'SELECT cs.*, c.title AS challenge_title, c.points, u.name AS user_name, u.username FROM challenge_submissions cs JOIN challenges c ON c.id=cs.challenge_id JOIN users u ON u.id=cs.user_id ORDER BY cs.submitted_at DESC LIMIT 50'
    );
} catch (Throwable $e) {
    $error = $error ?: 'Tabel challenges belum tersedia. Pastikan database/schema.sql sudah diimpor.';
}

include '_head.php'; ?>
<div class="admin-page-head">
    <div>
        <span class="eyebrow purple">CHALLENGE MANAGEMENT</span>
        <h1>Challenge Pemuda</h1>
        <p class="muted">Kelola tantangan mingguan dan tinjau keikutsertaan peserta.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('challengeModal')">+ Tambah challenge</button>
</div>

<?php if ($error): ?>
    <div class="alert error"><i class="fa-solid fa-circle-exclamation"></i> <?= e($error) ?></div>
<?php endif; ?>

<section class="panel" style="margin-bottom:24px;">
    <div class="yk-panel-head">
        <div>
            <span class="eyebrow purple">DAFTAR CHALLENGE</span>
            <h2>Semua Challenge (<?= count($challenges) ?>)</h2>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Challenge</th>
                    <th>Poin XP</th>
                    <th>Batas Waktu</th>
                    <th>Peserta</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($challenges)): ?>
                    <tr><td colspan="5" style="text-align:center;padding:24px;" class="muted">Belum ada challenge.</td></tr>
                <?php else: ?>
                    <?php foreach ($challenges as $ch): ?>
                        <tr>
                            <td><b><?= e($ch['title']) ?></b><small><?= e(mb_strimwidth($ch['description'], 0, 90, '...')) ?></small></td>
                            <td><span class="pill purple">+<?= (int)($ch['points'] ?? 100) ?> XP</span></td>
                            <td><?= !empty($ch['deadline']) ? e(fmt_date($ch['deadline'])) : 'Fleksibel' ?></td>
                            <td><?= (int)$ch['total_submissions'] ?> peserta</td>
                            <td>
                                <div class="table-actions">
                                    <a href="?edit=<?= (int)$ch['id'] ?>" title="Edit"><i class="fa-regular fa-pen-to-square"></i></a>
                                    <form method="post" onsubmit="return confirm('Hapus challenge ini?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$ch['id'] ?>">
                                        <button type="submit"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <div class="yk-panel-head">
        <div>
            <span class="eyebrow purple">SUBMISSION PESERTA</span>
            <h2>Tinjau Keikutsertaan (<?= count($submissions) ?>)</h2>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Peserta</th>
                    <th>Challenge</th>
                    <th>Status</th>
                    <th>Waktu</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($submissions)): ?>
                    <tr><td colspan="5" style="text-align:center;padding:24px;" class="muted">Belum ada submission challenge.</td></tr>
                <?php else: ?>
                    <?php foreach ($submissions as $sub): ?>
                        <tr>
                            <td><b><?= e($sub['user_name']) ?></b><small>@<?= e($sub['username']) ?></small></td>
                            <td><?= e($sub['challenge_title']) ?> <small>(+<?= (int)$sub['points'] ?> XP)</small></td>
                            <td><span class="status <?= $sub['status'] === 'approved' ? 'published' : ($sub['status'] === 'rejected' ? 'rejected' : 'pending') ?>"><?= e($sub['status']) ?></span></td>
                            <td><?= e(fmt_date($sub['submitted_at'])) ?></td>
                            <td>
                                <div class="action-row">
                                    <form method="post" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="review_submission">
                                        <input type="hidden" name="submission_id" value="<?= (int)$sub['id'] ?>">
                                        <input type="hidden" name="status" value="approved">
                                        <button class="btn btn-primary btn-sm" type="submit" title="Setujui"><i class="fa-solid fa-check"></i> Setujui</button>
                                    </form>
                                    <form method="post" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="review_submission">
                                        <input type="hidden" name="submission_id" value="<?= (int)$sub['id'] ?>">
                                        <input type="hidden" name="status" value="rejected">
                                        <button class="btn btn-outline btn-sm" type="submit" title="Tolak"><i class="fa-solid fa-xmark"></i> Tolak</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal <?= $editing ? 'open' : '' ?>" id="challengeModal">
    <div class="modal-card wide">
        <button class="modal-close" onclick="closeModal('challengeModal')">×</button>
        <span class="eyebrow purple">CHALLENGE FORM</span>
        <h2><?= $editing ? 'Edit challenge' : 'Tambah challenge' ?></h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
            <label>Judul Challenge
                <input name="title" required value="<?= e($editing['title'] ?? '') ?>">
            </label>
            <div class="two-col">
                <label>Poin XP
                    <input type="number" name="points" min="10" step="10" value="<?= (int)($editing['points'] ?? 100) ?>">
                </label>
                <label>Batas Waktu (Opsional)
                    <input type="date" name="deadline" value="<?= e($editing['deadline'] ?? '') ?>">
                </label>
            </div>
            <label>Reward / Hadiah (Opsional)
                <input name="reward" placeholder="Contoh: Badge & +100 XP" value="<?= e($editing['reward'] ?? '') ?>">
            </label>
            <label>Deskripsi Challenge
                <textarea name="description" rows="4" required><?= e($editing['description'] ?? '') ?></textarea>
            </label>
            <button class="btn btn-primary" type="submit">Simpan challenge</button>
        </form>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
