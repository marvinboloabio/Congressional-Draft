<?php
// api/other_clients/list_all.php - list all other client records
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/auth.php';

require_auth();

$q = $_GET['q'] ?? '';

$sql = "
  SELECT 
    oc.id,
    oc.category,
    oc.date,
    oc.name,
    oc.purpose,
    oc.status,
    oc.created_by,
    oc.created_at,
    u.full_name AS created_by_name
  FROM other_clients oc
  LEFT JOIN users u ON u.id = oc.created_by
";
$params = [];

if ($q) {
  $sql .= " WHERE (
    oc.name LIKE ? OR 
    oc.category LIKE ? OR 
    oc.purpose LIKE ?
  )";
  $params = ["%$q%", "%$q%", "%$q%"];
}

$sql .= " ORDER BY oc.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

json_response(['success' => true, 'data' => $data]);
?>
