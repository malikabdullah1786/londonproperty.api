<?php

// namespace PHPMailer\PHPMailer;
// Use relative paths for local environment
require __DIR__ . '/../PHPMailer-master/src/PHPMailer.php';
require __DIR__ . '/../PHPMailer-master/src/SMTP.php';
require __DIR__ . '/../PHPMailer-master/src/Exception.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function sendEmail($message, $email, $subject)
{
	$BASE_PATH = getenv('BASE_PATH');

	$mailchimp_key = rtrim(file_get_contents(
		$BASE_PATH . '/secret/mailchimp_key'
	), "\r\n");
	//



	$mail = new PHPMailer(true);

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
	$mail->setFrom('info@londonproperty.co.uk');
	$mail->addAddress($email);

	$mail->isHTML(true);							// Set email format to HTML
	$mail->Subject = $subject;
	$mail->Body    = $message;
	// $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';

	if (!$mail->send()) {
		// echo 'Error: ' . $mail->ErrorInfo . PHP_EOL;
		return false;
	} else {
		// echo 'Email sent' . PHP_EOL;
		return true;
	}
}
