<?php
session_start();
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// JSON helper
function json_response($data) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

require_once __DIR__ . '/../config/db.php';

$u = $_POST['username'] ?? null;
$p = $_POST['password'] ?? null;

if(!$u || !$p){
    json_response(['success'=>false,'message'=>'Missing credentials']);
}

try {
    $stmt = $pdo->prepare("SELECT id, username, password_hash, full_name, role FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([$u]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if(!$user || $p !== $user['password_hash']){
        json_response(['success'=>false,'message'=>'Invalid username or password']);
    }

    $_SESSION['user'] = [
        'id' => $user['id'],
        'username' => $user['username'],
        'full_name' => $user['full_name'],
        'role' => $user['role']
    ];

    json_response([
        'success'=>true,
        'message'=>'Logged in',
        'user'=>$_SESSION['user']
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    json_response(['success'=>false,'message'=>'Server error: '.$e->getMessage()]);
}