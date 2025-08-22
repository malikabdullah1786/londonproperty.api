<?php

header("Access-Control-Allow-Origin: *"); // Allow any origin.
header("Access-Control-Allow-Methods: *"); // Allow any HTTP method.
header("Access-Control-Allow-Headers: *"); // Allow any header.

include('../PHP-SMTP/SMTPMail.php');

$response['success'] = false;
$posted_email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
$email = 'ask@londonproperty.co.uk';
$message = filter_var($_POST['message']);
$category = filter_var($_POST['category']);

if (!empty($posted_email) && !empty($message) && !empty($category)) {
    // All variables are not empty, you can proceed with your code here
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=utf-8\r\n";
    $headers .= "From: your_email@example.com\r\n"; // Set your "From" email address

    $admin_msg = "<html><body>";
    $admin_msg .= "<p>Dear Admin,</p>";
    $admin_msg .= "<p>Here is a new contact form request:</p>";
    $admin_msg .= "<p>Email: $posted_email</p>";
    $admin_msg .= "<p>Category: $category</p>";
    $admin_msg .= "<p>Message: $message</p>";
    $admin_msg .= "<img width='600' src='https://dashboard.londonproperty.co.uk/images/lp-banner.png'></img>";
    $admin_msg .= "</body></html>";

    $subject = 'London Property Contact Form Request';
    $admin_email = nl2br($admin_msg);
    if (sendEmail($admin_email, $email, $subject)) {
        $response['success'] = true;
        echo json_encode($response);
    }
    else {
        exit();
    }
}
else {
    exit();
}

