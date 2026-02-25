<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// api/other_clients.php - create and list other clients
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/auth.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    require_auth();

    // ✅ safely cast to integer
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    if ($limit < 1) $limit = 50;
    if ($limit > 200) $limit = 200;

    // ✅ use the integer directly, no placeholder
    $sql = "
        SELECT oc.*, u.full_name AS created_by_name 
        FROM other_clients oc 
        LEFT JOIN users u ON u.id = oc.created_by 
        ORDER BY oc.created_at DESC 
        LIMIT $limit
    ";

    $stmt = $pdo->query($sql);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    json_response(['success' => true, 'data' => $data]);
    exit;
}

if ($method === 'POST') {
    $user = require_auth();

    $category = $_POST['category'] ?? 'other';
    $date = $_POST['date'] ?? date('Y-m-d');
    $name = trim($_POST['name'] ?? '');
    $purpose = $_POST['purpose'] ?? null;

    if (!$name) {
        json_response(['success' => false, 'message' => 'Name is required']);
    }

    $stmt = $pdo->prepare("
        INSERT INTO other_clients (category, date, name, purpose, created_by) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$category, $date, $name, $purpose, $user['id']]);

    json_response(['success' => true, 'id' => $pdo->lastInsertId()]);
    exit;
}

http_response_code(405);
json_response(['success' => false, 'message' => 'Method not allowed']);
?>
