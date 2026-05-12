<?php
// ============================================================
//  backend/api/queue/call_next.php  —  Chamar próximo
// ============================================================
$auth = Auth::requireRole(['admin','operator','cashier']);
$id   = (int)($GLOBALS['route_params'][0] ?? 0);
$db   = Database::getInstance();

$queue = $db->prepare('SELECT status FROM queues WHERE id = ?');
$queue->execute([$id]);
$q = $queue->fetch();
if (!$q) Response::error('Fila não encontrada.', 404);
if ($q['status'] !== 'open') Response::error('Fila não está aberta.', 409);

// Marca anterior "called" como "skipped" se não foi servida
$db->prepare(
    'UPDATE tickets SET status = "skipped" WHERE queue_id = ? AND status = "called"'
)->execute([$id]);

// Busca próximo: prioritário primeiro, depois por criação
$next = $db->prepare(
    'SELECT id, code FROM tickets
     WHERE queue_id = ? AND status = "waiting"
     ORDER BY priority DESC, id ASC LIMIT 1'
);
$next->execute([$id]);
$ticket = $next->fetch();

if (!$ticket) Response::error('Não há senhas em espera.', 404);

$db->prepare(
    'UPDATE tickets SET status = "called", called_at = NOW() WHERE id = ?'
)->execute([$ticket['id']]);

Response::success(['ticket' => $ticket['code']], 'Senha chamada.');
