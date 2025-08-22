<?php
// Temporary debug version
error_log("Attempting to connect to: " . getenv("DB_HOST") . ":" . getenv("DB_PORT"));

$dbHost = getenv("DB_HOST");
$dbPort = getenv("DB_PORT");
$dbUser = getenv("DB_USER");
$dbPass = getenv("DB_PASS");
$dbName = getenv("DB_NAME");

error_log("Using credentials: " . $dbUser . "@" . $dbHost);

$db = mysqli_init();

$connected = mysqli_real_connect(
    $db,
    $dbHost,
    $dbUser,
    $dbPass,
    $dbName,
    (int)$dbPort
);

if (!$connected) {
    error_log("Connection failed: " . mysqli_connect_error());
    die("DB_CONNECTION_FAILED:" . mysqli_connect_error());
}