<?php
$page_title = 'Manajemen Event';
require_once '../includes/functions.php';
require_admin();
ensure_event_photo_schema();
ensure_event_checkin_schema();

$photoCol = event_photo_column();
$edit = (int)($_GET['edit'] ?? 0);
$editing = $edit ? db_one('SELECT * FROM events WHERE id=?', [$edit]) : null;
$viewParticipantsId = (int)($_GET['participants'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'save';

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? 'Seminar');
        $description = trim($_POST['description'] ?? '');
        $location = trim($_POST['location'] ?? 'Online');
        $eventDate = str_replace('T', ' ', trim($_POST['event_date'] ?? ''));
        $quota = max(1, (int)($_POST['quota'] ?? 100));

        $uploadedPhoto = null;
        try {
            $uploadedPhoto = upload_image('event_photo', 'events', 'event_');
        } catch (Throwable $e) {
            flash('error', 'Gagal mengunggah foto acara: ' . $e->getMessage());
            redirect($id ? 'events.php?edit=' . $id : 'events.php');
        }

        if ($id) {
            $existingEvent = db_one('SELECT * FROM events WHERE id=?', [$id]);
            $currentPhoto = event_photo_path($existingEvent);
            $removePhoto = !empty($_POST['remove_photo']);
            $finalPhoto = $uploadedPhoto ?? ($removePhoto ? null : $currentPhoto);

            db_exec(
                "UPDATE events SET title=?, category=?, description=?, location=?, event_date=?, quota=?, {$photoCol}=? WHERE id=?",
                [$title, $category, $description, $location, $eventDate, $quota, $finalPhoto, $id]
            );
            flash('success', 'Event diperbarui.');
        } else {
            db_exec(
                "INSERT INTO events(title, category, description, location, event_date, quota, {$photoCol}) VALUES(?,?,?,?,?,?,?)",
                [$title, $category, $description, $location, $eventDate, $quota, $uploadedPhoto]
            );
            flash('success', 'Event ditambahkan.');
        }
        redirect('events.php');
    } elseif ($action === 'checkin') {
        $ticketCode = strtoupper(trim($_POST['ticket_code'] ?? ''));
        $reg = $ticketCode !== '' ? db_one(
            'SELECT er.*, u.name AS user_name, e.title AS event_title FROM event_registrations er JOIN users u ON u.id=er.user_id JOIN events e ON e.id=er.event_id WHERE er.checkin_token=? LIMIT 1',
            [$ticketCode]
        ) : null;
        if (!$reg) {
            flash('error', 'Kode tiket QR "' . $ticketCode . '" tidak ditemukan.');
        } elseif (!empty($reg['checked_in_at'])) {
            flash('info', $reg['user_name'] . ' sudah check-in sebelumnya pada ' . date('d M Y H:i', strtotime($reg['checked_in_at'])) . '.');
        } else {
            db_exec('UPDATE event_registrations SET checked_in_at=NOW() WHERE id=?', [$reg['id']]);
            notify((int)$reg['user_id'], 'Check-in Event Berhasil', 'Kehadiranmu di "' . $reg['event_title'] . '" sudah tercatat.', 'success');
            flash('success', 'Check-in berhasil untuk ' . $reg['user_name'] . ' (' . $reg['event_title'] . ').');
        }
        redirect('events.php');
    } elseif ($action === 'checkin_reg') {
        $regId = (int)($_POST['reg_id'] ?? 0);
        $eventId = (int)($_POST['event_id'] ?? 0);
        $reg = $regId ? db_one(
            'SELECT er.*, u.name AS user_name, e.title AS event_title FROM event_registrations er JOIN users u ON u.id=er.user_id JOIN events e ON e.id=er.event_id WHERE er.id=?',
            [$regId]
        ) : null;
        if ($reg && empty($reg['checked_in_at'])) {
            db_exec('UPDATE event_registrations SET checked_in_at=NOW() WHERE id=?', [$reg['id']]);
            notify((int)$reg['user_id'], 'Check-in Event Berhasil', 'Kehadiranmu di "' . $reg['event_title'] . '" sudah tercatat.', 'success');
            flash('success', 'Check-in berhasil untuk ' . $reg['user_name'] . '.');
        }
        redirect('events.php?participants=' . ($eventId ?: (int)($reg['event_id'] ?? 0)));
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        db_exec('DELETE FROM event_registrations WHERE event_id=?', [$id]);
        db_exec('DELETE FROM events WHERE id=?', [$id]);
        flash('success', 'Event dihapus.');
        redirect('events.php');
    }
}

