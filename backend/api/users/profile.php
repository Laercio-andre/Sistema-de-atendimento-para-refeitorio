<?php
// ============================================================
//  backend/api/users/profile.php
// ============================================================
$auth = Auth::requireAuth();
$body = $GLOBALS['request_body'];
$db   = Database::getInstance();

$fields = [];
$params = [];

if (isset($body['lang'])) {
    if (!in_array($body['lang'], ['pt','en'], true)) Response::error('Idioma inválido.', 422);
    $fields[] = 'lang = ?';
    $params[] = $body['lang'];
}
if (isset($body['theme'])) {
    if (!in_array($body['theme'], ['light','dark'], true)) Response::error('Tema inválido.', 422);
    $fields[] = 'theme = ?';
    $params[] = $body['theme'];
}
if (!empty($body['name'])) {
    $fields[] = 'name = ?';
    $params[] = trim($body['name']);
}
if (!empty($body['password'])) {
    if (strlen($body['password']) < 8) Response::error('Senha demasiado curta.', 422);
    // Exige senha actual
    $stmt = $db->prepare('SELECT password FROM users WHERE id = ?');
    $stmt->execute([$auth['sub']]);
    $current = $stmt->fetchColumn();
    if (!Auth::verifyPassword($body['current_password'] ?? '', $current)) {
        Response::error('Senha actual incorrecta.', 401);
    }
    $fields[] = 'password = ?';
    $params[] = Auth::hashPassword($body['password']);
}

if (empty($fields)) Response::error('Nada para actualizar.', 400);

$params[] = $auth['sub'];
$db->prepare('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);
Response::success(null, 'Perfil actualizado.');
