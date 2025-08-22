<?php
// uncomment to debug
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

 session_start();


// Old code that could cause issues
include('../db.php');
include('../account.php');
//include('../PHP-SMTP/SMTPMail.php'); // <-- A normal include
// include_once(_DIR_ . '/../PHP-SMTP/SMTPMail.php'); // <-- A separate include_once
include_once(__DIR__ . '/../PHP-SMTP/SMTPMail.php');
include('../access-control.php');

$response['success'] = false;
$user_id = $_SESSION['u'];
$action = $_POST['action'];
$first_name = $_POST['first_name'];
$last_name = $_POST['last_name'];
$postcode = $_POST['postcode'];
$street_name = $_POST['street_name'];
$house_number = $_POST['house_number'];
$image = $_FILES['image'];
$password = $_POST['password'];

$posted_arr = array(
    'first_name' => $first_name,
    'last_name' => $last_name,
    'postcode' => $postcode,
    'street_name' => $street_name,
    'house_number' => $house_number,
    'image' => $image
);

mysqli_begin_transaction($db);

switch ($action) {
    case 'update':
        update($posted_arr);
        break;
    case 'deleteAccount':
        deleteAccount($password);
        break;
    default:
        getInfo();
        break;
}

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

function deleteAccount($password)
{
    global $db, $user_id, $response;

    if (empty($user_id)) {
        sendError("Identifer is missing.");
    }

    $authenticate = "SELECT `password` FROM `users` WHERE `id` = $user_id";
    $resultAuthenticate = mysqli_query($db, $authenticate);
    $rowAuthenticate = mysqli_fetch_array($resultAuthenticate);
    if ($rowAuthenticate['password'] !== crypt($password, $rowAuthenticate['password'])) {
        $response['error'] = "Authentication failed";
        $response['success'] = false;
        echo json_encode($response);
        exit();
    }

    $getUserPhoto = "SELECT file_id, file_ext FROM user_photo WHERE user_id = $user_id LIMIT 1";
    $result = mysqli_query($db, $getUserPhoto);
    $row = mysqli_fetch_array($result);
    $file = $row['file_id'] . '.' . $row['file_ext'];
    $file = ($file === '.') ? 'null' : $file;
    $fileDestination = $_SERVER['DOCUMENT_ROOT'] . '/files/profile/' . $file;
    if (file_exists($fileDestination)) {
        if (!unlink($fileDestination)) {
            $response['error'] = "Cannot remove file from server";
            $response['success'] = false;
            echo json_encode($response);
            exit();
        }
    }

    $deleteUser =
        "DELETE FROM users WHERE id = $user_id";

    if (!mysqli_query($db, $deleteUser)) {
        mysqli_rollback($db);
        $response['error'] = "User info can't be delted: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }
    $response['message'] = 'Profile successfully deleted';
    session_destroy();
}

// //get most recent file id
function getfileId()
{
    global $db;
    $getId = "SELECT `AUTO_INCREMENT` as `id` FROM  INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = 'lp_dashboard' AND TABLE_NAME = 'files'";
    $result = mysqli_query($db, $getId);
    $row = mysqli_fetch_array($result);
    $file_ID = $row['id'];
    return $file_ID;
}

function getCurrentPhoto()
{
    global $db, $user_id;

    if (empty($user_id)) {
        sendError("Identifier is missing.");
    }

    $getCurrentPhoto = "SELECT file_id, file_ext FROM user_photo WHERE user_id = $user_id";
    $resultGetCurrentPhoto = mysqli_query($db, $getCurrentPhoto);
    $rowGetCurrentPhoto = mysqli_fetch_array($resultGetCurrentPhoto);
    $fileName = $rowGetCurrentPhoto['file_id'] . '.' . $rowGetCurrentPhoto['file_ext'];
    $photo_arr = array('fileName' => $fileName, 'id_file' => $rowGetCurrentPhoto['file_id']);

    if (!$rowGetCurrentPhoto['file_id'] || !$rowGetCurrentPhoto['file_ext']) {
        return null;
    } else {
        return $photo_arr;
    }
}

// function fileUpload($posted_arr, $exist = false)
// {
//     global $db, $user_id, $response;
//     $directoryPath = $_SERVER['DOCUMENT_ROOT'] . '/files/profile';

//     // Check if the directory doesn't already exist
//     if (!is_dir($directoryPath)) {
//         // Create the directory
//         mkdir($directoryPath, 0755, false);
//     }

//     if ($exist) {
//         $photo_arr = getCurrentPhoto();
//         $photo_img = ($photo_arr == null) ? "null" : $photo_arr['fileName'];

//         $deletePhoto = "DELETE FROM user_photo WHERE user_id = $user_id";

//         if (!mysqli_query($db, $deletePhoto)) {
//             mysqli_rollback($db);
//             $response['error'] = "image can't be deleted: " . mysqli_error($db);
//             echo json_encode($response);
//             exit();
//         }
//         if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/files/profile/' . $photo_img)) {
//             if (!unlink($_SERVER['DOCUMENT_ROOT'] . '/files/profile/' . $photo_img)) {
//                 mysqli_rollback($db);
//                 $response['error'] = "Files can't be deleted from server";
//                 echo json_encode($response);
//                 exit();
//             }
//
//     }
//  }

function fileUpload($posted_arr, $exist = false)
{
    global $db, $user_id, $response;
    $directoryPath = $_SERVER['DOCUMENT_ROOT'] . '/files/profile';

    // Check if the directory exists and create it if necessary
    if (!is_dir($directoryPath)) {
        mkdir($directoryPath, 0755, true);
    }

    if ($exist) {
        $photo_arr = getCurrentPhoto();
        if ($photo_arr) {
            $old_file_id = $photo_arr['id_file'];
            $photo_img = $photo_arr['fileName'];
            
            // Delete record from user_photo table
            $deleteUserPhoto = "DELETE FROM user_photo WHERE user_id = ?";
            $stmt = mysqli_prepare($db, $deleteUserPhoto);
            mysqli_stmt_bind_param($stmt, 'i', $user_id);
            if (!mysqli_stmt_execute($stmt)) {
                mysqli_rollback($db);
                $response['error'] = "image can't be deleted: " . mysqli_error($db);
                echo json_encode($response);
                exit();
            }
            mysqli_stmt_close($stmt);

            // Delete record from files table
            $deleteFiles = "DELETE FROM files WHERE id = ?";
            $stmt = mysqli_prepare($db, $deleteFiles);
            mysqli_stmt_bind_param($stmt, 'i', $old_file_id);
            if (!mysqli_stmt_execute($stmt)) {
                mysqli_rollback($db);
                $response['error'] = "old file record can't be deleted: " . mysqli_error($db);
                echo json_encode($response);
                exit();
            }
            mysqli_stmt_close($stmt);

            // Delete the file from the server
            if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/files/profile/' . $photo_img)) {
                if (!unlink($_SERVER['DOCUMENT_ROOT'] . '/files/profile/' . $photo_img)) {
                    mysqli_rollback($db);
                    $response['error'] = "Files can't be deleted from server";
                    echo json_encode($response);
                    exit();
                }
            }
        }
    }


    // Process and upload the new image
    if ($posted_arr['image'] && $posted_arr['image']['error'] == UPLOAD_ERR_OK) {
        $fileActualExt = strtolower(pathinfo($posted_arr['image']['name'], PATHINFO_EXTENSION));
        $fileTmpName = $posted_arr['image']['tmp_name'];
        $name = $posted_arr['image']['name'];

        if (empty($name) || empty($fileActualExt)) {
            sendError("File details are missing.");
        }

        // Use a prepared statement to insert into the files table
        $insertFiles = "INSERT INTO files (name, extension) VALUES (?, ?)";
        $stmt = mysqli_prepare($db, $insertFiles);
        mysqli_stmt_bind_param($stmt, 'ss', $name, $fileActualExt);

        if (!mysqli_stmt_execute($stmt)) {
            mysqli_rollback($db);
            $response['error'] = "Files can't be inserted: " . mysqli_error($db);
            echo json_encode($response);
            exit();
        }
        mysqli_stmt_close($stmt);

        // Get the ID of the just-inserted file immediately after the execute
        $fileId = mysqli_insert_id($db);
        if (empty($fileId)) {
            mysqli_rollback($db);
            sendError("Failed to retrieve file identifier after insertion.");
        }
        
        $newFileName = $fileId . '.' . $fileActualExt;

        // Use a prepared statement to insert into the user_photo table
        $insertUserPhoto = "INSERT INTO user_photo (user_id, file_id, file_ext) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($db, $insertUserPhoto);
        mysqli_stmt_bind_param($stmt, 'iis', $user_id, $fileId, $fileActualExt);
        
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_rollback($db);
            $response['error'] = "User Photo can't be inserted: " . mysqli_error($db);
            echo json_encode($response);
            exit();
        }
        mysqli_stmt_close($stmt);

        // Upload the file to the server
        $fileDestination = $_SERVER['DOCUMENT_ROOT'] . '/files/profile/' . $newFileName;
        if (!move_uploaded_file($fileTmpName, $fileDestination)) {
            mysqli_rollback($db);
            $response['error'] = "Failed to move uploaded file.";
            echo json_encode($response);
            exit();
        }
    }
}
        
    