$selectedEvent = $viewParticipantsId ? db_one('SELECT * FROM events WHERE id=?', [$viewParticipantsId]) : null;
$participants = [];
if ($selectedEvent) {
    $participants = db_all(
        'SELECT er.id AS reg_id, er.registered_at, er.checkin_token, er.checked_in_at,
                u.id AS user_id, u.name, u.username, u.email, u.district, COALESCE(u.avatar, u.photo) AS avatar
         FROM event_registrations er
         JOIN users u ON u.id = er.user_id
         WHERE er.event_id = ?
         ORDER BY er.registered_at DESC',
        [$viewParticipantsId]
    );
}

$events = db_all(
    'SELECT e.*,
            (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id=e.id) joined,
            (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id=e.id AND er.checked_in_at IS NOT NULL) checked_in_count
     FROM events e
     ORDER BY e.event_date DESC'
);
$editingPhotoUrl = event_photo_url($editing);

include '_head.php'; ?>
<div class="admin-page-head">
    <div>
        <span class="eyebrow purple">EVENT MANAGEMENT</span>
        <h1>Event</h1>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-outline" href="export.php?type=events"><i class="fa-solid fa-file-csv"></i> Export CSV</a>
        <button class="btn btn-primary" onclick="openModal('eventModal')">
            + Tambah event
        </button>
    </div>
</div>

