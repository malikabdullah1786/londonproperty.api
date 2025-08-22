<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);
// THIS FILE INITIAL PURPOSE IS TO TO SERVE AS AN ENDPOINT TO SEND EMAILS-
//-TO CONTACTS THROUGH MAILCHIMP FROM CONTACTS STORED IN GOOGLE APPSCRIPT/SHEETS

use PHPMailer\PHPMailer\PHPMailer;
// use PHPMailer\PHPMailer\SMTP;
// use PHPMailer\PHPMailer\Exception;


$BASE_PATH = getenv('BASE_PATH');
header('Content-Type: application/json');

$json = file_get_contents('php://input');
$data = json_decode($json, true);
// $BASE_PATH = getenv('BASE_PATH');
$emails = $data['emails'];
$subject = $data['subject'];
$message = $data['message'];
$campaign_id = $data['campaign_id'];

$mailchimp_key = rtrim(file_get_contents(
    $BASE_PATH . '/secret/mailchimp_key'
), "\r\n");
require $BASE_PATH . '/PHPMailer-master/src/Exception.php';
require $BASE_PATH . '/PHPMailer-master/src/PHPMailer.php';
require $BASE_PATH . '/PHPMailer-master/src/SMTP.php';

// Create a stream context to set the Authorization header
$context = stream_context_create([
    'http' => [
        'header' => 'Authorization: Bearer ' . 'fc0a6f09e3267154ed14b35ff2a4a45c-us2'
    ]
]);

// Fetch data from the Mailchimp API with the authorization header set

// $mc_api_url = 'https://us2.api.mailchimp.com/3.0/templates/'.$template_id.'/default-content';
// $mailchimpTemplateHTML = file_get_contents($mc_api_url, false, $context);

$mc_api_url = 'https://us2.api.mailchimp.com/3.0/campaigns/'.$campaign_id.'/content';
$mailchimpTemplateHTML = file_get_contents($mc_api_url, false, $context);

$html =  json_decode($mailchimpTemplateHTML, true);
$html = $html['html'];

$mail = new PHPMailer();

// Settings
$mail->IsSMTP();
$mail->CharSet = 'UTF-8';

$mail->Host       = "smtp.mandrillapp.com";		// SMTP server example
$mail->SMTPDebug  = 0;							// enables SMTP debug information
$mail->SMTPAuth   = true;						// enable SMTP authentication
$mail->Port       = 587;						// set the SMTP port for the server
$mail->Username   = "London Property";			// SMTP account username example
$mail->Password   = $mailchimp_key;				// SMTP account password

// Content
$status = [];
foreach ($emails as $email) {
    $mail->setFrom('info@londonproperty.co.uk');
    $mail->addAddress($email);

    $mail->isHTML(true);							// Set email format to HTML
    $mail->Subject = $subject;
    // $mail->Body    = $message;
    $mail->Body    = $html;
    // $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';

    if (!$mail->send()) {
        // echo 'Error: ' . $mail->ErrorInfo . PHP_EOL;
        $status[] = 'error';
        return false;
    } else {
        // echo 'Email sent' . PHP_EOL;
        $status[] = 'success';
        return true;
    }
}

$response = array(
    'emails' => $emails,
    'message' => $message,
    'subject' => $subject,
    'template_id' => $template_id,
    'base' => $BASE_PATH,
    'urlmc' => $mc_api_url,
    'key' => $mailchimp_key,
    'status' => $status
);
echo json_encode($response);
