<?php
// uncomment to debug
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

session_start();
// include('config.php');
$BASE_PATH = getenv('BASE_PATH');
include($BASE_PATH . '/access-control.php');

$response['session_id'] = session_id();
$response['$_SESSION'] = $_SESSION;
$response['message'] = '';
$response['loggedIn'] = false;

if (__FILE__ === $_SERVER['SCRIPT_FILENAME']) { // The file was called directly via HTTP request
	$response['api_call'] = 'http';
	if (isset($_SESSION['u'])) {
		$response['loggedIn'] = true;
	} else {
		$response['message'] = 'Not logged in';
	}
	echo json_encode($response);
	exit();
} else { // The file was included in another PHP file
	$response['api_call'] = 'include';
	if (!isset($_SESSION['u'])) {
		$response['message'] = 'Not logged in';
	}
	echo json_encode($response);
	exit();
}
