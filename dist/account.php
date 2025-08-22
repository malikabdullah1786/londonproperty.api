<?php
// comment after debugging
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

include_once('PHP-SMTP/SMTPMail.php');

//include('./PHP-SMTP/SMTPMail.php');

function genSecKey($length = 22)
{
    $salt = '';
    $salt_chars = array_merge(range('A', 'Z'), range('a', 'z'), range(0, 9));
    for ($i = 0; $i < $length; ++$i) {
        $salt .= $salt_chars[array_rand($salt_chars)];
    }
    return $salt;
}

function doCrypt($input, $rounds = 7)
{ // Crypt: $pwd_hash = doCrypt($pwd); // DeCrypt: if(crypt($pwd_entered, $pwd_hash) == $pwd_hash) {}
    $salt = genSecKey();
    return crypt($input, sprintf('$2a$%02d$', $rounds) . $salt);
}

/*
function validUser() {
global $db;global $_DATA;

        if(isset($_SESSION['u'])) {
                $query = $db->query('SELECT `id` FROM `users` WHERE `id`=\''.$db->real_escape_string($_SESSION['u']).'\' AND `status`=\'active\'');
                if($query->num_rows > 0) {$userData['id'] = $_SESSION['u']; return $userData;}
        } elseif(isset($_DATA['u']) && isset($_DATA['k'])) {
                $query = $db->query('SELECT `id` FROM `users` WHERE `id`=\''.$db->real_escape_string($_DATA['u']).'\' AND `salt`=\''.$db->real_escape_string($_DATA['k']).'\'');
                if($query->num_rows > 0) {$userData['id'] = $_DATA['u']; return $userData;}
        }
        return false;
}
*/

function register($args)
{
    global $db;
    // global $_DOMAIN;
    // global $mail;
    $out['success'] = 0;
    $out['message'] = '';
    $out['data'] = [];

    $domain = $args['domain'];

    // $params = json_decode($args['params']);
    $params = $args['params'];
    // $email = strtolower($params->{'e'});
    $email = $params['e'];
    if (!$email) $email = '';
    // $password = $params->{'p'};
    $password = $params['p'];
    if (!$password) $password = '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $out['message'] = 'Invalid email';
        return $out;
    }
    if (strlen($password) < 8 || !preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^a-zA-Z0-9]/', $password)) {
        $out['message'] = 'Password should be at least 8 characters in length and should include at least one upper case letter, one number, and one special character.';
        return $out;
    }

    $cryptword = doCrypt($password);
    $secKey = genSecKey();

    // Check if registered
    $result = $db->query("SELECT `email` FROM `users` WHERE LOWER(`email`)=LOWER('" . $db->real_escape_string($email) . "') LIMIT 1");
    if (!$result) {
        $out['message'] = 'Error';
        return $out;
    }
    if ($result->num_rows) {
        $out['message'] = 'Email already registered';
        return $out;
    }

    // Check if registration already requested
    $result = $db->query("SELECT `email` FROM `registrants` WHERE LOWER(`email`)=LOWER('" . $db->real_escape_string($email) . "') LIMIT 1");
    if (!$result) {
        $out['message'] = 'Error';
        return $out;
    }
    if ($result->num_rows) {
        $out['message'] = 'Email already registered';
        return $out;
    }

    // Enter registration request
    if ($result = $db->query("INSERT INTO `registrants` (`email`, `password`, `salt`) VALUES ('" . $db->real_escape_string($email) . "','" . $db->real_escape_string($cryptword) . "','" . $db->real_escape_string($secKey) . "')")) {
        /*
        $headers = ""; $headers .= "From: notify@".$_SERVER['HTTP_HOST']."\r\n" . "Reply-To: notify@".$_SERVER['HTTP_HOST']."\r\n" . "MIME-Version: 1.0\r\n" . "Content-Type: text/html; charset=ISO-8859-1\r\n";
        $contentStr = 'Welcome to '.$_SERVER['HTTP_HOST']. '<div><a href="https://'.$_SERVER['HTTP_HOST'].'/verify/?email='.$email.'&key='.$secKey.'">Click here</a> to verify your account</div><div>Or copy and paste this link into your browser: https://'.$_SERVER['HTTP_HOST'].'/verify/?email='.$email.'&key='.$secKey.'</div><div style="margin-top:30px;">Email verification code: '. $verifyKey . '</div>';
        mail($email,'LP verify',$contentStr,$headers);
        */

        //exec("echo 'Welcome to ".$_SERVER['HTTP_HOST'].".\n\nClick the following link or copy and paste it into your browser to verify your email address:\nhttps://".$_SERVER['HTTP_HOST']."/dashboard/#content/verify.php?email=".$email."&key=".$secKey."' | mail -s '".$_DOMAIN['abbrv']." verify' -r '<notify@".$_DOMAIN['name'].">' ".$email);

        $admin_msg = "<html><body>";
        $admin_msg1 = "<p>Dear User,

                        Thank you for choosing to register with us and welcome to dashboard.londonproperty.co.uk.
                        
                        Click <a href='$domain/verify-account?e=$email&k=$secKey'>this link</a> to verify your email address.

                        Once you have confirmed your email address, please log back into the Dashboard.

                        If you have any questions about completing your submission, please do not hesitate to
                        contact us at info@londonproperty.co.uk where one of the team would be happy to assist.

                        Best wishes,
                        The London Property Team

                        <img width='600' src='$domain/images/lp-banner.png'></img>
                        </p>";
        $admin_msg2 = "</body></html>";
        $subject = 'London Property Verify';
        $admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
        if (!sendEmail($admin_email, $email, $subject)) {
            $out['message'] = 'Error sending email';
            return $out;
        }
    } else {
        $out['message'] = 'Error inserting registrant';
        return $out;
    }

    $out['success'] = 1;
    $out['message'] = 'Registration received. Please check your email for your email verification link. (Check spam if not found in inbox)';
    return $out;
}

