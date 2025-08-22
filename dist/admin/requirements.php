<?php
// uncomment to debug
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

session_start();
include('../db.php');
include('../access-control.php');
include('../PHP-SMTP/SMTPMail.php');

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

$posted_arr = array(
    'title' => $title,
    'desc' => $desc,
    'price' => $price,
    'completeBy' => $completeBy,
    'services' => $services,
    'attachments' => $attachments
);

switch ($action) {
    case 'deny':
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
    case 'approve':
        approve();
        break;
    case 'getPending':
        get('pending');
        break;
    case 'getApproved':
        get('approved');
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

function getPosterDetails()
{
    global $db, $response, $reqId;

    if (empty($reqId)) {
        $response['error'] = "Requirement identifier cannot be confirmed.";
        echo json_encode($response);
        exit();
    }

    $getPosterId = "SELECT `poster_id` FROM `requirements` WHERE `id` = {$reqId} LIMIT 1";
    $result = mysqli_query($db, $getPosterId);
    if ($result === false) {
        $response['error'] = "Can't fetch poster id: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
    $posterId = mysqli_fetch_row($result)[0];

    if (empty($posterId)) {
        $response['error'] = "Poster identity cannot be confirmed.";
        echo json_encode($response);
        exit();
    }

    $getEmail = "SELECT `email` FROM `users` WHERE `id` = {$posterId} LIMIT 1";
    // echo $getEmail;
    // echo ' one ';
    // echo $reqId;
    // echo ' two ';
    // echo $posterId;
    $result = mysqli_query($db, $getEmail);
    if ($result === false) {
        $response['error'] = "Can't fetch user email: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
    $email = mysqli_fetch_row($result)[0];
    return $email;
}

function approve()
{
    global $db, $response, $reqId;
    $domain = $_POST['domain'];

    $email = getPosterDetails();

    if (empty($reqId)) {
        $response['error'] = "Requirement identifier cannot be confirmed.";
        echo json_encode($response);
        exit();
    }
    if (empty($domain)) {
        $response['error'] = "Domain cannot be confirmed.";
        echo json_encode($response);
        exit();
    }

    $updateRequirement = "UPDATE requirements SET `status` = 'approved' WHERE id = {$reqId}";
    if (!mysqli_query($db, $updateRequirement)) {
        mysqli_rollback($db);
        $response['message'] = "Requirement can't be approved";
        echo json_encode($response);
        exit();
    }

    $admin_msg = "<html><body>";
    $admin_msg1 = "<p>Dear User,

                        Your recently posted required has been approved by London Property.

                        Log in to your dashboard and visit the Requirements page to see your listed requirement.
                        
                        If you have any questions, please do not hesitate to contact us at info@londonproperty.co.uk where one of the team would be happy to assist.

                        Best wishes,
                        The London Property Team

                        <img width='600' src='$domain/images/lp-banner.png'></img>
                        </p>";
    $admin_msg2 = "</body></html>";
    $subject = 'London Property Requirement Approved';
    $admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
    if (!sendEmail($admin_email, $email, $subject)) {
        mysqli_rollback($db);
        $response['error'] = "Can't send email";
        echo json_encode($response);
        exit();
    }
}

function getfileId()
{
    global $db;

    $getId = "SELECT `AUTO_INCREMENT` as `id` FROM  INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = 'lp_dashboard' AND TABLE_NAME = 'files'";
    $result = mysqli_query($db, $getId);
    $row = mysqli_fetch_array($result);
    $file_ID = $row['id'];
    return $file_ID;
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
        $response['message'] = "Cannot remove file";
        $response['success'] = false;
        echo json_encode($response);
        exit();
    }
    $delFile = "DELETE FROM files WHERE `id` = $file_ID";
    $result = mysqli_query($db, $delFile);
    if (!$result) {
        $response['message'] = "Cannot remove file";
        $response['success'] = false;
        echo json_encode($response);
        exit();
    }

    if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/files/' . $deleteFileID)) {
        if (!unlink($_SERVER['DOCUMENT_ROOT'] . '/files/' . $deleteFileID)) {
            mysqli_rollback($db);
            $response['message'] = "Files can't be deleted from server";
            echo json_encode($response);
            exit();
        }
    }
}

function delete_req()
{
    global $db, $reqId, $response;
    $domain = $_POST['domain'];

    $email = getPosterDetails();

    if (empty($reqId)) {
        $response['error'] = "Requirement identifier cannot be confirmed.";
        echo json_encode($response);
        exit();
    }
    if (empty($domain)) {
        $response['error'] = "Domain cannot be confirmed.";
        echo json_encode($response);
        exit();
    }

    $getAttch = "SELECT `file_id`, `file_ext` FROM requirement_attachments WHERE `requirement_id` = {$reqId}";
    $result = mysqli_query($db, $getAttch);
    while ($row = mysqli_fetch_assoc($result)) {
        $file = $row['file_id'] . '.' . $row['file_ext'];
        $delFile = "DELETE FROM files WHERE `id` = {$row['file_id']}";
        $result = mysqli_query($db, $delFile);
        if (!$result) {
            $response['message'] = "Cannot remove file";
            $response['success'] = false;
            echo json_encode($response);
            exit();
        }
        $fileDestination = $_SERVER['DOCUMENT_ROOT'] . '/files/' . $file;
        if (file_exists($fileDestination)) {
            if (!unlink($fileDestination)) {
                $response['message'] = "Cannot remove requirement file from server";
                $response['success'] = false;
                echo json_encode($response);
                exit();
            }
        }
    }

    $delReq = "DELETE FROM requirements WHERE `id` = {$reqId}";
    $result = mysqli_query($db, $delReq);
    if (!$result) {
        $response['message'] = "Cannot remove requirement";
        $response['success'] = false;
        echo json_encode($response);
        exit();
    }

    $admin_msg = "<html><body>";
    $admin_msg1 = "<p>Dear User,

                        Your requriemet listing has been denied by London Property.

                        If you have any questions, please do not hesitate to contact us at info@londonproperty.co.uk where one of the team would be happy to assist.

                        Best wishes,
                        The London Property Team

                        <img width='600' src='$domain/images/lp-banner.png'></img>
                        </p>";
    $admin_msg2 = "</body></html>";
    $subject = 'London Property Requirement Denied';
    $admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
    if (!sendEmail($admin_email, $email, $subject)) {
        mysqli_rollback($db);
        $response['error'] = "Can't send email";
        echo json_encode($response);
        exit();
    }
}

function update($posted_arr)
{
    global $db, $response, $reqId;

    if (empty($reqId)) {
        $response['error'] = "Requirement identifier cannot be confirmed.";
        echo json_encode($response);
        exit();
    }

    $posted_arr['title'] = escapePrepare($posted_arr['title'], "Title is required.");
    $posted_arr['desc'] = escapePrepare($posted_arr['desc'], "Description is required.");
    $posted_arr['price'] = escapePrepare($posted_arr['price'], "Price is required");
    $posted_arr['completeBy'] = escapePrepare($posted_arr['completeBy'], "Completion date is required.");

    $updateRequirement = "UPDATE requirements SET `title` =  '{$posted_arr['title']}', `description` = '{$posted_arr['desc']}', `price` = '{$posted_arr['price']}', 
    `complete_by` = '{$posted_arr['completeBy']}', `services` = '{$posted_arr['services']}', `status` = 'pending' WHERE id = {$reqId}";
    if (!mysqli_query($db, $updateRequirement)) {
        mysqli_rollback($db);
        $response['message'] = "Requirement can't be updated";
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
            $fileActualExt = strtolower(end(explode('.', $posted_arr['attachments']['name'][$i])));
            $fileTmpName = $posted_arr['attachments']['tmp_name'][$i];
            $fileId = getFileId();
            $newFileName = $fileId . '.' . $fileActualExt;

            // path, status, type need to be initalized yet
            $name = $posted_arr['attachments']['name'][$i];

            if (empty($name)) {
                $response['error'] = "Name is missing.";
                echo json_encode($response);
                exit();
            }
            if (empty($fileId)) {
                $response['error'] = "File identifier is required.";
                echo json_encode($response);
                exit();
            }
            if (empty($fileActualExt)) {
                $response['error'] = "File extension is required.";
                echo json_encode($response);
                exit();
            }

            $insertReqAttachment = "INSERT INTO requirement_attachments (`requirement_id`, `file_id`, `file_ext`)
            VALUES ($reqId, $fileId, '$fileActualExt')";
            if (!mysqli_query($db, $insertReqAttachment)) {
                mysqli_rollback($db);
                $response['message'] = "Attachments can't be insterted: " . mysqli_error($db);
                echo json_encode($response);
                exit();
            }

            $insertFiles = "INSERT INTO files ( `name`, `extension`)
                            VALUES ('$name', '$fileActualExt')";
            if (!mysqli_query($db, $insertFiles)) {
                mysqli_rollback($db);
                $response['message'] = "Files can't be insterted: " . mysqli_error($db);
                echo json_encode($response);
                exit();
            }
            // upload the file to the server
            $fileDestination = $_SERVER['DOCUMENT_ROOT'] . '/files/' . $newFileName;
            move_uploaded_file($fileTmpName, $fileDestination);
        }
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

    $getRequirements = "SELECT `poster_id`, `title`, `description`, `price`, `complete_by`, `services`, `status` FROM requirements WHERE id = {$reqId}";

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
            'status' => $row['status'],
            'attachments' => $attchArray,
            'services' => $row['services']
        );
        // $requirementsArray[] = $record;
        $posterId = $row['poster_id'];
        $getPoster = "SELECT `first_name`, `last_name` FROM `user_info` WHERE `user_id` = $posterId LIMIT 1";
        $result = mysqli_query($db, $getPoster);
        if ($result === false) {
            $response['error'] = "Poster name can't be retrieved: " . mysqli_error($db);
            echo json_encode($response);
            exit();
        }

        $name = mysqli_fetch_row($result);

        $file_fetch = "SELECT `file_id`, `file_ext` FROM `user_photo` 
                       WHERE `user_id` = $posterId LIMIT 1";
        $result = mysqli_query($db, $file_fetch);
        if ($result === false) {
            $response['error'] = "Can't find requirement poster's image: " . mysqli_error($db);
            echo json_encode($response);
            exit();
        }

        $row = mysqli_fetch_array($result);
        $poster = array(
            'name' => $name[0] . ' ' . $name[1],
            'image' => $row['file_id'] . '.' . $row['file_ext']
        );
        // $requirementsObjArray = json_encode($requirementsArray);
        $response['requirements'] = $record;
        $response['poster'] = $poster;
    } else {
        mysqli_rollback($db);
        $response['message'] = "Requirement can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
}

