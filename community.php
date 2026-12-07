<?php
require_once 'includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
ensure_community_approval_schema();
$c = db_one('SELECT * FROM communities WHERE id=?', [$id]);
if (!$c) {
    redirect('communities.php');
}

$isCreator = !empty($c['creator_user_id']) && (int)$c['creator_user_id'] === (int)user()['id'];
if (!empty($c['status']) && $c['status'] !== 'approved' && !is_admin() && !$isCreator) {
    flash('error', 'Komunitas ini belum aktif atau belum disetujui admin.');
    redirect('communities.php');
}
$joined = db_one('SELECT * FROM community_members WHERE community_id=? AND user_id=?', [$id,user()['id']]);
$chatBanned = db_one('SELECT * FROM community_chat_bans WHERE community_id=? AND user_id=?', [$id,user()['id']]);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'send_message') {
        if (!$joined) {
            flash('error', 'Gabung komunitas terlebih dahulu untuk mengirim pesan.');
            redirect('community.php?id='.$id.'#community-chat');
        }
        if ($chatBanned) {
            flash('error', 'Kamu sedang dibatasi untuk mengirim pesan di komunitas ini.');
            redirect('community.php?id='.$id.'#community-chat');
        }

        $lastChat = (int)($_SESSION['last_community_chat_time'] ?? 0);
        if (time() - $lastChat < 1) {
            flash('error', 'Kirim pesan terlalu cepat. Mohon tunggu sesaat.');
            redirect('community.php?id='.$id.'#community-chat');
        }

        ensure_community_chat_media_schema();

        $attachment = null;
        try {
            if (!empty($_FILES['chat_image']['name'])) {
                $attachment = upload_chat_attachment('chat_image');
            } elseif (!empty($_FILES['chat_doc']['name'])) {
                $attachment = upload_chat_attachment('chat_doc');
            } elseif (!empty($_FILES['voice_file']['name'])) {
                $attachment = upload_chat_attachment('voice_file');
            }
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect('community.php?id='.$id.'#community-chat');
        }

        $message = trim($_POST['message'] ?? '');
        $messageLength = preg_match_all('/./us', $message, $messageCharacters);
        if ($message === '' && !$attachment) {
            flash('error', 'Silakan ketik pesan, kirim foto, file, atau rekam voice note.');
            redirect('community.php?id='.$id.'#community-chat');
        }
        if ($messageLength !== false && $messageLength > 1000) {
            flash('error', 'Pesan teks maksimal 1000 karakter.');
            redirect('community.php?id='.$id.'#community-chat');
        }
        $replyTo = (int)($_POST['reply_to'] ?? 0);
        if ($replyTo > 0 && !db_one('SELECT id FROM community_messages WHERE id=? AND community_id=?', [$replyTo,$id])) {
            flash('error', 'Pesan yang ingin dibalas tidak ditemukan.');
            redirect('community.php?id='.$id.'#community-chat');
        }

        $attachmentType = $attachment['type'] ?? null;
        $attachmentUrl = $attachment['url'] ?? null;
        $attachmentName = $attachment['name'] ?? null;
        $attachmentSize = $attachment['size'] ?? null;
        $attachmentDuration = ($attachmentType === 'audio') ? max(1, (int)($_POST['voice_duration'] ?? 0)) : null;

        db_exec(
            'INSERT INTO community_messages(community_id,user_id,message,parent_message_id,attachment_type,attachment_url,attachment_name,attachment_size,attachment_duration) VALUES(?,?,?,?,?,?,?,?,?)',
            [$id, user()['id'], $message, $replyTo ?: null, $attachmentType, $attachmentUrl, $attachmentName, $attachmentSize, $attachmentDuration]
        );
        $_SESSION['last_community_chat_time'] = time();

        if (!empty($_POST['is_ajax'])) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true]);
            exit;
        }

        redirect('community.php?id='.$id.'#community-chat');
    } elseif ($action === 'delete_message') {
        $messageId = (int)($_POST['message_id'] ?? 0);
        $msg = db_one('SELECT * FROM community_messages WHERE id=? AND community_id=?', [$messageId, $id]);
        if ($msg) {
            $canDelete = is_admin() || ((int)$msg['user_id'] === (int)user()['id']);
            if ($canDelete) {
                if (!empty($msg['attachment_url'])) {
                    $filePath = UPLOAD_DIR . ltrim($msg['attachment_url'], '/\\');
                    if (is_file($filePath)) {
                        @unlink($filePath);
                    }
                }
                db_exec('UPDATE community_messages SET parent_message_id=NULL WHERE parent_message_id=?', [$messageId]);
                db_exec('DELETE FROM community_messages WHERE id=?', [$messageId]);
                flash('success', 'Pesan berhasil dihapus.');

                if (!empty($_POST['is_ajax'])) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => true, 'deleted_id' => $messageId]);
                    exit;
                }
            } else {
                flash('error', 'Kamu tidak memiliki izin untuk menghapus pesan ini.');
                if (!empty($_POST['is_ajax'])) {
                    http_response_code(403);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['error' => 'Akses ditolak.']);
                    exit;
                }
            }
        }
        redirect('community.php?id='.$id.'#community-chat');
    } elseif ($action === 'ban_chat') {
        if (is_admin()) {
            $targetUserId = (int)($_POST['target_user_id'] ?? 0);
            if ($targetUserId > 0 && $targetUserId !== (int)user()['id']) {
                db_exec('INSERT INTO community_chat_bans(community_id,user_id,banned_by,reason) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE banned_by=VALUES(banned_by), banned_at=CURRENT_TIMESTAMP', [$id, $targetUserId, user()['id'], 'Pelanggaran aturan chat']);
                flash('success', 'Peserta berhasil dibatasi (di-ban) dari chat komunitas ini.');
            }
        }
        redirect('community.php?id='.$id.'#community-chat');
    } elseif ($action === 'unban_chat') {
        if (is_admin()) {
            $targetUserId = (int)($_POST['target_user_id'] ?? 0);
            if ($targetUserId > 0) {
                db_exec('DELETE FROM community_chat_bans WHERE community_id=? AND user_id=?', [$id, $targetUserId]);
                flash('success', 'Pembatasan chat peserta berhasil dibuka (unban chat).');
            }
        }
        redirect('community.php?id='.$id.'#community-chat');
    } elseif ($action === 'toggle_membership') {
        if (!$joined) {
            db_exec('INSERT IGNORE INTO community_members(community_id,user_id) VALUES(?,?)', [$id,user()['id']]);
            db_exec('UPDATE communities SET member_count=(SELECT COUNT(*) FROM community_members WHERE community_id=?) WHERE id=?', [$id, $id]);
            notify(user()['id'], 'Berhasil gabung komunitas', 'Selamat datang di '.$c['name'].'.', 'success');
            flash('success', 'Kamu resmi bergabung dengan komunitas.');
        } else {
            db_exec('DELETE FROM community_members WHERE id=?', [$joined['id']]);
            db_exec('UPDATE communities SET member_count=(SELECT COUNT(*) FROM community_members WHERE community_id=?) WHERE id=?', [$id, $id]);
            flash('success', 'Kamu keluar dari komunitas.');
        }
        redirect('community.php?id='.$id);
    }
}

