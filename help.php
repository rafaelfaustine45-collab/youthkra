<?php
$page_title = 'Pusat Bantuan & Dukungan';
require_once 'includes/functions.php';
require_login();

$me = user();
ensure_help_center_schema();

$categories = [
    'Kendala E-Sertifikat & Barcode',
    'Akun, Profil & Keamanan',
    'Modul Belajar, Kuis & Tugas Akhir',
    'Pengajuan & Komunitas Pemuda',
    'Publikasi & Moderasi Karya',
    'Pendaftaran & Agenda Event',
    'Kendala Teknis & Bug Sistem',
    'Pertanyaan Umum & Masukan',
];

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_ticket') {
        $category = trim($_POST['category'] ?? '');
        $priority = strtolower(trim($_POST['priority'] ?? 'biasa'));
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (!in_array($category, $categories, true)) {
            $category = 'Pertanyaan Umum & Masukan';
        }
        if (!in_array($priority, ['biasa', 'penting', 'mendesak'], true)) {
            $priority = 'biasa';
        }

        if (mb_strlen($subject) < 5 || mb_strlen($subject) > 190) {
            flash('error', 'Subjek bantuan harus diisi antara 5 sampai 190 karakter.');
            redirect('help.php');
        }

        if (mb_strlen($message) < 10) {
            flash('error', 'Deskripsi bantuan harus diisi minimal 10 karakter secara jelas.');
            redirect('help.php');
        }

        $attachmentPath = null;
        try {
            $attachmentPath = upload_help_attachment('attachment');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect('help.php');
        }

        // Generate unique ticket code
        $ticketCode = 'YK-HLP-' . date('ym') . '-' . strtoupper(bin2hex(random_bytes(3)));

        try {
            db_exec(
                'INSERT INTO help_tickets(ticket_code, user_id, category, priority, subject, message, attachment, status, created_at) VALUES(?,?,?,?,?,?,?,?,NOW())',
                [$ticketCode, (int)$me['id'], $category, $priority, $subject, $message, $attachmentPath, 'open']
            );

            // Notify user
            notify(
                (int)$me['id'],
                'Tiket Bantuan Terkirim #' . $ticketCode,
                'Pengajuan bantuanmu telah masuk ke antrean admin. Tim Youthkra akan segera menindaklanjutinya.',
                'info'
            );

            flash('success', 'Pengajuan bantuanmu berhasil dikirimkan dengan kode #' . $ticketCode . '. Tim admin akan segera meninjaunya.');
            redirect('help.php?ticket=' . urlencode($ticketCode));
        } catch (Throwable $e) {
            flash('error', 'Gagal mengirim tiket bantuan: ' . $e->getMessage());
            redirect('help.php');
        }
    } elseif ($action === 'reply_ticket') {
        $ticketId = (int)($_POST['ticket_id'] ?? 0);
        $replyText = trim($_POST['reply_message'] ?? '');

        $ticket = db_one('SELECT * FROM help_tickets WHERE id=? AND user_id=?', [$ticketId, (int)$me['id']]);
        if (!$ticket) {
            flash('error', 'Tiket bantuan tidak ditemukan.');
            redirect('help.php');
        }

        if ($ticket['status'] === 'closed') {
            flash('error', 'Tiket ini telah ditutup.');
            redirect('help.php?ticket=' . urlencode($ticket['ticket_code']));
        }

        if (mb_strlen($replyText) < 2) {
            flash('error', 'Pesan balasan tidak boleh kosong.');
            redirect('help.php?ticket=' . urlencode($ticket['ticket_code']));
        }

        $replyAttachment = null;
        try {
            $replyAttachment = upload_help_attachment('reply_attachment');
        } catch (Throwable $e) {
            flash('error', $replyAttachment ? $e->getMessage() : 'Gagal upload file');
            redirect('help.php?ticket=' . urlencode($ticket['ticket_code']));
        }

        try {
            db_exec(
                'INSERT INTO help_ticket_replies(ticket_id, user_id, is_admin, message, attachment, created_at) VALUES(?,?,0,?,?,NOW())',
                [$ticketId, (int)$me['id'], $replyText, $replyAttachment]
            );

            // Update status: If resolved, change back to in_progress so admin notices user replied
            if ($ticket['status'] === 'resolved') {
                db_exec("UPDATE help_tickets SET status='in_progress', updated_at=NOW() WHERE id=?", [$ticketId]);
            } else {
                db_exec('UPDATE help_tickets SET updated_at=NOW() WHERE id=?', [$ticketId]);
            }

            flash('success', 'Tanggapan kamu berhasil dikirimkan.');
            redirect('help.php?ticket=' . urlencode($ticket['ticket_code']));
        } catch (Throwable $e) {
            flash('error', 'Gagal mengirimkan balasan: ' . $e->getMessage());
            redirect('help.php?ticket=' . urlencode($ticket['ticket_code']));
        }
    } elseif ($action === 'resolve_ticket') {
        $ticketId = (int)($_POST['ticket_id'] ?? 0);
        $ticket = db_one('SELECT * FROM help_tickets WHERE id=? AND user_id=?', [$ticketId, (int)$me['id']]);
        if ($ticket) {
            db_exec("UPDATE help_tickets SET status='resolved', updated_at=NOW() WHERE id=?", [$ticketId]);
            flash('success', 'Tiket #' . $ticket['ticket_code'] . ' berhasil ditandai sebagai terselesaikan. Terima kasih!');
            redirect('help.php?ticket=' . urlencode($ticket['ticket_code']));
        }
    }
}

