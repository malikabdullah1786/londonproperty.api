<?php
// uncomment to debug
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

include('../db.php');
include('../access-control.php');
session_start();

$response['success'] = false;
$action = $_POST['action'];

$eventId = $_POST['eventId'];
$name = $_POST['name'];
$date = $_POST['date'];
$desc = $_POST['desc'];

switch ($action) {
    case 'getAll':
        getAll();
        break;
    case 'getSingle':
        getSingle();
        break;
    case 'add':
        add();
        break;
    case 'edit':
        edit();
        break;
    case 'delete':
        remove();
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

    $getEvents = "SELECT `id`, `date` , `name`, `description`, `registered_ids` FROM `events`";
    $result = mysqli_query($db, $getEvents);
    if (!$result) {
        $response['error'] = "Events can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    $eventsArray = array(); // Initialize an array to store the records
    while ($row = mysqli_fetch_assoc($result)) {
        $registered_id = $row['registered_ids'];
        $registered_id_array = explode(',', $registered_id);
        if ((count($registered_id_array) === 1) && ($registered_id_array[0] === '')) {
            $registrantsNum = 0;
        } else {
            $registrantsNum = count($registered_id_array);
        }
        $record = array(
            'id' => $row['id'],
            'date' => $row['date'],
            'name' => $row['name'],
            'desc' => $row['description'],
            'registrantsNum' => $registrantsNum
        );
        $eventsArray[] = $record;
    }
    // $eventsObjArray = json_encode($eventsArray);
    $response['events'] = $eventsArray;
    $response['success'] = true;
    echo json_encode($response);
}

function getSingle()
{
    global $db, $response, $eventId;

    if (empty($eventId)) {
        sendError("Event identifier is missing.");
    }
    
    $getEvent = "SELECT `id`, `date` , `name`, `description`, `registered_ids` 
                 FROM `events` WHERE id = $eventId";
    $result = mysqli_query($db, $getEvent);
    if (!$result) {
        $response['error'] = "Event can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    $row = mysqli_fetch_assoc($result);
    $registered_id = $row['registered_ids'];
    $registered_id_array = explode(',', $registered_id);
    if ((count($registered_id_array) === 1) && ($registered_id_array[0] === '')) {
        $registrantsNum = 0;
    } else {
        $registrantsNum = count($registered_id_array);
    }
    $event = array(
        'id' => $row['id'],
        'date' => $row['date'],
        'name' => $row['name'],
        'desc' => $row['description'],
    );
    $response['event'] = $event;
    $response['registrantsNum'] = $registrantsNum;
    $response['success'] = true;
    echo json_encode($response);
}

function add()
{
    global $db, $name, $date, $desc;

    if (empty($name)) {
        sendError("Name is required.");
    }
    if (empty($date)) {
        sendError("Date is required.");
    }
    if (empty($desc)) {
        sendError("Description is required.");
    }

    $name = mysqli_real_escape_string($db, $name);
	$desc = mysqli_real_escape_string($db, $desc);

    // Hardcode event type as it's missing from the form but required by the database.
    $type = 'general';

    $insertEvent = "INSERT INTO `events` (`type`, `name`, `description`, `date`) 
                    VALUES ('$type', '$name', '$desc', '$date')";

    mysqli_begin_transaction($db);
    if (!mysqli_query($db, $insertEvent)) {
        mysqli_rollback($db);
        $response['error'] = "Event can't be insterted: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    mysqli_commit($db);
    $response['success'] = true;
    echo json_encode($response);
}

function edit()
{
    global $db, $eventId, $name, $date, $desc;

    if (empty($name)) {
        sendError("Name is required.");
    }
    if (empty($date)) {
        sendError("Date is required.");
    }
    if (empty($desc)) {
        sendError("Description is required.");
    }
    if (empty($eventId)) {
        sendError("Event indentifier is missing.");
    }

    $name = mysqli_real_escape_string($db, $name);
	$desc = mysqli_real_escape_string($db, $desc);

    $editEvent = "UPDATE `events` 
                  SET `name` = '$name', `description` = '$desc', `date` = '$date' 
                  WHERE `id` = $eventId";
    mysqli_begin_transaction($db);
    if (!mysqli_query($db, $editEvent)) {
        mysqli_rollback($db);
        $response['error'] = "Event can't be edited: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    mysqli_commit($db);
    $response['success'] = true;
    echo json_encode($response);
}

function remove()
{
    global $db, $eventId;

    if (empty($eventId)) {
        sendError("Event indentifier is missing.");
    }

    $deleteEvent = "DELETE FROM `events` WHERE `id` = $eventId";
    mysqli_begin_transaction($db);
    if (!mysqli_query($db, $deleteEvent)) {
        mysqli_rollback($db);
        $response['error'] = "Event can't be deleted: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    mysqli_commit($db);
    $response['success'] = true;
    echo json_encode($response);
}
