<?php
// api/funds.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/auth.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // ✅ Get current fund balance
    require_auth();

    $stmt = $pdo->query("SELECT id, total_amount, remaining_amount, updated_at FROM funds ORDER BY id DESC LIMIT 1");
    $fund = $stmt->fetch(PDO::FETCH_ASSOC);

    // If no record yet, send default
    if (!$fund) {
        $fund = [
            'total_amount' => 0,
            'remaining_amount' => 0,
            'updated_at' => null
        ];
    }

    json_response([
        'success' => true,
        'total_amount' => (float)$fund['total_amount'],
        'remaining_amount' => (float)$fund['remaining_amount'],
        'updated_at' => $fund['updated_at']
    ]);
    exit;
}

if ($method === 'POST') {
    // ✅ Add or override fund — admin only
    $user = require_role(['admin']); // ensure only admins can do this

    $amount = (float)($_POST['amount'] ?? 0);
    $action = $_POST['action'] ?? 'add';
    $note = trim($_POST['note'] ?? '');

    if ($amount <= 0) {
        json_response(['success' => false, 'message' => 'Amount must be greater than 0']);
    }

    try {
        $pdo->beginTransaction();

        // Lock the fund record for safe update
        $stmt = $pdo->prepare("SELECT id, total_amount, remaining_amount FROM funds WHERE id = 1 FOR UPDATE");
        $stmt->execute();
        $fund = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fund) {
            // ✅ No fund record yet — create one
            $stmt = $pdo->prepare("INSERT INTO funds (id, total_amount, remaining_amount, updated_at) VALUES (1, ?, ?, NOW())");
            $stmt->execute([$amount, $amount]);
            $new_total = $amount;
            $new_remaining = $amount;
        } else {
            // ✅ Fund record exists — update accordingly
            if ($action === 'override') {
                $new_total = $amount;
                $new_remaining = $amount;
            } else {
                $new_total = $fund['total_amount'] + $amount;
                $new_remaining = $fund['remaining_amount'] + $amount;
            }

            $stmt = $pdo->prepare("UPDATE funds SET total_amount = ?, remaining_amount = ?, updated_at = NOW() WHERE id = 1");
            $stmt->execute([$new_total, $new_remaining]);
        }

        // ✅ Record the action in audit trail
        $audit = $pdo->prepare("
            INSERT INTO fund_audit (user_id, amount, action, note) 
            VALUES (?, ?, ?, ?)
        ");
        $audit->execute([$user['id'], $amount, $action, $note]);

        $pdo->commit();

        json_response([
            'success' => true,
            'message' => 'Fund updated successfully',
            'total_amount' => $new_total,
            'remaining_amount' => $new_remaining
        ]);
    } catch (Exception $e) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()]);
    }
    exit;
}

http_response_code(405);
json_response(['success' => false, 'message' => 'Method not allowed']);
?>
