<?php
// ============================================================
//  backend/api/reports/export_csv.php
// ============================================================
Auth::requireRole(['admin','operator']);
$db    = Database::getInstance();
$from  = $_GET['from']  ?? date('Y-m-d');
$to    = $_GET['to']    ?? date('Y-m-d');
$qid   = isset($_GET['queue_id']) ? (int)$_GET['queue_id'] : null;

$where  = ['DATE(t.created_at) BETWEEN ? AND ?'];
$params = [$from, $to];
if ($qid) { $where[] = 't.queue_id = ?'; $params[] = $qid; }

$sql = 'SELECT t.code, q.name AS fila, t.status, t.priority,
               t.created_at, t.called_at, t.served_at,
               u.name AS atendido_por
        FROM tickets t
        JOIN queues q ON q.id = t.queue_id
        LEFT JOIN users u ON u.id = t.served_by
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY t.created_at';

$stmt = $db->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Cabeçalhos para download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="relatorio_' . $from . '_' . $to . '.csv"');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8 para Excel
fputcsv($out, ['Senha','Fila','Estado','Prioritário','Criado em','Chamado em','Atendido em','Atendido por'], ';');

foreach ($rows as $r) {
    fputcsv($out, [
        $r['code'],
        $r['fila'],
        $r['status'],
        $r['priority'] ? 'Sim' : 'Não',
        $r['created_at'],
        $r['called_at']  ?? '-',
        $r['served_at']  ?? '-',
        $r['atendido_por'] ?? '-',
    ], ';');
}
fclose($out);
exit;