// Active single ticket view
$viewCode = trim($_GET['ticket'] ?? '');
$activeTicket = null;
$ticketReplies = [];

if ($viewCode !== '') {
    $activeTicket = db_one('SELECT * FROM help_tickets WHERE ticket_code=? AND user_id=?', [$viewCode, (int)$me['id']]);
    if ($activeTicket) {
        $ticketReplies = db_all(
            'SELECT r.*, u.name, u.role, u.avatar 
             FROM help_ticket_replies r 
             LEFT JOIN users u ON u.id=r.user_id 
             WHERE r.ticket_id=? 
             ORDER BY r.created_at ASC',
            [$activeTicket['id']]
        );
    }
}

// Data for main Help Center view
$statusFilter = trim($_GET['status'] ?? 'all');
if (!in_array($statusFilter, ['all', 'open', 'in_progress', 'resolved', 'closed'], true)) {
    $statusFilter = 'all';
}

$whereClause = 'WHERE user_id=?';
$params = [(int)$me['id']];
if ($statusFilter !== 'all') {
    $whereClause .= ' AND status=?';
    $params[] = $statusFilter;
}

$myTickets = db_all(
    "SELECT t.*,
            (SELECT COUNT(*) FROM help_ticket_replies r WHERE r.ticket_id=t.id) AS reply_count,
            (SELECT MAX(r.created_at) FROM help_ticket_replies r WHERE r.ticket_id=t.id) AS last_reply_at
     FROM help_tickets t
     $whereClause
     ORDER BY (t.status IN ('open', 'in_progress')) DESC, t.updated_at DESC",
    $params
);

$countAll = (int)(db_one('SELECT COUNT(*) c FROM help_tickets WHERE user_id=?', [(int)$me['id']])['c'] ?? 0);
$countOpen = (int)(db_one("SELECT COUNT(*) c FROM help_tickets WHERE user_id=? AND status='open'", [(int)$me['id']])['c'] ?? 0);
$countProgress = (int)(db_one("SELECT COUNT(*) c FROM help_tickets WHERE user_id=? AND status='in_progress'", [(int)$me['id']])['c'] ?? 0);
$countResolved = (int)(db_one("SELECT COUNT(*) c FROM help_tickets WHERE user_id=? AND status='resolved'", [(int)$me['id']])['c'] ?? 0);

include 'includes/header.php';
?>

<style>
/* Help Center Styles */
.help-hero {
    background: linear-gradient(135deg, rgba(79, 70, 229, 0.12), rgba(6, 182, 212, 0.08));
    border: 1px solid rgba(79, 70, 229, 0.2);
    border-radius: 24px;
    padding: 2.2rem;
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1.5rem;
}
.help-hero-content {
    max-width: 680px;
}
.help-hero-icon {
    width: 68px;
    height: 68px;
    border-radius: 20px;
    background: linear-gradient(135deg, var(--yk-primary), var(--yk-primary-2));
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 30px;
    box-shadow: 0 10px 25px rgba(79, 70, 229, 0.35);
    margin-bottom: 1.2rem;
}
.help-cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 1.2rem;
    margin-bottom: 2rem;
}
.help-quick-card {
    background: var(--yk-surface);
    border: 1px solid var(--yk-border);
    border-radius: 18px;
    padding: 1.4rem;
    transition: transform 0.2s, box-shadow 0.2s, border-color 0.2s;
    cursor: pointer;
    text-decoration: none;
    color: inherit;
    display: block;
}
.help-quick-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--yk-shadow);
    border-color: var(--yk-primary);
}
.help-quick-card .icon-box {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    margin-bottom: 1rem;
}
.help-quick-card h3 {
    font-size: 16px;
    margin: 0 0 6px;
}
.help-quick-card p {
    font-size: 13px;
    margin: 0;
    color: var(--yk-muted);
}

