<?php
// ============================================================
//  backend/api/users/toggle.php
// ============================================================
Auth::requireRole(['admin']);
$id   = (int)($GLOBALS['route_params'][0] ?? 0);
$db   = Database::getInstance();
$stmt = $db->prepare('SELECT id, is_active FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) Response::error('Não encontrado.', 404);
$new = $user['is_active'] ? 0 : 1;
$db->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$new, $id]);
Response::success(['is_active' => $new], $new ? 'Utilizador activado.' : 'Utilizador desactivado.');
