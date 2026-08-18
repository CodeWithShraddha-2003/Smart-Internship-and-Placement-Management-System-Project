<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';
require 'phpmailer/Exception.php';

$mail = new PHPMailer(true);

try {

    // SMTP Settings
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;

    // Your Gmail
    $mail->Username   = 'swarupalohar702@gmail.com';

    // App Password
    $mail->Password   = 'zieq tott rgeh xqfp';

    $mail->SMTPSecure = 'tls';
    $mail->Port       = 587;

    // Sender
    $mail->setFrom('yourgmail@gmail.com', 'SIPMS');

    // Receiver
    $mail->addAddress('shraddhaautade01@gmail.com');

    // Email Content
    $mail->isHTML(true);

    $mail->Subject = 'Internship Application';

    $mail->Body = "
        <h2>Hello Student</h2>
        <p>Your internship application was submitted successfully.</p>
    ";

    $mail->send();

    echo "Mail Sent Successfully";

} catch (Exception $e) {

    echo "Mail Failed: " . $mail->ErrorInfo;

}
?>