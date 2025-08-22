<?php

    // header("Access-Control-Allow-Origin: https://londonproperty.co.uk");

    require_once('sgtk_api.php');
    // error_reporting(E_ALL); ini_set('display_errors', 1);
    require_once('vendor/autoload.php');

    require_once('vendor/sendgrid/sendgrid/sendgrid-php.php');


    $success = 0;
    $email = $_POST['email'];
    $fName = $_POST['first_name'];
    $lName = $_POST['last_name'];
    
    $apiKey = $token;
    $sg = new \SendGrid($apiKey);
    $request_body = json_decode('{
        "list_ids": ["ee042d24-398d-4618-89f6-ac57dfbde08b"],
        "contacts": [
            {
                "email":"'.$email.'",
                "first_name":"'.$fName.'",
                "last_name":"'.$lName.'"
            }
        ]
    }');
    $msg = $email.$fName.$lName.'sss';
    $response = [];
    try {
        $response_sg = $sg->client->marketing()->contacts()->put($request_body);
        $success = 1;
        $response['success'] = $success;
        $response['msg'] = $msg;
        echo json_encode($response);
    } catch (Exception $ex) {
        $response['success'] = $success;
        $response['msg'] = $msg;
        echo json_encode($$response);
        // echo 'Caught exception: '.  $ex->getMessage();
    }
?>