<?php if ($selectedEvent): ?>
<section class="panel" id="participantsPanel" style="margin-bottom:20px;border:1px solid rgba(99,102,241,.35);">
    <div class="yk-panel-head">
        <div style="display:flex;align-items:center;gap:12px;">
            <?php $selPhoto = event_photo_url($selectedEvent); ?>
            <?php if ($selPhoto): ?>
                <img src="<?= e($selPhoto) ?>" alt="<?= e($selectedEvent['title']) ?>" style="width:52px;height:52px;border-radius:12px;object-fit:cover;flex-shrink:0;">
            <?php else: ?>
                <span class="admin-community-fallback" style="width:52px;height:52px;"><i class="fa-solid fa-calendar-days"></i></span>
            <?php endif; ?>
            <div>
                <span class="eyebrow purple">DAFTAR PESERTA EVENT</span>
                <h2 style="margin:2px 0;"><?= e($selectedEvent['title']) ?></h2>
                <small class="muted">
                    <?= count($participants) ?> / <?= (int)$selectedEvent['quota'] ?> peserta terdaftar ·
                    <?= e(date('d M Y H:i', strtotime($selectedEvent['event_date']))) ?> · <?= e($selectedEvent['location']) ?>
                </small>
            </div>
        </div>
        <div class="action-row">
            <a class="btn btn-outline btn-sm" href="export.php?type=event_participants&event_id=<?= (int)$selectedEvent['id'] ?>">
                <i class="fa-solid fa-file-csv"></i> Export Peserta CSV
            </a>
            <a class="btn btn-outline btn-sm" href="events.php">
                <i class="fa-solid fa-xmark"></i> Tutup
            </a>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Peserta</th>
                    <th>Email & Wilayah</th>
                    <th>Kode Tiket QR</th>
                    <th>Waktu Daftar</th>
                    <th>Status Kehadiran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($participants)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;padding:24px;" class="muted">Belum ada pengguna yang bergabung di event ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($participants as $p): ?>
                        <tr>
                            <td>
                                <div class="table-user">
                                    <?php if (!empty($p['avatar'])): ?>
                                        <span class="avatar has-photo"><img src="<?= e(avatar_url($p['avatar'])) ?>" alt=""></span>
                                    <?php else: ?>
                                        <span class="avatar"><?= e(initials($p['name'])) ?></span>
                                    <?php endif; ?>
                                    <div>
                                        <b><?= e($p['name']) ?></b>
                                        <small>@<?= e($p['username']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div><?= e($p['email']) ?></div>
                                <small class="muted"><?= e($p['district'] ?: 'Karanganyar') ?></small>
                            </td>
                            <td><code><?= e($p['checkin_token'] ?: '-') ?></code></td>
                            <td><?= e(date('d M Y H:i', strtotime($p['registered_at']))) ?></td>
                            <td>
                                <?php if (!empty($p['checked_in_at'])): ?>
                                    <span class="status published"><i class="fa-solid fa-circle-check"></i> Hadir (<?= e(date('d M H:i', strtotime($p['checked_in_at']))) ?>)</span>
                                <?php else: ?>
                                    <span class="status pending">Terdaftar</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-row">
                                    <a class="btn btn-outline btn-sm" href="../user.php?id=<?= (int)$p['user_id'] ?>" title="Lihat Profil Pemuda">
                                        <i class="fa-regular fa-eye"></i> Profil
                                    </a>
                                    <?php if (empty($p['checked_in_at'])): ?>
                                        <form method="post" style="display:inline;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="checkin_reg">
                                            <input type="hidden" name="reg_id" value="<?= (int)$p['reg_id'] ?>">
                                            <input type="hidden" name="event_id" value="<?= (int)$selectedEvent['id'] ?>">
                                            <button class="btn btn-primary btn-sm" type="submit" title="Tandai Hadir">
                                                <i class="fa-solid fa-check"></i> Hadir
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<section class="panel" style="margin-bottom:20px;">
    <form method="post" class="checkin-bar">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="checkin">
        <label class="checkin-bar-field">
            <span class="checkin-bar-label">Check-in Peserta (Kode Tiket QR)</span>
            <input name="ticket_code" required placeholder="Contoh: YK-EVT-1-2-A1B2C3">
        </label>
        <button class="btn btn-primary" type="submit">
            <i class="fa-solid fa-qrcode"></i> Verifikasi Hadir
        </button>
    </form>
</section>

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Kategori</th>
                    <th>Waktu</th>
                    <th>Peserta</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($events as $e): ?>
                    <?php $evPhotoUrl = event_photo_url($e); ?>
                    <tr>
                        <td>
                            <span class="admin-community-name">
                                <?php if ($evPhotoUrl): ?>
                                    <img src="<?= e($evPhotoUrl) ?>" alt="Foto <?= e($e['title']) ?>">
                                <?php else: ?>
                                    <span class="admin-community-fallback"><i class="fa-solid fa-calendar-days"></i></span>
                                <?php endif; ?>
                                <span>
                                    <b><?= e($e['title']) ?></b>
                                    <small><?= e($e['location']) ?></small>
                                </span>
                            </span>
                        </td>
                        <td><span class="pill"><?= e($e['category']) ?></span></td>
                        <td><?= e(date('d M Y H:i', strtotime($e['event_date']))) ?></td>
                        <td>
                            <a href="?participants=<?= (int)$e['id'] ?>" class="btn btn-outline btn-sm" title="Lihat siapa saja yang join di event ini">
                                <i class="fa-solid fa-users"></i> <?= (int)$e['joined'] ?>/<?= (int)$e['quota'] ?>
                            </a>
                            <?php if ((int)$e['checked_in_count'] > 0): ?>
                                <small class="muted" style="display:block;margin-top:4px;"><?= (int)$e['checked_in_count'] ?> hadir</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="table-actions">
                                <a href="?participants=<?= (int)$e['id'] ?>" title="Lihat Peserta"><i class="fa-solid fa-users"></i></a>
                                <a href="?edit=<?= (int)$e['id'] ?>" title="Edit"><i class="fa-regular fa-pen-to-square"></i></a>
                                <form method="post" onsubmit="return confirm('Hapus event ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
                                    <button type="submit"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal <?= $editing ? 'open' : '' ?>" id="eventModal">
    <div class="modal-card wide">
        <button class="modal-close" onclick="closeModal('eventModal')">×</button>
        <span class="eyebrow purple">EVENT FORM</span>
        <h2><?= $editing ? 'Edit event' : 'Tambah event' ?></h2>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
            <div class="two-col">
                <label>Judul
                    <input name="title" required value="<?= e($editing['title'] ?? '') ?>">
                </label>
                <label>Kategori
                    <select name="category">
                        <?php foreach (['Seminar', 'Pelatihan', 'Kompetisi', 'Kegiatan Sosial'] as $c): ?>
                            <option <?= ($editing['category'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <div class="two-col">
                <label>Lokasi
                    <input name="location" value="<?= e($editing['location'] ?? 'Online') ?>">
                </label>
                <label>Kuota
                    <input type="number" name="quota" min="1" value="<?= (int)($editing['quota'] ?? 100) ?>">
                </label>
            </div>
            <label>Tanggal & waktu
                <input type="datetime-local" name="event_date" required value="<?= $editing ? date('Y-m-d\TH:i', strtotime($editing['event_date'])) : '' ?>">
            </label>
            <label>Foto Profil / Poster Acara <small class="muted">(JPG, PNG, WEBP · Maks. 5 MB)</small>
                <input type="file" name="event_photo" accept="image/jpeg,image/png,image/webp">
            </label>
            <?php if ($editingPhotoUrl): ?>
                <div style="display:flex;align-items:center;gap:12px;margin:8px 0 12px;">
                    <img src="<?= e($editingPhotoUrl) ?>" alt="Foto acara saat ini" style="width:68px;height:68px;border-radius:12px;object-fit:cover;border:1px solid rgba(148,163,184,.3);">
                    <label class="check-row" style="margin:0;">
                        <input type="checkbox" name="remove_photo" value="1">
                        <span>Hapus foto acara saat ini</span>
                    </label>
                </div>
            <?php endif; ?>
            <label>Deskripsi
                <textarea name="description" rows="5" required><?= e($editing['description'] ?? '') ?></textarea>
            </label>
            <button class="btn btn-primary" type="submit">Simpan event</button>
        </form>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
