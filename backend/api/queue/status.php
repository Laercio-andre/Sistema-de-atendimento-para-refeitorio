<?php
// ============================================================
//  backend/api/queue/status.php  —  Abrir / Pausar / Fechar fila
// ============================================================
Auth::requireRole(['admin','operator']);
$id   = (int)($GLOBALS['route_params'][0] ?? 0);
$body = $GLOBALS['request_body'];
$db   = Database::getInstance();

$allowed = ['open','paused','closed'];
$status  = $body['status'] ?? '';
if (!in_array($status, $allowed, true)) Response::error('Status inválido.', 422);

$stmt = $db->prepare('SELECT id FROM queues WHERE id = ?');
$stmt->execute([$id]);
if (!$stmt->fetch()) Response::error('Fila não encontrada.', 404);

$db->prepare('UPDATE queues SET status = ? WHERE id = ?')->execute([$status, $id]);
Response::success(null, "Fila $status.");
