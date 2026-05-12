<?php
// ============================================================
//  backend/api/reports/daily.php
// ============================================================
Auth::requireRole(['admin','operator']);
$db   = Database::getInstance();
$date = $_GET['date'] ?? date('Y-m-d');

$stmt = $db->prepare(
    'SELECT q.name AS queue_name, q.prefix,
            COUNT(t.id)                                                   AS total,
            SUM(t.status = "served")                                      AS served,
            SUM(t.status = "skipped")                                     AS skipped,
            SUM(t.status = "waiting")                                     AS waiting,
            AVG(TIMESTAMPDIFF(SECOND, t.created_at, t.served_at))        AS avg_wait_sec
     FROM queues q
     LEFT JOIN tickets t ON t.queue_id = q.id AND DATE(t.created_at) = ?
     GROUP BY q.id
     ORDER BY q.name'
);
$stmt->execute([$date]);
Response::success(['date' => $date, 'queues' => $stmt->fetchAll()]);
