<?php
// uncomment to debug
// ini_set('display_errors', 1);
// error_reporting(E_ALL);


session_start();
include('../db.php');
include('../access-control.php');
include('../PHP-SMTP/SMTPMail.php');
// use function PHPMailer\PHPMailer\sendEmail;


$response['success'] = false;
$action = $_POST['action'];
$listerId = $_SESSION['u'];

switch ($action) {
    case 'getAll':
        getAll();
        break;
    case 'getSingle':
        getSingle();
        break;
    case 'list':
        insert();
        break;
    case 'remove':
        remove();
        break;
    case 'update':
        update();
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

function insert()
{

    global $db, $listerId, $response;

    $name = escapePrepare($_POST['name'], "Name is required.");
    $description = escapePrepare($_POST['desc'], "Description is required.");
    $keywords = escapePrepare($_POST['keywords'], "Keywords are required");
    $termsChecked = (bool) $_POST['termsChecked'];
    $domain = $_POST['domain'];
    if ($termsChecked !== true) {
        sendError("You must accept the terms and conditions");
    }

    $user_fetch = "SELECT `first_name` FROM `user_info` WHERE `user_id` = $listerId LIMIT 1";
    $result = mysqli_query($db, $user_fetch);

    if ($result === false) {
        sendError("Can't find service provider's name");
    }
    if (mysqli_num_rows($result) === 0) {
        sendError("Name is not set on profile, " . $listerId);
    }

    $row = mysqli_fetch_row($result);
    $first_name = $row[0];
    if (empty($first_name)) {
        sendError("Name is empty");
    }

    $file_fetch = "SELECT `file_id`, `file_ext` FROM `user_photo` 
				   WHERE `user_id` = $listerId LIMIT 1";
    $result = mysqli_query($db, $file_fetch);
    if ($result === false) {
        sendError("Can't find service provider's image");
    }
    if (mysqli_num_rows($result) === 0) {
        sendError("Image is not set on profile");
    }

    $insertService = "INSERT INTO `services` (`lister_id`, `name`, `description`, `keywords`, `status`) 
                      VALUES ($listerId, '$name', '$description', '$keywords', 'pending')";
    mysqli_begin_transaction($db);
    if (!mysqli_query($db, $insertService)) {
        mysqli_rollback($db);
        sendError("Service can't be insterted: " . mysqli_error($db));
    }

    $admin_msg = "<html><body>";
    $admin_msg1 = "<p>Dear Admin,

                        A new service has been listed on the dashboard, and is now waiting for your approval.

                        <img width='600' src='$domain/images/lp-banner.png'></img>
                        </p>";
    $admin_msg2 = "</body></html>";
    $subject = 'New Service On The Dashboard';
    $admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
    $email = 'malikabdullah1786@gmail.com';
    if (!sendEmail($admin_email, $email, $subject)) {
        mysqli_rollback($db);
        $response['error'] = "Can't send email to admin";
        echo json_encode($response);
        exit();
    }
    $email = 'info@londonproperty.co.uk';
    if (!sendEmail($admin_email, $email, $subject)) {
        mysqli_rollback($db);
        $response['error'] = "Can't send email to admin";
        echo json_encode($response);
        exit();
    }

    mysqli_commit($db);
    $response['success'] = true;
    echo json_encode($response);
}

function getAll()
{
    global $db, $listerId;

    $getService = "SELECT `id`, `name`, `keywords`, `status` 
                   FROM `services` WHERE `lister_id` = $listerId 
                   ORDER BY `status` DESC";
    $result = mysqli_query($db, $getService);
    if ($result === false) {
        sendError("Services can't be retrieved: " . mysqli_error($db));
    }

    $servicesArray = array(); // Initialize an array to store the records
    while ($row = mysqli_fetch_assoc($result)) {
        $record = array(
            'name' => $row['name'],
            'keywords' => $row['keywords'],
            'id' => $row['id'],
            'status' => $row['status']
        );
        $servicesArray[] = $record;
    }
    // $servicesObjArray = json_encode($servicesArray);
    $response['services'] = $servicesArray;
    $response['success'] = true;
    echo json_encode($response);
}

function getSingle()
{
    global $db, $response;
    $serviceId = $_POST['serviceId'];

    $getService = "SELECT `name`, `description`, `keywords` 
                   FROM `services` WHERE `id` = $serviceId";
    $result = mysqli_query($db, $getService);
    if ($result === false) {
        sendError("Service can't be retrieved: " . mysqli_error($db));
    }

    $row = mysqli_fetch_assoc($result);
    $service = array(
        'name' => $row['name'],
        'keywords' => $row['keywords'],
        'desc' => $row['description']
    );
    $response['service'] = $service;
    $response['success'] = true;
    echo json_encode($response);
}

function remove()
{
    global $db, $response;
    $serviceId = $_POST['serviceId'];
    $domain = $_POST['domain'];

    $sql = "SELECT `name`, `description`, keywords FROM services WHERE id = $serviceId LIMIT 1";
    $result = mysqli_query($db, $sql);
    if ($result === false) {
        sendError("Service can't be retrieved: " . mysqli_error($db));
    }
    $row = mysqli_fetch_assoc($result);
    $name = $row['name'];
    $keywords = $row['keywords'];
    $desc = $row['description'];

    $deleteService = "DELETE FROM `services` WHERE `id` = $serviceId";
    mysqli_begin_transaction($db);
    if (!mysqli_query($db, $deleteService)) {
        mysqli_rollback($db);
        sendError("Service can't be deleted: " . mysqli_error($db));
    }

    $admin_msg = "<html><body>";
    $admin_msg1 = "<p>Dear Admin,

                        A service has been deleted from the dashboard, details:

                        Name: '$name'

                        Keywords: '$keywords'

                        Description: '$desc'

                        <img width='600' src='$domain/images/lp-banner.png'></img>
                        </p>";
    $admin_msg2 = "</body></html>";
    $subject = 'Deleted Service From The Dashboard';
    $admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
    $email = 'malikabdullah1786@gmail.com';
    if (!sendEmail($admin_email, $email, $subject)) {
        mysqli_rollback($db);
        $response['error'] = "Can't send email to admin";
        echo json_encode($response);
        exit();
    }
    $email = 'info@londonproperty.co.uk';
    if (!sendEmail($admin_email, $email, $subject)) {
        mysqli_rollback($db);
        $response['error'] = "Can't send email to admin";
        echo json_encode($response);
        exit();
    }

    mysqli_commit($db);
    $response['success'] = true;
    echo json_encode($response);
}

function update()
{
    global $db, $response;
    $domain = $_POST['domain'];

    $serviceId = $_POST['serviceId'];
    $name = escapePrepare($_POST['name'], "Name is required.");
    $description = escapePrepare($_POST['desc'], "Description is required.");
    $keywords = escapePrepare($_POST['keywords'], "Keywords are required");

    $sql = "SELECT `name`, `description`, keywords FROM services WHERE id = $serviceId LIMIT 1";
    $result = mysqli_query($db, $sql);
    if ($result === false) {
        sendError("Service can't be retrieved: " . mysqli_error($db));
    }
    $row = mysqli_fetch_assoc($result);
    $oldName = $row['name'];
    $oldKeywords = $row['keywords'];
    $oldDesc = $row['description'];

    $editService = "UPDATE `services` 
                    SET `name` = '$name', `keywords` = '$keywords', `description` = '$description', `status` = 'pending' 
                    WHERE `id` = $serviceId";
    mysqli_begin_transaction($db);
    if (!mysqli_query($db, $editService)) {
        mysqli_rollback($db);
        sendError("Service can't be updated: " . mysqli_error($db));
    }

    $admin_msg = "<html><body>";
    $admin_msg1 = "<p>Dear Admin,

                        A service has been updated on the dashboard and is now waiting for approval, old details:

                        Name: '$oldName'

                        Keywords: '$oldKeywords'

                        Description: '$oldDesc'

                        New details:

                        Name: '$name'

                        Keywords: '$keywords'

                        Description: '$description'

                        <img width='600' src='$domain/images/lp-banner.png'></img>
                        </p>";
    $admin_msg2 = "</body></html>";
    $subject = 'Updated Service On The Dashboard';
    $admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
    $email = 'malikabdullah1786@gmail.com';
    if (!sendEmail($admin_email, $email, $subject)) {
        mysqli_rollback($db);
        $response['error'] = "Can't send email to admin";
        echo json_encode($response);
        exit();
    }
    $email = 'info@londonproperty.co.uk';
    if (!sendEmail($admin_email, $email, $subject)) {
        mysqli_rollback($db);
        $response['error'] = "Can't send email to admin";
        echo json_encode($response);
        exit();
    }

    mysqli_commit($db);
    $response['success'] = true;
    echo json_encode($response);
}