/* Tabs & Filter */
.help-subnav {
    display: flex;
    gap: 8px;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
}
.help-subnav a {
    padding: 8px 16px;
    border-radius: 12px;
    font-size: 13.5px;
    font-weight: 600;
    border: 1px solid var(--yk-border);
    background: var(--yk-surface);
    color: var(--yk-muted);
    transition: 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.help-subnav a:hover,
.help-subnav a.active {
    background: var(--yk-primary);
    color: #fff;
    border-color: var(--yk-primary);
    box-shadow: 0 4px 14px rgba(79, 70, 229, 0.25);
}

/* Ticket Cards */
.ticket-list {
    display: grid;
    gap: 1rem;
    margin-bottom: 2rem;
}
.ticket-item {
    background: var(--yk-surface);
    border: 1px solid var(--yk-border);
    border-radius: 18px;
    padding: 1.4rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1.2rem;
    transition: 0.2s;
}
.ticket-item:hover {
    border-color: var(--yk-primary);
    box-shadow: var(--yk-shadow);
}
.ticket-main {
    flex: 1 1 340px;
}
.ticket-header-meta {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 6px;
    flex-wrap: wrap;
}
.ticket-code {
    font-family: monospace;
    font-weight: 700;
    font-size: 13px;
    color: var(--yk-primary);
    background: rgba(79, 70, 229, 0.1);
    padding: 2px 8px;
    border-radius: 6px;
}
.ticket-title {
    font-size: 17px;
    font-weight: 700;
    margin: 4px 0 8px;
    line-height: 1.3;
}
.ticket-snippet {
    font-size: 13.5px;
    color: var(--yk-muted);
    margin: 0 0 10px;
    line-height: 1.45;
}
.ticket-foot-meta {
    display: flex;
    gap: 16px;
    font-size: 12.5px;
    color: var(--yk-muted);
    flex-wrap: wrap;
}
.ticket-foot-meta span {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

/* Status Badges */
.status-pill {
    font-size: 11px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.status-pill.open {
    background: #fef3c7;
    color: #b45309;
    border: 1px solid #fde68a;
}
.status-pill.in_progress {
    background: #e0f2fe;
    color: #0369a1;
    border: 1px solid #bae6fd;
}
.status-pill.resolved {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
}
.status-pill.closed {
    background: #f1f5f9;
    color: #64748b;
    border: 1px solid #e2e8f0;
}
[data-theme="dark"] .status-pill.open {
    background: rgba(180, 83, 9, 0.2);
    color: #fde68a;
    border-color: rgba(253, 230, 138, 0.3);
}
[data-theme="dark"] .status-pill.in_progress {
    background: rgba(3, 105, 161, 0.2);
    color: #7dd3fc;
    border-color: rgba(125, 211, 252, 0.3);
}
[data-theme="dark"] .status-pill.resolved {
    background: rgba(21, 128, 61, 0.2);
    color: #86efac;
    border-color: rgba(134, 239, 172, 0.3);
}

/* Priority Badges */
.priority-pill {
    font-size: 10.5px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 6px;
}
.priority-pill.biasa {
    background: #f1f5f9;
    color: #64748b;
}
.priority-pill.penting {
    background: #ffedd5;
    color: #c2410c;
}
.priority-pill.mendesak {
    background: #fee2e2;
    color: #b91c1c;
}

/* Detailed Thread View */
.thread-container {
    max-width: 900px;
    margin: 0 auto 3rem;
}
.thread-card {
    background: var(--yk-surface);
    border: 1px solid var(--yk-border);
    border-radius: 20px;
    padding: 1.8rem;
    margin-bottom: 1.5rem;
    box-shadow: var(--yk-shadow);
}
.thread-sender-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 1rem;
    padding-bottom: 0.8rem;
    border-bottom: 1px solid var(--yk-border);
}
.thread-user-info {
    display: flex;
    align-items: center;
    gap: 12px;
}
.thread-user-info .avatar {
    width: 44px;
    height: 44px;
    border-radius: 12px;
}
.thread-bubble-body {
    font-size: 15px;
    line-height: 1.65;
    white-space: pre-wrap;
    word-break: break-word;
}
.thread-card.is-admin {
    border-color: rgba(124, 58, 237, 0.35);
    background: linear-gradient(180deg, rgba(79, 70, 229, 0.03), transparent);
    box-shadow: 0 8px 30px rgba(124, 58, 237, 0.08);
}
.attachment-card {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 8px 14px;
    border-radius: 12px;
    background: var(--yk-bg);
    border: 1px solid var(--yk-border);
    margin-top: 1rem;
    font-size: 13px;
    font-weight: 600;
    color: var(--yk-primary);
    text-decoration: none;
    transition: 0.2s;
}
.attachment-card:hover {
    background: rgba(79, 70, 229, 0.08);
    border-color: var(--yk-primary);
}

/* FAQ Accordion */
.faq-wrap {
    margin-top: 2rem;
}
.faq-item {
    background: var(--yk-surface);
    border: 1px solid var(--yk-border);
    border-radius: 14px;
    margin-bottom: 0.8rem;
    overflow: hidden;
    transition: 0.2s;
}
.faq-question {
    width: 100%;
    text-align: left;
    padding: 1.1rem 1.4rem;
    background: transparent;
    border: none;
    font-family: inherit;
    font-size: 15.5px;
    font-weight: 700;
    color: var(--yk-text);
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}
.faq-question i {
    transition: transform 0.2s;
    font-size: 14px;
    color: var(--yk-muted);
}
.faq-item.is-open .faq-question i {
    transform: rotate(180deg);
    color: var(--yk-primary);
}
.faq-answer {
    display: none;
    padding: 0 1.4rem 1.2rem;
    font-size: 14px;
    color: var(--yk-muted);
    line-height: 1.6;
}
.faq-item.is-open .faq-answer {
    display: block;
}

/* Form in Modal */
.modal-form-group {
    margin-bottom: 1.1rem;
}
.modal-form-group label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 5px;
}
.modal-form-group input,
.modal-form-group select,
.modal-form-group textarea {
    width: 100%;
    border-radius: 12px;
    border: 1px solid var(--yk-border);
    background: var(--yk-bg);
    color: var(--yk-text);
    padding: 10px 14px;
    font-family: inherit;
    font-size: 14px;
    box-sizing: border-box;
}
.modal-form-group input:focus,
.modal-form-group select:focus,
.modal-form-group textarea:focus {
    outline: none;
    border-color: var(--yk-primary);
    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
}
</style>

<?php if ($activeTicket): ?>
    <!-- ========================================== -->
    <!-- VIEW: DETAIL PERCAKAPAN TIKET BANTUAN -->
    <!-- ========================================== -->
    <div class="page-head reveal">
        <div>
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
                <a href="help.php" class="btn btn-sm btn-outline" style="padding:4px 10px;">
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke Pusat Bantuan
                </a>
                <span class="ticket-code">#<?= e($activeTicket['ticket_code']) ?></span>
            </div>
            <h1 style="font-size:28px;margin:4px 0 8px;">
                <?= e($activeTicket['subject']) ?>
            </h1>
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                <span class="status-pill <?= e($activeTicket['status']) ?>">
                    <i class="fa-solid <?= $activeTicket['status'] === 'open' ? 'fa-clock' : ($activeTicket['status'] === 'in_progress' ? 'fa-spinner fa-spin' : ($activeTicket['status'] === 'resolved' ? 'fa-circle-check' : 'fa-lock')) ?>"></i>
                    <?= $activeTicket['status'] === 'open' ? 'Menunggu Respon' : ($activeTicket['status'] === 'in_progress' ? 'Sedang Diproses' : ($activeTicket['status'] === 'resolved' ? 'Terselesaikan' : 'Ditutup')) ?>
                </span>
                <span class="pill"><?= e($activeTicket['category']) ?></span>
                <span class="priority-pill <?= e($activeTicket['priority']) ?>">Prioritas: <?= ucfirst(e($activeTicket['priority'])) ?></span>
                <small class="muted"><i class="fa-regular fa-calendar"></i> Diajukan: <?= e(date('d M Y, H:i', strtotime($activeTicket['created_at']))) ?> WIB</small>
            </div>
        </div>
        <div class="head-actions">
            <?php if ($activeTicket['status'] !== 'resolved' && $activeTicket['status'] !== 'closed'): ?>
                <form method="post" data-yk-confirm="Tandai kendala ini sudah terselesaikan?" data-yk-title="Tandai Selesai" data-yk-type="success" data-yk-ok="Ya, Sudah Selesai" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="resolve_ticket">
                    <input type="hidden" name="ticket_id" value="<?= $activeTicket['id'] ?>">
                    <button class="btn btn-outline" type="submit" style="color:#16a34a;border-color:rgba(22,163,74,0.3);">
                        <i class="fa-solid fa-check"></i> Masalah Sudah Selesai
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="thread-container">
        <!-- Tiket Awal Pengguna -->
        <article class="thread-card reveal">
            <div class="thread-sender-head">
                <div class="thread-user-info">
                    <?php $uAvatar = user_avatar_path($me); ?>
                    <?php if ($uAvatar): ?>
                        <span class="avatar has-photo"><img src="<?= e(avatar_url($uAvatar)) ?>" alt="Avatar"></span>
                    <?php else: ?>
                        <span class="avatar"><?= e(initials($me['name'])) ?></span>
                    <?php endif; ?>
                    <div>
                        <b><?= e($me['name']) ?></b> <small class="pill" style="font-size:10px;">Pengaju Tiket</small>
                        <div class="muted" style="font-size:12px;"><?= e(date('d M Y, H:i', strtotime($activeTicket['created_at']))) ?> WIB</div>
                    </div>
                </div>
                <span class="ticket-code" style="font-size:11px;">Pengajuan Pertama</span>
            </div>
            <div class="thread-bubble-body">
                <?= nl2br(e($activeTicket['message'])) ?>
            </div>
            <?php if (!empty($activeTicket['attachment'])): ?>
                <div>
                    <a class="attachment-card" href="<?= e(help_attachment_url($activeTicket['attachment'])) ?>" target="_blank" download>
                        <i class="fa-solid fa-paperclip"></i>
                        <span>Lihat Berkas Lampiran</span>
                        <i class="fa-solid fa-arrow-down" style="font-size:11px;"></i>
                    </a>
                </div>
            <?php endif; ?>
        </article>

        <!-- Daftar Tanggapan / Balasan -->
        <?php foreach ($ticketReplies as $rep): ?>
            <article class="thread-card <?= $rep['is_admin'] ? 'is-admin' : '' ?> reveal">
                <div class="thread-sender-head">
                    <div class="thread-user-info">
                        <?php if ($rep['is_admin']): ?>
                            <span class="avatar" style="background:linear-gradient(135deg, var(--yk-primary), #7c3aed);color:#fff;">
                                <i class="fa-solid fa-headset"></i>
                            </span>
                            <div>
                                <b><?= e($rep['name'] ?? 'Admin Youthkra') ?></b>
                                <span class="pill purple" style="font-size:10px;margin-left:4px;">
                                    <i class="fa-solid fa-shield-halved"></i> Tim Resmi Admin YOUTHKRA
                                </span>
                                <div class="muted" style="font-size:12px;"><?= e(date('d M Y, H:i', strtotime($rep['created_at']))) ?> WIB</div>
                            </div>
                        <?php else: ?>
                            <?php if (!empty($rep['avatar'])): ?>
                                <span class="avatar has-photo"><img src="<?= e(avatar_url($rep['avatar'])) ?>" alt="Avatar"></span>
                            <?php else: ?>
                                <span class="avatar"><?= e(initials($rep['name'] ?? $me['name'])) ?></span>
                            <?php endif; ?>
                            <div>
                                <b><?= e($rep['name'] ?? $me['name']) ?></b>
                                <span class="pill" style="font-size:10px;margin-left:4px;">Kamu</span>
                                <div class="muted" style="font-size:12px;"><?= e(date('d M Y, H:i', strtotime($rep['created_at']))) ?> WIB</div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="thread-bubble-body">
                    <?= nl2br(e($rep['message'])) ?>
                </div>
                <?php if (!empty($rep['attachment'])): ?>
                    <div>
                        <a class="attachment-card" href="<?= e(help_attachment_url($rep['attachment'])) ?>" target="_blank" download>
                            <i class="fa-solid fa-paperclip"></i>
                            <span>Lihat Lampiran Balasan</span>
                            <i class="fa-solid fa-arrow-down" style="font-size:11px;"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>

        <!-- Form Tambah Balasan / Tanggapan Lanjutan -->
        <?php if ($activeTicket['status'] !== 'closed'): ?>
            <section class="panel reveal" style="border-radius:20px;padding:1.8rem;margin-top:2rem;">
                <div style="margin-bottom:1rem;">
                    <span class="eyebrow purple">RESPON LANJUTAN</span>
                    <h3 style="margin:4px 0;">Kirim Tanggapan atau Informasi Tambahan</h3>
                    <p class="muted" style="font-size:13.5px;margin:0;">Jika admin meminta informasi pendukung atau Anda butuh penjelasan tambahan, tulis di bawah ini.</p>
                </div>

                <form method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reply_ticket">
                    <input type="hidden" name="ticket_id" value="<?= $activeTicket['id'] ?>">

                    <div class="modal-form-group">
                        <label for="reply_message">Pesan Anda <span style="color:#ef4444;">*</span></label>
                        <textarea id="reply_message" name="reply_message" rows="4" required placeholder="Tuliskan tanggapan atau penjelasan tambahan kamu..."></textarea>
                    </div>

                    <div class="modal-form-group">
                        <label for="reply_attachment">Lampiran Tambahan (Opsional, JPG/PNG/PDF/DOC/ZIP maks 10MB)</label>
                        <input type="file" id="reply_attachment" name="reply_attachment" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.zip,.rar">
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1.5rem;flex-wrap:wrap;gap:10px;">
                        <span class="muted" style="font-size:12.5px;"><i class="fa-solid fa-lock"></i> Komunikasi ini hanya dapat diakses oleh Anda dan Admin YOUTHKRA.</span>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-paper-plane"></i> Kirimkan Balasan
                        </button>
                    </div>
                </form>
            </section>
        <?php else: ?>
            <div class="panel" style="text-align:center;padding:2rem;margin-top:1.5rem;border-radius:20px;">
                <i class="fa-solid fa-lock" style="font-size:32px;color:var(--yk-muted);margin-bottom:10px;"></i>
                <h3>Tiket Bantuan Ini Telah Ditutup</h3>
                <p class="muted" style="max-width:500px;margin:0 auto 15px;">Kendala ini telah ditutup oleh admin. Jika Anda memiliki masalah lain, silakan ajukan tiket bantuan baru.</p>
                <button type="button" class="btn btn-primary" onclick="openModal('ticketModal')">
                    <i class="fa-solid fa-plus"></i> Ajukan Bantuan Baru
                </button>
            </div>
        <?php endif; ?>
    </div>

<?php else: ?>
    <!-- ========================================== -->
    <!-- VIEW: BERANDA PUSAT BANTUAN UTAMA -->
    <!-- ========================================== -->

    <!-- Hero Banner -->
    <div class="help-hero reveal">
        <div class="help-hero-content">
            <div class="help-hero-icon">
                <i class="fa-solid fa-headset"></i>
            </div>
            <span class="eyebrow purple" style="font-size:11px;">LAYANAN PENGADUAN & DUKUNGAN ADMIN</span>
            <h1 style="margin:6px 0 10px;">Ada yang bisa kami bantu hari ini?</h1>
            <p style="font-size:15px;line-height:1.6;margin:0 0 1.2rem;">
                Punya kendala teknis, pertanyaan sertifikat, pembuatan komunitas, atau butuh bantuan admin Disparpora YOUTHKRA? Tim kami siap membantumu.
            </p>
            <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
                <button type="button" class="btn btn-primary" onclick="openModal('ticketModal')">
                    <i class="fa-solid fa-paper-plane"></i> Ajukan Bantuan ke Admin
                </button>
                <a href="#faqSection" class="btn btn-outline">
                    <i class="fa-solid fa-circle-question"></i> Lihat Tanya Jawab (FAQ)
                </a>
            </div>
        </div>
        <div style="text-align:center;min-width:180px;">
            <div style="background:var(--yk-surface);border:1px solid var(--yk-border);border-radius:18px;padding:1.4rem;box-shadow:var(--yk-shadow);">
                <div style="font-size:28px;font-weight:800;color:var(--yk-primary);"><?= $countOpen + $countProgress ?></div>
                <div style="font-size:12px;font-weight:700;color:var(--yk-muted);text-transform:uppercase;letter-spacing:0.04em;">Tiket Aktif Kamu</div>
                <div style="margin-top:10px;font-size:12px;color:var(--yk-muted);">
                    <?= $countResolved ?> masalah terselesaikan
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Topic Cards -->
    <div class="help-cards-grid reveal">
        <div class="help-quick-card" onclick="openModalWithCategory('Kendala E-Sertifikat & Barcode')">
            <div class="icon-box" style="background:#e0e7ff;color:#4f46e5;">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <h3>E-Sertifikat & Kelulusan</h3>
            <p>Kendala cetak sertifikat, barcode tidak terbaca, atau status lulus.</p>
        </div>
        <div class="help-quick-card" onclick="openModalWithCategory('Pengajuan & Komunitas Pemuda')">
            <div class="icon-box" style="background:#fce7f3;color:#db2777;">
                <i class="fa-solid fa-people-group"></i>
            </div>
            <h3>Komunitas & Event</h3>
            <p>Persetujuan komunitas baru, kendala anggota, atau tiket event.</p>
        </div>
        <div class="help-quick-card" onclick="openModalWithCategory('Publikasi & Moderasi Karya')">
            <div class="icon-box" style="background:#fef3c7;color:#d97706;">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
            </div>
            <h3>Moderasi Karya Pemuda</h3>
            <p>Kurasi karya belum tayang, revisi foto, atau hak cipta portofolio.</p>
        </div>
        <div class="help-quick-card" onclick="openModalWithCategory('Akun, Profil & Keamanan')">
            <div class="icon-box" style="background:#dcfce7;color:#16a34a;">
                <i class="fa-solid fa-user-shield"></i>
            </div>
            <h3>Akun & Keamanan</h3>
            <p>Ubah identitas, lupa sandi, atau verifikasi email & KTP pemuda.</p>
        </div>
    </div>

    <!-- Subnav Tabs: Tiket Bantuan Saya -->
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;flex-wrap:wrap;gap:10px;">
        <div>
            <span class="eyebrow">STATUS PENGADUAN</span>
            <h2 style="margin:2px 0;">Riwayat Bantuan Saya</h2>
        </div>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('ticketModal')">
            <i class="fa-solid fa-plus"></i> Buat Tiket Baru
        </button>
    </div>

    <div class="help-subnav">
        <a href="help.php?status=all" class="<?= $statusFilter === 'all' ? 'active' : '' ?>">
            Semua (<?= $countAll ?>)
        </a>
        <a href="help.php?status=open" class="<?= $statusFilter === 'open' ? 'active' : '' ?>">
            <i class="fa-solid fa-clock"></i> Menunggu Respon (<?= $countOpen ?>)
        </a>
        <a href="help.php?status=in_progress" class="<?= $statusFilter === 'in_progress' ? 'active' : '' ?>">
            <i class="fa-solid fa-spinner"></i> Sedang Diproses (<?= $countProgress ?>)
        </a>
        <a href="help.php?status=resolved" class="<?= $statusFilter === 'resolved' ? 'active' : '' ?>">
            <i class="fa-solid fa-circle-check"></i> Selesai (<?= $countResolved ?>)
        </a>
    </div>

    <!-- Daftar Tiket -->
    <?php if (empty($myTickets)): ?>
        <div class="panel empty-state reveal" style="text-align:center;padding:3rem 2rem;border-radius:20px;margin-bottom:2.5rem;">
            <i class="fa-solid fa-headset" style="font-size:42px;color:var(--yk-primary);margin-bottom:14px;"></i>
            <h3>Belum Ada Tiket Bantuan<?= $statusFilter !== 'all' ? ' dengan status ini' : '' ?></h3>
            <p style="max-width:480px;margin:0 auto 16px;">
                Jika kamu memiliki kendala teknis atau pertanyaan, ajukan tiket bantuan ke admin untuk mendapatkan penanganan resmi.
            </p>
            <button type="button" class="btn btn-primary" onclick="openModal('ticketModal')">
                <i class="fa-solid fa-paper-plane"></i> Ajukan Bantuan Sekarang
            </button>
        </div>
    <?php else: ?>
        <div class="ticket-list reveal">
            <?php foreach ($myTickets as $t): ?>
                <article class="ticket-item">
                    <div class="ticket-main">
                        <div class="ticket-header-meta">
                            <span class="ticket-code">#<?= e($t['ticket_code']) ?></span>
                            <span class="status-pill <?= e($t['status']) ?>">
                                <i class="fa-solid <?= $t['status'] === 'open' ? 'fa-clock' : ($t['status'] === 'in_progress' ? 'fa-spinner fa-spin' : ($t['status'] === 'resolved' ? 'fa-circle-check' : 'fa-lock')) ?>"></i>
                                <?= $t['status'] === 'open' ? 'Menunggu Respon' : ($t['status'] === 'in_progress' ? 'Sedang Diproses' : ($t['status'] === 'resolved' ? 'Selesai' : 'Ditutup')) ?>
                            </span>
                            <span class="priority-pill <?= e($t['priority']) ?>"><?= ucfirst(e($t['priority'])) ?></span>
                            <span class="pill" style="font-size:11px;"><?= e($t['category']) ?></span>
                        </div>
                        <h3 class="ticket-title">
                            <a href="help.php?ticket=<?= urlencode($t['ticket_code']) ?>" style="color:inherit;text-decoration:none;">
                                <?= e($t['subject']) ?>
                            </a>
                        </h3>
                        <p class="ticket-snippet">
                            <?= e(mb_strimwidth($t['message'], 0, 160, '...')) ?>
                        </p>
                        <div class="ticket-foot-meta">
                            <span><i class="fa-regular fa-clock"></i> Dibuat: <?= e(fmt_date($t['created_at'])) ?></span>
                            <?php if ($t['reply_count'] > 0): ?>
                                <span style="color:var(--yk-primary);font-weight:700;">
                                    <i class="fa-solid fa-comments"></i> <?= $t['reply_count'] ?> Tanggapan
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($t['attachment'])): ?>
                                <span><i class="fa-solid fa-paperclip"></i> Ada Lampiran</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <a href="help.php?ticket=<?= urlencode($t['ticket_code']) ?>" class="btn btn-outline btn-sm">
                            Buka Percakapan <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Section FAQ & Panduan Cepat -->
    <section class="panel faq-wrap reveal" id="faqSection" style="padding:2.2rem;border-radius:22px;margin-bottom:2.5rem;">
        <div style="margin-bottom:1.5rem;">
            <span class="eyebrow purple">PANDUAN & PERTANYAAN POPULER</span>
            <h2>Pertanyaan yang Sering Diajukan (FAQ)</h2>
            <p class="muted">Temukan jawaban instan seputar penggunaan platform Youthkra di bawah ini.</p>
        </div>

        <div class="faq-list">
            <div class="faq-item">
                <button type="button" class="faq-question" onclick="toggleFaq(this)">
                    <span>Bagaimana alur dan waktu penanganan tiket bantuan oleh admin?</span>
                    <i class="fa-solid fa-chevron-down"></i>
                </button>
                <div class="faq-answer">
                    Admin Disparpora YOUTHKRA memproses pengajuan bantuan setiap hari kerja (Senin - Jumat pukul 08.00 - 16.00 WIB). Rata-rata respon awal diberikan dalam waktu 1x24 jam kerja. Notifikasi akan otomatis muncul di akun Anda saat admin membalas.
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question" onclick="toggleFaq(this)">
                    <span>Kapan E-Sertifikat resmi kelulusan saya dapat diunduh?</span>
                    <i class="fa-solid fa-chevron-down"></i>
                </button>
                <div class="faq-answer">
                    E-Sertifikat resmi dengan Barcode Otentikasi ISO/IEC 15417 dapat diunduh pada menu <b>E-Sertifikat</b> setelah Anda menyelesaikan seluruh kuis materi pembelajaran dengan status lulus dan Tugas Akhir Anda telah dinilai oleh instruktur admin.
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question" onclick="toggleFaq(this)">
                    <span>Mengapa komunitas yang saya ajukan belum muncul di halaman publik?</span>
                    <i class="fa-solid fa-chevron-down"></i>
                </button>
                <div class="faq-answer">
                    Setiap komunitas baru melewati proses moderasi dan verifikasi oleh tim admin untuk memastikan kesesuaian dengan pedoman kepemudaan Karanganyar. Anda dapat memantau status persetujuan di tab <b>Pengajuan Saya</b> pada menu Komunitas.
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question" onclick="toggleFaq(this)">
                    <span>Bagaimana mekanisme kurasi karya di Galeri Pemuda?</span>
                    <i class="fa-solid fa-chevron-down"></i>
                </button>
                <div class="faq-answer">
                    Karya portofolio yang Anda unggah akan ditinjau oleh kurator admin dalam waktu 1-2 hari kerja. Setelah disetujui, karya akan terbit dan dapat dilihat, diapresiasi, dan dikomentari oleh seluruh pemuda se-Kabupaten Karanganyar.
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question" onclick="toggleFaq(this)">
                    <span>Bagaimana jika saya lupa kata sandi atau mengalami kendala login?</span>
                    <i class="fa-solid fa-chevron-down"></i>
                </button>
                <div class="faq-answer">
                    Anda dapat menggunakan fitur <b>Lupa Password</b> di halaman masuk akun. Jika nomor telepon atau email tidak aktif, ajukan permohonan melalui Pusat Bantuan ini atau hubungi layanan admin langsung dengan melampirkan identitas akun.
                </div>
            </div>
        </div>
    </section>

    <!-- Info Kantor Kontak Disparpora Karanganyar -->
    <div class="panel reveal" style="padding:1.8rem;border-radius:20px;display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;background:linear-gradient(135deg,rgba(79,70,229,0.04),transparent);">
        <div style="display:flex;align-items:center;gap:16px;">
            <div style="width:48px;height:48px;border-radius:14px;background:var(--yk-surface);border:1px solid var(--yk-border);display:flex;align-items:center;justify-content:center;color:var(--yk-primary);font-size:20px;flex-shrink:0;">
                <i class="fa-solid fa-building-columns"></i>
            </div>
            <div>
                <b style="font-size:15px;">Dinas Pariwisata, Pemuda, dan Olahraga (Disparpora) Karanganyar</b>
                <p class="muted" style="margin:2px 0 0;font-size:13px;">
                    Kompleks Perkantoran Cangakan, Jl. Lawu No. 385, Karanganyar, Jawa Tengah. Jam Layanan: Senin - Jumat (08.00 - 16.00 WIB)
                </p>
            </div>
        </div>
        <div>
            <button type="button" class="btn btn-outline btn-sm" onclick="openModal('ticketModal')">
                <i class="fa-solid fa-envelope"></i> Kirim Pesan Resmi
            </button>
        </div>
    </div>
