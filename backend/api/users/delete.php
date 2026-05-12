<?php
// ============================================================
//  backend/api/users/delete.php
// ============================================================

$auth = Auth::requireRole(['admin']);
$id   = (int)($GLOBALS['route_params'][0] ?? 0);
$db   = Database::getInstance();

if ($id === (int)$auth['sub']) {
    Response::error('Não pode eliminar a própria conta.', 400);
}

$stmt = $db->prepare('SELECT id FROM users WHERE id = ?');
$stmt->execute([$id]);
if (!$stmt->fetch()) Response::error('Utilizador não encontrado.', 404);

$db->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
Response::success(null, 'Utilizador eliminado.');
