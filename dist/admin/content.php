<?php
// uncomment to debug
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

session_start();
include('../db.php');
include('../access-control.php');
include('../PHP-SMTP/SMTPMail.php');

$response['success'] = false;
$action = $_POST['action'];

switch ($action) {
	case 'getAll':
		getAll();
		break;
	case 'getSingle':
		getSingle();
		break;
	case 'insert':
		insert();
		break;
	case 'update':
		update();
		break;
	case 'remove':
		remove();
		break;
}
exit();

function escapePrepare($var, $error = null)
{
	global $db;
	if (empty($var) || is_null($error)) {
		sendError($error);
	}
	$var = mysqli_real_escape_string($db, $var);
	return $var;
}

function sendError($error)
{
	$response['error'] = $error;
	$response['success'] = false;
	echo json_encode($response);
	exit();
}


function getAll()
{
	global $db, $response;
	$category = $_POST['category'];

	$sql = "SELECT `content_id` FROM `user_content`";
	$userContentQuery = mysqli_query($db, $sql);
	if ($userContentQuery === false) {
		$response['error'] = "User content can't be retrieved: " . mysqli_error($db);
		echo json_encode($response);
		exit();
	}
	$userContentIds = array();
	while ($row = mysqli_fetch_assoc($userContentQuery)) {
		$userContentIds[] = $row['content_id'];
	}

	$getContent = "SELECT `id`, `type`, `title`, `description`, `link`, `status` 
				   FROM `content` WHERE `category` = '$category'";

	$result = mysqli_query($db, $getContent);
	if ($result === false) {
		$response['error'] = "Content can't be retrieved: " . mysqli_error($db);
		echo json_encode($response);
		exit();
	}

	$contentArray = array(); // Initialize an array to store the records
	while ($row = mysqli_fetch_assoc($result)) {
		$id = $row['id'];
		if (!in_array($id, $userContentIds)) {
			$record = array(
				'id' => $row['id'],
				'type' => $row['type'],
				'link' => $row['link'],
				'title' => $row['title'],
				'description' => $row['description']
			);
			$contentArray[] = $record;
		}
	}
	// $contentObjArray = json_encode($contentArray);
	$response['content'] = $contentArray;
	$response['success'] = true;
	echo json_encode($response);
}

function getSingle()
{
	global $db, $response;
	$contentId = $_POST['contentId'];

	$sql = "SELECT `user_id` FROM `user_content` WHERE content_id = $contentId LIMIT 1";
	$userContentQuery = mysqli_query($db, $sql);
	if ($userContentQuery === false) {
		$response['error'] = "Service provider content can't be retrieved: " . mysqli_error($db);
		echo json_encode($response);
		exit();
	}
	if (mysqli_num_rows($userContentQuery) === 0) {
		$response['userContent'] = false;
	} else {
		$response['userContent'] = true;
	}

	$getContent = "SELECT `type`, `title`, `description`, `link`, `category` 
                   FROM `content` WHERE id = $contentId LIMIT 1";
	$result = mysqli_query($db, $getContent);
	if ($result === false) {
		$response['error'] = "Content can't be retrieved: " . mysqli_error($db);
		echo json_encode($response);
		exit();
	}

	$row = mysqli_fetch_assoc($result);
	$record = array(
		'type' => $row['type'],
		'link' => $row['link'],
		'title' => $row['title'],
		'desc' => $row['description'],
		'category' => $row['category']
	);
	$response['content'] = $record;
	$response['success'] = true;
	echo json_encode($response);
}

