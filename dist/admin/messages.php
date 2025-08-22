<?php
// uncomment to debug
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

include('../db.php');
include('../access-control.php');
session_start();

$response['success'] = false;
$action = $_POST['action'];
$messageId = $_POST['messageId'];
$title = $_POST['title'];
$body = $_POST['body'];

switch ($action) {
    case 'getAll':
        getAll();
        break;
    case 'getSingle':
        getSingle();
        break;
    case 'update':
        update();
        break;
    case 'delete':
        remove();
        break;
    case 'insert':
        insert();
        break;
}
exit();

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

    $getAll = "SELECT `id`, `title`, `body`, `updated` FROM `messages`";
    $result = mysqli_query($db, $getAll);
    if ($result === false) {
        $response['error'] = "Message can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    $messagesArray = array(); // Initialize an array to store the records
    while ($row = mysqli_fetch_assoc($result)) {
        $record = array(
            'id' => $row['id'],
            'title' => $row['title'],
            'body' => $row['body'],
            'updated' => $row['updated']
        );
        $messagesArray[] = $record;
    }
    // $messageObjArray = json_encode($messagesArray);
    $response['messages'] = $messagesArray;
    $response['success'] = true;
    echo json_encode($response);
}

function getSingle()
{
    global $db, $response, $messageId;

    if (empty($messageId)) {
        sendError("Can't retrieve message identifier");
    }

    $getMessage = "SELECT `title`, `body` FROM `messages` WHERE `id` = $messageId";
    $result = mysqli_query($db, $getMessage);
    if (!$result) {
        $response['error'] = "Message can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    $row = mysqli_fetch_assoc($result);
    $message = array(
        'title' => $row['title'],
        'body' => $row['body']
    );
    $response['message'] = $message;
    $response['success'] = true;
    echo json_encode($response);
}

function update()
{
    global $db, $messageId, $title, $body;

    if (empty($title)) {
        sendError("Title is required.");
    }
    if (empty($body)) {
        sendError("Body is required.");
    }
    if (empty($messageId)) {
        sendError("Can't retrieve message identifier");
    }

    $title = mysqli_real_escape_string($db, $title);
    $body = mysqli_real_escape_string($db, $body);

    $editEvent = "UPDATE `messages` 
                  SET `title` = '$title', `body` = '$body' 
                  WHERE `id` = $messageId";
    mysqli_begin_transaction($db);
    if (!mysqli_query($db, $editEvent)) {
        mysqli_rollback($db);
        $response['error'] = "Message can't be updated: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
    mysqli_commit($db);
    $response['success'] = true;
    echo json_encode($response);
}

function remove()
{
    global $db, $messageId, $response;

    if (empty($messageId)) {
        sendError("Can't retrieve message identifier");
    }

    $deleteEvent = "DELETE FROM `messages` WHERE `id` = $messageId";
    mysqli_begin_transaction($db);
    if (!mysqli_query($db, $deleteEvent)) {
        mysqli_rollback($db);
        $response['error'] = "Message can't be deleted: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    mysqli_commit($db);
    $response['success'] = true;
    echo json_encode($response);
}

function insert()
{
    global $db, $title, $body, $response;

    if (empty($title)) {
        sendError("Title is required.");
    }
    if (empty($body)) {
        sendError("Body is required.");
    }

    $title = mysqli_real_escape_string($db, $title);
    $body = mysqli_real_escape_string($db, $body);

    $insertMessage = "INSERT INTO `messages` (`title`, `body`) 
                      VALUES ('$title', '$body')";
    mysqli_begin_transaction($db);
    if (!mysqli_query($db, $insertMessage)) {
        mysqli_rollback($db);
        $response['error'] = "Message can't be insterted: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    mysqli_commit($db);
    $response['success'] = true;
    echo json_encode($response);
}