function insertion($posted_arr)
{
    global $db, $user_id;
    $posted_arr['first_name'] = escapePrepare($posted_arr['first_name'], "First name is required.");
    $posted_arr['last_name'] = escapePrepare($posted_arr['last_name'], "Last name is required.");
    $posted_arr['postcode'] = escapePrepare($posted_arr['postcode'], "Postcode is required");
    $posted_arr['street_name'] = escapePrepare($posted_arr['street_name'], "Street name is required.");
    $posted_arr['house_number'] = escapePrepare($posted_arr['house_number'], "House number is required.");

    $insertUser = "INSERT INTO user_info (`first_name`, `last_name`, `postcode`, `street_name`, `house_number`, `user_id`)
        VALUES ('{$posted_arr['first_name']}', '{$posted_arr['last_name']}', '{$posted_arr['postcode']}', 
        '{$posted_arr['street_name']}', '{$posted_arr['house_number']}', {$user_id})";

    if (!mysqli_query($db, $insertUser)) {
        mysqli_rollback($db);
        $response['error'] = "User info can't be inserted: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    if ($posted_arr['image']) {
        fileUpload($posted_arr);
    }
}

function getInfo()
{
    global $db, $user_id, $response;

    if (empty($user_id)) {
        sendError("User Identifier is missing.");
    }

    $getProfile = "SELECT `first_name`, `last_name`, `postcode`, `street_name`, `house_number` 
                   FROM `user_info` WHERE `user_id` = $user_id";
    $result = mysqli_query($db, $getProfile);
    if ($result === false) {
        $response['error'] = "Profile can't be retrieved: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    $row = mysqli_fetch_assoc($result);
    $fileName = getCurrentPhoto();
    $profile = array(
        'first_name' => $row['first_name'],
        'last_name' => $row['last_name'],
        'postcode' => $row['postcode'],
        'street_name' => $row['street_name'],
        'image' => $fileName['fileName'],
        'house_number' => $row['house_number']
    );

    $complete = false;
    if (
        !empty($profile['first_name']) && !empty($profile['last_name']) &&
        !empty($profile['postcode']) && !empty($profile['street_name']) &&
        !empty($profile['image']) && !empty($profile['house_number'])
    ) {
        $complete = true;
    }

    // $profileObjArray = json_encode($profileArray);
    $response['profile'] = $profile;
    $response['complete'] = $complete;
}

/**
 * Retrieve user `id` from database from users, check if any record in users_info;
 * if there is update, if not insert;
 * if not, move file to server and db. Insert into users_info table with posted info;
 * if update, then delete record from files and users_photo table. Add new ones to these tables. Then update users_info table;
 */
function update($posted_arr)
{
    global $db, $user_id, $response;

    if (empty($user_id)) {
        sendError("User Identifier is missing.");
    }

    $checkUserExist = "SELECT user_id FROM user_info WHERE user_id = $user_id";
    $resultCheckUser = mysqli_query($db, $checkUserExist);
    $rowCheckUser = mysqli_fetch_array($resultCheckUser);
    if ($rowCheckUser['user_id'] == null) {
        insertion($posted_arr);
        $response['posted_arr'] = $posted_arr;
        $response['message'] = 'Profile successfully updated';
    } else {

        $posted_arr['first_name'] = escapePrepare($posted_arr['first_name'], "First name is required.");
        $posted_arr['last_name'] = escapePrepare($posted_arr['last_name'], "Last name is required.");
        $posted_arr['postcode'] = escapePrepare($posted_arr['postcode'], "Postcode is required");
        $posted_arr['street_name'] = escapePrepare($posted_arr['street_name'], "Street name is required.");
        $posted_arr['house_number'] = escapePrepare($posted_arr['house_number'], "House number is required.");

        $updateUser = "UPDATE `user_info` SET `first_name` = '{$posted_arr['first_name']}', 
            `last_name` = '{$posted_arr['last_name']}', `postcode` = '{$posted_arr['postcode']}', 
            `street_name` = '{$posted_arr['street_name']}', `house_number` = '{$posted_arr['house_number']}' 
            WHERE `user_id` = {$user_id}";

        if (!mysqli_query($db, $updateUser)) {
            mysqli_rollback($db);
            $response['error'] = "User info can't be updated: " . mysqli_error($db);
            echo json_encode($response);
            exit();
        }
        if ($posted_arr['image'] !== null) {
            fileUpload($posted_arr, true);
        }
    }

    resetServices();
}

function resetServices()
{
    global $db, $user_id, $response;
    $domain = $_POST['domain'];

    if (empty($domain)) {
        sendError("Domain is required.");
    }

    $update = "UPDATE `services` SET `status` = 'pending' WHERE `lister_id` = $user_id";
    if (!mysqli_query($db, $update)) {
        mysqli_rollback($db);
        $response['error'] = "Service statuses can't be updated: " . mysqli_error($db);
        echo json_encode($response);
        exit();
    }

    // Check if any rows were affected
    $affected_rows = mysqli_affected_rows($db);
    if ($affected_rows > 0) { // Some rows were affected
        $getEmail = "SELECT `email` FROM `users` WHERE `id` = $user_id LIMIT 1";
        $result = mysqli_query($db, $getEmail);
        if ($result === false) {
            $response['error'] = "Can't fetch user email: " . mysqli_error($db);
            echo json_encode($response);
            exit();
        }
        $email = mysqli_fetch_row($result)[0];

        $admin_msg = "<html><body>";
        $admin_msg1 = "<p>Dear User,
    
                            You have recently updated your profile details.
    
                            Because of this action, your listed services have been set to 'pending', and London Property will have to approve them again.
                            
                            If you have any questions, please do not hesitate to contact us at info@londonproperty.co.uk where one of the team would be happy to assist.
    
                            Best wishes,
                            The London Property Team
    
                            <img width='600' src='$domain/images/lp-banner.png'></img>
                            </p>";
        $admin_msg2 = "</body></html>";
        $subject = 'London Property Services Pending';
        $admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
        if (!sendEmail($admin_email, $email, $subject)) {
            mysqli_rollback($db);
            $response['error'] = "Can't send email";
            echo json_encode($response);
            exit();
        }
    }
}

mysqli_commit($db);
$response['success'] = true;
echo json_encode($response);
