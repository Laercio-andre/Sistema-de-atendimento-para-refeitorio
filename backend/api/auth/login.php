<?php
// ============================================================
//  backend/api/auth/login.php
// ============================================================

$body  = $GLOBALS['request_body'];
$email = strtolower(trim($body['email'] ?? ''));
$plain = $body['password'] ?? '';

if (!$email || !$plain) {
    Response::error('E-mail e senha são obrigatórios.', 400);
}

$db   = Database::getInstance();
$stmt = $db->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !Auth::verifyPassword($plain, $user['password'])) {
    Response::error('Credenciais inválidas.', 401);
}

// Gera JWT
$token = Auth::generateToken([
    'sub'   => $user['id'],
    'name'  => $user['name'],
    'email' => $user['email'],
    'role'  => $user['role'],
]);

// Persiste sessão na BD
$db->prepare(
    'INSERT INTO sessions (user_id, token, ip_address, user_agent, expires_at)
     VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))'
)->execute([
    $user['id'],
    $token,
    $_SERVER['REMOTE_ADDR'] ?? null,
    $_SERVER['HTTP_USER_AGENT'] ?? null,
    JWT_EXPIRY,
]);

$db->prepare('INSERT INTO audit_log (user_id, action, ip_address) VALUES (?,?,?)')
   ->execute([$user['id'], 'login', $_SERVER['REMOTE_ADDR'] ?? null]);

Response::success([
    'token' => $token,
    'user'  => [
        'id'    => $user['id'],
        'name'  => $user['name'],
        'email' => $user['email'],
        'role'  => $user['role'],
        'lang'  => $user['lang'],
        'theme' => $user['theme'],
    ],
], 'Login efectuado com sucesso.');