<?php endif; ?>

<!-- ========================================== -->
<!-- MODAL: AJUKAN BANTUAN BARU KE ADMIN -->
<!-- ========================================== -->
<div class="modal" id="ticketModal">
    <div class="modal-card" style="max-width:620px;">
        <button type="button" class="modal-close" onclick="closeModal('ticketModal')" aria-label="Tutup">×</button>
        
        <div style="margin-bottom:1.4rem;">
            <span class="eyebrow purple" style="font-size:10.5px;">FORMULIR BANTUAN</span>
            <h2 style="margin:4px 0 6px;">Ajukan Bantuan ke Admin</h2>
            <p class="muted" style="font-size:13.5px;margin:0;">
                Sampaikan kendala atau pertanyaanmu dengan rinci agar tim admin dapat memberikan solusi tercepat.
            </p>
        </div>

        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_ticket">

            <div class="modal-form-group">
                <label for="ticketCategory">Kategori Masalah <span style="color:#ef4444;">*</span></label>
                <select id="ticketCategory" name="category" required>
                    <option value="" disabled selected>Pilih Kategori Kendala</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="modal-form-group">
                <label for="ticketPriority">Tingkat Prioritas</label>
                <select id="ticketPriority" name="priority">
                    <option value="biasa" selected>Biasa (Pertanyaan umum / bantuan non-mendesak)</option>
                    <option value="penting">Penting (Terkait sertifikat / tugas akhir / event)</option>
                    <option value="mendesak">Mendesak (Akun terkunci / bug sistem kritis)</option>
                </select>
            </div>

            <div class="modal-form-group">
                <label for="ticketSubject">Subjek / Judul Kendala <span style="color:#ef4444;">*</span></label>
                <input id="ticketSubject" name="subject" required maxlength="180" placeholder="Contoh: Kode barcode sertifikat tidak terbaca saat scan">
            </div>

            <div class="modal-form-group">
                <label for="ticketMessage">Deskripsi Rinci <span style="color:#ef4444;">*</span></label>
                <textarea id="ticketMessage" name="message" rows="4" required minlength="10" placeholder="Jelaskan secara jelas apa yang Anda alami, apa yang diharapkan, atau kendala yang dihadapi..."></textarea>
            </div>

            <div class="modal-form-group">
                <label for="ticketAttachment">Lampiran Bukti / Screenshot (Opsional, JPG/PNG/PDF/DOC maks 10MB)</label>
                <input type="file" id="ticketAttachment" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.zip,.rar">
                <small class="muted" style="display:block;margin-top:4px;font-size:11.5px;">Lampiran tangkapan layar (screenshot) mempercepat analisis oleh tim admin.</small>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:1.8rem;">
                <button type="button" class="btn btn-outline" onclick="closeModal('ticketModal')">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-paper-plane"></i> Kirimkan ke Admin
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleFaq(btn) {
    const item = btn.closest('.faq-item');
    if (item) {
        item.classList.toggle('is-open');
    }
}

function openModalWithCategory(catName) {
    const sel = document.getElementById('ticketCategory');
    if (sel) {
        sel.value = catName;
    }
    openModal('ticketModal');
}
</script>

<?php include 'includes/footer.php'; ?>
