<?php
// ============================================================
//  backend/api/users/show.php
// ============================================================
Auth::requireRole(['admin']);
$id = (int)($GLOBALS['route_params'][0] ?? 0);
$db = Database::getInstance();
$stmt = $db->prepare('SELECT id,name,email,role,lang,theme,is_active,created_at FROM users WHERE id=?');
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) Response::error('Não encontrado.', 404);
Response::success($user);
