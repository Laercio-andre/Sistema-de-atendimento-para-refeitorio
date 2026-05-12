<?php
// ============================================================
//  backend/api/auth/logout.php
// ============================================================

$user  = Auth::requireAuth();
$token = Auth::getBearerToken();
$db    = Database::getInstance();

$db->prepare('DELETE FROM sessions WHERE token = ?')->execute([$token]);
$db->prepare('INSERT INTO audit_log (user_id, action, ip_address) VALUES (?,?,?)')
   ->execute([$user['sub'], 'logout', $_SERVER['REMOTE_ADDR'] ?? null]);

Response::success(null, 'Sessão terminada.');
