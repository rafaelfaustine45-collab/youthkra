<?php
require_once 'includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$event = db_one('SELECT e.*,(SELECT COUNT(*) FROM event_registrations er WHERE er.event_id=e.id) joined FROM events e WHERE e.id=?', [$id]);
if (!$event) {
    redirect('events.php');
}

ensure_event_photo_schema();
ensure_event_checkin_schema();
$reg = db_one('SELECT * FROM event_registrations WHERE event_id=? AND user_id=?', [$id,user()['id']]);
$ticketToken = $reg ? ensure_registration_token((int)$reg['id'], $id, (int)user()['id']) : null;
$isFull = (int)$event['joined'] >= (int)$event['quota'];
$isPast = strtotime($event['event_date']) < time();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'join' && !$reg) {
        if ($isPast) {
            flash('error', 'Event ini sudah berlangsung atau telah berakhir.');
        } elseif ($isFull) {
            flash('error', 'Pendaftaran gagal karena kuota peserta sudah penuh.');
        } else {
            db_exec('INSERT IGNORE INTO event_registrations(event_id,user_id) VALUES(?,?)', [$id,user()['id']]);
            notify(user()['id'], 'Pendaftaran event berhasil', 'Kamu terdaftar di '.$event['title'].'.', 'success');
            flash('success', 'Berhasil mendaftar event.');
        }
    } elseif ($action === 'cancel' && $reg) {
        db_exec('DELETE FROM event_registrations WHERE id=?', [$reg['id']]);
        flash('success', 'Pendaftaran dibatalkan.');
    }
    redirect('event.php?id='.$id);
}

$page_title = $event['title'];
include 'includes/header.php'; ?>
<div class="single-page">
    <a class="back-link" href="events.php">← Kembali ke event</a>
    <section class="event-detail panel">
        <?php if ($evPhotoUrl = event_photo_url($event)): ?>
            <img src="<?= e($evPhotoUrl) ?>" alt="Foto <?= e($event['title']) ?>" style="width:100%;max-height:320px;object-fit:cover;border-radius:16px;margin-bottom:20px;display:block;">
        <?php endif; ?>
        <div class="detail-top">
            <span class="pill"><?= e($event['category']) ?></span>
            <?php if ($isPast): ?>
                <span class="pill" style="background:#f1f5f9; color:#64748b;">Selesai</span>
            <?php elseif ($isFull): ?>
                <span class="pill" style="background:#fee2e2; color:#ef4444; border:1px solid #fca5a5;">Kuota Penuh</span>
            <?php else: ?>
                <span class="status-dot"><i></i> Upcoming</span>
            <?php endif; ?>
        </div>
        <h1>
            <?= e($event['title']) ?>
        </h1>
        <p class="lead">
            <?= e($event['description']) ?>
        </p>
        <div class="detail-grid">
            <div>
                <small>Tanggal & waktu</small><b><?= e(date('d M Y · H:i', strtotime($event['event_date']))) ?></b>
            </div>
            <div>
                <small>Lokasi</small><b><?= e($event['location']) ?></b>
            </div>
            <div>
                <small>Peserta</small><b><?= e($event['joined']) ?> / <?= e($event['quota']) ?></b>
            </div>
        </div>
<?php
if ($reg): ?>
<form method="post" data-yk-confirm="Apakah kamu yakin ingin membatalkan pendaftaran event ini? Kuota akan dilepaskan untuk peserta lainnya." data-yk-title="Batalkan Pendaftaran Event" data-yk-type="warning" data-yk-ok="Ya, Batalkan">
    <?= csrf_field() ?><input type="hidden" name="action" value="cancel">
    <button class="btn btn-outline">
        <i class="fa-solid fa-xmark"></i> Batalkan pendaftaran
    </button>
</form>
<div class="alert success" style="margin-top:14px;">
    Kamu sudah terdaftar. Sampai ketemu di event!
</div>
<div class="panel event-qr-card">
    <div id="eventQrBox" class="event-qr-box"></div>
    <div>
        <span class="eyebrow">TIKET QR EVENT</span>
        <h3 style="margin:4px 0 6px;">Kode Tiket: <code><?= e($ticketToken) ?></code></h3>
        <?php if (!empty($reg['checked_in_at'])): ?>
            <span class="status published"><i class="fa-solid fa-circle-check"></i> Sudah Check-in (<?= e(date('d M Y H:i', strtotime($reg['checked_in_at']))) ?>)</span>
        <?php else: ?>
            <p class="muted" style="margin:0;">Tunjukkan QR Code ini ke panitia saat hadir di lokasi untuk absensi otomatis.</p>
        <?php endif; ?>
    </div>
</div>
<script src="assets/js/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.YouthkraQR && document.getElementById('eventQrBox')) {
        window.YouthkraQR.render('eventQrBox', <?= json_encode($ticketToken) ?>, {
            margin: 1,
            errorLevel: 'M',
            darkColor: '#0f172a',
            lightColor: '#ffffff'
        });
    }
});
</script>
<?php
elseif ($isPast): ?>
<button class="btn btn-outline btn-lg" disabled style="opacity:0.7; cursor:not-allowed;">
    <i class="fa-solid fa-calendar-xmark"></i> Event Telah Berakhir
</button>
<?php
elseif ($isFull): ?>
<button class="btn btn-outline btn-lg" disabled style="opacity:0.7; cursor:not-allowed;">
    <i class="fa-solid fa-ban"></i> Kuota Penuh
</button>
<?php
else: ?>
<form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="join">
    <button class="btn btn-primary btn-lg">
        Daftar event <i class="fa-solid fa-arrow-right"></i>
    </button>
</form>
<?php
endif; ?>
</section>
</div>
<?php
include 'includes/footer.php'; ?>
