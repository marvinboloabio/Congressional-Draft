<?php
// api/reports/daily.php - generates daily transaction report
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/auth.php';

require_auth(); // only logged-in users

$date = $_GET['date'] ?? date('Y-m-d');

// Validate date format (YYYY-MM-DD)
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    json_response(['success' => false, 'message' => 'Invalid date format.']);
}

// ✅ Fetch all transactions for the selected date
$sql = "
  SELECT a.id, a.type, a.patient_name, a.assistance_provided, a.amount, a.created_at, u.full_name AS created_by_name
  FROM assistance a
  LEFT JOIN users u ON u.id = a.created_by
  WHERE DATE(a.created_at) = ?
  ORDER BY a.type, a.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$date]);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compute totals by type and overall
$totals = [];
$grand_total = 0;

foreach ($data as $row) {
    $type = $row['type'];
    if (!isset($totals[$type])) $totals[$type] = 0;
    $totals[$type] += (float)$row['amount'];
    $grand_total += (float)$row['amount'];
}

json_response([
    'success' => true,
    'date' => $date,
    'data' => $data,
    'totals' => $totals,
    'grand_total' => $grand_total
]);
?>
