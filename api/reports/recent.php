<?php
// api/reports/recent.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/auth.php';

require_auth(); // only logged-in users

// Limit to latest 10 transactions
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
if ($limit < 1) $limit = 10;
if ($limit > 100) $limit = 100;

// ✅ Get recent assistance entries
$sql = "
  SELECT a.id, a.type, a.patient_name, a.amount, a.created_at, u.full_name AS created_by_name
  FROM assistance a
  LEFT JOIN users u ON u.id = a.created_by
  ORDER BY a.created_at DESC
  LIMIT $limit
";
$stmt = $pdo->query($sql);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

json_response(['success' => true, 'data' => $data]);
?>