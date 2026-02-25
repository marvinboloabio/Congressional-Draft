<?php
// helpers/auth.php - simple session-based auth helpers
session_start();

function json_response($data){
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function require_auth(){
    if(empty($_SESSION['user'])){
        http_response_code(401);
        json_response(['success'=>false,'message'=>'Not authenticated']);
    }
    return $_SESSION['user'];
}

function require_role($roles = []){
    $user = require_auth();
    if(!in_array($user['role'], (array)$roles)){
        http_response_code(403);
        json_response(['success'=>false,'message'=>'Insufficient permissions']);
    }
    return $user;
}
?>