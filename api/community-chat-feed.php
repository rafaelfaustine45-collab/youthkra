<?php
/**
 * YOUTHKRA API: Community Chat Feed Endpoint
 * -------------------------------------------------------------
 * Menyediakan response data JSON pesan obrolan komunitas untuk polling asynchronous / realtime.
 */

require_once __DIR__ . '/../includes/functions.php';
require_login();
header('Content-Type: application/json; charset=utf-8');

$communityId = (int)($_GET['id'] ?? 0);
ensure_community_approval_schema();
$cTarget = db_one('SELECT id, status, creator_user_id FROM communities WHERE id=?', [$communityId]);
if (!$cTarget || (!is_admin() && $cTarget['status'] !== 'approved' && (int)($cTarget['creator_user_id'] ?? 0) !== (int)user()['id'])) {
    http_response_code(404);
    echo json_encode(['error' => 'Komunitas tidak ditemukan atau belum aktif.']);
    exit;
}

if (!is_admin() && !db_one('SELECT id FROM community_members WHERE community_id=? AND user_id=?', [$communityId, user()['id']])) {
    http_response_code(403);
    echo json_encode(['error' => 'Gabung komunitas untuk melihat chat.']);
    exit;
}

ensure_community_chat_media_schema();

$messages = db_all(
    'SELECT cm.id,cm.user_id,u.name,u.role,cm.message,cm.created_at,cm.parent_message_id,cm.attachment_type,cm.attachment_url,cm.attachment_name,cm.attachment_size,cm.attachment_duration,pm.message AS parent_message,pu.name AS parent_name,cb.id AS ban_id FROM community_messages cm JOIN users u ON u.id=cm.user_id LEFT JOIN community_messages pm ON pm.id=cm.parent_message_id LEFT JOIN users pu ON pu.id=pm.user_id LEFT JOIN community_chat_bans cb ON cb.community_id=cm.community_id AND cb.user_id=cm.user_id WHERE cm.community_id=? ORDER BY cm.id DESC LIMIT 50',
    [$communityId]
);
$messages = array_reverse($messages);
$isAdmin = is_admin();
$csrfToken = csrf_token();
foreach ($messages as &$message) {
    $message['time_label'] = date('d M Y, H:i', strtotime($message['created_at']));
    $message['attachment_full_url'] = chat_attachment_url($message['attachment_url'] ?? null);
    $message['attachment_size_label'] = fmt_filesize($message['attachment_size'] ?? 0);
    $message['attachment_duration_label'] = fmt_duration($message['attachment_duration'] ?? 0);
    $message['can_delete'] = $isAdmin || ((int)$message['user_id'] === (int)user()['id']);
    $message['is_chat_banned'] = !empty($message['ban_id']);
    $message['is_admin_viewer'] = $isAdmin;
    $message['csrf_token'] = $csrfToken;
}
unset($message);

echo json_encode(['messages' => $messages], JSON_UNESCAPED_UNICODE);
