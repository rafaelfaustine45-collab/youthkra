<?php
/**
 * YOUTHKRA Events Module
 * -------------------------------------------------------------
 * Menyediakan fungsi pendukung agenda kegiatan, foto profil event, pendaftaran event, dan tiket QR check-in.
 */

function ensure_event_photo_schema(): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        $cols = db_all('SHOW COLUMNS FROM events');
        $existing = array_column($cols, 'Field');
        if (!in_array('banner', $existing, true) && !in_array('photo', $existing, true)) {
            db_exec('ALTER TABLE events ADD COLUMN banner VARCHAR(255) NULL DEFAULT NULL');
        }
    } catch (Throwable $e) {
        // Ignore if table not ready
    }
}

function event_photo_path(?array $event): ?string
{
    if (!$event) {
        return null;
    }
    $path = $event['banner'] ?? $event['photo'] ?? null;
    return $path ? (string)$path : null;
}

function event_photo_url(?array $event): ?string
{
    $path = event_photo_path($event);
    return $path ? avatar_url($path) : null;
}

function event_photo_column(): string
{
    ensure_event_photo_schema();
    try {
        $cols = db_all('SHOW COLUMNS FROM events');
        $existing = array_column($cols, 'Field');
        if (in_array('banner', $existing, true)) {
            return 'banner';
        }
        if (in_array('photo', $existing, true)) {
            return 'photo';
        }
    } catch (Throwable $e) {
        // Fallback to banner
    }
    return 'banner';
}

function ensure_event_checkin_schema(): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        $cols = db_all('SHOW COLUMNS FROM event_registrations');
        $existing = array_column($cols, 'Field');
        if (!in_array('checkin_token', $existing, true)) {
            db_exec('ALTER TABLE event_registrations ADD COLUMN checkin_token VARCHAR(64) NULL DEFAULT NULL');
        }
        if (!in_array('checked_in_at', $existing, true)) {
            db_exec('ALTER TABLE event_registrations ADD COLUMN checked_in_at DATETIME NULL DEFAULT NULL');
        }
    } catch (Throwable $e) {
        // Ignore if table not ready
    }
}

function is_event_registered(int $eventId, int $userId): bool
{
    if ($eventId <= 0 || $userId <= 0) {
        return false;
    }
    return (bool)db_one('SELECT id FROM event_registrations WHERE event_id=? AND user_id=?', [$eventId, $userId]);
}

function get_event_participant_count(int $eventId): int
{
    $row = db_one('SELECT COUNT(*) c FROM event_registrations WHERE event_id=?', [$eventId]);
    return (int)($row['c'] ?? 0);
}

function ensure_registration_token(int $regId, int $eventId, int $userId): string
{
    ensure_event_checkin_schema();
    $row = db_one('SELECT checkin_token FROM event_registrations WHERE id=?', [$regId]);
    if (!empty($row['checkin_token'])) {
        return (string)$row['checkin_token'];
    }
    $token = sprintf('YK-EVT-%d-%d-%s', $eventId, $userId, strtoupper(bin2hex(random_bytes(3))));
    db_exec('UPDATE event_registrations SET checkin_token=? WHERE id=?', [$token, $regId]);
    return $token;
}
