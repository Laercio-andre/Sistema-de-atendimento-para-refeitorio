<?php
// ============================================================
//  backend/api/queue/list.php
// ============================================================
Auth::requireAuth();
$db = Database::getInstance();
$stmt = $db->prepare(
    'SELECT q.*, u.name AS created_by_name,
            (SELECT COUNT(*) FROM tickets t WHERE t.queue_id = q.id AND t.status = "waiting") AS waiting_count,
            (SELECT code FROM tickets t WHERE t.queue_id = q.id AND t.status = "called" ORDER BY called_at DESC LIMIT 1) AS current_ticket
     FROM queues q
     JOIN users u ON u.id = q.created_by
     ORDER BY q.created_at DESC'
);
$stmt->execute();
Response::success($stmt->fetchAll());
