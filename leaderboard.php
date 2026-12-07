<?php
require_once 'includes/functions.php';
require_login();
ensure_challenges_schema();

$page_title = 'Leaderboard Pemuda';
$me = user();
$district = trim($_GET['district'] ?? '');
$districts = get_karanganyar_districts();

$where = "u.role = 'user' AND u.is_active = 1";
$params = [];
if ($district !== '') {
    $where .= ' AND u.district = ?';
    $params[] = $district;
}

$leaders = [];
try {
    $leaders = db_all(
        "SELECT u.id, u.name, u.username, u.district, COALESCE(u.avatar, u.photo) AS avatar,
                (SELECT COUNT(DISTINCT qa.quiz_id) FROM quiz_attempts qa WHERE qa.user_id = u.id AND qa.passed = 1) AS quiz_passed,
                (SELECT COALESCE(SUM(c.points), 0) FROM challenge_submissions cs JOIN challenges c ON c.id = cs.challenge_id WHERE cs.user_id = u.id AND cs.status = 'approved') AS challenge_xp,
                (SELECT COUNT(*) FROM works w WHERE w.user_id = u.id AND w.moderation_status = 'published') AS works_count,
                (SELECT COUNT(*) FROM event_registrations er WHERE er.user_id = u.id) AS events_count
         FROM users u
         WHERE {$where}",
        $params
    );
} catch (Throwable $e) {
    $leaders = db_all(
        "SELECT u.id, u.name, u.username, u.district, COALESCE(u.avatar, u.photo) AS avatar,
                (SELECT COUNT(DISTINCT qa.quiz_id) FROM quiz_attempts qa WHERE qa.user_id = u.id AND qa.passed = 1) AS quiz_passed,
                0 AS challenge_xp,
                (SELECT COUNT(*) FROM works w WHERE w.user_id = u.id AND w.moderation_status = 'published') AS works_count,
                (SELECT COUNT(*) FROM event_registrations er WHERE er.user_id = u.id) AS events_count
         FROM users u
         WHERE {$where}",
        $params
    );
}

foreach ($leaders as &$row) {
    $row['xp'] = ((int)$row['quiz_passed'] * 100)
        + (int)$row['challenge_xp']
        + ((int)$row['works_count'] * 75)
        + ((int)$row['events_count'] * 50);
}
unset($row);

usort($leaders, static function (array $a, array $b): int {
    return $b['xp'] <=> $a['xp'] ?: strcasecmp($a['name'], $b['name']);
});

$topLeaders = array_slice($leaders, 0, 50);

include 'includes/header.php'; ?>
<div class="page-head">
    <div>
        <span class="eyebrow">GAMIFICATION & RANKING</span>
        <h1>Leaderboard <span>Pemuda.</span></h1>
        <p class="muted">Peringkat keaktifan pemuda Karanganyar berdasarkan kuis lulus, challenge, karya, dan event.</p>
    </div>
    <div class="head-actions">
        <form method="get" class="yk-filter-bar">
            <select class="yk-filter-select" name="district" onchange="this.form.submit()">
                <option value="">Semua Kecamatan</option>
                <?php foreach ($districts as $d): ?>
                    <option value="<?= e($d) ?>" <?= $district === $d ? 'selected' : '' ?>><?= e($d) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
</div>

<section class="panel">
    <div class="yk-panel-head">
        <div>
            <span class="eyebrow">PERINGKAT XP</span>
            <h2>Top <?= count($topLeaders) ?> Pemuda <?= $district !== '' ? '· ' . e($district) : 'Karanganyar' ?></h2>
            <small class="muted">Rumus XP: Kuis Lulus (+100) · Karya Terbit (+75) · Event (+50) · Challenge Disetujui (+Poin Challenge)</small>
        </div>
    </div>
    <?php if (empty($topLeaders)): ?>
        <div class="empty-state">Belum ada data pemuda untuk wilayah ini.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Peringkat</th>
                        <th>Pemuda</th>
                        <th>Kecamatan</th>
                        <th>Aktivitas</th>
                        <th>Total XP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topLeaders as $idx => $l): ?>
                        <?php $rank = $idx + 1; $isMe = ((int)$l['id'] === (int)$me['id']); ?>
                        <tr style="<?= $isMe ? 'background:rgba(37,99,235,0.08);' : '' ?>">
                            <td>
                                <?php if ($rank <= 3): ?>
                                    <span class="pill <?= $rank === 1 ? 'purple' : 'accent' ?>">#<?= $rank ?></span>
                                <?php else: ?>
                                    <b>#<?= $rank ?></b>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="user.php?id=<?= (int)$l['id'] ?>" class="table-user" style="text-decoration:none;color:inherit;">
                                    <?php if (!empty($l['avatar'])): ?>
                                        <span class="avatar has-photo"><img src="<?= e(avatar_url($l['avatar'])) ?>" alt=""></span>
                                    <?php else: ?>
                                        <span class="avatar"><?= e(initials($l['name'])) ?></span>
                                    <?php endif; ?>
                                    <div>
                                        <b><?= e($l['name']) ?></b>
                                        <small>@<?= e($l['username']) ?><?= $isMe ? ' <span class="pill accent" style="font-size:10px;padding:1px 6px;margin-left:4px;vertical-align:middle;">Kamu</span>' : '' ?></small>
                                    </div>
                                </a>
                            </td>
                            <td><?= e($l['district'] ?: 'Karanganyar') ?></td>
                            <td>
                                <small><?= (int)$l['quiz_passed'] ?> kuis · <?= (int)$l['works_count'] ?> karya · <?= (int)$l['events_count'] ?> event</small>
                            </td>
                            <td><b><?= number_format($l['xp']) ?> XP</b></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php include 'includes/footer.php'; ?>
