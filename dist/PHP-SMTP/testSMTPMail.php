<?php
$mailchimp_key = rtrim(file_get_contents('../.secret/mailchimp_key'), "\r\n");
$test_address = 'info@londonproperty.co.uk';

require '../PHPMailer-master/src/Exception.php';
require '../PHPMailer-master/src/PHPMailer.php';
require '../PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer();

// Settings
$mail->IsSMTP();
$mail->CharSet = 'UTF-8';

$mail->Host       = "smtp.mandrillapp.com";		// SMTP server example
$mail->SMTPDebug  = 2;							// enables SMTP debug information
$mail->SMTPAuth   = true;						// enable SMTP authentication
$mail->Port       = 587;						// set the SMTP port for the server
$mail->Username   = "London Property";			// SMTP account username example
$mail->Password   = $mailchimp_key;				// SMTP account password

// Content
$mail->setFrom('info@londonproperty.co.uk');   
$mail->addAddress($test_address);

$mail->isHTML(true);							// Set email format to HTML
$mail->Subject = 'Here is the subject';
$mail->Body    = 'This is the HTML message body <b>in bold!</b>';
$mail->AltBody = 'This is the body in plain text for non-HTML mail clients';

if (!$mail->send()) {
	echo 'Error: ' . $mail->ErrorInfo . PHP_EOL;
} else {
	echo 'Email sent' . PHP_EOL;
}