function resendVerificationEmail($args)
{
    global $db;
    // global $_DOMAIN;
    // global $mail;
    $out['success'] = 0;
    $out['message'] = '';
    $out['data'] = [];

    $domain = $args['domain'];

    $params = json_decode($args['params']);
    $email = strtolower($params->{'e'});

    $result = $db->query("SELECT `salt` FROM `registrants` WHERE LOWER(`email`)=LOWER('" . $db->real_escape_string($email) . "') LIMIT 1");
    if (!$result) {
        $out['message'] = 'Error';
        return $out;
    }
    if ($result->num_rows) {
        $row = $result->fetch_assoc();
        $secKey = $row['salt'];
        //exec("echo 'Welcome to ".$_SERVER['HTTP_HOST'].".\n\nClick the following link or copy and paste it into your browser to verify your email address:\nhttps://".$_SERVER['HTTP_HOST']."/dashboard/#content/verify.php?email=".$email."&key=".$row['k']."' | mail -s '".$_DOMAIN['abbrv']." verify' -r '<notify@".$_DOMAIN['name'].">' ".$email);

        $to = $email;
        $admin_msg = "<html>
                        <body>";

        $admin_msg1 = "<p>Dear User,

                        Thank you for choosing to register with us and welcome to dashboard.londonproperty.co.uk.
                        
                        Click <a href='$domain/verify-account?e=$email&k=$secKey'>this link</a> to verify your email address.

                        Once you have confirmed your email address, please log back into the Dashboard.

                        If you have any questions about completing your submission, please do not hesitate to
                        contact us at info@londonproperty.co.uk where one of the team would be happy to assist.

                        Best wishes,
                        The London Property Team

                        <img width='600' src='$domain/images/lp-banner.png'></img>
                    </p>";
        $admin_msg2 = "</body></html>";

        $subject = 'London Property Verify';
        $admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
        if (!sendEmail($admin_email, $email, $subject)) {
            $out['message'] = 'Error sending email';
            return $out;
        }

        ////old-lp
        // <!DOCTYPE html>
        // <head></head>
        // <body>
        // <p>Dear user,</p>
        // <p>Welcome to {$_SERVER['HTTP_HOST']}.</p>
        // <p>
        //     Click the following link or copy and paste it into your browser to verify your email address:
        //     <br><a href="https://{$_SERVER['HTTP_HOST']}/dashboard/#content/verify.php?e=$email&k={$row['k']}">https://{$_SERVER['HTTP_HOST']}/dashboard/#content/verify.php?e=$email&k={$row['k']}</a>
        // </p>
        // <p>Regards,</p>
        // <p>The <span style="font-weight:bold;">London Property</span> team</p>
        // <p>(<a href="https://londonproperty.co.uk/dashboard/#content/unsubscribe.php?e=$e">Unsubscribe</a> from future communications)</p>
        // </body>
        // </html>


        // 		$mail->AltBody = <<<EOT
        // Dear user,
        // \nYou have requested a password reset for your account at London Property. Click the following link or copy and paste it into your browser to choose a new password:
        // \nhttps://londonproperty.co.uk/dashboard/#content/pwreset.php?e=$e&k={$row['k']}
        // \nRegards,
        // \nThe London Property team
        // \n\n(Please visit https://londonproperty.co.uk/dashboard/#content/unsubscribe.php?e=$e to unsubscribe from future communications)
        // EOT;
        ////old-lp
        // Dear user,
        // \n\nWelcome to {$_SERVER['HTTP_HOST']}.
        // \n\nClick the following link or copy and paste it into your browser to verify your email address:\nhttps://{$_SERVER['HTTP_HOST']}/dashboard/#content/verify.php?e=$email&k={$row['k']}
        // \n\nRegards,
        // \nThe London Property team
        // \n\n(Please visit https://londonproperty.co.uk/dashboard/#content/unsubscribe.php?e=$e to unsubscribe from future communications)
        // if(!$mail->send()) {$out['message'] = 'Mailer Error: '.$mail->ErrorInfo; return $out;}
    }
    $out['success'] = 1;
    $out['message'] = 'Verification email resent. Please click the link in the email to complete your registration.';
    return $out;
}

