<?php

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/constants.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$csrf = $_POST['csrf'] ?? '';

if (!isValidCsrfToken($csrf)) {
    http_response_code(403);
    exit;
}

$params = session_get_cookie_params();
$_SESSION = [];

setcookie(session_name(), '', [
    'expires' => time() - 42000,
    'path' => $params['path'],
    'domain' => $params['domain'],
    'secure' => $params['secure'],
    'httponly' => $params['httponly'],
    'samesite' => $params['samesite'] ?? 'Lax',
]);

session_destroy();
session_start();
$_SESSION['flash_success'] = MSG_LOGOUT;

header("Location: ../index.php");
exit;
