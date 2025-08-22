<?php
session_start();

$BASE_PATH = getenv('BASE_PATH');

// Database connection
include($BASE_PATH . '/db.php');

// If db.php failed
if (!$db) {
    header('Content-Type: application/json');
    echo json_encode([
        "success" => 0,
        "message" => "Database connection failed",
        "data" => []
    ], JSON_PRETTY_PRINT);
    exit;
}

// Include rest
include($BASE_PATH . '/access-control.php');
require_once($BASE_PATH . '/account.php');
require_once($BASE_PATH . '/files.php');

if (function_exists('ob_gzhandler')) ob_start('ob_gzhandler'); // compression

$out = [
    "success" => 0,
    "message" => "",
    "data" => []
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') $_DATA = $_POST;
else $_DATA = $_GET;

$_DATA['_e'] = $_SESSION['e'] ?? null;
$_DATA['_u'] = $_SESSION['u'] ?? null;
$_DATA['_k'] = $_SESSION['k'] ?? null;

if (!isset($_DATA['a'])) {
    header('Content-Type: application/json');
    echo json_encode($out, JSON_PRETTY_PRINT);
    exit();
}

$action = $_DATA['a'];

switch ($action) {
    case 'register': $out = register($_DATA); break;
    case 'resendVerificationEmail': $out = resendVerificationEmail($_DATA); break;
    case 'verifyUser': $out = verifyUser($_DATA); break;
    case 'login': $out = login($_DATA); break;
    case 'logout': $out = logout($_DATA); break;
    case 'userStat': $out = userStat($_DATA); break;
    case 'requestResetPassword': $out = requestResetPassword($_DATA); break;
    case 'resetPassword': $out = resetPassword($_DATA); break;
    case 'loadFile': $out = loadFile($_DATA); break;
}

$out['data'] = $_DATA;

header('Content-Type: application/json');
echo json_encode($out, JSON_PRETTY_PRINT);
