
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
// api/assistance/create.php - create an assistance record and deduct funds atomically
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/auth.php';

$user = require_auth();

// required fields
$type = $_POST['type'] ?? 'DOH';
$control_no = $_POST['control_no'] ?? '';
$date = $_POST['date'] ?? date('Y-m-d');
$patient_name = $_POST['patient_name'] ?? '';
$amount = (float)($_POST['amount'] ?? 0.0);

if(!$control_no || !$patient_name || $amount <= 0){
    json_response(['success'=>false,'message'=>'Missing required fields or amount must be > 0']);
}

try{
    $pdo->beginTransaction();
    // lock funds row
    $stmt = $pdo->prepare("SELECT remaining_amount FROM funds WHERE id = 1 FOR UPDATE");
    $stmt->execute();
    $fund = $stmt->fetch();
    if(!$fund) throw new Exception('Funds not initialized');

    $remaining = (float)$fund['remaining_amount'];
    if($amount > $remaining) throw new Exception('Insufficient funds. Remaining: ' . number_format($remaining,2));

    // insert assistance
    $ins = $pdo->prepare("INSERT INTO assistance (type, control_no, date, hospital, patient_name, representative_name, address, contact_number, assistance_provided, amount, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $ins->execute([
        $type,
        $control_no,
        $date,
        $_POST['hospital'] ?? null,
        $patient_name,
        $_POST['rep_name'] ?? null,
        $_POST['address'] ?? null,
        $_POST['contact_number'] ?? null,
        $_POST['assistance_provided'] ?? null,
        $amount,
        $user['id']
    ]);
    $aid = $pdo->lastInsertId();

    // update funds
    $new_remaining = $remaining - $amount;
    $upd = $pdo->prepare("UPDATE funds SET remaining_amount = ? WHERE id = 1");
    $upd->execute([$new_remaining]);

    // fund audit
    $audit = $pdo->prepare("INSERT INTO fund_audit (user_id, amount, action, reference_table, reference_id, note) VALUES (?, ?, 'deduct', 'assistance', ?, ?)");
    $note = "Assistance {$type} - control {$control_no}";
    $audit->execute([$user['id'], $amount, $aid, $note]);

    $pdo->commit();
    json_response(['success'=>true,'assistance_id'=>$aid,'remaining_amount'=>$new_remaining]);
} catch(Exception $e){
    $pdo->rollBack();
    json_response(['success'=>false,'message'=>$e->getMessage()]);
}
?>