function insert()
{
	global $db, $response;
	$userContent = $_POST['userContent'];
	$type = mysqli_real_escape_string($db, $_POST['type']);
	$title = mysqli_real_escape_string($db, $_POST['title']);
	$desc = mysqli_real_escape_string($db, $_POST['desc']);
	$link = mysqli_real_escape_string($db, $_POST['link']);
	$category = mysqli_real_escape_string($db, $_POST['category']);

	// if (empty($userContent)) {
	// 	$response['error'] = "Can't determine content category";
	// 	echo json_encode($response);
	// 	exit();
	// }
	// if (empty($type)) {
	// 	$response['error'] = "Type is required.";
	// 	echo json_encode($response);
	// 	exit();
	// }
	// if (empty($title)) {
	// 	$response['error'] = "Title is required.";
	// 	echo json_encode($response);
	// 	exit();
	// }
	// if (empty($desc)) {
	// 	$response['error'] = "Description is required.";
	// 	echo json_encode($response);
	// 	exit();
	// }
	// if (empty($link)) {
	// 	$response['error'] = "Link is required.";
	// 	echo json_encode($response);
	// 	exit();
	// }

	$insertContent = "INSERT INTO content (`type`, `title`, `description`, `link`, `category`) 
                      VALUES ('$type', '$title', '$desc', '$link', '$category')";
	mysqli_begin_transaction($db);

	if (!mysqli_query($db, $insertContent)) {
		mysqli_rollback($db);
		$response['error'] = "Content can't be insterted: " . mysqli_error($db);
		echo json_encode($response);
		exit();
	}

	if ($userContent == 'true') {
		$userId = $_POST['userId'];
		$domain = $_POST['domain'];

		$sql = "SELECT id FROM content ORDER BY id DESC LIMIT 1";
		$result = mysqli_query($db, $sql);
		if ($result === false) {
			mysqli_rollback($db);
			$response['error'] = "Content can't be fetched: " . mysqli_error($db);
			echo json_encode($response);
			exit();
		}
		if (mysqli_num_rows($result) === 0) {
			$response['error'] = "Content can't be fetched: " . mysqli_error($db);
			echo json_encode($response);
			exit();
		}
		$contentId = mysqli_fetch_row($result)[0];

		$insertContent = "INSERT INTO user_content (user_id, content_id) 
                          VALUES ($userId, $contentId)";
		if (!mysqli_query($db, $insertContent)) {
			mysqli_rollback($db);
			$response['error'] = "User content can't be insterted: " . mysqli_error($db);
			echo json_encode($response);
			exit();
		}

		$getEmail = "SELECT `email` FROM `users` WHERE `id` = $userId LIMIT 1";
		$result = mysqli_query($db, $getEmail);
		if ($result === false) {
			$response['error'] = "Can't fetch user email: " . mysqli_error($db);
			echo json_encode($response);
			exit();
		}
		$email = mysqli_fetch_row($result)[0];

		$admin_msg = "<html><body>";
		$admin_msg1 = "<p>Dear User,

                        We have added a new piece of content to your service directory profile.

                        Please visit <a href='$domain/service-provider-profile/$userId' target='_blank'>your service directory profile</a> to see the newly added content.

                        If you have any questions, please do not hesitate to contact us at info@londonproperty.co.uk where one of the team would be happy to assist.

                        Best wishes,
                        The London Property Team

                        <img width='600' src='$domain/images/lp-banner.png'></img>
                        </p>";
		$admin_msg2 = "</body></html>";
		$subject = 'London Property | New content on your profile';
		$admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
		if (!sendEmail($admin_email, $email, $subject)) {
			mysqli_rollback($db);
			$response['error'] = "Can't send email to user";
			echo json_encode($response);
			exit();
		}
	}

	mysqli_commit($db);
	$response['success'] = true;
	echo json_encode($response);
}

function update()
{
	global $db, $response;
	$userContent = $_POST['userContent'];
	$contentId = $_POST['contentId'];
	$domain = $_POST['domain'];
	$type = mysqli_real_escape_string($db, $_POST['type']);
	$title = mysqli_real_escape_string($db, $_POST['title']);
	$desc = mysqli_real_escape_string($db, $_POST['desc']);
	$link = mysqli_real_escape_string($db, $_POST['link']);
	$category = mysqli_real_escape_string($db, $_POST['category']);

	if (empty($userContent)) {
		$response['error'] = "Can't determine content category";
		echo json_encode($response);
		exit();
	}
	if (empty($contentId)) {
		$response['error'] = "Can't determine content id";
		echo json_encode($response);
		exit();
	}
	if (empty($domain)) {
		$response['error'] = "Can't determine domain";
		echo json_encode($response);
		exit();
	}
	// if (empty($type)) {
	// 	$response['error'] = "Type is required.";
	// 	echo json_encode($response);
	// 	exit();
	// }
	// if (empty($title)) {
	// 	$response['error'] = "Title is required.";
	// 	echo json_encode($response);
	// 	exit();
	// }
	// if (empty($desc)) {
	// 	$response['error'] = "Description is required.";
	// 	echo json_encode($response);
	// 	exit();
	// }
	// if (empty($link)) {
	// 	$response['error'] = "Link is required.";
	// 	echo json_encode($response);
	// 	exit();
	// }

	$editContent = "UPDATE content 
        SET `type` = '$type', `title` = '$title', `description` = '$desc', `link` = '$link', `category` = '$category' 
        WHERE id = $contentId";

	mysqli_begin_transaction($db);
	if (!mysqli_query($db, $editContent)) {
		mysqli_rollback($db);
		$response['error'] = "Content can't be updated: " . mysqli_error($db);
		echo json_encode($response);
		exit();
	}

	if ($userContent == 'true') {
		$sql = "SELECT `user_id` FROM `user_content` WHERE content_id = $contentId LIMIT 1";
		$userContentQuery = mysqli_query($db, $sql);
		if ($userContentQuery === false) {
			$response['error'] = "Service provider content can't be retrieved: " . mysqli_error($db);
			echo json_encode($response);
			exit();
		}
		$userId = mysqli_fetch_row($userContentQuery)[0];

		$getEmail = "SELECT `email` FROM `users` WHERE `id` = $userId LIMIT 1";
		$result = mysqli_query($db, $getEmail);
		if ($result === false) {
			$response['error'] = "Can't fetch user email: " . mysqli_error($db);
			echo json_encode($response);
			exit();
		}
		$email = mysqli_fetch_row($result)[0];

		$admin_msg = "<html><body>";
		$admin_msg1 = "<p>Dear User,

                        We have updated a piece of content to your service directory profile.

                        Please visit <a href='$domain/service-provider-profile/$userId' target='_blank'>your service directory profile</a> to see the content changes.

                        If you have any questions, please do not hesitate to contact us at info@londonproperty.co.uk where one of the team would be happy to assist.

                        Best wishes,
                        The London Property Team

                        <img width='600' src='$domain/images/lp-banner.png'></img>
                        </p>";
		$admin_msg2 = "</body></html>";
		$subject = 'London Property | Updated content on your profile';
		$admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
		if (!sendEmail($admin_email, $email, $subject)) {
			mysqli_rollback($db);
			$response['error'] = "Can't send email to user";
			echo json_encode($response);
			exit();
		}
	}

	mysqli_commit($db);
	$response['success'] = true;
	echo json_encode($response);
}