function verifyUser($args)
{
    global $db; //global $_DATA;
    $out['success'] = 0;
    $out['message'] = '';
    $out['data'] = [];

    $params = $args['params'];
    $e = strtolower($params['e']);
    $k = $params['k'];

    $result = $db->query("SELECT `email`, `password` FROM `users` WHERE LOWER(`email`)=LOWER('" . $db->real_escape_string($e) . "') LIMIT 1");
    if (!$result) {
        $out['message'] = 'Error';
        return $out;
    }
    if ($result->num_rows) {
        $out['message'] = 'This email has already been verified.';
        return $out;
    }

    $result = $db->query("SELECT `email`, `password` FROM `registrants` WHERE LOWER(`email`)=LOWER('" . $db->real_escape_string($e) . "') AND `salt`='" . $db->real_escape_string($k) . "' LIMIT 1");
    if (!$result) {
        $out['message'] = 'Verification error';
        return $out;
    }
    if (!$result->num_rows) {
        $out['message'] = 'Verification error';
        return $out;
    } else {
        $secKey = genSecKey(); // New secKey
        $row = $result->fetch_assoc();

        $result = $db->query("INSERT INTO `users` (`email`, `password`, `salt`, `created`, `data`) VALUES ('" . $db->real_escape_string($row['email']) . "','" . $db->real_escape_string($row['password']) . "','" . $db->real_escape_string($secKey) . "',NOW(), '')");
        if (!$result) {
            $out['message'] = 'Error';
            return $out;
        } else {
            $result = $db->query("DELETE FROM `registrants` WHERE `email`='" . $db->real_escape_string($row['email']) . "'");
            $out['success'] = 1;
            $out['message'] = 'Registration complete. Your account is ready for login.';
        }
    }

    return $out;
}