$members = db_all('SELECT u.id,u.name,u.username,COALESCE(u.avatar,u.photo) AS avatar FROM community_members cm JOIN users u ON u.id=cm.user_id WHERE cm.community_id=? ORDER BY cm.joined_at DESC LIMIT 10', [$id]);
$chatMessages = $joined ? db_all('SELECT cm.id,cm.user_id,u.name,u.role,cm.message,cm.created_at,cm.parent_message_id,cm.attachment_type,cm.attachment_url,cm.attachment_name,cm.attachment_size,cm.attachment_duration,pm.message AS parent_message,pu.name AS parent_name,cb.id AS ban_id FROM community_messages cm JOIN users u ON u.id=cm.user_id LEFT JOIN community_messages pm ON pm.id=cm.parent_message_id LEFT JOIN users pu ON pu.id=pm.user_id LEFT JOIN community_chat_bans cb ON cb.community_id=cm.community_id AND cb.user_id=cm.user_id WHERE cm.community_id=? ORDER BY cm.id DESC LIMIT 50', [$id]) : [];
$chatMessages = array_reverse($chatMessages);
$latestChatMessageId = $chatMessages ? (int)$chatMessages[count($chatMessages) - 1]['id'] : 0;
$page_title = $c['name'];
include 'includes/header.php'; ?>
<div class="single-page">
    <a class="back-link" href="communities.php">← Kembali</a>

    <?php if (!empty($c['status']) && $c['status'] === 'pending'): ?>
        <div style="background:#fef3c7;border:1px solid #fde68a;border-radius:12px;padding:14px 18px;margin-bottom:18px;color:#92400e;display:flex;align-items:center;gap:12px;">
            <i class="fa-solid fa-clock" style="font-size:18px;color:#d97706;"></i>
            <div>
                <b style="display:block;">Komunitas ini sedang menunggu persetujuan admin.</b>
                <small style="color:#b45309;">Pengguna umum belum dapat melihat atau bergabung ke komunitas ini hingga disetujui oleh admin.</small>
            </div>
        </div>
    <?php elseif (!empty($c['status']) && $c['status'] === 'rejected'): ?>
        <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:14px 18px;margin-bottom:18px;color:#991b1b;display:flex;align-items:center;gap:12px;">
            <i class="fa-solid fa-circle-xmark" style="font-size:18px;color:#dc2626;"></i>
            <div>
                <b style="display:block;">Pengajuan komunitas ini tidak disetujui oleh admin.</b>
                <small style="color:#b91c1c;">Alasan: <?= e($c['rejection_reason'] ?: 'Tidak memenuhi pedoman komunitas.') ?></small>
            </div>
        </div>
    <?php endif; ?>

    <section class="community-detail panel">
        <div class="detail-cover">
            <div class="avatar-xl gradient-avatar <?= !empty($c['photo']) ? 'has-photo' : '' ?>">
                <?php if (!empty($c['photo'])): ?><img src="<?= e(avatar_url($c['photo'])) ?>" alt="Foto <?= e($c['name']) ?>"><?php else: ?><i class="fa-solid fa-people-group"></i><?php endif; ?>
            </div>
            <span class="pill"><?= e($c['category']) ?></span>
        </div>
        <h1>
            <?= e($c['name']) ?>
        </h1>
        <p class="lead">
            <?= e($c['description']) ?>
        </p>
        <div class="detail-grid">
            <div>
                <small>Lokasi</small><b><?= e($c['location']) ?></b>
            </div>
            <div>
                <small>Anggota</small><b><?= e($c['member_count']) ?></b>
            </div>
            <div>
                <small>Statusmu</small><b><?= $joined ? 'Sudah bergabung' : 'Belum bergabung' ?></b>
            </div>
        </div>
        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            <form method="post"<?= $joined ? ' data-yk-confirm="Apakah kamu yakin ingin keluar dari komunitas ini?" data-yk-title="Keluar Komunitas" data-yk-type="warning" data-yk-ok="Ya, Keluar"' : '' ?>>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle_membership">
                <button class="btn <?= $joined ? 'btn-outline' : 'btn-primary' ?> btn-lg">
                    <?= $joined ? 'Keluar komunitas' : 'Gabung komunitas' ?> <i class="fa-solid <?= $joined ? 'fa-right-from-bracket' : 'fa-user-plus' ?>"></i>
                </button>
            </form>
            <button type="button" class="btn btn-outline btn-lg" onclick="navigator.clipboard.writeText(window.location.href); alert('Tautan komunitas berhasil disalin ke clipboard!');">
                <i class="fa-solid fa-share-nodes"></i> Bagikan
            </button>
        </div>
    </section>
    <section id="community-chat" class="panel community-chat" data-community-chat data-feed-url="community-chat-feed.php?id=<?= (int)$id ?>" data-current-user="<?= (int)user()['id'] ?>">
        <div class="panel-head">
            <div>
                <span class="eyebrow">RUANG DISKUSI</span>
                <h2>Chat komunitas</h2>
                <small><?= $joined ? 'Berbagi kabar, ide, foto, dokumen, dan voice note dengan anggota lain.' : 'Gabung komunitas untuk ikut percakapan.' ?></small>
            </div>
            <?php if ($joined): ?><span class="community-chat-live"><i class="fa-solid fa-circle"></i> Aktif</span><?php endif; ?>
        </div>
        <?php if ($joined): ?>
        <div class="community-chat-feed" data-chat-feed data-last-message-id="<?= $latestChatMessageId ?>" role="log" aria-label="Pesan chat komunitas">
            <?php if (!$chatMessages): ?>
            <div class="community-chat-empty">Belum ada pesan. Mulai percakapan dengan anggota lain.</div>
            <?php else: foreach ($chatMessages as $message): ?>
            <article class="community-chat-message <?= (int)$message['user_id'] === (int)user()['id'] ? 'is-mine' : '' ?>" data-message-id="<?= (int)$message['id'] ?>">
                <div class="community-chat-meta">
                    <a href="<?= (int)$message['user_id'] === (int)user()['id'] ? 'profile.php' : 'user.php?id='.(int)$message['user_id'] ?>" style="text-decoration:none; color:inherit;"><b><?= e($message['name']) ?></b></a>
                    <?php if (($message['role'] ?? '') === 'admin'): ?><span class="pill" style="font-size:9px; padding:2px 7px; background:#eef2ff; color:#4f46e5; border:1px solid #c7d2fe; font-weight:700;">Admin</span><?php endif; ?>
                    <time><?= e(date('d M Y, H:i', strtotime($message['created_at']))) ?></time>
                </div>
                <?php if ($message['parent_message_id']): ?><div class="community-chat-reply-context"><b>Balas <?= e($message['parent_name']) ?></b><span><?= e($message['parent_message']) ?></span></div><?php endif; ?>

                <?php if (!empty($message['attachment_type']) && !empty($message['attachment_url'])): ?>
                    <?php $attUrl = chat_attachment_url($message['attachment_url']); ?>
                    <?php if ($message['attachment_type'] === 'image'): ?>
                        <div class="community-chat-attachment chat-attachment-image">
                            <a href="<?= e($attUrl) ?>" target="_blank" rel="noopener" title="Lihat ukuran penuh">
                                <img src="<?= e($attUrl) ?>" alt="Foto dari <?= e($message['name']) ?>" loading="lazy">
                            </a>
                        </div>
                    <?php elseif ($message['attachment_type'] === 'audio'): ?>
                        <div class="community-chat-attachment chat-attachment-audio">
                            <div class="chat-audio-bubble" data-vn-player data-duration="<?= (int)($message['attachment_duration'] ?? 0) ?>">
                                <div class="chat-audio-top">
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
                        <div class="community-chat-attachment chat-attachment-file">
                            <a class="chat-file-card" href="<?= e($attUrl) ?>" target="_blank" rel="noopener" download="<?= e($message['attachment_name'] ?: 'dokumen') ?>">
                                <div class="chat-file-icon"><i class="fa-solid fa-file-lines"></i></div>
                                <div class="chat-file-info">
                                    <b class="chat-file-name"><?= e($message['attachment_name'] ?: 'Dokumen terlampir') ?></b>
                                    <small class="chat-file-meta"><?= e(fmt_filesize($message['attachment_size'])) ?> · Klik untuk unduh</small>
                                </div>
                                <div class="chat-file-action"><i class="fa-solid fa-circle-arrow-down"></i></div>
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (!empty($message['message'])): ?>
                <p><?= e($message['message']) ?></p>
                <?php endif; ?>

                <div class="community-chat-actions">
                    <button class="community-chat-reply" type="button" data-reply-id="<?= (int)$message['id'] ?>" data-reply-name="<?= e($message['name']) ?>" data-reply-message="<?= e($message['message'] ?: ($message['attachment_type'] === 'image' ? '[Foto]' : ($message['attachment_type'] === 'audio' ? '[Voice Note]' : '[Dokumen]'))) ?>"><i class="fa-solid fa-reply"></i> Balas</button>
                    <?php if ((int)$message['user_id'] === (int)user()['id'] || is_admin()): ?>
                    <button class="community-chat-delete" type="button" data-delete-id="<?= (int)$message['id'] ?>" title="Hapus pesan ini"><i class="fa-regular fa-trash-can"></i> Hapus</button>
                    <?php endif; ?>
                    <?php if (is_admin() && (int)$message['user_id'] !== (int)user()['id']): ?>
                        <?php if (!empty($message['ban_id'])): ?>
                            <form method="post" style="display:inline;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="unban_chat">
                                <input type="hidden" name="target_user_id" value="<?= (int)$message['user_id'] ?>">
                                <button type="submit" title="Buka larangan chat untuk peserta ini" style="background:#ecfdf5;color:#059669;border:1px solid #a7f3d0;font-size:11px;padding:3px 9px;border-radius:6px;cursor:pointer;font-weight:600;">
                                    <i class="fa-solid fa-lock-open"></i> Buka ban chat
                                </button>
                            </form>
                        <?php else: ?>
                            <form method="post" style="display:inline;" data-yk-confirm="Batasi peserta ini dari chat komunitas?" data-yk-title="Batasi Peserta Chat" data-yk-type="danger" data-yk-ok="Ya, Batasi">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="ban_chat">
                                <input type="hidden" name="target_user_id" value="<?= (int)$message['user_id'] ?>">
                                <button type="submit" title="Batasi peserta ini dari chat komunitas" style="background:#fef2f2;color:#dc2626;border:1px solid #fecaca;font-size:11px;padding:3px 9px;border-radius:6px;cursor:pointer;font-weight:600;">
                                    <i class="fa-solid fa-ban"></i> Ban chat
                                </button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </article>
            <?php endforeach; endif; ?>
        </div>
        <?php if (!$chatBanned): ?>
        <form class="community-chat-form" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="send_message">
            <input type="hidden" name="reply_to" value="0" data-reply-input>

            <!-- Reply indicator -->
            <div class="community-chat-replying" data-replying hidden>
                <span>Balas <b data-replying-name></b></span>
                <button type="button" data-cancel-reply aria-label="Batal membalas"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <!-- Attachment preview container (Photo, File, Voice Note) -->
            <div class="community-chat-preview-tray" id="chat-preview-tray" hidden>
                <div class="chat-preview-item" id="chat-preview-content"></div>
                <button type="button" class="chat-preview-cancel" id="btn-cancel-attachment" title="Hapus lampiran" aria-label="Hapus lampiran">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Voice Recording Overlay -->
            <div class="community-chat-recording-bar" id="chat-recording-bar" hidden>
                <div class="recording-indicator">
                    <span class="recording-dot"></span>
                    <span class="recording-label">Merekam...</span>
                    <span class="recording-timer" id="recording-timer">00:00</span>
                </div>
                <div class="recording-waveform">
                    <span></span><span></span><span></span><span></span><span></span>
                </div>
                <div class="recording-actions">
                    <button type="button" class="chat-action-btn danger" id="btn-cancel-record" title="Batalkan rekaman">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                    <button type="button" class="chat-action-btn primary" id="btn-stop-record" title="Selesai & tinjau suara">
                        <i class="fa-solid fa-check"></i>
                    </button>
                </div>
            </div>

            <!-- Hidden File Inputs -->
            <input type="file" name="chat_image" id="chat-photo-input" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
            <input type="file" name="chat_doc" id="chat-doc-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar,.7z,.csv" hidden>
            <input type="file" name="voice_file" id="chat-voice-input" accept="audio/*" hidden>
            <input type="hidden" name="voice_duration" id="chat-voice-duration" value="0">

            <!-- Chat Input Controls -->
            <div class="community-chat-input-row" id="chat-input-row">
                <div class="chat-attachment-actions">
                    <button type="button" class="chat-icon-btn" id="btn-attach-photo" title="Kirim Foto" aria-label="Kirim Foto">
                        <i class="fa-regular fa-image"></i>
                    </button>
                    <button type="button" class="chat-icon-btn" id="btn-attach-doc" title="Kirim File/Dokumen" aria-label="Kirim File">
                        <i class="fa-solid fa-paperclip"></i>
                    </button>
                    <button type="button" class="chat-icon-btn voice-btn" id="btn-start-record" title="Rekam Voice Note" aria-label="Rekam Voice Note">
                        <i class="fa-solid fa-microphone"></i>
                    </button>
                </div>
                <input type="text" name="message" id="chat-message-input" maxlength="1000" autocomplete="off" aria-label="Tulis pesan" placeholder="Tulis pesan, atau lampirkan foto/file/VN...">
                <button class="btn btn-primary" type="submit" id="btn-submit-chat">
                    <i class="fa-solid fa-paper-plane"></i><span>Kirim</span>
                </button>
            </div>
        </form>
        <?php else: ?>
        <div class="community-chat-locked"><i class="fa-solid fa-ban"></i><span>Kamu dibatasi untuk mengirim pesan di komunitas ini.</span></div>
        <?php endif; ?>
        <?php else: ?>
        <div class="community-chat-locked"><i class="fa-solid fa-lock"></i><span>Chat hanya tersedia untuk anggota komunitas ini.</span></div>
        <?php endif; ?>
    </section>
    <section class="panel">
        <div class="panel-head">
            <div>
                <span class="eyebrow">MEMBERS</span>
                <h2>
                    Anggota terbaru
                </h2>
            </div>
        </div>
        <div class="member-list">
<?php if (!$members): ?>
    <div style="padding:16px 0; color:var(--muted,#64748b); font-size:13px;">Belum ada anggota yang bergabung. Jadilah yang pertama!</div>
<?php else: foreach ($members as $m): ?>
<a href="<?= (int)$m['id'] === (int)user()['id'] ? 'profile.php' : 'user.php?id='.(int)$m['id'] ?>" class="member-row" style="text-decoration:none; color:inherit;">
    <span class="avatar <?= !empty($m['avatar']) ? 'has-photo' : '' ?>"><?php if (!empty($m['avatar'])): ?><img src="<?= e(avatar_url($m['avatar'])) ?>" alt="Foto <?= e($m['name']) ?>"><?php else: ?><?= e(initials($m['name'])) ?><?php endif; ?></span>
    <div style="flex:1; min-width:0;">
        <b><?= e($m['name']) ?></b><small style="display:block; color:var(--muted,#64748b);">@<?= e($m['username']) ?></small>
    </div>
    <i class="fa-solid fa-chevron-right" style="color:var(--muted,#94a3b8); font-size:12px;"></i>
</a>
<?php endforeach; endif; ?>
        </div>
</section>
</div>
<?php
include 'includes/footer.php'; ?>
