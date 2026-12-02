<?php
require_once __DIR__ . '/security.php';

$admin_user_id = require_login('../login.php');

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('You do not have permission to access this page.');
}

csrf_token();
