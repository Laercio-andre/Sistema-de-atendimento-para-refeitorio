<?php
// ============================================================
//  backend/api/auth/reset_password.php
// ============================================================

$body     = $GLOBALS['request_body'];
$token    = trim($body['token']    ?? '');
$password = $body['password']      ?? '';
$confirm  = $body['password_confirm'] ?? '';

if (!$token || !$password) {
    Response::error('Token e nova senha são obrigatórios.', 400);
}
if (strlen($password) < 8) {
    Response::error('A senha deve ter pelo menos 8 caracteres.', 422);
}
if ($password !== $confirm) {
    Response::error('As senhas não coincidem.', 422);
}

$db   = Database::getInstance();
$stmt = $db->prepare(
    'SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW() AND is_active = 1'
);
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    Response::error('Token inválido ou expirado.', 400);
}

$hash = Auth::hashPassword($password);
$db->prepare('UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?')
   ->execute([$hash, $user['id']]);

// Invalida todas as sessões abertas
$db->prepare('DELETE FROM sessions WHERE user_id = ?')->execute([$user['id']]);

$db->prepare('INSERT INTO audit_log (user_id, action, ip_address) VALUES (?,?,?)')
   ->execute([$user['id'], 'password_reset', $_SERVER['REMOTE_ADDR'] ?? null]);

Response::success(null, 'Senha alterada com sucesso. Faça login novamente.');
