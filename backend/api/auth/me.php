<?php
// ============================================================
//  backend/api/auth/me.php
// ============================================================

$auth = Auth::requireAuth();
$db   = Database::getInstance();

$stmt = $db->prepare(
    'SELECT id, name, email, role, lang, theme, created_at FROM users WHERE id = ?'
);
$stmt->execute([$auth['sub']]);
$user = $stmt->fetch();

if (!$user) {
    Response::error('Utilizador não encontrado.', 404);
}

Response::success($user);
