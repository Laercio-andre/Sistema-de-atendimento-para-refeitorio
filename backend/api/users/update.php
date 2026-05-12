<?php
// ============================================================
//  backend/api/users/update.php
// ============================================================

$auth = Auth::requireRole(['admin']);
$id   = (int)($GLOBALS['route_params'][0] ?? 0);
$body = $GLOBALS['request_body'];
$db   = Database::getInstance();

if (!$id) Response::error('ID inválido.', 400);

$stmt = $db->prepare('SELECT id FROM users WHERE id = ?');
$stmt->execute([$id]);
if (!$stmt->fetch()) Response::error('Utilizador não encontrado.', 404);

$fields = [];
$params = [];

if (isset($body['name'])) {
    $fields[] = 'name = ?';
    $params[] = trim($body['name']);
}
if (isset($body['email'])) {
    $fields[] = 'email = ?';
    $params[] = strtolower(trim($body['email']));
}
if (isset($body['role'])) {
    $allowed = ['admin','operator','cashier','user'];
    if (!in_array($body['role'], $allowed, true)) Response::error('Role inválido.', 422);
    $fields[] = 'role = ?';
    $params[] = $body['role'];
}
if (!empty($body['password'])) {
    if (strlen($body['password']) < 8) Response::error('Senha demasiado curta.', 422);
    $fields[] = 'password = ?';
    $params[] = Auth::hashPassword($body['password']);
}

if (empty($fields)) Response::error('Nenhum campo para actualizar.', 400);

$params[] = $id;
$db->prepare('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);

Response::success(null, 'Utilizador actualizado.');
