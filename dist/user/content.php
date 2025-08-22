<?php
// uncomment to debug
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

include('../db.php');
include('../access-control.php');
session_start();

$response['success'] = false;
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

$getContent = "SELECT `id`, `type`, `title`, `description`, `link` 
               FROM `content` WHERE `category` = '$category'";

$contentQuery = mysqli_query($db, $getContent);
if ($contentQuery === false) {
    $response['error'] = "Content can't be retrieved: " . mysqli_error($db);
    echo json_encode($response);
    exit();
}

$contentArray = array(); // Initialize an array to store the records
while ($row = mysqli_fetch_assoc($contentQuery)) {
    $id = $row['id'];
    if (!in_array($id, $userContentIds)) {
        $record = array(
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
