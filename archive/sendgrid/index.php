<?php

function sendMail($email, $name, $body, $subject)
{
    include('sgtk_api.php');
    $headers = array(
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json'
    );

    $data = array(
        "personalizations" => array(
            array(
                "to" => array(
                    array(
                        "email" => $email,
                        "name" => $name
                    )
                )
            )
        ),
        "from" => array(
            "email" => "admin@londonproperty.co.uk",
            "name" => "admin-donotreply"
        ),
        "subject" => $subject,
        "content" => array(
            array(
                "type" => "text/html",
                "value" => $body
            )
        ),
        "reply_to" => array(
            "email" => "donotreply@londonproperty.co.uk"
        )
    );

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://api.sendgrid.com/v3/mail/send");
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    $success = curl_exec($ch);
    curl_close($ch);
    return $success;
}

function add_cont_newsletter($email, $fName, $lName)
{
    require_once('sgtk_api.php');
    // error_reporting(E_ALL); ini_set('display_errors', 1);
    require_once('vendor/autoload.php');

    require_once('vendor/sendgrid/sendgrid/sendgrid-php.php');

    $xsg = 'attd';
    $apiKey = $token;
    $sg = new \SendGrid($apiKey);
    $request_body = json_decode('{
            "list_ids": ["ee042d24-398d-4618-89f6-ac57dfbde08b"],
            "contacts": [
                {
                  "email":"' . $email . '",
                  "first_name":"' . $fName . '",
                  "last_name":"' . $lName . '"
              }
            ]
        }');

    try {
        $response_sg = $sg->client->marketing()->contacts()->put($request_body);
    } catch (Exception $ex) {
        // echo 'Caught exception: '.  $ex->getMessage();
    }
}


    // function add_cont_newsletter($email, $fName, $lName) {
    //     include('sgtk_api.php');

    //     // global_list($email, $fName, $lName);
    //     // SendGrid API key
    //     $api_key = $token;
    //     $sg = new \SendGrid($apiKey);

    //     // Replace with the ID of the list you want to add the contact to
    //     $list_id = 'ee042d24-398d-4618-89f6-ac57dfbde08b';

    //     // // Set up the contact information for the new contact
    //     // $contact = [
    //     //     'email' => $email,
    //     //     'first_name' => $fName,
    //     //     'last_name' => $lName
    //     // ];

    //     // // Set up the request options
    //     // $options = [
    //     // 'http' => [
    //     //     'header'  => "Content-type: application/json" .
    //     //                 "Authorization: Bearer ".$api_key,
    //     //     'method'  => 'POST',
    //     //     'content' => json_encode($contact)
    //     // ],
    //     // ];

    //     array(
    //         "list_ids" => array($list_id),
    //         "contacts" => $body
    //     )

    //     $request_body = json_decode('{
    //         "list_ids": ['.$list_id.'],
    //         "contacts": [
    //             {
    //                 "email": '.$email.',
    //                 "first_name": '.$fName.',
    //                 "last_name": '.$lName.'
    //             }
    //         ]
    //     }');
        
    //     try {
    //         $response = $sg->client->marketing()->contacts()->put($request_body);
    //         print $response->statusCode() . "\n";
    //         print_r($response->headers());
    //         print $response->body() . "\n";
    //     } catch (Exception $ex) {
    //         echo 'Caught exception: '.  $ex->getMessage();
    //     }


    //     // // Create the context for the request
    //     // $context  = stream_context_create($options);

    //     // // Make the request to the SendGrid API
    //     // $response = file_get_contents("https://api.sendgrid.com/v3/marketing/lists/$list_id/contacts", false, $context);
    // }

    // function add_cont($email, $fName, $lName) {
    //     include('sgtk_api.php');
    //     // Replace with your SendGrid API key
    //     $api_key = $token;
    //     $sg = new \SendGrid($apiKey);

    //     // // Set up the contact information for the new contact
    //     // $contact = [
    //     //     'email' => $email,
    //     //     'first_name' => $fName,
    //     //     'last_name' => $lName
    //     // ];
    //     // // Set up the request options
    //     // $options = [
    //     // 'http' => [
    //     //     'header'  => "Content-type: application/json" .
    //     //                 "Authorization: Bearer ".$api_key,
    //     //     'method'  => 'POST',
    //     //     'content' => json_encode($contact)
    //     // ],
    //     // ];

    //     $request_body = json_decode('{
    //         "contacts": [
    //             {
    //                 "email": '.$email.',
    //                 "first_name": '.$fName.',
    //                 "last_name": '.$lName.'
    //             }
    //         ]
    //     }');
        
    //     try {
    //         $response = $sg->client->marketing()->contacts()->put($request_body);
    //         print $response->statusCode() . "\n";
    //         print_r($response->headers());
    //         print $response->body() . "\n";
    //     } catch (Exception $ex) {
    //         echo 'Caught exception: '.  $ex->getMessage();
    //     }

    //     // // Create the context for the requestf
    //     // $context  = stream_context_create($options);

    //     // // Make the request to the SendGrid API
    //     // $response = file_get_contents("https://api.sendgrid.com/v3/marketing/contacts", false, $context);
    // }
