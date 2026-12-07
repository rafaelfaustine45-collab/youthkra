<?php
$page_title = 'Pantau Chat Komunitas';
require_once '../includes/functions.php';
require_admin();

$communityId = (int)($_GET['community_id'] ?? $_POST['community_id'] ?? 0);
ensure_community_approval_schema();
$communities = db_all("SELECT id,name FROM communities WHERE status='approved' ORDER BY name ASC");
if (!$communityId && $communities) {
    $communityId = (int)$communities[0]['id'];
}
$community = $communityId ? db_one('SELECT * FROM communities WHERE id=?', [$communityId]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if (!$community) {
        flash('error', 'Komunitas tidak ditemukan.');
        redirect('communities.php');
    }

    if ($action === 'send_admin_message') {
        $message = trim($_POST['message'] ?? '');
        $len = preg_match_all('/./us', $message, $chars);
        if ($message === '' || $len === false || $len > 1000) {
            flash('error', 'Pesan wajib diisi dan maksimal 1000 karakter.');
        } else {
            $replyTo = (int)($_POST['reply_to'] ?? 0);
            if ($replyTo > 0 && !db_one('SELECT id FROM community_messages WHERE id=? AND community_id=?', [$replyTo, $communityId])) {
                $replyTo = 0;
            }
            db_exec('INSERT INTO community_messages(community_id,user_id,message,parent_message_id) VALUES(?,?,?,?)', [$communityId, user()['id'], $message, $replyTo ?: null]);
            flash('success', 'Pesan admin dikirim ke chat komunitas.');
        }
    } elseif ($action === 'ban') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $reason = trim($_POST['reason'] ?? 'Pelanggaran aturan chat');
        if ($userId > 0 && $userId !== (int)user()['id'] && db_one('SELECT id FROM community_members WHERE community_id=? AND user_id=?', [$communityId, $userId])) {
            db_exec('INSERT INTO community_chat_bans(community_id,user_id,banned_by,reason) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE banned_by=VALUES(banned_by), reason=VALUES(reason), banned_at=CURRENT_TIMESTAMP', [$communityId, $userId, user()['id'], $reason]);
            flash('success', 'Peserta dibatasi dari chat komunitas.');
        } else {
            flash('error', 'Peserta tidak valid atau tidak tergabung di komunitas.');
        }
    } elseif ($action === 'unban') {
        $userId = (int)($_POST['user_id'] ?? 0);
        db_exec('DELETE FROM community_chat_bans WHERE community_id=? AND user_id=?', [$communityId, $userId]);
        flash('success', 'Pembatasan chat peserta berhasil dicabut (unban chat).');
    } elseif ($action === 'unban_all') {
        $userId = (int)($_POST['user_id'] ?? 0);
        if ($userId > 0) {
            db_exec('DELETE FROM community_chat_bans WHERE user_id=?', [$userId]);
            db_exec('UPDATE users SET is_active=1 WHERE id=?', [$userId]);
            flash('success', 'Semua pembatasan (chat & akun) pengguna berhasil dibuka.');
        }
    } elseif ($action === 'delete_message') {
        $messageId = (int)($_POST['message_id'] ?? 0);
        $msg = db_one('SELECT * FROM community_messages WHERE id=? AND community_id=?', [$messageId, $communityId]);
        if ($msg) {
            if (!empty($msg['attachment_url'])) {
                $filePath = UPLOAD_DIR . ltrim($msg['attachment_url'], '/\\');
                if (is_file($filePath)) {
                    @unlink($filePath);
                }
            }
            db_exec('UPDATE community_messages SET parent_message_id=NULL WHERE parent_message_id=?', [$messageId]);
            db_exec('DELETE FROM community_messages WHERE id=?', [$messageId]);
            flash('success', 'Pesan/media berhasil dihapus.');
        }
    }
    redirect('community_chat.php?community_id='.$communityId);
}

ensure_community_chat_media_schema();
$messages = $community ? db_all('SELECT cm.id,cm.user_id,u.name,u.username,u.is_active,cm.message,cm.created_at,cm.parent_message_id,cm.attachment_type,cm.attachment_url,cm.attachment_name,cm.attachment_size,cm.attachment_duration,pm.message AS parent_message,pu.name AS parent_name,cb.id AS ban_id,cb.reason AS ban_reason FROM community_messages cm JOIN users u ON u.id=cm.user_id LEFT JOIN community_messages pm ON pm.id=cm.parent_message_id LEFT JOIN users pu ON pu.id=pm.user_id LEFT JOIN community_chat_bans cb ON cb.community_id=cm.community_id AND cb.user_id=cm.user_id WHERE cm.community_id=? ORDER BY cm.id DESC LIMIT 100', [$communityId]) : [];
$members = $community ? db_all('SELECT cm.user_id,u.name,u.username,u.is_active,COALESCE(u.avatar,u.photo) avatar,cb.id ban_id,cb.reason ban_reason,cb.banned_at FROM community_members cm JOIN users u ON u.id=cm.user_id LEFT JOIN community_chat_bans cb ON cb.community_id=cm.community_id AND cb.user_id=cm.user_id WHERE cm.community_id=? ORDER BY u.name ASC', [$communityId]) : [];
include '_head.php'; ?>
<div class="admin-page-head">
    <div>
        <span class="eyebrow purple">COMMUNITY MODERATION</span>
        <h1>Pantau Chat</h1>
        <p class="muted">Admin dapat ikut berdiskusi, memantau percakapan, serta membatasi peserta yang melanggar aturan chat.</p>
    </div>
    <a class="btn btn-outline" href="communities.php">← Kembali</a>
