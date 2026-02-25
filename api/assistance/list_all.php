<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/auth.php';

require_auth();

$q = $_GET['q'] ?? '';

$sql = "
  SELECT 
    a.id,
    a.control_no,
    a.type,
    a.date,
    a.hospital,
    a.patient_name,
    a.representative_name,
    a.address,
    a.contact_number,
    a.assistance_provided,
    a.amount,
    a.created_by,
    a.status,
    a.created_at,
    u.full_name AS created_by_name
  FROM assistance a
  LEFT JOIN users u ON u.id = a.created_by
";
$params = [];

if ($q) {
  $sql .= " WHERE (
    a.patient_name LIKE ? OR 
    a.hospital LIKE ? OR 
    a.assistance_provided LIKE ? OR 
    a.control_no LIKE ?
  )";
  $params = ["%$q%", "%$q%", "%$q%", "%$q%"];
}

$sql .= " ORDER BY a.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

json_response(['success' => true, 'data' => $data]);
?>
