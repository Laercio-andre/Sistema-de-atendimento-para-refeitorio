<?php
// ============================================================
//  backend/api/queue/serve_ticket.php
// ============================================================
$auth = Auth::requireRole(['admin','operator','cashier']);
$id   = (int)($GLOBALS['route_params'][0] ?? 0);
$db   = Database::getInstance();

$stmt = $db->prepare('SELECT id, status FROM tickets WHERE id = ?');
$stmt->execute([$id]);
$t = $stmt->fetch();
if (!$t) Response::error('Senha não encontrada.', 404);
if ($t['status'] !== 'called') Response::error('Senha não está chamada.', 409);

$db->prepare(
    'UPDATE tickets SET status = "served", served_at = NOW(), served_by = ? WHERE id = ?'
)->execute([$auth['sub'], $id]);

Response::success(null, 'Senha marcada como atendida.');
