<?php
// ============================================================
//  backend/api/users/create.php
// ============================================================

Auth::requireRole(['admin']);
$body = $GLOBALS['request_body'];

$v = new Validator();
$v->required($body['name']     ?? '', 'name')
  ->required($body['email']    ?? '', 'email')
  ->email($body['email']       ?? '', 'email')
  ->required($body['password'] ?? '', 'password')
  ->minLen($body['password']   ?? '', 8, 'password')
  ->inList($body['role']       ?? '', ['admin','operator','cashier','user'], 'role');

if (!$v->passes()) {
    Response::error('Dados inválidos.', 422, $v->getErrors());
}

$db    = Database::getInstance();
$email = strtolower(trim($body['email']));
$check = $db->prepare('SELECT id FROM users WHERE email = ?');
$check->execute([$email]);
if ($check->fetch()) {
    Response::error('E-mail já registado.', 409);
}

$hash = Auth::hashPassword($body['password']);
$db->prepare(
    'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)'
)->execute([trim($body['name']), $email, $hash, $body['role']]);

Response::success(['id' => $db->lastInsertId()], 'Utilizador criado.', 201);
