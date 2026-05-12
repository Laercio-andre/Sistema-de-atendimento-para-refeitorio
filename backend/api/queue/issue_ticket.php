<?php
// ============================================================
//  backend/api/queue/issue_ticket.php  —  Emitir senha
// ============================================================
Auth::requireRole(['admin','operator','cashier']);
$id   = (int)($GLOBALS['route_params'][0] ?? 0);
$body = $GLOBALS['request_body'];
$db   = Database::getInstance();

$queue = $db->prepare('SELECT * FROM queues WHERE id = ?');
$queue->execute([$id]);
$q = $queue->fetch();
if (!$q) Response::error('Fila não encontrada.', 404);
if ($q['status'] !== 'open') Response::error('Fila não está aberta.', 409);

// Número sequencial do dia
$nextNum = $db->prepare(
    'SELECT COALESCE(MAX(number),0)+1 FROM tickets
     WHERE queue_id = ? AND DATE(created_at) = CURDATE()'
);
$nextNum->execute([$id]);
$num  = (int) $nextNum->fetchColumn();
$code = $q['prefix'] . str_pad($num, 3, '0', STR_PAD_LEFT);

$prio = (int)($body['priority'] ?? 0);
$db->prepare('INSERT INTO tickets (queue_id, number, code, priority) VALUES (?,?,?,?)')
   ->execute([$id, $num, $code, $prio]);

Response::success(['ticket' => $code, 'number' => $num, 'priority' => $prio],
    'Senha emitida.', 201);
