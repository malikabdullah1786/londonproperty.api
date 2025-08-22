<?php
// uncomment to debug
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

session_start();
include('../db.php');
include('../access-control.php');

$response['status'] = 0;
$firstNames = [];
$lastNames = [];
$files = [];
$keywords = [];
$listerId = [];
$service = [];
$desc = [];

$categories = $_POST['categories'];
$found = false;
if ($categories !== null) {
	$categories = json_decode(stripslashes($categories));

	foreach ($categories as $key => $value) {
		if ($value) {
			$found = true;
			break;
		}
	}
}

if ($found) {
	foreach ($categories as $category => $value) {
		if ($value) {
			$sql = "SELECT lister_id, `name`, `description`, keywords 
					FROM services WHERE `name` = '$category'";

			$result = mysqli_query($db, $sql);
			while ($row = mysqli_fetch_array($result)) {
				$listerId[] = (int) $row[0];
				$service[] = $row[1];
				$desc[] = $row[2];
				$keywords[] = $row[3];
			}
		}
	}

	foreach ($listerId as $id) {
		$sql = "SELECT first_name, last_name 
				 FROM user_info 
				 WHERE user_id = $id LIMIT 1";

		$result = mysqli_query($db, $sql);
		$row = mysqli_fetch_assoc($result);
		$first = $row['first_name'];
		$last = $row['last_name'];

		$sql = "SELECT file_id, file_ext 
				FROM user_photo 
				WHERE user_id = $id LIMIT 1";
		$result = mysqli_query($db, $sql);
		$row = mysqli_fetch_assoc($result);
		if ($row) {
			$file = $row['file_id'] . '.' . $row['file_ext'];
		} else {
			$file = 'none';
		}

		$firstNames[] = $first;
		$lastNames[] = $last;
		$files[] = $file;
	}
} else {
	$sql = "SELECT `lister_id`, `name`, `description`, `keywords` 
        	FROM `services` WHERE `status` = 'approved'";

	$result = mysqli_query($db, $sql);
	if ($result === false) {
		exit('error');
	}
	if (mysqli_num_rows($result) > 0) {
		while ($row = mysqli_fetch_assoc($result)) {
			$listerId[] = (int) $row['lister_id'];
			$service[] = $row['name'];
			$desc[] = $row['description'];
			$keywords[] = $row['keywords'];
		}
	}

	// sort($listerId);

	foreach ($listerId as $id) {
		// echo $id . PHP_EOL;
		$sql = "SELECT first_name, last_name FROM user_info WHERE user_id = $id";

		$result = mysqli_query($db, $sql);
		if ($result === false) {
			exit('error');
		}

		$result = mysqli_fetch_assoc($result);
		if ($result !== null) {
			$first = $result['first_name'];
			$last = $result['last_name'];
			$firstNames[] = $first;
			$lastNames[] = $last;

			$sql = "SELECT file_id, file_ext FROM user_photo WHERE user_id = $id LIMIT 1";
			// echo $sql;
			$result = mysqli_query($db, $sql);
			if ($result === false) {
				exit('error');
			}
			$row = mysqli_fetch_row($result);
			if ($row !== null) {
				$file = $row[0] . '.' .  $row[1];
				$files[] = $file;
			} else {
				// echo 'row not found';
				$file = 'none';
				$files[] = $file;
			}
		}
	}
}

$response['status'] = 1;

$response['id'] = $listerId;
$response['service'] = $service;
$response['desc'] = $desc;
$response['keywords'] = $keywords;

$response['firstName'] = $firstNames;
$response['lastName'] = $lastNames;
$response['files'] = $files;
$response['files_size'] = sizeof($files);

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
