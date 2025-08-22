<?php
// uncomment to debug
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

session_start();
include('../access-control.php');
include('../db.php');

$response['success'] = false;
getMessages();
exit();

function getMessages()
{
    global $db, $response;

    $getMessage = "SELECT `title`, `body`, `updated` FROM `messages`";
    $result = mysqli_query($db, $getMessage);
    if ($result === false) {
        $response['error'] = "Message can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    $messageArray = array(); // Initialize an array to store the records
    while ($row = mysqli_fetch_assoc($result)) {
        $record = array(
            'title' => $row['title'],
            'body' => $row['body'],
            'date' => $row['updated']
        );
        $messageArray[] = $record;
    }
    // $messageObjArray = json_encode($messageArray);
    $response['messages'] = $messageArray;
    $response['success'] = true;
    echo json_encode($response);
}
