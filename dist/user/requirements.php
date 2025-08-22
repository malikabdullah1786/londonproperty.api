<?php
// uncomment to debug
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

/////test comment 11/11q


session_start();
include('../db.php');
include('../PHP-SMTP/SMTPMail.php');
include('../access-control.php');

$response['success'] = false;
$action = $_POST['action'];
$posterId = $_SESSION['u'];
$title = $_POST['title'];
$desc = $_POST['desc'];
$price = $_POST['price'];
$services = $_POST['services'];
$completeBy = $_POST['completeBy'];
$reqId = $_POST['requirement-id'];
$deleteFileID = $_POST['fileID'];
$attachments = $_FILES['attachments'];
$domain = $_POST['domain'];

$posted_arr = array(
    'title' => $title,
    'desc' => $desc,
    'price' => $price,
    'completeBy' => $completeBy,
    'services' => $services,
    'attachments' => $attachments,
);

switch ($action) {
    case 'insert':
        insert($posted_arr);
        break;
    case 'delete':
        delete_req();
        break;
    case 'getSingle':
        getSingle();
        break;
    case 'update':
        update($posted_arr);
        break;
    case 'deleteFile':
        deleteFile($deleteFileID);
        break;
    default:
        get();
        break;
}

mysqli_begin_transaction($db);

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


function deleteFile($deleteFileID)
{
    global $db, $response;
    // This function is used to delete a file when the user specifically wants to delete it from the edit requirement page.
    $file_ID = intval(explode('.', $deleteFileID)[0]);
    if (empty($file_ID)) {
        $response['error'] = "Can't retrieve file identifier";
        echo json_encode($response);
        exit();
    }
    $delFile = "DELETE FROM requirement_attachments WHERE `file_id` = $file_ID";
    $result = mysqli_query($db, $delFile);
    if (!$result) {
        $response['error'] = "Cannot remove file";
        $response['success'] = false;
        echo json_encode($response);
        exit();
    }
    $delFile = "DELETE FROM files WHERE `id` = $file_ID";
    $result = mysqli_query($db, $delFile);
    if (!$result) {
        $response['error'] = "Cannot remove file";
        $response['success'] = false;
        echo json_encode($response);
        exit();
    }

    if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/files/' . $deleteFileID)) {
        if (!unlink($_SERVER['DOCUMENT_ROOT'] . '/files/' . $deleteFileID)) {
            mysqli_rollback($db);
            $response['error'] = "Files can't be deleted from server";
            echo json_encode($response);
            exit();
        }
    }
}

