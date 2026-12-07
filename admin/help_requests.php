<?php
$page_title = 'Manajemen Pusat Bantuan';
require_once '../includes/functions.php';
require_admin();
ensure_help_center_schema();

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $ticketId = (int)($_POST['ticket_id'] ?? 0);

    if ($action === 'admin_reply' && $ticketId > 0) {
        $ticket = db_one('SELECT * FROM help_tickets WHERE id=?', [$ticketId]);
        if ($ticket) {
            $replyMessage = trim($_POST['reply_message'] ?? '');
            $newStatus = trim($_POST['new_status'] ?? $ticket['status']);
            if (!in_array($newStatus, ['open', 'in_progress', 'resolved', 'closed'], true)) {
                $newStatus = 'in_progress';
            }

            if (mb_strlen($replyMessage) < 2) {
                flash('error', 'Pesan balasan admin tidak boleh kosong.');
                redirect('help_requests.php?view=' . $ticketId);
            }

            $attachment = null;
            try {
                $attachment = upload_help_attachment('reply_attachment');
            } catch (Throwable $e) {
                flash('error', $e->getMessage());
                redirect('help_requests.php?view=' . $ticketId);
            }

            $me = user();
            db_exec(
                'INSERT INTO help_ticket_replies(ticket_id, user_id, is_admin, message, attachment, created_at) VALUES(?,?,1,?,?,NOW())',
                [$ticketId, (int)$me['id'], $replyMessage, $attachment]
            );

            // Update status and updated_at
            db_exec('UPDATE help_tickets SET status=?, updated_at=NOW() WHERE id=?', [$newStatus, $ticketId]);

            // Notify user
            $statusLabel = ($newStatus === 'resolved') ? 'Telah Diselesaikan' : 'Mendapat Balasan';
            notify(
                (int)$ticket['user_id'],
                'Balasan Admin: ' . $ticket['ticket_code'],
                'Admin telah menanggapi tiket bantuanmu: "' . mb_strimwidth($replyMessage, 0, 75, '...') . '"',
                'info'
            );

            flash('success', 'Balasan resmi admin berhasil dikirimkan ke pengguna.');
            redirect('help_requests.php?view=' . $ticketId);
        }
    } elseif ($action === 'update_status' && $ticketId > 0) {
        $ticket = db_one('SELECT * FROM help_tickets WHERE id=?', [$ticketId]);
        if ($ticket) {
            $status = trim($_POST['status'] ?? 'in_progress');
            if (in_array($status, ['open', 'in_progress', 'resolved', 'closed'], true)) {
                db_exec('UPDATE help_tickets SET status=?, updated_at=NOW() WHERE id=?', [$status, $ticketId]);

                $label = match ($status) {
                    'open' => 'Menunggu Respon',
                    'in_progress' => 'Sedang Diproses',
                    'resolved' => 'Terselesaikan',
                    'closed' => 'Ditutup',
                };

                notify(
                    (int)$ticket['user_id'],
                    'Status Tiket Diperbarui: #' . $ticket['ticket_code'],
                    'Status tiket bantuanmu telah diubah menjadi: ' . $label . '.',
                    'info'
                );

                flash('success', 'Status tiket #' . $ticket['ticket_code'] . ' berhasil diubah menjadi ' . $label . '.');
            }
        }
        redirect('help_requests.php?view=' . $ticketId);
    } elseif ($action === 'delete_ticket' && $ticketId > 0) {
        $ticket = db_one('SELECT * FROM help_tickets WHERE id=?', [$ticketId]);
        if ($ticket) {
            db_exec('DELETE FROM help_ticket_replies WHERE ticket_id=?', [$ticketId]);
            db_exec('DELETE FROM help_tickets WHERE id=?', [$ticketId]);
            flash('success', 'Tiket bantuan #' . $ticket['ticket_code'] . ' beserta seluruh riwayatnya berhasil dihapus.');
        }
        redirect('help_requests.php');
    }
}

// Filter and Search
$statusFilter = trim($_GET['status'] ?? 'pending');
if (!in_array($statusFilter, ['pending', 'open', 'in_progress', 'resolved', 'closed', 'all'], true)) {
    $statusFilter = 'pending';
}

