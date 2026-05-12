<?php
// ============================================================
//  backend/api/auth/register.php
// ============================================================

$body = $GLOBALS['request_body'];

$v = new Validator();
$v->required($body['name']     ?? '', 'name')
  ->required($body['email']    ?? '', 'email')
  ->email($body['email']       ?? '', 'email')
  ->required($body['password'] ?? '', 'password')
  ->minLen($body['password']   ?? '', 8, 'password');

if (!$v->passes()) {
    Response::error('Dados inválidos.', 422, $v->getErrors());
}

$db   = Database::getInstance();
$name = trim(htmlspecialchars($body['name']));
$email = strtolower(trim($body['email']));

// Verifica se email já existe
$check = $db->prepare('SELECT id FROM users WHERE email = ?');
$check->execute([$email]);
if ($check->fetch()) {
    Response::error('Este e-mail já está registado.', 409);
}

$hash = Auth::hashPassword($body['password']);
$role = 'user'; // novos registos são sempre 'user'

$stmt = $db->prepare(
    'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)'
);
$stmt->execute([$name, $email, $hash, $role]);
$userId = $db->lastInsertId();

// Registo de auditoria
$db->prepare('INSERT INTO audit_log (user_id, action, entity, entity_id, ip_address) VALUES (?,?,?,?,?)')
   ->execute([$userId, 'register', 'users', $userId, $_SERVER['REMOTE_ADDR'] ?? null]);

Response::success(['id' => $userId, 'name' => $name, 'email' => $email, 'role' => $role],
    'Conta criada com sucesso.', 201);