function delete_req()
{
    global $db, $reqId, $domain;

    if (empty($reqId)) {
        $response['error'] = "Can't retrieve requirement identifier";
        echo json_encode($response);
        exit();
    }

    $sql = "SELECT `title`, `description`, price, complete_by FROM requirements WHERE id = $reqId LIMIT 1";
    $result = mysqli_query($db, $sql);
    if ($result === false) {
        sendError("Requirement can't be retrieved: " . mysqli_error($db));
    }
    $row = mysqli_fetch_assoc($result);
    $title = $row['title'];
    $price = $row['price'];
    $complete_by = $row['complete_by'];
    $desc = $row['description'];

    $getAttch = "SELECT `file_id`, `file_ext` FROM requirement_attachments WHERE `requirement_id` = $reqId";
    $result = mysqli_query($db, $getAttch);
    while ($row = mysqli_fetch_assoc($result)) {
        $file = $row['file_id'] . '.' . $row['file_ext'];
        $fileDestination = $_SERVER['DOCUMENT_ROOT'] . '/files/' . $file;
        if (file_exists($fileDestination)) {
            if (!unlink($fileDestination)) {
                $response['error'] = "Cannot remove requirement file from server";
                $response['success'] = false;
                echo json_encode($response);
                exit();
            }
        }
    }

    $delReq = "DELETE FROM requirements WHERE `id` = $reqId";
    $result = mysqli_query($db, $delReq);
    if (!$result) {
        $response['error'] = "Cannot remove requirement";
        $response['success'] = false;
        echo json_encode($response);
        exit();
    }

    $admin_msg = "<html><body>";
    $admin_msg1 = "<p>Dear Admin,

                        A requirement has been deleted from the dashboard, details:

                        Title: '$title'

                        Price: '$price'

                        Complete By: '$complete_by'

                        Description: '$desc'

                        <img width='600' src='$domain/images/lp-banner.png'></img>
                        </p>";
    $admin_msg2 = "</body></html>";
    $subject = 'Deleted Requirement From The Dashboard';
    $admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
    $email = 'farnaz@londonproperty.co.uk';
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
}
function insert($posted_arr)
{
    global $db, $response, $posterId, $domain;
    $insertedReqId = 0;
    //get most recent file id

    $posted_arr['title'] = escapePrepare($posted_arr['title'], "Title is required.");
    $posted_arr['desc'] = escapePrepare($posted_arr['desc'], "Description is required.");
    $posted_arr['price'] = escapePrepare($posted_arr['price'], "Price is required");
    $posted_arr['completeBy'] = escapePrepare($posted_arr['completeBy'], "Completion date is required.");

    if (empty($posterId)) {
        $response['error'] = "Poster identity cannot be confirmed.";
        echo json_encode($response);
        exit();
    }

    if (is_array($posted_arr['attachments'])) {
        $numOfFiles = sizeof($posted_arr['attachments']['name']);
    } else {
        $numOfFiles = 0;
    }

    $insertRequirement = "INSERT INTO requirements (`poster_id`, `title`, `description`, `price`, `complete_by`, `services`, `status`)
    VALUES
    ({$posterId}, '{$posted_arr['title']}', '{$posted_arr['desc']}',
     {$posted_arr['price']}, '{$posted_arr['completeBy']}', '{$posted_arr['services']}', 'pending')";
    if (!mysqli_query($db, $insertRequirement)) {
        mysqli_rollback($db);
        $response['error'] = "Requirement can't be insterted: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
    $insertedReqId = mysqli_insert_id($db);
    if (!empty($posted_arr['attachments'])) {
        for ($i = 0; $i < $numOfFiles; $i++) {
            $fileActualExt = strtolower(pathinfo($posted_arr['attachments']['name'][$i], PATHINFO_EXTENSION));
            $fileTmpName = $posted_arr['attachments']['tmp_name'][$i];
            $name = $posted_arr['attachments']['name'][$i];

            // Insert into files table first to get a unique ID
            $insertFiles = "INSERT INTO files ( `name`, `extension`)
                            VALUES ('$name', '$fileActualExt')";
            if (!mysqli_query($db, $insertFiles)) {
                mysqli_rollback($db);
                $response['error'] = "Files can't be inserted: " . mysqli_error($db);
                echo json_encode($response);
                exit();
            }

            // Get the ID of the just-inserted file
            $fileId = mysqli_insert_id($db);
            if (empty($fileId)) {
                mysqli_rollback($db);
                sendError("Failed to retrieve file identifier after insertion.");
            }

            // Manually get the next ID for requirement_attachments
            $maxIdResult = mysqli_query($db, "SELECT MAX(id) FROM requirement_attachments");
            $maxIdRow = mysqli_fetch_row($maxIdResult);
            $nextId = ($maxIdRow && $maxIdRow[0]) ? $maxIdRow[0] + 1 : 1;

            // Now insert into the linking table
            $insertReqAttachment = "INSERT INTO requirement_attachments (`id`, `requirement_id`, `file_id`, `file_ext`)
            VALUES ($nextId, $insertedReqId, $fileId, '$fileActualExt')";
            if (!mysqli_query($db, $insertReqAttachment)) {
                mysqli_rollback($db);
                $response['error'] = "Attachments can't be inserted: " . mysqli_error($db);
                echo json_encode($response);
                exit();
            }
            
            // upload the file to the server
            $newFileName = $fileId . '.' . $fileActualExt;
            $fileDestination = $_SERVER['DOCUMENT_ROOT'] . '/files/' . $newFileName;
            move_uploaded_file($fileTmpName, $fileDestination);
        }
    }

    $admin_msg = "<html><body>";
    $admin_msg1 = "<p>Dear Admin,

                        A new requirement has been listed on the dashboard, and is now waiting for your approval.

                        <img width='600' src='$domain/images/lp-banner.png'></img>
                        </p>";
    $admin_msg2 = "</body></html>";
    $subject = 'New Requirement On The Dashboard';
    $admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
    $email = 'farnaz@londonproperty.co.uk';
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
}

function update($posted_arr)
{
    global $db, $response, $reqId, $domain;

    $sql = "SELECT `title`, `description`, price, complete_by FROM requirements WHERE id = $reqId LIMIT 1";
    $result = mysqli_query($db, $sql);
    if ($result === false) {
        sendError("Requirement can't be retrieved: " . mysqli_error($db));
    }
    $row = mysqli_fetch_assoc($result);
    $oldTitle = $row['title'];
    $oldPrice = $row['price'];
    $oldComplete_by = $row['complete_by'];
    $oldDesc = $row['description'];

    $posted_arr['title'] = escapePrepare($posted_arr['title'], "Title is required.");
    $posted_arr['desc'] = escapePrepare($posted_arr['desc'], "Description is required.");
    $posted_arr['price'] = escapePrepare($posted_arr['price'], "Price is required");
    $posted_arr['completeBy'] = escapePrepare($posted_arr['completeBy'], "Completion date is required.");

    if (empty($reqId)) {
        $response['error'] = "Requirement identifier cannot be confirmed.";
        echo json_encode($response);
        exit();
    }

    $updateRequirement = "UPDATE requirements SET `title` =  '{$posted_arr['title']}', `description` = '{$posted_arr['desc']}', `price` = '{$posted_arr['price']}', 
    `complete_by` = '{$posted_arr['completeBy']}', `services` = '{$posted_arr['services']}', `status` = 'pending' WHERE id = {$reqId}";
    if (!mysqli_query($db, $updateRequirement)) {
        mysqli_rollback($db);
        $response['error'] = "Requirement can't be updated";
        echo json_encode($response);
        exit();
    }

    if (!empty($posted_arr['attachments'])) {
        if (is_array($posted_arr['attachments'])) {
            $numOfFiles = sizeof($posted_arr['attachments']['name']);
        } else {
            $numOfFiles = 0;
        }
        for ($i = 0; $i < $numOfFiles; $i++) {
            $fileActualExt = strtolower(pathinfo($posted_arr['attachments']['name'][$i], PATHINFO_EXTENSION));
            $fileTmpName = $posted_arr['attachments']['tmp_name'][$i];
            $name = $posted_arr['attachments']['name'][$i];

            // Insert into files table first to get a unique ID
            $insertFiles = "INSERT INTO files ( `name`, `extension`)
                            VALUES ('$name', '$fileActualExt')";
            if (!mysqli_query($db, $insertFiles)) {
                mysqli_rollback($db);
                $response['error'] = "Files can't be inserted: " . mysqli_error($db);
                echo json_encode($response);
                exit();
            }

            // Get the ID of the just-inserted file
            $fileId = mysqli_insert_id($db);
            if (empty($fileId)) {
                mysqli_rollback($db);
                sendError("Failed to retrieve file identifier after insertion.");
            }

            // Manually get the next ID for requirement_attachments
            $maxIdResult = mysqli_query($db, "SELECT MAX(id) FROM requirement_attachments");
            $maxIdRow = mysqli_fetch_row($maxIdResult);
            $nextId = ($maxIdRow && $maxIdRow[0]) ? $maxIdRow[0] + 1 : 1;

            // Now insert into the linking table
            $insertReqAttachment = "INSERT INTO requirement_attachments (`id`, `requirement_id`, `file_id`, `file_ext`)
            VALUES ($nextId, $reqId, $fileId, '$fileActualExt')";
            if (!mysqli_query($db, $insertReqAttachment)) {
                mysqli_rollback($db);
                $response['error'] = "Attachments can't be inserted: " . mysqli_error($db);
                echo json_encode($response);
                exit();
            }

            // upload the file to the server
            $newFileName = $fileId . '.' . $fileActualExt;
            $fileDestination = $_SERVER['DOCUMENT_ROOT'] . '/files/' . $newFileName;
            move_uploaded_file($fileTmpName, $fileDestination);
        }
    }

    $admin_msg = "<html><body>";
    $admin_msg1 = "<p>Dear Admin,

                        A requirement has been updated on the dashboard and is now waiting for approval, old details:

                        Title: '$oldTitle'

                        Price: '$oldPrice'

                        Complete By: '$oldComplete_by'

                        Description: '$oldDesc'

                        New details:

                        Title: '{$posted_arr['title']}'

                        Price: '{$posted_arr['price']}'

                        Complete By: '{$posted_arr['desc']}'

                        Description: '{$posted_arr['desc']}'

                        <img width='600' src='$domain/images/lp-banner.png'></img>
                        </p>";
    $admin_msg2 = "</body></html>";
    $subject = 'Updated Requirement On The Dashboard';
    $admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
    $email = 'farnaz@londonproperty.co.uk';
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
}

function getSingle()
{
    global $db, $response, $reqId;

    if (empty($reqId)) {
        $response['error'] = "Requirement identifier cannot be confirmed.";
        echo json_encode($response);
        exit();
    }

    $getRequirements = "SELECT `title`, `description`, `price`, `complete_by`, `services` FROM requirements WHERE id = {$reqId}";

    $result = mysqli_query($db, $getRequirements);
    if ($result) {
        // $requirementsArray = array(); // Initialize an array to store the records
        $row = mysqli_fetch_array($result);
        $getAttch = "SELECT `file_id`, `file_ext` FROM requirement_attachments WHERE `requirement_id` = $reqId";
        $resultAttch = mysqli_query($db, $getAttch);
        $attchArray = array();
        while ($rowAttch = mysqli_fetch_assoc($resultAttch)) {
            $file = $_SERVER['HTTP_HOST'] . '/files/' . $rowAttch['file_id'] . '.' . $rowAttch['file_ext'];
            $attchArray[] = $file;
        }
        $record = array(
            'title' => $row['title'],
            'description' => $row['description'],
            'price' => $row['price'],
            'complete_by' => $row['complete_by'],
            'attachments' => $attchArray,
            'services' => $row['services']
        );
        // $requirementsArray[] = $record;

        // $requirementsObjArray = json_encode($requirementsArray);
        $response['requirements'] = $record;
    } else {
        mysqli_rollback($db);
        $response['error'] = "Requirement can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
}

function get()
{
    global $db, $response, $posterId;

    if (empty($posterId)) {
        $response['error'] = "Poster identity cannot be confirmed.";
        echo json_encode($response);
        exit();
    }

    $getRequirements = "SELECT `id`, `title`, `description`, `price`, `complete_by`, `services`, `status`, `created`
    FROM requirements
    WHERE poster_id = {$posterId}";

    $result = mysqli_query($db, $getRequirements);
    if ($result) {
        $requirementsArray = array(); // Initialize an array to store the records
        while ($row = mysqli_fetch_assoc($result)) {
            $record = array(
                'id' => $row['id'],
                'title' => $row['title'],
                'description' => $row['description'],
                'price' => $row['price'],
                'complete_by' => $row['complete_by'],
                'services' => $row['services'],
                'status' => $row['status'],
                'created' => $row['created']
            );
            $requirementsArray[] = $record;
        }
        // $requirementsObjArray = json_encode($requirementsArray);
        $response['requirements'] = $requirementsArray;
    } else {
        mysqli_rollback($db);
        $response['error'] = "Requirements can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
}

mysqli_commit($db);
$response['success'] = true;
echo json_encode($response);