$categoryFilter = trim($_GET['category'] ?? '');
$searchQuery = trim($_GET['q'] ?? '');

$where = [];
$params = [];

if ($statusFilter === 'pending') {
    $where[] = "t.status IN ('open', 'in_progress')";
} elseif ($statusFilter !== 'all') {
    $where[] = 't.status = ?';
    $params[] = $statusFilter;
}

if ($categoryFilter !== '') {
    $where[] = 't.category = ?';
    $params[] = $categoryFilter;
}

if ($searchQuery !== '') {
    $where[] = '(t.ticket_code LIKE ? OR t.subject LIKE ? OR t.message LIKE ? OR u.name LIKE ? OR u.email LIKE ?)';
    $like = '%' . $searchQuery . '%';
    $params = array_merge($params, [$like, $like, $like, $like, $like]);
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$userDistrictCol = "'' AS user_district";
try {
    $hasDistrictCol = (bool)db_one("SHOW COLUMNS FROM users LIKE 'district'");
    if ($hasDistrictCol) {
        $userDistrictCol = "u.district AS user_district";
    }
} catch (Throwable $e) {}

$tickets = db_all(
    "SELECT t.*, 
            u.name AS user_name, 
            u.email AS user_email, 
            u.phone AS user_phone, 
            $userDistrictCol, 
            u.avatar AS user_avatar,
            (SELECT COUNT(*) FROM help_ticket_replies r WHERE r.ticket_id=t.id) AS reply_count
     FROM help_tickets t
     LEFT JOIN users u ON u.id = t.user_id
     $whereSql
     ORDER BY (t.priority = 'mendesak') DESC, (t.status = 'open') DESC, t.updated_at DESC",
    $params
);

// Counters for Subnav
$countPending = (int)(db_one("SELECT COUNT(*) c FROM help_tickets WHERE status IN ('open', 'in_progress')")['c'] ?? 0);
$countOpen = (int)(db_one("SELECT COUNT(*) c FROM help_tickets WHERE status='open'")['c'] ?? 0);
$countProgress = (int)(db_one("SELECT COUNT(*) c FROM help_tickets WHERE status='in_progress'")['c'] ?? 0);
$countResolved = (int)(db_one("SELECT COUNT(*) c FROM help_tickets WHERE status='resolved'")['c'] ?? 0);
$countClosed = (int)(db_one("SELECT COUNT(*) c FROM help_tickets WHERE status='closed'")['c'] ?? 0);
$countAll = (int)(db_one('SELECT COUNT(*) c FROM help_tickets')['c'] ?? 0);

// Single view details
$viewId = (int)($_GET['view'] ?? 0);
$viewTicket = null;
$viewReplies = [];
if ($viewId > 0) {
    $viewTicket = db_one(
        "SELECT t.*, u.name AS user_name, u.email AS user_email, u.phone AS user_phone, $userDistrictCol, u.avatar AS user_avatar, u.created_at AS user_joined
         FROM help_tickets t 
         LEFT JOIN users u ON u.id=t.user_id 
         WHERE t.id=?",
        [$viewId]
    );
    if ($viewTicket) {
        $viewReplies = db_all(
            'SELECT r.*, u.name, u.role, u.avatar 
             FROM help_ticket_replies r 
             LEFT JOIN users u ON u.id=r.user_id 
             WHERE r.ticket_id=? 
             ORDER BY r.created_at ASC',
            [$viewId]
        );
    }
}

include '_head.php';
?>

<style>
.admin-help-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 1.2rem;
    margin-bottom: 2rem;
}
.admin-help-stat {
    background: var(--yk-surface);
    border: 1px solid var(--yk-border);
    border-radius: 18px;
    padding: 1.2rem 1.4rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    box-shadow: var(--yk-shadow);
}
.admin-help-stat .stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}

.ticket-status-badge {
    font-size: 11px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    text-transform: uppercase;
}
.ticket-status-badge.open {
    background: #fef3c7;
    color: #b45309;
    border: 1px solid #fde68a;
}
.ticket-status-badge.in_progress {
    background: #e0f2fe;
    color: #0369a1;
    border: 1px solid #bae6fd;
}
.ticket-status-badge.resolved {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
}
.ticket-status-badge.closed {
    background: #f1f5f9;
    color: #64748b;
    border: 1px solid #e2e8f0;
}

