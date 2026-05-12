<?php
// ============================================================
//  backend/api/users/list.php
// ============================================================

Auth::requireRole(['admin']);
$db = Database::getInstance();

$page    = max(1, (int)($_GET['page']    ?? 1));
$perPage = min(100, max(1, (int)($_GET['per_page'] ?? 20)));
$search  = trim($_GET['search'] ?? '');
$role    = $_GET['role'] ?? '';
$offset  = ($page - 1) * $perPage;

$where  = ['1=1'];
$params = [];

if ($search) {
    $where[]  = '(name LIKE ? OR email LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($role) {
    $where[]  = 'role = ?';
    $params[] = $role;
}

$sql   = implode(' AND ', $where);
$count = $db->prepare("SELECT COUNT(*) FROM users WHERE $sql");
$count->execute($params);
$total = (int) $count->fetchColumn();

$stmt = $db->prepare(
    "SELECT id, name, email, role, lang, theme, is_active, created_at
     FROM users WHERE $sql ORDER BY created_at DESC LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$users = $stmt->fetchAll();

Response::paginated($users, $total, $page, $perPage);
