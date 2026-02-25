
<?php
// api/assistance/list.php - list assistance records with optional filters
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/auth.php';

require_auth(); // any logged-in user can view

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Sanitize inputs
$type = $_GET['type'] ?? null;
$limit = (int)($_GET['limit'] ?? 50);
$limit = $limit > 200 ? 200 : $limit; // max 200
$q = $_GET['q'] ?? null;

// Base query
$sql = "SELECT a.*, u.full_name AS created_by_name 
        FROM assistance a 
        LEFT JOIN users u ON u.id = a.created_by";

$where = [];
$params = [];

// Apply filters safely
if ($type) {
    $where[] = 'a.type = ?';
    $params[] = $type;
}

if ($q) {
    $where[] = '(a.patient_name LIKE ? OR a.control_no LIKE ? OR a.hospital LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

// ✅ Use direct integer limit (no binding placeholder)
$sql .= " ORDER BY a.created_at DESC LIMIT $limit";

// Prepare & execute
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

json_response(['success' => true, 'data' => $data]);
?>
