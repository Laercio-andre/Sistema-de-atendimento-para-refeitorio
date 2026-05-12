<?php
// ============================================================
//  backend/api/auth/forgot_password.php
// ============================================================

$body  = $GLOBALS['request_body'];
$email = strtolower(trim($body['email'] ?? ''));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    Response::error('E-mail inválido.', 400);
}

$db   = Database::getInstance();
$stmt = $db->prepare('SELECT id FROM users WHERE email = ? AND is_active = 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

// Resposta genérica para não revelar se e-mail existe
if ($user) {
    $token   = bin2hex(random_bytes(40));
    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

    $db->prepare('UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?')
       ->execute([$token, $expires, $user['id']]);

    Mailer::sendPasswordReset($email, $token);
}

Response::success(null, 'Se o e-mail existir, receberá um link de recuperação em breve.');
