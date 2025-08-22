<?php
// uncomment to debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

// header("Access-Control-Allow-Origin: *"); // Allow requests from any origin
session_start();
include('../db.php');
include('../access-control.php');

$response['success'] = false;
$response['data'] = [];

$action = $_POST['action'];
switch ($action) {
	case 'getProvider':
		getProvider();
		break;
	case 'getContent':
		getContent();
		break;
}
exit();

/**
 * Returns the provider's data to the front-end
 */

function sendError($error)
{
	$response['error'] = $error;
	$response['success'] = false;
	echo json_encode($response);
	exit();
}

function getProvider()
{
	global $db, $response;
	$id = $_POST['id'];
	if (empty($id)) {
		sendError("Identifier is missing.");
	}


	$services_fetch = "SELECT `name`, `description`, `keywords` 
					   FROM `services` WHERE `lister_id` = $id LIMIT 1";
	$result = mysqli_query($db, $services_fetch);

	if ($result === false) {
		$response['error'] = "Can't fetch service provider";
		echo json_encode($response);
		exit();
	}
	if (mysqli_num_rows($result) === 0) {
		$response['error'] = "No service provider with this ID";
		echo json_encode($response);
		exit();
	}

	$row = mysqli_fetch_array($result);
	$name = $row['name'];
	$keywords = $row['keywords'];
	$description = $row['description'];

	$user_fetch = "SELECT `first_name` FROM `user_info` 
				   WHERE `user_id` = $id LIMIT 1";
	$result = mysqli_query($db, $user_fetch);
	if ($result === false) {
		$response['error'] = "Can't find service provider's name";
		echo json_encode($response);
		exit();
	}

	$row = mysqli_fetch_array($result);
	$first_name = $row['first_name'];

	$file_fetch = "SELECT `file_id`, `file_ext` FROM `user_photo` 
				   WHERE `user_id` = $id LIMIT 1";
	$result = mysqli_query($db, $file_fetch);
	if ($result === false) {
		$response['error'] = "Can't find service provider's image";
		echo json_encode($response);
		exit();
	}

	$row = mysqli_fetch_array($result);
	$response['file_name'] = $row['file_id'] . '.' . $row['file_ext'];

	$response['first_name'] = $first_name;
	$response['type'] = $name;
	$response['description'] = $description;
	$response['keywords'] = $keywords;
	$response['success'] = true;

	$jsonResponse = json_encode($response);
	if ($jsonResponse === false) {
		$jsonErrorMsg = json_last_error_msg();

		if ($jsonErrorMsg === 'Malformed UTF-8 characters, possibly incorrectly encoded') {
			// Handle the UTF-8 encoding issue
			$response = mb_convert_encoding($response, 'UTF-8', 'auto');
			$jsonResponse = json_encode($response);
		}

		if ($jsonResponse === false) {
			echo 'JSON encoding error: ' . json_last_error_msg();
		} else {
			echo $jsonResponse;
		}
	} else {
		echo $jsonResponse;
	}
}

function getContent()
{
	global $db, $response;
	$id = $_POST['id'];
	if (empty($id)) {
		sendError("Identifier is missing.");
	}


	$sql = "SELECT `content_id` FROM `user_content` WHERE user_id = $id";
	$userContentQuery = mysqli_query($db, $sql);
	if ($userContentQuery === false) {
		$response['error'] = "User content can't be retrieved: " . mysqli_error($db);
		echo json_encode($response);
		exit();
	}
	$contentArray = array(); // Initialize an array to store the records
	while ($row = mysqli_fetch_assoc($userContentQuery)) {
		$content_id = $row['content_id'];
		$getContent = "SELECT `id`, `type`, `title`, `description`, `link` 
					   FROM `content` WHERE id = $content_id";
		$contentQuery = mysqli_query($db, $getContent);
		if ($contentQuery === false) {
			$response['error'] = "Content can't be retrieved: " . mysqli_error($db);
			echo json_encode($response);
			exit();
		}

		$row = mysqli_fetch_assoc($contentQuery);
		$record = array(
			'id' => $row['id'],
			'type' => $row['type'],
			'link' => $row['link'],
			'title' => $row['title'],
			'description' => $row['description'],
		);
		$contentArray[] = $record;
	}

	// Define the order of types and their corresponding weights
	$typeOrder = ['video' => 1, 'podcast' => 2, 'article' => 3];
	// Use usort with a custom comparison function
	usort($contentArray, function ($a, $b) use ($typeOrder) {
		$typeA = $a['type'];
		$typeB = $b['type'];
		// Compare the types based on their weights
		return $typeOrder[$typeA] - $typeOrder[$typeB];
	});

	$response['content'] = $contentArray;
	$response['success'] = true;
	echo json_encode($response);
}
