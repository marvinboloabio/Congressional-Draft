<!-- ==================== PHP API: api/logout.php ==================== -->
<?php
// api/logout.php
require_once __DIR__ . '/../helpers/auth.php';
session_destroy();
json_response(['success'=>true,'message'=>'Logged out']);
?>
