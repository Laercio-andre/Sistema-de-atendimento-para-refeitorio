<?php
// ============================================================
//  backend/api/users/settings_get.php
// ============================================================
Auth::requireRole(['admin']);
$db = Database::getInstance();
$stmt = $db->prepare('SELECT key_name, value FROM settings ORDER BY key_name');
$stmt->execute();
$settings = [];
foreach ($stmt->fetchAll() as $row) {
    $settings[$row['key_name']] = $row['value'];
}
Response::success($settings);
