<?php
// ============================================================
//  backend/api/reports/export_pdf.php
//  Gera um HTML formatado para impressão / save-as-PDF
//  (para PDF real em produção, substituir por TCPDF/Dompdf)
// ============================================================
Auth::requireRole(['admin','operator']);
$db   = Database::getInstance();
$from = $_GET['from'] ?? date('Y-m-d');
$to   = $_GET['to']   ?? date('Y-m-d');

$stmt = $db->prepare(
    'SELECT t.code, q.name AS fila, t.status, t.priority,
            t.created_at, t.called_at, t.served_at,
            u.name AS atendido_por
     FROM tickets t
     JOIN queues q ON q.id = t.queue_id
     LEFT JOIN users u ON u.id = t.served_by
     WHERE DATE(t.created_at) BETWEEN ? AND ?
     ORDER BY t.created_at'
);
$stmt->execute([$from, $to]);
$rows = $stmt->fetchAll();

$appName = 'Sistema de Fila — Refeitório';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<title>Relatório <?= htmlspecialchars($from) ?> a <?= htmlspecialchars($to) ?></title>
<style>
  body { font-family: Arial, sans-serif; font-size: 11px; color: #222; margin: 20px; }
  h1   { font-size: 16px; margin-bottom: 4px; }
  p    { margin: 0 0 12px; color: #555; font-size: 10px; }
  table { width: 100%; border-collapse: collapse; }
  th   { background: #2d6a4f; color: #fff; padding: 6px 8px; text-align: left; font-size: 10px; }
  td   { padding: 5px 8px; border-bottom: 1px solid #e0e0e0; }
  tr:nth-child(even) td { background: #f7f7f7; }
  .badge-served  { color: #1b4332; font-weight: bold; }
  .badge-skipped { color: #9b2226; }
  .badge-waiting { color: #6d4c41; }
  @media print { body { margin: 0; } }
</style>
</head>
<body>
<h1><?= htmlspecialchars($appName) ?></h1>
<p>Relatório de <?= htmlspecialchars($from) ?> a <?= htmlspecialchars($to) ?> — gerado em <?= date('d/m/Y H:i') ?></p>
<table>
  <thead>
    <tr>
      <th>Senha</th><th>Fila</th><th>Estado</th><th>Prior.</th>
      <th>Criado em</th><th>Chamado em</th><th>Atendido em</th><th>Atendido por</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><strong><?= htmlspecialchars($r['code']) ?></strong></td>
      <td><?= htmlspecialchars($r['fila']) ?></td>
      <td class="badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></td>
      <td><?= $r['priority'] ? '★' : '' ?></td>
      <td><?= htmlspecialchars($r['created_at']) ?></td>
      <td><?= htmlspecialchars($r['called_at'] ?? '-') ?></td>
      <td><?= htmlspecialchars($r['served_at'] ?? '-') ?></td>
      <td><?= htmlspecialchars($r['atendido_por'] ?? '-') ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<script>window.onload = () => window.print();</script>
</body>
</html>
<?php exit;
