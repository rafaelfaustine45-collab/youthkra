<?php
require_once '../includes/functions.php';
require_admin();

$type = $_GET['type'] ?? 'users';
$allowed = ['users', 'events', 'final_projects', 'event_participants'];
if (!in_array($type, $allowed, true)) {
    http_response_code(400);
    exit('Jenis export tidak valid.');
}

function csv_safe_cell(mixed $value): string
{
    $str = (string)($value ?? '');
    if ($str !== '' && preg_match('/^[=+\-@]/', $str)) {
        return "'" . $str;
    }
    return $str;
}

$filename = 'youthkra-' . $type . '-' . date('Ymd-His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");

if ($type === 'users') {
    fputcsv($out, ['ID', 'Nama', 'Username', 'Email', 'Role', 'Status Aktif', 'Terverifikasi', 'NIK/KTP', 'Tanggal Daftar']);
    $rows = db_all('SELECT id, name, username, email, role, is_active, is_verified, ktp_number, created_at FROM users ORDER BY id DESC');
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'],
            csv_safe_cell($r['name']),
            csv_safe_cell($r['username']),
            csv_safe_cell($r['email']),
            csv_safe_cell($r['role']),
            $r['is_active'] ? 'Aktif' : 'Banned',
            $r['is_verified'] ? 'Ya' : 'Belum',
            csv_safe_cell($r['ktp_number'] ?? ''),
            $r['created_at'],
        ]);
    }
} elseif ($type === 'events') {
    ensure_event_checkin_schema();
    fputcsv($out, ['Event ID', 'Judul Event', 'Kategori', 'Lokasi', 'Waktu Event', 'Kuota', 'Total Terdaftar', 'Total Hadir (Check-in)']);
    $rows = db_all(
        'SELECT e.id, e.title, e.category, e.location, e.event_date, e.quota,
                (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id=e.id) AS total_joined,
                (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id=e.id AND er.checked_in_at IS NOT NULL) AS total_checkin
         FROM events e ORDER BY e.event_date DESC'
    );
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'],
            csv_safe_cell($r['title']),
            csv_safe_cell($r['category']),
            csv_safe_cell($r['location']),
            $r['event_date'],
            $r['quota'],
            $r['total_joined'],
            $r['total_checkin'],
        ]);
    }
} elseif ($type === 'final_projects') {
    fputcsv($out, ['Submission ID', 'Nama Peserta', 'Username', 'Judul Tugas', 'Status', 'Nilai', 'Catatan Admin', 'Dikirim Pada', 'Dinilai Pada']);
    $rows = db_all(
        'SELECT s.id, u.name AS user_name, u.username, s.title, s.status, s.score, s.admin_feedback, s.submitted_at, s.graded_at
         FROM final_project_submissions s
         JOIN users u ON u.id=s.user_id
         ORDER BY s.submitted_at DESC'
    );
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'],
            csv_safe_cell($r['user_name']),
            csv_safe_cell($r['username']),
            csv_safe_cell($r['title'] ?? ''),
            csv_safe_cell($r['status']),
            $r['score'] ?? '',
            csv_safe_cell($r['admin_feedback'] ?? ''),
            $r['submitted_at'],
            $r['graded_at'] ?? '',
        ]);
    }
} elseif ($type === 'event_participants') {
    ensure_event_checkin_schema();
    $eventId = (int)($_GET['event_id'] ?? 0);
    $ev = db_one('SELECT id, title FROM events WHERE id=?', [$eventId]);
    if (!$ev) {
        http_response_code(404);
        exit('Event tidak ditemukan.');
    }
    fputcsv($out, ['Event', 'Nama Peserta', 'Username', 'Email', 'Kecamatan', 'Kode Tiket QR', 'Waktu Daftar', 'Status Check-in']);
    $rows = db_all(
        'SELECT u.name, u.username, u.email, u.district, er.checkin_token, er.registered_at, er.checked_in_at
         FROM event_registrations er
         JOIN users u ON u.id = er.user_id
         WHERE er.event_id = ?
         ORDER BY er.registered_at DESC',
        [$eventId]
    );
    foreach ($rows as $r) {
        fputcsv($out, [
            csv_safe_cell($ev['title']),
            csv_safe_cell($r['name']),
            csv_safe_cell($r['username']),
            csv_safe_cell($r['email']),
            csv_safe_cell($r['district'] ?? ''),
            csv_safe_cell($r['checkin_token'] ?? ''),
            $r['registered_at'],
            !empty($r['checked_in_at']) ? 'Hadir (' . $r['checked_in_at'] . ')' : 'Terdaftar',
        ]);
    }
}

fclose($out);
exit;