function login($args)
{
    global $db; //global $_DATA;
    $out['success'] = 0;
    $out['message'] = '';
    $out['data'] = [];
    // $out['args'] = $args;

    // $params = json_decode($args['params']);
    $params = $args['params'];
    // $e = strtolower($params->{'e'});
    // $p = $params->{'p'};
    $e = $params['e'];
    $p = $params['p'];

    // $out['params'] = $params;
    // $out['e + p'] = $e . ' ' . $p;

    // $test = $db->query("SELECT `email` FROM `users` WHERE `email`='$e' LIMIT 1");
    // $row = $test->fetch_all();
    // $out['row'] = $row;

    $result = $db->query("SELECT `id`, `email`, `password` FROM `users` WHERE LOWER(`email`)=LOWER('" . $db->real_escape_string($e) . "') LIMIT 1");
    if (!$result) {
        $out['message'] = 'No user found';
        return $out;
    }
    if (!$result->num_rows) {
        $out['message'] = 'No user found';
        return $out;
    }

    $row = $result->fetch_array(MYSQLI_ASSOC);

    if (crypt($p, $row['password']) !== $row['password']) {
        $out['message'] = 'Wrong password';
        return $out;
    }

    // Regenerate session ID to prevent session fixation
    session_regenerate_id(true);

    // Set session variables
    $_SESSION['u'] = $row['id'];
    $_SESSION['e'] = $row['email'];
    $out['session_id'] = session_id();
    $out['$_SESSION'] = $_SESSION;

    $out['success'] = 1;
    $out['message'] = 'Logged in';
    return $out;
}

function logout($args)
{
    $out['success'] = 0;
    $out['message'] = '';
    $out['data'] = [];
    $_SESSION = array();
    session_destroy();
    if (!isset($_SESSION['u'])) {
        $out['success'] = 1;
        $out['message'] = 'Logged out';
        return $out;
    } else {
        $out['message'] = 'Error logging out';
        return $out;
    }
}

function userStat($args)
{
    $out['success'] = 0;
    $out['message'] = '';
    $out['data'] = [];
    if (isset($_SESSION['u'])) {
        $out['success'] = 1;
        $out['data']['u'] = $_SESSION['u'];
    }
    return $out;
}

