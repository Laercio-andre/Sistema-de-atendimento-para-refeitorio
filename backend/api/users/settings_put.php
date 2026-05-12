<?php
// ============================================================
//  backend/api/users/settings_put.php
// ============================================================
Auth::requireRole(['admin']);
$body = $GLOBALS['request_body'];
$db   = Database::getInstance();

$allowed = ['app_name','default_lang','ticket_reset_hour','max_per_queue','smtp_host','smtp_port','smtp_user','smtp_pass'];

foreach ($allowed as $key) {
    if (array_key_exists($key, $body)) {
        $db->prepare(
            'INSERT INTO settings (key_name, value) VALUES (?,?)
             ON DUPLICATE KEY UPDATE value = ?'
        )->execute([$key, $body[$key], $body[$key]]);
    }
}

Response::success(null, 'Configurações guardadas.');
