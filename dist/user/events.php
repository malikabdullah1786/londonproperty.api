<?php
// uncomment to debug
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

include('../db.php');
include('../access-control.php');
session_start();

$response['success'] = false;
$action = $_POST['action'];

switch ($action) {
    case 'register':
        register();
        break;
    case 'unregister':
        unregister();
        break;
    default:
        get();
        break;
}
exit();

function get()
{
    global $db, $response;

    $getEvent = "SELECT `id`, `name`, `description`, `date`, `registered_ids` FROM `events`";
    $result = mysqli_query($db, $getEvent);
    if ($result === false) {
        $response['error'] = "Event can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    $eventsArray = array(); // Initialize an array to store the records
    while ($row = mysqli_fetch_assoc($result)) {
        $registered = false;
        $registeredIds = $row['registered_ids'];
        $idArray = explode(',', $registeredIds);
        if (in_array($_SESSION['u'], $idArray)) {
            $registered = true;
        }

        $record = array(
            'id' => $row['id'],
            'name' => $row['name'],
            'desc' => $row['description'],
            'date' => $row['date'],
            'registered' => $registered
        );
        $eventsArray[] = $record;
    }
    // $eventsObjArray = json_encode($eventsArray);
    $response['events'] = $eventsArray;
    $response['success'] = true;
    echo json_encode($response);
}

function register()
{
    global $db, $response, $action;

    $userId = $_SESSION['u'];
    if (empty($userId)) {
        $response['error'] = "User ID error";
        echo json_encode($response);
        exit();
    }
    $eventId = $_POST['eventId'];
    if (empty($eventId)) {
        $response['error'] = "Event ID error";
        echo json_encode($response);
        exit();
    }

    $getEvent = "SELECT `registered_ids` FROM `events` WHERE `id` = $eventId";
    $result = mysqli_query($db, $getEvent);
    if ($result === false) {
        $response['error'] = "Event can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    $row = mysqli_fetch_assoc($result);
    $registered_id = $row['registered_ids'];
    $registered_id_array = explode(',', $registered_id);
    if (in_array($userId, $registered_id_array)) {
        $response['error'] = "Already registered for event";
        echo json_encode($response);
        exit();
    }

    if ((count($registered_id_array) === 1) && ($registered_id_array[0] === '')) {
        $registered_id_string = (string) $userId;
    } else {
        $registered_id_array[] = $userId;
        $registered_id_string = implode(',', $registered_id_array);
    }
    $updRegisterId = "UPDATE `events` 
                      SET `registered_ids` = '$registered_id_string' 
                      WHERE `id` = $eventId";
    mysqli_begin_transaction($db);
    $resultUpd = mysqli_query($db, $updRegisterId);
    if ($resultUpd === false) {
        mysqli_rollback($db);
        $response['error'] = "Can't register for event: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    mysqli_commit($db);
    $response['success'] = true;
    $response['action'] = $action;
    echo json_encode($response);
}

function unregister()
{
    global $db, $response, $action;

    $userId = (string) $_SESSION['u'];
    if (empty($userId)) {
        $response['error'] = "User ID error";
        echo json_encode($response);
        exit();
    }
    $eventId = $_POST['eventId'];
    if (empty($eventId)) {
        $response['error'] = "Event ID error";
        echo json_encode($response);
        exit();
    }

    $getEvent = "SELECT `registered_ids` FROM `events` WHERE `id` = $eventId";
    $result = mysqli_query($db, $getEvent);
    if ($result === false) {
        $response['error'] = "Event can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    $row = mysqli_fetch_assoc($result);
    $registered_id = $row['registered_ids'];
    $registered_id_array = explode(',', $registered_id);
    if (!in_array($userId, $registered_id_array)) {
        $response['error'] = "Not registered for event";
        echo json_encode($response);
        exit();
    }

    // Find the index of the string using array_search()
    $index = array_search($userId, $registered_id_array);
    // Check if the string exists in the array
    if ($index !== false) {
        // Unset the element at the found index using unset()
        unset($registered_id_array[$index]);
    }
    // Reindex the array after removing the element using array_values()
    $registered_id_array = array_values($registered_id_array);
    $registered_id_string = implode(',', $registered_id_array);

    $updRegisterId = "UPDATE `events` 
                      SET `registered_ids` = '$registered_id_string' 
                      WHERE `id` = $eventId";
    mysqli_begin_transaction($db);
    $resultUpd = mysqli_query($db, $updRegisterId);
    if ($resultUpd === false) {
        mysqli_rollback($db);
        $response['error'] = "Can't register for event: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    mysqli_commit($db);
    $response['success'] = true;
    $response['action'] = $action;
    echo json_encode($response);
}