</div>
<section class="panel community-chat-filter" style="margin-bottom: 28px;">
    <form method="get" class="inline-form">
        <label style="flex:1">Pilih komunitas
            <select name="community_id" onchange="this.form.submit()">
                <?php foreach ($communities as $item): ?>
                    <option value="<?= (int)$item['id'] ?>" <?= (int)$item['id'] === $communityId ? 'selected' : '' ?>><?= e($item['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </form>
</section>
<?php if ($community): ?>
<div class="admin-grid community-chat-admin-grid" style="gap: 28px; margin-top: 28px; margin-bottom: 28px;">
    <section class="panel community-chat-box">
        <div class="panel-head"><div><span class="eyebrow">CHAT</span><h2><?= e($community['name']) ?></h2></div><span class="pill">Admin moderator</span></div>
        <div class="community-chat-feed-admin" style="display:grid;gap:12px;max-height:560px;overflow:auto;padding:4px">
            <?php if (!$messages): ?><div class="community-chat-empty">Belum ada pesan.</div><?php endif; ?>
            <?php foreach (array_reverse($messages) as $message): ?>
                <article class="community-chat-message <?= (int)$message['user_id'] === (int)user()['id'] ? 'is-mine' : '' ?>">
                    <div class="community-chat-meta"><b><?= e($message['name']) ?></b><small>@<?= e($message['username']) ?></small><time><?= e(date('d M Y, H:i', strtotime($message['created_at']))) ?></time></div>
                    <?php if ($message['parent_message_id']): ?><div class="community-chat-reply-context"><b>Balasan <?= e($message['parent_name']) ?></b><span><?= e($message['parent_message']) ?></span></div><?php endif; ?>
                    
                    <?php if (!empty($message['attachment_type']) && !empty($message['attachment_url'])): ?>
                        <?php $attUrl = chat_attachment_url($message['attachment_url']); ?>
                        <?php if ($message['attachment_type'] === 'image'): ?>
                            <div class="community-chat-attachment chat-attachment-image">
                                <a href="<?= e($attUrl) ?>" target="_blank" rel="noopener">
                                    <img src="<?= e($attUrl) ?>" alt="Foto" style="max-width:240px;border-radius:12px;border:1px solid var(--yk-border);margin:6px 0;" loading="lazy">
                                </a>
                            </div>
                        <?php elseif ($message['attachment_type'] === 'audio'): ?>
                            <div class="community-chat-attachment chat-attachment-audio" style="margin:6px 0;">
                                <div class="chat-audio-bubble" data-vn-player data-duration="<?= (int)($message['attachment_duration'] ?? 0) ?>" style="max-width:280px;padding:8px 12px;">
                                    <div class="chat-audio-top" style="margin-bottom:6px;">
                                        <span class="chat-audio-badge"><i class="fa-solid fa-microphone-lines"></i> Voice Note</span>
                                        <small class="chat-audio-time" data-vn-time><?= !empty($message['attachment_duration']) ? e(fmt_duration($message['attachment_duration'])) : '0:00' ?></small>
                                    </div>
                                    <div class="chat-audio-controls">
                                        <button type="button" class="chat-vn-play-btn" data-vn-toggle aria-label="Putar Voice Note" title="Putar">
                                            <i class="fa-solid fa-play"></i>
                                        </button>
                                        <div class="chat-vn-slider-wrap" data-vn-progress-wrap title="Geser posisi pemutaran">
                                            <div class="chat-vn-slider-fill" data-vn-progress style="width:0%;"></div>
                                        </div>
                                        <audio preload="metadata" src="<?= e($attUrl) ?>" class="chat-vn-audio"></audio>
                                    </div>
                                </div>
                            </div>
                        <?php elseif ($message['attachment_type'] === 'file'): ?>
                            <div class="community-chat-attachment chat-attachment-file" style="margin:6px 0;">
                                <a class="btn btn-outline btn-sm" href="<?= e($attUrl) ?>" target="_blank" download="<?= e($message['attachment_name'] ?: 'dokumen') ?>">
                                    <i class="fa-solid fa-file-arrow-down"></i> <?= e($message['attachment_name'] ?: 'Dokumen') ?> (<?= e(fmt_filesize($message['attachment_size'])) ?>)
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if (!empty($message['message'])): ?>
                    <p><?= e($message['message']) ?></p>
                    <?php endif; ?>

                    <div class="community-chat-actions" style="margin-top:6px;display:flex;gap:6px;align-items:center;">
                        <form method="post" style="display:inline;" onsubmit="return confirm('Hapus pesan/media ini secara permanen?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_message">
                            <input type="hidden" name="message_id" value="<?= (int)$message['id'] ?>">
                            <button class="btn btn-outline btn-sm" type="submit" style="color:#ef4444;border-color:#fca5a5;"><i class="fa-regular fa-trash-can"></i> Hapus</button>
                        </form>
                        <?php if ((int)$message['user_id'] !== (int)user()['id']): ?>
                            <?php if (!empty($message['ban_id'])): ?>
                                <form method="post" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="unban">
                                    <input type="hidden" name="community_id" value="<?= $communityId ?>">
                                    <input type="hidden" name="user_id" value="<?= (int)$message['user_id'] ?>">
                                    <button class="btn btn-outline btn-sm" type="submit" style="color:#059669;border-color:#10b981;background:#ecfdf5;font-weight:600;" title="Buka larangan chat peserta ini">
                                        <i class="fa-solid fa-lock-open"></i> Buka ban chat
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="post" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="ban">
                                    <input type="hidden" name="community_id" value="<?= $communityId ?>">
                                    <input type="hidden" name="user_id" value="<?= (int)$message['user_id'] ?>">
                                    <input type="hidden" name="reason" value="Pelanggaran aturan chat">
                                    <button class="btn btn-outline btn-sm" type="submit" style="color:#ef4444;border-color:#fca5a5;" onclick="return confirm('Batasi peserta ini dari chat komunitas?')">
                                        <i class="fa-solid fa-ban"></i> Ban chat
                                    </button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <form method="post" style="margin-top:16px;display:flex;gap:10px">
            <?= csrf_field() ?><input type="hidden" name="action" value="send_admin_message"><input type="hidden" name="community_id" value="<?= $communityId ?>">
            <input class="form-control" type="text" name="message" maxlength="1000" required placeholder="Kirim pesan sebagai admin...">
            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-paper-plane"></i> Kirim</button>
        </form>
    </section>
    <section class="panel community-moderation-box">
        <div class="panel-head"><div><span class="eyebrow">MODERATION</span><h2>Peserta chat</h2></div></div>
        <div class="table-wrap"><table><thead><tr><th>Peserta</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        <?php foreach ($members as $member): ?>
            <tr>
                <td>
                    <b><?= e($member['name']) ?></b>
                    <small>@<?= e($member['username']) ?></small>
                    <?php if (!$member['is_active']): ?>
                        <span class="status rejected" style="font-size:10px;padding:2px 6px;margin-top:2px;display:inline-block;">Akun Nonaktif</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($member['ban_id']): ?>
                        <span class="status rejected"><i class="fa-solid fa-ban"></i> Chat Dibatasi</span>
                    <?php else: ?>
                        <span class="status approved"><i class="fa-solid fa-circle-check"></i> Aktif</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                        <?php if ($member['ban_id']): ?>
                            <form method="post" style="display:inline;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="unban">
                                <input type="hidden" name="community_id" value="<?= $communityId ?>">
                                <input type="hidden" name="user_id" value="<?= (int)$member['user_id'] ?>">
                                <button class="btn btn-outline btn-sm" type="submit" style="color:#059669;border-color:#10b981;background:#ecfdf5;font-weight:600;" title="Buka larangan chat komunitas">
                                    <i class="fa-solid fa-lock-open"></i> Buka ban chat
                                </button>
                            </form>
                        <?php else: ?>
                            <form method="post" style="display:inline;" onsubmit="return confirm('Batasi peserta ini dari chat komunitas?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="ban">
                                <input type="hidden" name="community_id" value="<?= $communityId ?>">
                                <input type="hidden" name="user_id" value="<?= (int)$member['user_id'] ?>">
                                <input type="hidden" name="reason" value="Pelanggaran aturan chat">
                                <button class="btn btn-outline btn-sm" type="submit" style="color:#ef4444;border-color:#fca5a5;">
                                    <i class="fa-solid fa-ban"></i> Ban chat
                                </button>
                            </form>
                        <?php endif; ?>

                        <?php if ($member['ban_id'] || !$member['is_active']): ?>
                            <form method="post" style="display:inline;" onsubmit="return confirm('Buka semua ban (chat & akun) untuk pengguna ini?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="unban_all">
                                <input type="hidden" name="community_id" value="<?= $communityId ?>">
                                <input type="hidden" name="user_id" value="<?= (int)$member['user_id'] ?>">
                                <button class="btn btn-primary btn-sm" type="submit" title="Buka ban chat sekaligus buka ban akun" style="background:#059669;border-color:#059669;font-weight:700;">
                                    <i class="fa-solid fa-user-check"></i> Buka ban
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </section>
</div>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
