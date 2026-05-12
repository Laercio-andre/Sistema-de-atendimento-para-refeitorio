<?php
// ============================================================
//  backend/api/queue/display.php  —  Painel público
// ============================================================
// Sem autenticação — painel de chamada público
$id = (int)($GLOBALS['route_params'][0] ?? 0);
$db = Database::getInstance();

$queue = $db->prepare('SELECT id, name, prefix, status FROM queues WHERE id = ?');
$queue->execute([$id]);
$q = $queue->fetch();
if (!$q) Response::error('Fila não encontrada.', 404);

$called = $db->prepare(
    'SELECT code, called_at FROM tickets WHERE queue_id = ? AND status = "called"
     ORDER BY called_at DESC LIMIT 1'
);
$called->execute([$id]);

$waiting = $db->prepare(
    'SELECT COUNT(*) FROM tickets WHERE queue_id = ? AND status = "waiting"'
);
$waiting->execute([$id]);

Response::success([
    'queue'          => $q,
    'current_ticket' => $called->fetch() ?: null,
    'waiting_count'  => (int) $waiting->fetchColumn(),
]);
