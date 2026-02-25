<?php
// api/fund_audit.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/auth.php';

require_auth(); // only logged-in users

// Fetch latest 100 audit logs
$sql = "
  SELECT fa.*, u.full_name AS user_name
  FROM fund_audit fa
  LEFT JOIN users u ON u.id = fa.user_id
  ORDER BY fa.created_at DESC
  LIMIT 100
";

$stmt = $pdo->query($sql);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

json_response(['success' => true, 'data' => $data]);
?>