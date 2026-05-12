<?php
// ============================================================
//  backend/api/queue/create.php
// ============================================================
$auth = Auth::requireRole(['admin','operator']);
$body = $GLOBALS['request_body'];

$v = new Validator();
$v->required($body['name']   ?? '', 'name')
  ->required($body['prefix'] ?? '', 'prefix');
if (!$v->passes()) Response::error('Dados inválidos.', 422, $v->getErrors());

$db = Database::getInstance();
$db->prepare('INSERT INTO queues (name, prefix, created_by) VALUES (?,?,?)')
   ->execute([trim($body['name']), strtoupper(trim($body['prefix'])), $auth['sub']]);
Response::success(['id' => $db->lastInsertId()], 'Fila criada.', 201);
