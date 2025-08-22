<?php

$email = 'ppppp@khaxan.com';
$fName = 'test';
$lName = 'test';

add_cont_newsletter($email, $fName, $lName);


function add_cont_newsletter($email, $fName, $lName) {
  require_once('sgtk_api.php');
  error_reporting(E_ALL); ini_set('display_errors', 1);
  require_once('vendor/autoload.php');

  require_once('vendor/sendgrid/sendgrid/sendgrid-php.php');
  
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

  try {
      $response = $sg->client->marketing()->contacts()->put($request_body);
      print $response->statusCode() . "\n";
      print_r($response->headers());
      print $response->body() . "\n";
  } catch (Exception $ex) {
      echo 'Caught exception: '.  $ex->getMessage();
  }
}

?>