function remove()
{
	global $db, $response;
	$userContent = $_POST['userContent'];
	$contentId = $_POST['contentId'];
	$domain = $_POST['domain'];

	if (empty($userContent)) {
		$response['error'] = "Can't determine content category";
		echo json_encode($response);
		exit();
	}
	if (empty($contentId)) {
		$response['error'] = "Can't determine content id";
		echo json_encode($response);
		exit();
	}
	if (empty($domain)) {
		$response['error'] = "Can't determine domain";
		echo json_encode($response);
		exit();
	}

	$deleteContent = "DELETE FROM content WHERE id = $contentId";
	mysqli_begin_transaction($db);
	if (!mysqli_query($db, $deleteContent)) {
		mysqli_rollback($db);
		$response['error'] = "Content can't be deleted: " . mysqli_error($db);
		echo json_encode($response);
		exit();
	}

	$deleteUserContent = "DELETE FROM user_content WHERE content_id = $contentId";
	mysqli_begin_transaction($db);
	if (!mysqli_query($db, $deleteUserContent)) {
		mysqli_rollback($db);
		$response['error'] = "User content can't be deleted: " . mysqli_error($db);
		echo json_encode($response);
		exit();
	}

	if ($userContent == 'true') {
		$sql = "SELECT `user_id` FROM `user_content` WHERE content_id = $contentId LIMIT 1";
		$userContentQuery = mysqli_query($db, $sql);
		if ($userContentQuery === false) {
			$response['error'] = "Service provider content can't be retrieved: " . mysqli_error($db);
			echo json_encode($response);
			exit();
		}
		$userId = mysqli_fetch_row($userContentQuery)[0];

		$getEmail = "SELECT `email` FROM `users` WHERE `id` = $userId LIMIT 1";
		$result = mysqli_query($db, $getEmail);
		if ($result === false) {
			$response['error'] = "Can't fetch user email: " . mysqli_error($db);
			echo json_encode($response);
			exit();
		}
		$email = mysqli_fetch_row($result)[0];

		$admin_msg = "<html><body>";
		$admin_msg1 = "<p>Dear User,

                        We have deleted a piece of content to your service directory profile.

                        Please visit <a href='$domain/service-provider-profile/$userId' target='_blank'>your service directory profile</a> to see the content changes.

                        If you have any questions, please do not hesitate to contact us at info@londonproperty.co.uk where one of the team would be happy to assist.

                        Best wishes,
                        The London Property Team

                        <img width='600' src='$domain/images/lp-banner.png'></img>
                        </p>";
		$admin_msg2 = "</body></html>";
		$subject = 'London Property | Deleted content from your profile';
		$admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
		if (!sendEmail($admin_email, $email, $subject)) {
			mysqli_rollback($db);
			$response['error'] = "Can't send email to user";
			echo json_encode($response);
			exit();
		}
	}

	mysqli_commit($db);
	$response['success'] = true;
	echo json_encode($response);
}
