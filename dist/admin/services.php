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
    case 'getPending':
        get('pending');
        break;
    case 'getApproved':
        get('approved');
        break;
    case 'getSingle':
        getSingle();
        break;
    case 'approve':
        approve();
        break;
    case 'remove':
    case 'deny':
        remove();
        break;
    case 'update':
        update();
        break;
    case 'followUp':
        followUp();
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


function get($status)
{
    global $db, $response;

    if (empty($status)) {
        sendError("Status is required.");
    }

    $getService = "SELECT `id`, `lister_id`, `name` FROM `services` WHERE `status` = '$status'";
    $result = mysqli_query($db, $getService);
    if ($result === false) {
        $response['error'] = "Services can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    $servicesArray = array(); // Initialize an array to store the records
    while ($row = mysqli_fetch_assoc($result)) {
        $getUser = "SELECT `email` FROM `users` WHERE `id` = {$row['lister_id']}";
        $resultUser = mysqli_query($db, $getUser);
        $rowUser = mysqli_fetch_row($resultUser)[0];
        $record = array(
            'listerEmail' => $rowUser,
            'id' => $row['id'],
            'name' => $row['name'],
        );
        $servicesArray[] = $record;
    }
    // $ServicesObjArray = json_encode($servicesArray);
    $response['services'] = $servicesArray;
    $response['success'] = true;
    echo json_encode($response);
}

function approve()
{
    global $db, $response;
    $id_data = $_POST['id'];
    if (is_string($id_data) && is_object(json_decode($id_data))) {
        $id = json_decode($id_data)->id;
    } else {
        $id = $id_data;
    }
    $domain = $_POST['domain'];

    if (empty($id)) {
        sendError("Identifier is missing.");
    }
    if (empty($domain)) {
        sendError("Domain is required.");
    }

    $getListerId = "SELECT `lister_id` FROM `services` WHERE `id` = $id LIMIT 1";
    $result = mysqli_query($db, $getListerId);
    if ($result === false) {
        $response['error'] = "Can't fetch lister id: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
    $listerId = mysqli_fetch_row($result)[0];

    if (empty($listerId)) {
        sendError("Lister identifier is missing.");
    }

    $getEmail = "SELECT `email` FROM `users` WHERE `id` = $listerId LIMIT 1";
    $result = mysqli_query($db, $getEmail);
    if ($result === false) {
        $response['error'] = "Can't fetch user email: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
    $email = mysqli_fetch_row($result)[0];

    $editService = "UPDATE `services` SET `status` = 'approved' WHERE `id` = $id";
    mysqli_begin_transaction($db);
    if (!mysqli_query($db, $editService)) {
        mysqli_rollback($db);
        $response['error'] = "Service can't be approved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    $admin_msg = "<html><body>";
    $admin_msg1 = "<p>Dear User,

                        Your recently posted service has been approved by London Property.

                        Log in to your dashboard and visit the service directory to see your listed service.
                        
                        If you have any questions, please do not hesitate to contact us at info@londonproperty.co.uk where one of the team would be happy to assist.

                        Best wishes,
                        The London Property Team

                        <img width='600' src='$domain/images/lp-banner.png'></img>
                        </p>";
    $admin_msg2 = "</body></html>";
    $subject = 'London Property Service Approved';
    $admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
    if (!sendEmail($admin_email, $email, $subject)) {
        mysqli_rollback($db);
        $response['error'] = "Can't send email";
        echo json_encode($response);
        exit();
    }

    mysqli_commit($db);
    $response['success'] = true;
    echo json_encode($response);
}

function remove()
{
    global $db, $response;
    $id_data = $_POST['id'];
    if (is_string($id_data) && is_object(json_decode($id_data))) {
        $id = json_decode($id_data)->id;
    } else {
        $id = $id_data;
    }
    $domain = $_POST['domain'];

    if (empty($id)) {
        sendError("Identifier is missing.");
    }
    if (empty($domain)) {
        sendError("Domain is required.");
    }

    $getListerId = "SELECT `lister_id`, `name` FROM `services` WHERE `id` = $id LIMIT 1";
    $result = mysqli_query($db, $getListerId);
    if ($result === false) {
        $response['error'] = "Can't fetch lister id: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
    $row = mysqli_fetch_row($result);
    $listerId = $row[0];
    $name = $row[1];

    if (empty($listerId)) {
        sendError("Lister identifier is missing.");
    }

    $getEmail = "SELECT `email` FROM `users` WHERE `id` = $listerId LIMIT 1";
    $result = mysqli_query($db, $getEmail);
    if ($result === false) {
        $response['error'] = "Can't fetch user email: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
    $email = mysqli_fetch_row($result)[0];

    $deleteService = "DELETE FROM `services` WHERE `id` = $id";
    mysqli_begin_transaction($db);
    if (!mysqli_query($db, $deleteService)) {
        mysqli_rollback($db);
        $response['error'] = "Service can't be deleted: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    $admin_msg = "<html><body>";
    $admin_msg1 = "<p>Dear User,

                        Your '$name' service has been denied by London Property.

                        If you have any questions, please do not hesitate to contact us at info@londonproperty.co.uk where one of the team would be happy to assist.

                        Best wishes,
                        The London Property Team

                        <img width='600' src='$domain/images/lp-banner.png'></img>
                        </p>";
    $admin_msg2 = "</body></html>";
    $subject = 'London Property Service Denied';
    $admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
    if (!sendEmail($admin_email, $email, $subject)) {
        mysqli_rollback($db);
        $response['error'] = "Can't send email";
        echo json_encode($response);
        exit();
    }

    mysqli_commit($db);
    $response['success'] = true;
    echo json_encode($response);
}

function getSingle()
{
    global $db, $response;
    $serviceId = $_POST['serviceId'];

    if (empty($serviceId)) {
        sendError("Service identifier is missing.");
    }

    $getService = "SELECT `name`, `description`, `keywords`, `lister_id`, `status` 
                   FROM `services` WHERE `id` = $serviceId";
    $result = mysqli_query($db, $getService);
    if ($result === false) {
        $response['error'] = "Service can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    $row = mysqli_fetch_assoc($result);
    $service = array(
        'status' => $row['status'],
        'name' => $row['name'],
        'keywords' => $row['keywords'],
        'desc' => $row['description']
    );

    $listerId = $row['lister_id'];

    if (empty($listerId)) {
        sendError("Lister identifier is missing.");
    }

    $getLister = "SELECT `first_name`, `last_name` FROM `user_info` WHERE `user_id` = $listerId LIMIT 1";
    $result = mysqli_query($db, $getLister);
    if ($result === false) {
        $response['error'] = "Lister name can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    $name = mysqli_fetch_row($result);

    $file_fetch = "SELECT `file_id`, `file_ext` FROM `user_photo` 
				   WHERE `user_id` = $listerId LIMIT 1";
    $result = mysqli_query($db, $file_fetch);
    if ($result === false) {
        $response['error'] = "Can't find service provider's image: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    $row = mysqli_fetch_array($result);
    $lister = array(
        'id' => $listerId,
        'name' => $name[0] . ' ' . $name[1],
        'image' => $row['file_id'] . '.' . $row['file_ext']
    );

    $sql = "SELECT `content_id` FROM `user_content` WHERE user_id = $listerId";
    $userContentQuery = mysqli_query($db, $sql);
    if ($userContentQuery === false) {
        $response['error'] = "Service provider content can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
    $contentArray = array(); // Initialize an array to store the records
    while ($row = mysqli_fetch_assoc($userContentQuery)) {
        $content_id = $row['content_id'];
        if (empty($content_id)) {
            sendError("Content identifier is missing.");
        }

        $getContent = "SELECT `id`, `type`, `title`, `description`, `link` 
					   FROM `content` WHERE id = $content_id 
					   ORDER BY `type` DESC";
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

    $response['service'] = $service;
    $response['lister'] = $lister;
    $response['content'] = $contentArray;
    $response['success'] = true;
    echo json_encode($response);
}

function update()
{
    global $db, $response;
    $id_data = $_POST['id'];
    if (is_string($id_data) && is_object(json_decode($id_data))) {
        $id = json_decode($id_data)->id;
    } else {
        $id = $id_data;
    }
    if (empty($id)) {
        sendError("Identifier is missing.");
    }
    $name = escapePrepare($_POST['name'], "Name is required.");
    $keywords = escapePrepare($_POST['keywords'], "Keywords are required.");
    $desc = escapePrepare($_POST['desc'], "Description is required.");
    $domain = $_POST['domain'];
    if (empty($domain)) {
        sendError("Domain is required.");
    }

    $getListerId = "SELECT `lister_id` FROM `services` WHERE `id` = $id LIMIT 1";
    $result = mysqli_query($db, $getListerId);
    if ($result === false) {
        $response['error'] = "Can't fetch lister id: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
    $listerId = mysqli_fetch_row($result)[0];
    if (empty($listerId)) {
        sendError("Lister identifier is missing.");
    }

    $getEmail = "SELECT `email` FROM `users` WHERE `id` = $listerId LIMIT 1";
    $result = mysqli_query($db, $getEmail);
    if ($result === false) {
        $response['error'] = "Can't fetch user email: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
    $email = mysqli_fetch_row($result)[0];

    $editService = "UPDATE `services` 
                    SET `name` = '$name', `keywords` = '$keywords', `description` = '$desc'
                    WHERE `id` = $id";
    mysqli_begin_transaction($db);
    if (!mysqli_query($db, $editService)) {
        mysqli_rollback($db);
        $response['error'] = "Service can't be edited: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    $admin_msg = "<html><body>";
    $admin_msg1 = "<p>Dear User,

                        Your recently posted service has been edited by London Property.

                        Log in to your dashboard to see the changes to your service.

                        If you have any questions, please do not hesitate to contact us at info@londonproperty.co.uk where one of the team would be happy to assist.

                        Best wishes,
                        The London Property Team

                        <img width='600' src='$domain/images/lp-banner.png'></img>
                        </p>";
    $admin_msg2 = "</body></html>";
    $subject = 'London Property Service Edited';
    $admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
    if (!sendEmail($admin_email, $email, $subject)) {
        mysqli_rollback($db);
        $response['error'] = "Can't send email";
        echo json_encode($response);
        exit();
    }

    mysqli_commit($db);
    $response['success'] = true;
    echo json_encode($response);
}

function followUp()
{
    global $db, $response;
    $id_data = $_POST['id'];
    if (is_string($id_data) && is_object(json_decode($id_data))) {
        $id = json_decode($id_data)->id;
    } else {
        $id = $id_data;
    }
    if (empty($id)) {
        sendError("Identifier is missing.");
    }
    $message = $_POST['message'];
    if (empty($message)) {
        sendError("Message is required.");
    }
    $domain = $_POST['domain'];
    if (empty($domain)) {
        sendError("Domain is required.");
    }

    $getListerId = "SELECT `lister_id` FROM `services` WHERE `id` = $id LIMIT 1";
    $result = mysqli_query($db, $getListerId);
    if ($result === false) {
        $response['error'] = "Can't fetch lister id: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
    $listerId = mysqli_fetch_row($result)[0];

    $getEmail = "SELECT `email` FROM `users` WHERE `id` = $listerId LIMIT 1";
    $result = mysqli_query($db, $getEmail);
    if ($result === false) {
        $response['error'] = "Can't fetch user email: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
    $email = mysqli_fetch_row($result)[0];

    $admin_msg = "<html><body>";
    $admin_msg1 = "<p>Dear User,

						Thank you for submitting your application to join our platform here at London Property.

						We are in the process of reviewing your application and we are contacting you regarding the details of the application.

						Here is the message from the admin

						<i>\"$message\"<i/>

						We look forward to working with you and as always, if you have any questions please don't hesitate to reach out to us.

						Best wishes
						The London Property Team

						<img width='600' src='$domain/images/lp-banner.png'></img>
					</p>";
    $admin_msg2 = "</body></html>";

    $subject = 'London Property Follow Up';
    $admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
    if (!sendEmail($admin_email, $email, $subject)) {
        $response['error'] = "Can't send email";
        echo json_encode($response);
        exit();
    }

    $response['success'] = true;
    echo json_encode($response);
}