function get($status)
{
    global $db, $response;
    if (empty($status)) {
        $response['error'] = "Status cannot be confirmed.";
        echo json_encode($response);
        exit();
    }
    $getRequirements = "SELECT `id`, `poster_id`, `title`, `description`, `price`, `complete_by`, `services`, `status`, `created` FROM requirements WHERE `status` = '$status'";

    $result = mysqli_query($db, $getRequirements);
    if ($result) {
        $requirementsArray = array(); // Initialize an array to store the records
        while ($row = mysqli_fetch_assoc($result)) {
            $getUser = "SELECT `email` FROM `users` WHERE `id` = {$row['poster_id']}";
            $resultUser = mysqli_query($db, $getUser);
            $rowUser = mysqli_fetch_row($resultUser)[0];
            $record = array(
                'id' => $row['id'],
                'posterEmail' => $rowUser,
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
        $response['message'] = "Requirements can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
}

mysqli_commit($db);
$response['success'] = true;
echo json_encode($response);


// session_start();
// include('../db.php');

// $response['success'] = false;
// $action['action'] = $_POST['action'];
// $response['posted'] = false;
// $posterId = $_SESSION['u'];
// $requirementId = $_POST['id'];
// $title = $_POST['title'];
// $service = $_POST['service'];
// $desc = $_POST['desc'];
// $completeBy = $_POST['completeBy'];
// $attachments = $_FILES['attachments'];
// $reqId = $_POST['requirement-id'];


// $posted_arr = array(
//     'poster_id' => $_SESSION['u'],
//     'requirement_id' => $_POST['id'],
//     'title' => $_POST['title'],
//     'service' => $_POST['service'],
//     'desc' => $_POST['desc'],
//     'completeBy' => $_POST['completeBy'],
//     'attachments' => $_FILES['attachments'],
//     'numOfFiles' => sizeof($_FILES['attachments']["size"])
// );

// switch ($action) {
//     case 'edit':
//         edit($posted_arr);
//         break;
//     case 'remove':
//         remove($posted_arr);
//         break;
//     default:
//         get();
//         break;
// }

// mysqli_begin_transaction($db);

// function getfileId()
// {
//     global $db;

//     $getId = "SELECT `AUTO_INCREMENT` as `id` FROM  INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = 'lp_dashboard' AND TABLE_NAME = 'files'";
//     $result = mysqli_query($db, $getId);
//     $row = mysqli_fetch_array($result);
//     $file_ID = $row['id'];
//     return $file_ID;
// }

// function edit($posted_arr)
// {
//     global $db, $response, $reqId;

//     $updateRequirement = "UPDATE requirements SET `title` =  '{$posted_arr['title']}', `description` = '{$posted_arr['desc']}', `price` = '{$posted_arr['price']}', 
//     `complete_by` = '{$posted_arr['completeBy']}', `services` = '{$posted_arr['services']}', `status` = 'pending' WHERE id = {$reqId}";
//     if (!mysqli_query($db, $updateRequirement)) {
//         mysqli_rollback($db);
//         $response['message'] = "Requirement can't be updated";
//         echo json_encode($response);
//         exit();
//     }

//     if (!empty($posted_arr['attachments'])) {
//         if (is_array($posted_arr['attachments'])) {
//             $numOfFiles = sizeof($posted_arr['attachments']['name']);    
//         } 
//         else {
//             $numOfFiles = 0; 
//         }
//         for ($i = 0; $i < $numOfFiles; $i++) {
//             $fileActualExt = strtolower(end(explode('.', $posted_arr['attachments']['name'][$i])));
//             $fileTmpName = $posted_arr['attachments']['tmp_name'][$i];
//             $fileId = getFileId();
//             $newFileName = $fileId . '.' . $fileActualExt;

//             // path, status, type need to be initalized yet
//             $name = $posted_arr['attachments']['name'][$i];

//             $insertReqAttachment = "INSERT INTO requirement_attachments (`requirement_id`, `file_id`, `file_ext`)
//             VALUES ($reqId, $fileId, '$fileActualExt')";
//             if (!mysqli_query($db, $insertReqAttachment)) {
//                 mysqli_rollback($db);
//                 $response['message'] = "Attachments can't be insterted: " . mysqli_error($db);
//                 echo json_encode($response);
//                 exit();
//             }

//             $insertFiles = "INSERT INTO files ( `name`, `extension`)
//                             VALUES ('$name', '$fileActualExt')";
//             if (!mysqli_query($db, $insertFiles)) {
//                 mysqli_rollback($db);
//                 $response['message'] = "Files can't be insterted: " . mysqli_error($db);
//                 echo json_encode($response);
//                 exit();
//             }
//             // upload the file to the server
//             $fileDestination = $_SERVER['DOCUMENT_ROOT'] . '/files/' . $newFileName;
//             move_uploaded_file($fileTmpName, $fileDestination);
//         }
//     }
// }

// function remove()
// {
//     global $db, $reqId;

//     $getAttch = "SELECT `file_id`, `file_ext` FROM requirement_attachments WHERE `requirement_id` = $reqId";
//     $result = mysqli_query($db, $getAttch);
//     while($row = mysqli_fetch_assoc($result)) {
//         $file = $row['file_id'].'.'.$row['file_ext'];
//         $fileDestination = $_SERVER['DOCUMENT_ROOT'] . '/files/' . $file;
//         if (file_exists($fileDestination)) {
//             if (!unlink($fileDestination)) {
//                 $response['message'] = "Cannot remove requirement file from server";
//                 $response['success'] = false;
//                 echo json_encode($response);
//                 exit();
//             }
//         }
//     }

//     $delReq = "DELETE FROM requirements WHERE `id` = $reqId";
//     $result = mysqli_query($db, $delReq);
//     if (!$result) {
//         $response['message'] = "Cannot remove requirement";
//         $response['success'] = false;
//         echo json_encode($response);
//         exit();
//     }
// }

// function get()
// {
//     global $db;

//     $getRequirements = "SELECT `id`, `services`, `title`, `description`, `price`, `complete_by`, `status` FROM requirements;";

//     $result = mysqli_query($db, $getRequirements);
//     if ($result) {
//         $requirementsArray = array(); // Initialize an array to store the records
//         while ($row = mysqli_fetch_assoc($result)) {
//             $record = array(
//                 'title' => $row['title'],
//                 'description' => $row['description'],
//                 'price' => $row['price'],
//                 'complete_by' => $row['complete_by'],
//                 'status' => $row['status'],
//                 'services' => $row['services']
//             );
//             $requirementsArray[] = $record;
//         }
//         $response['requirements'] = $requirementsArray;
//     } else {
//         mysqli_rollback($db);
//         $response['message'] = "Requirements can't be retrieved: " . mysqli_error($db);
//         echo json_encode($response);
//         exit();
//     }
// }

// function validate($posted_arr)
// {
//     if (empty($posted_arr['title'])) {
//         $response['message'] = "Title are required.";
//         echo json_encode($response);
//         exit();
//     }

//     if (empty($posted_arr['service'])) {
//         $response['message'] = "Service is required.";
//         echo json_encode($response);
//         exit();
//     }

//     if (empty($posted_arr['desc'])) {
//         $response['message'] = "Desc is required.";
//         echo json_encode($response);
//         exit();
//     }

//     $price = $_POST['price'];
//     if (empty($posted_arr['price'])) {
//         $response['message'] = "Price is required.";
//         echo json_encode($response);
//         exit();
//     }

//     if (empty($posted_arr['completeBy'])) {
//         $response['message'] = "Complete by is required.";
//         echo json_encode($response);
//         exit();
//     }

//     if (empty($posted_arr['attachments'])) {
//         $response['message'] = "Attachments are required.";
//         echo json_encode($response);
//         exit();
//     }
// }

// mysqli_commit($db);
// $response['success'] = true;
// echo json_encode($response);