.priority-badge {
    font-size: 10.5px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 6px;
    text-transform: uppercase;
}
.priority-badge.biasa {
    background: #f1f5f9;
    color: #475569;
}
.priority-badge.penting {
    background: #ffedd5;
    color: #c2410c;
}
.priority-badge.mendesak {
    background: #fee2e2;
    color: #b91c1c;
    animation: pulse 1.8s infinite;
}

.admin-subnav {
    display: flex;
    gap: 8px;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
}
.admin-subnav a {
    padding: 8px 16px;
    border-radius: 12px;
    font-size: 13.5px;
    font-weight: 600;
    border: 1px solid var(--yk-border);
    background: var(--yk-surface);
    color: var(--yk-muted);
    text-decoration: none;
    transition: 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.admin-subnav a:hover,
.admin-subnav a.active {
    background: var(--yk-primary);
    color: #fff;
    border-color: var(--yk-primary);
    box-shadow: 0 4px 14px rgba(79, 70, 229, 0.25);
}

.thread-view-card {
    background: var(--yk-surface);
    border: 1px solid var(--yk-border);
    border-radius: 20px;
    padding: 1.8rem;
    margin-bottom: 1.5rem;
}
</style>

<div class="admin-page-head">
    <div>
        <span class="eyebrow purple">LAYANAN PENGADUAN & DUKUNGAN</span>
        <h1>Pusat Bantuan Pengguna</h1>
        <p class="muted">Tinjau, proses, dan tanggapi tiket bantuan serta pengaduan yang diajukan oleh pemuda pengguna Youthkra.</p>
    </div>
    <div style="display:flex;gap:10px;align-items:center;">
        <span class="pill" style="font-size:12px;font-weight:700;">
            <i class="fa-solid fa-headset"></i> <?= $countPending ?> Tiket Aktif
        </span>
    </div>
</div>

<!-- Stat Cards -->
<div class="admin-help-grid">
    <div class="admin-help-stat">
        <div class="stat-icon" style="background:#fef3c7;color:#d97706;">
            <i class="fa-solid fa-clock"></i>
        </div>
        <div>
            <b style="font-size:22px;display:block;"><?= $countOpen ?></b>
            <small class="muted" style="font-weight:700;text-transform:uppercase;">Baru / Menunggu</small>
        </div>
    </div>
    <div class="admin-help-stat">
        <div class="stat-icon" style="background:#e0f2fe;color:#0284c7;">
            <i class="fa-solid fa-spinner"></i>
        </div>
        <div>
            <b style="font-size:22px;display:block;"><?= $countProgress ?></b>
            <small class="muted" style="font-weight:700;text-transform:uppercase;">Sedang Diproses</small>
        </div>
    </div>
    <div class="admin-help-stat">
        <div class="stat-icon" style="background:#dcfce7;color:#16a34a;">
            <i class="fa-solid fa-circle-check"></i>
        </div>
        <div>
            <b style="font-size:22px;display:block;"><?= $countResolved ?></b>
            <small class="muted" style="font-weight:700;text-transform:uppercase;">Selesai</small>
        </div>
    </div>
    <div class="admin-help-stat">
        <div class="stat-icon" style="background:#f3e8ff;color:#9333ea;">
            <i class="fa-solid fa-list-check"></i>
        </div>
        <div>
            <b style="font-size:22px;display:block;"><?= $countAll ?></b>
            <small class="muted" style="font-weight:700;text-transform:uppercase;">Total Seluruh Tiket</small>
        </div>
    </div>
</div>

<?php if ($viewTicket): ?>
    <!-- ========================================== -->
    <!-- VIEW DETAIL & TANGGAPAN TIKET -->
    <!-- ========================================== -->
    <div style="margin-bottom:1.5rem;">
        <a href="help_requests.php?status=<?= urlencode($statusFilter) ?>" class="btn btn-outline btn-sm">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar Tiket
        </a>
    </div>

    <div style="display:grid;grid-template-columns:1fr 340px;gap:1.5rem;align-items:start;">
        <!-- Kolom Kiri: Thread Percakapan -->
        <div>
            <div class="thread-view-card">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:1rem;padding-bottom:1rem;border-bottom:1px solid var(--yk-border);">
                    <div>
                        <span class="ticket-status-badge <?= e($viewTicket['status']) ?>">
                            <i class="fa-solid <?= $viewTicket['status'] === 'open' ? 'fa-clock' : ($viewTicket['status'] === 'in_progress' ? 'fa-spinner fa-spin' : ($viewTicket['status'] === 'resolved' ? 'fa-circle-check' : 'fa-lock')) ?>"></i>
                            <?= $viewTicket['status'] === 'open' ? 'Menunggu Respon' : ($viewTicket['status'] === 'in_progress' ? 'Sedang Diproses' : ($viewTicket['status'] === 'resolved' ? 'Terselesaikan' : 'Ditutup')) ?>
                        </span>
                        <span class="priority-badge <?= e($viewTicket['priority']) ?>" style="margin-left:6px;">
                            Prioritas <?= ucfirst(e($viewTicket['priority'])) ?>
                        </span>
                        <span class="pill" style="font-size:11px;margin-left:6px;"><?= e($viewTicket['category']) ?></span>
                    </div>
                    <div style="font-family:monospace;font-weight:700;color:var(--yk-primary);">
                        #<?= e($viewTicket['ticket_code']) ?>
                    </div>
                </div>

                <h2 style="font-size:22px;margin:0 0 14px;">
                    <?= e($viewTicket['subject']) ?>
                </h2>

                <div style="background:var(--yk-bg);padding:1.2rem;border-radius:14px;border:1px solid var(--yk-border);margin-bottom:1.5rem;">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                        <?php if (!empty($viewTicket['user_avatar'])): ?>
                            <span class="avatar has-photo" style="width:36px;height:36px;"><img src="<?= e(avatar_url($viewTicket['user_avatar'])) ?>" alt="Avatar"></span>
                        <?php else: ?>
                            <span class="avatar" style="width:36px;height:36px;"><?= e(initials($viewTicket['user_name'] ?? 'User')) ?></span>
                        <?php endif; ?>
                        <div>
                            <b><?= e($viewTicket['user_name']) ?></b>
                            <small class="muted" style="display:block;"><?= e(date('d M Y, H:i', strtotime($viewTicket['created_at']))) ?> WIB</small>
                        </div>
                    </div>
                    <div style="white-space:pre-wrap;line-height:1.6;font-size:14.5px;">
                        <?= nl2br(e($viewTicket['message'])) ?>
                    </div>

                    <?php if (!empty($viewTicket['attachment'])): ?>
                        <div style="margin-top:14px;padding-top:10px;border-top:1px dashed var(--yk-border);">
                            <a href="<?= e(help_attachment_url($viewTicket['attachment'])) ?>" target="_blank" download class="btn btn-outline btn-sm">
                                <i class="fa-solid fa-paperclip"></i> Unduh / Buka Berkas Lampiran Pengguna
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Riwayat Balasan -->
                <h3 style="font-size:16px;margin:1.5rem 0 1rem;">Riwayat Tanggapan (<?= count($viewReplies) ?>)</h3>
                
                <?php if (empty($viewReplies)): ?>
                    <p class="muted" style="font-style:italic;font-size:13.5px;">Belum ada tanggapan untuk tiket ini.</p>
                <?php else: ?>
                    <div style="display:grid;gap:1rem;margin-bottom:2rem;">
                        <?php foreach ($viewReplies as $r): ?>
                            <div style="background:<?= $r['is_admin'] ? 'rgba(79,70,229,0.06)' : 'var(--yk-bg)' ?>;border:1px solid <?= $r['is_admin'] ? 'rgba(79,70,229,0.25)' : 'var(--yk-border)' ?>;border-radius:14px;padding:1.2rem;">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                                    <div style="display:flex;align-items:center;gap:8px;">
                                        <b><?= e($r['name'] ?? ($r['is_admin'] ? 'Tim Admin' : 'Pengguna')) ?></b>
                                        <?php if ($r['is_admin']): ?>
                                            <span class="pill purple" style="font-size:10px;">Admin Youthkra</span>
                                        <?php else: ?>
                                            <span class="pill" style="font-size:10px;">Pengguna</span>
                                        <?php endif; ?>
                                    </div>
                                    <small class="muted"><?= e(date('d M Y, H:i', strtotime($r['created_at']))) ?> WIB</small>
                                </div>
                                <div style="white-space:pre-wrap;font-size:14px;line-height:1.6;">
                                    <?= nl2br(e($r['message'])) ?>
                                </div>
                                <?php if (!empty($r['attachment'])): ?>
                                    <div style="margin-top:10px;">
                                        <a href="<?= e(help_attachment_url($r['attachment'])) ?>" target="_blank" download class="btn btn-outline btn-sm" style="font-size:12px;">
                                            <i class="fa-solid fa-paperclip"></i> Lihat Lampiran
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Form Balas Resmi Admin -->
                <div style="background:var(--yk-bg);padding:1.5rem;border-radius:16px;border:1px solid var(--yk-border);">
                    <h3 style="font-size:16px;margin:0 0 10px;">
                        <i class="fa-solid fa-reply"></i> Tulis Tanggapan Resmi Admin
                    </h3>
                    <form method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="admin_reply">
                        <input type="hidden" name="ticket_id" value="<?= $viewTicket['id'] ?>">

                        <div style="margin-bottom:12px;">
                            <textarea name="reply_message" rows="4" required style="width:100%;border-radius:12px;border:1px solid var(--yk-border);padding:12px;font-family:inherit;background:var(--yk-surface);color:var(--yk-text);" placeholder="Tuliskan solusi, instruksi, atau konfirmasi resmi kepada pengguna..."></textarea>
                        </div>

                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                            <div>
                                <label style="display:block;font-size:12px;font-weight:700;margin-bottom:4px;">Lampirkan Berkas (Opsional)</label>
                                <input type="file" name="reply_attachment" style="width:100%;font-size:13px;">
                            </div>
                            <div>
                                <label style="display:block;font-size:12px;font-weight:700;margin-bottom:4px;">Ubah Status Tiket</label>
                                <select name="new_status" style="width:100%;border-radius:10px;border:1px solid var(--yk-border);padding:8px 10px;background:var(--yk-surface);color:var(--yk-text);">
                                    <option value="in_progress" <?= $viewTicket['status'] === 'in_progress' ? 'selected' : '' ?>>Sedang Diproses (In Progress)</option>
                                    <option value="resolved" <?= $viewTicket['status'] === 'resolved' ? 'selected' : '' ?>>Tandai Selesai (Resolved)</option>
                                    <option value="closed" <?= $viewTicket['status'] === 'closed' ? 'selected' : '' ?>>Tutup Tiket (Closed)</option>
                                    <option value="open" <?= $viewTicket['status'] === 'open' ? 'selected' : '' ?>>Menunggu Respon (Open)</option>
                                </select>
                            </div>
                        </div>

                        <div style="display:flex;justify-content:flex-end;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-paper-plane"></i> Kirim Balasan ke Pengguna
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Info Pengguna & Pengaturan Cepat -->
        <div>
            <!-- Kartu Info Pengguna -->
            <div class="panel" style="border-radius:18px;padding:1.4rem;margin-bottom:1.5rem;">
                <span class="eyebrow purple">PROFIL PEMOHON</span>
                <div style="display:flex;align-items:center;gap:12px;margin:10px 0 14px;">
                    <?php if (!empty($viewTicket['user_avatar'])): ?>
                        <span class="avatar has-photo" style="width:48px;height:48px;"><img src="<?= e(avatar_url($viewTicket['user_avatar'])) ?>" alt="Avatar"></span>
                    <?php else: ?>
                        <span class="avatar" style="width:48px;height:48px;font-size:16px;"><?= e(initials($viewTicket['user_name'] ?? 'User')) ?></span>
                    <?php endif; ?>
                    <div>
                        <b style="font-size:16px;display:block;"><?= e($viewTicket['user_name'] ?? 'Anonim') ?></b>
                        <small class="muted"><?= e($viewTicket['user_email'] ?? '-') ?></small>
                    </div>
                </div>

                <div style="font-size:13px;line-height:1.8;border-top:1px solid var(--yk-border);padding-top:10px;">
                    <div><b>Telepon/WA:</b> <?= e($viewTicket['user_phone'] ?: '-') ?></div>
                    <div><b>Kecamatan:</b> <?= e($viewTicket['user_district'] ?: 'Karanganyar') ?></div>
                    <div><b>Bergabung:</b> <?= e(!empty($viewTicket['user_joined']) ? fmt_date($viewTicket['user_joined']) : '-') ?></div>
                </div>

                <div style="margin-top:14px;display:flex;gap:8px;">
                    <a href="users.php" class="btn btn-outline btn-sm" style="width:100%;text-align:center;">
                        <i class="fa-solid fa-user"></i> Lihat Data User
                    </a>
                </div>
            </div>

            <!-- Kartu Kontrol Status Cepat -->
            <div class="panel" style="border-radius:18px;padding:1.4rem;">
                <span class="eyebrow">KONTROL STATUS TIKET</span>
                <form method="post" style="margin-top:10px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="ticket_id" value="<?= $viewTicket['id'] ?>">

                    <div style="margin-bottom:12px;">
                        <select name="status" style="width:100%;padding:9px;border-radius:10px;border:1px solid var(--yk-border);background:var(--yk-surface);color:var(--yk-text);">
                            <option value="open" <?= $viewTicket['status'] === 'open' ? 'selected' : '' ?>>Menunggu Respon (Open)</option>
                            <option value="in_progress" <?= $viewTicket['status'] === 'in_progress' ? 'selected' : '' ?>>Sedang Diproses (In Progress)</option>
                            <option value="resolved" <?= $viewTicket['status'] === 'resolved' ? 'selected' : '' ?>>Terselesaikan (Resolved)</option>
                            <option value="closed" <?= $viewTicket['status'] === 'closed' ? 'selected' : '' ?>>Ditutup (Closed)</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-outline btn-sm" style="width:100%;">
                        <i class="fa-solid fa-arrows-rotate"></i> Perbarui Status
                    </button>
                </form>

                <div style="border-top:1px solid var(--yk-border);margin-top:14px;padding-top:14px;">
                    <form method="post" onsubmit="return confirm('Apakah Anda yakin ingin menghapus tiket bantuan ini beserta seluruh riwayatnya?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_ticket">
                        <input type="hidden" name="ticket_id" value="<?= $viewTicket['id'] ?>">
                        <button type="submit" class="btn btn-outline btn-sm" style="width:100%;color:#ef4444;border-color:rgba(239,68,68,0.3);">
                            <i class="fa-solid fa-trash"></i> Hapus Tiket
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- ========================================== -->
    <!-- VIEW DAFTAR SEMUA TIKET ADMIN -->
    <!-- ========================================== -->

    <!-- Subnav Tabs -->
    <div class="admin-subnav">
        <a href="help_requests.php?status=pending" class="<?= $statusFilter === 'pending' ? 'active' : '' ?>">
            <i class="fa-solid fa-clock"></i> Perlu Ditangani (<?= $countPending ?>)
        </a>
        <a href="help_requests.php?status=open" class="<?= $statusFilter === 'open' ? 'active' : '' ?>">
            Menunggu Respon (<?= $countOpen ?>)
        </a>
        <a href="help_requests.php?status=in_progress" class="<?= $statusFilter === 'in_progress' ? 'active' : '' ?>">
            Sedang Diproses (<?= $countProgress ?>)
        </a>
        <a href="help_requests.php?status=resolved" class="<?= $statusFilter === 'resolved' ? 'active' : '' ?>">
            <i class="fa-solid fa-circle-check"></i> Selesai (<?= $countResolved ?>)
        </a>
        <a href="help_requests.php?status=all" class="<?= $statusFilter === 'all' ? 'active' : '' ?>">
            Semua Tiket (<?= $countAll ?>)
        </a>
    </div>

    <!-- Search & Filter Bar -->
    <div style="background:var(--yk-surface);border:1px solid var(--yk-border);border-radius:16px;padding:1rem 1.2rem;margin-bottom:1.5rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <form method="get" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;flex:1;">
            <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
            <input type="text" name="q" value="<?= e($searchQuery) ?>" placeholder="Cari kode tiket, subjek, nama atau email pemohon..." style="min-width:280px;border-radius:10px;border:1px solid var(--yk-border);padding:8px 12px;background:var(--yk-bg);color:var(--yk-text);font-family:inherit;font-size:13.5px;">
            
            <button type="submit" class="btn btn-sm btn-primary">
                <i class="fa-solid fa-magnifying-glass"></i> Cari
            </button>
            <?php if ($searchQuery !== ''): ?>
                <a href="help_requests.php?status=<?= urlencode($statusFilter) ?>" class="btn btn-sm btn-outline">
                    Reset
                </a>
            <?php endif; ?>
        </form>
        <span class="muted" style="font-size:13px;">
            Menampilkan <?= count($tickets) ?> tiket
        </span>
    </div>

    <!-- Tabel Tiket Bantuan -->
    <section class="panel" style="border-radius:20px;overflow:hidden;">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode & Subjek</th>
                        <th>Pemohon (User)</th>
                        <th>Kategori & Prioritas</th>
                        <th>Status</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tickets)): ?>
                        <tr>
                            <td colspan="6" style="text-align:center;padding:2.5rem 1rem;color:var(--yk-muted);">
                                <i class="fa-solid fa-inbox" style="font-size:32px;margin-bottom:8px;display:block;"></i>
                                Tidak ada tiket bantuan yang cocok dengan filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tickets as $t): ?>
                            <tr>
                                <td>
                                    <div style="font-family:monospace;font-weight:700;color:var(--yk-primary);font-size:12.5px;">
                                        #<?= e($t['ticket_code']) ?>
                                    </div>
                                    <a href="help_requests.php?view=<?= $t['id'] ?>" style="font-weight:700;color:inherit;text-decoration:none;display:block;margin:2px 0;">
                                        <?= e(mb_strimwidth($t['subject'], 0, 48, '...')) ?>
                                    </a>
                                    <small class="muted" style="display:block;">
                                        <?= e(mb_strimwidth($t['message'], 0, 65, '...')) ?>
                                    </small>
                                </td>
                                <td>
                                    <div style="display:flex;align-items:center;gap:8px;">
                                        <?php if (!empty($t['user_avatar'])): ?>
                                            <span class="avatar has-photo" style="width:32px;height:32px;"><img src="<?= e(avatar_url($t['user_avatar'])) ?>" alt="Avatar"></span>
                                        <?php else: ?>
                                            <span class="avatar" style="width:32px;height:32px;font-size:11px;"><?= e(initials($t['user_name'] ?? 'User')) ?></span>
                                        <?php endif; ?>
                                        <div>
                                            <b><?= e($t['user_name'] ?? 'Pengguna') ?></b>
                                            <small class="muted" style="display:block;"><?= e($t['user_district'] ?: 'Karanganyar') ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div style="margin-bottom:4px;">
                                        <span class="pill" style="font-size:11px;"><?= e($t['category']) ?></span>
                                    </div>
                                    <span class="priority-badge <?= e($t['priority']) ?>">
                                        <?= ucfirst(e($t['priority'])) ?>
                                    </span>
                                    <?php if (!empty($t['attachment'])): ?>
                                        <span title="Ada berkas lampiran" style="margin-left:4px;color:var(--yk-primary);"><i class="fa-solid fa-paperclip"></i></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="ticket-status-badge <?= e($t['status']) ?>">
                                        <i class="fa-solid <?= $t['status'] === 'open' ? 'fa-clock' : ($t['status'] === 'in_progress' ? 'fa-spinner fa-spin' : ($t['status'] === 'resolved' ? 'fa-circle-check' : 'fa-lock')) ?>"></i>
                                        <?= $t['status'] === 'open' ? 'Menunggu' : ($t['status'] === 'in_progress' ? 'Diproses' : ($t['status'] === 'resolved' ? 'Selesai' : 'Ditutup')) ?>
                                    </span>
                                    <?php if ($t['reply_count'] > 0): ?>
                                        <small class="muted" style="display:block;margin-top:4px;">
                                            <i class="fa-solid fa-comments"></i> <?= $t['reply_count'] ?> balasan
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div><?= e(fmt_date($t['created_at'])) ?></div>
                                    <small class="muted"><?= e(date('H:i', strtotime($t['created_at']))) ?> WIB</small>
                                </td>
                                <td>
                                    <a class="btn btn-sm btn-primary" href="help_requests.php?view=<?= $t['id'] ?>" title="Tanggapi Tiket">
                                        <i class="fa-solid fa-reply"></i> Tanggapi
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
