<?php
// uncomment to debug
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

session_start();
include('../db.php');
include('../access-control.php');
include('../PHP-SMTP/SMTPMail.php');

$response['success'] = false;
$response['message'] = '';
$action = $_POST['action'];
$emails = mysqli_real_escape_string($db, $_POST['emails']);

switch ($action) {
    case 'sendInvites':
        sendInvites($emails);
        break;
}

function sendInvites($emails)
{
    if (empty($emails)) {
        $response['error'] = "Email is missing";
        echo json_encode($response);
        exit();
    }
    $emails = explode(',', $emails);
    $message = "Greetings,

    We're excited to share that www.londonproperty.co.uk version two is now live. We address the complexities of the property market, connecting need to know experts with you for all aspects of property.
    
    Our business is built on experience, expertise and deep rooted relationships.
    
    I wanted to personally invite you to become one of our Founding Members. This exclusive opportunity comes with exceptional benefits and special offers tailored for you. You can ask us anything to do with property and we will have a solution for you.
    
    Registering takes just minutes, and as a pre-approved Founding Member, your application is guaranteed. Our About Us <a href='https://www.londonproperty.co.uk/en/about-us/'>video</a> explains our mission.
    
    <a href='https://dashboard.londonproperty.co.uk/login'>Join us</a> now and gain access to curated insights, expert connections, and more.
    
    We look forward to welcoming you to our community, an environment created to give you the knowledge & contacts you need to make informed decisions and succeed in your real estate endeavours.
    
    Best regards,
    
    London Property Team";
    $subject = 'London Property - Invitation';
    foreach ($emails as $email) {
        if (sendEmail(nl2br($message), $email, $subject)) {
            $response['message'] = 'successfully sent email';
            $response['success'] = true;
            echo json_encode($response);
            exit();
        } else {
            $response['message'] = 'unsuccessful email';
            echo json_encode($response);
            exit();
        }
    }
}