function requestResetPassword($args)
{
    global $db;
    // global $_DOMAIN;
    // global $mail;
    $out['success'] = 0;
    $out['message'] = '';
    $out['data'] = [];

    $domain = $args['domain'];

    $params = json_decode($args['params']);
    $email = $params->{'e'};
    // $k = $params->{'k'};

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $out['message'] = 'Invalid email';
        return $out;
    }

    $result = $db->query("SELECT `salt` FROM `users` WHERE LOWER(`email`)=LOWER('" . $db->real_escape_string($email) . "') LIMIT 1");
    if (!$result) {
        $out['message'] = 'Error';
        return $out;
    }
    if ($result->num_rows) {
        $row = $result->fetch_assoc();
        //		exec("echo 'You have requested a password reset for your account at ".$_SERVER['HTTP_HOST'].".\n\nClick the following link or copy and paste it into your browser to choose a new password:\nhttps://".$_SERVER['HTTP_HOST']."/dashboard/#content/passwordReset.php?email=".$email."&key=".$row['k']."' | mail -s '".$_DOMAIN['abbrv']." password reset' -r '<notify@".$_DOMAIN['name'].">' ".$email);
        $key = $row['salt'];
        $admin_msg = "<html>
                        <body>";

        $admin_msg1 = "<p>Dear User,

                        You have requested a password reset for your account at London Property. If this was not you, please disregard this email. Otherwise click the following link or copy and paste it into your browser to choose a new password:

                        <a href='$domain/reset-password?e=$email&k=$key'>Reset password</a>

                        Best wishes,
                        The London Property Team
                                    
                        <img width='600' src='$domain/images/lp-banner.png'></img>
                    </p>";
        $admin_msg2 = "</body></html>";

        $subject = 'London Property Reset Password';
        $admin_email = $admin_msg . nl2br($admin_msg1) . $admin_msg2;
        if (!sendEmail($admin_email, $email, $subject)) {
            $out['message'] = 'Error sending email';
            return $out;
        }

        // 		$mail->addAddress($email);
        // 		$mail->ClearReplyTos(); $mail->addReplyTo('no-reply@londonproperty.co.uk', 'NO REPLY');
        // 		//$mail->addCustomHeader('List-Unsubscribe', '<https://londonproperty.co.uk/dashboard/#content/unsubscribe.php?e='.'gaurav.genisys@gmail.com'.'>');
        // 		//$mail->addCustomHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
        // 		$mail->isHTML(true);
        // 		$mail->Subject = 'LP password reset';
        // 		$mail->Body = <<<EOT
        // <!DOCTYPE html>
        // <head></head>
        // <body>
        // <p>Dear user,</p>
        // <p>You have requested a password reset for your account at London Property. If this was not you, please disregard this email. Otherwise click the following link or copy and paste it into your browser to choose a new password:
        // <p><a href="https://londonproperty.co.uk/dashboard/#content/pwreset.php?e=$email&k=IJlvBa1fMdTXYIRleVrRpf">https://londonproperty.co.uk/dashboard/#content/pwreset.php?e=$email&k={$row['k']}</a>
        // </p>
        // <p>Regards,</p>
        // <p>The <span style="font-weight:bold;">London Property</span> team</p>
        // <p>(<a href="https://londonproperty.co.uk/dashboard/#content/unsubscribe.php?e=$email">Unsubscribe</a> from future communications)</p>
        // </body>
        // </html>
        // EOT;
        // 		$mail->AltBody = <<<EOT
        // Dear user,
        // \nYou have requested a password reset for your account at London Property. Click the following link or copy and paste it into your browser to choose a new password:
        // \nhttps://londonproperty.co.uk/dashboard/#content/pwreset.php?e=$email&k={$row['k']}
        // \nRegards,
        // \nThe London Property team
        // \n\n(Please visit https://londonproperty.co.uk/dashboard/#content/unsubscribe.php?e=$email to unsubscribe from future communications)
        // EOT;
        //     	if(!$mail->send()) {$out['message'] = 'Mailer Error: '.$mail->ErrorInfo; return $out;}
    }

    $out['success'] = 1;
    $out['message'] = 'Password reset link has been emailed. Please click the link in the email to reset your password.';
    return $out;
}

function resetPassword($args)
{
    global $db;
    $out['success'] = 0;
    $out['message'] = '';
    $out['data'] = [];

    $params = json_decode($args['params']);
    $password = $params->{'password'};
    if (!$password) $password = '';
    $e = strtolower($params->{'e'});
    if (!$e) $e = '';
    $k = $params->{'k'};
    if (!$k) $k = '';

    if (strlen($password) < 8 || !preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^a-zA-Z0-9]/', $password)) {
        $out['message'] = 'Password should be at least 8 characters in length and should include at least one upper case letter, one number, and one special character.';
        return $out;
    }

    $cryptword = doCrypt($password);

    $result = $db->query("UPDATE `users` SET `password`='" . $cryptword . "' WHERE LOWER(`email`)=LOWER('" . $db->real_escape_string($e) . "') AND `salt`='" . $db->real_escape_string($k) . "' LIMIT 1");
    if (!$result) {
        $out['message'] = 'Error';
        return $out;
    }

    // Generate new key
    //$secKey = genSecKey();

    $out['success'] = 1;
    $out['message'] = 'Password has been reset.';
    return $out;
}
