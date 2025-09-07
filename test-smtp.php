<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host = 'smtp-relay.brevo.com';
    $mail->SMTPAuth = true;
    $mail->Username = '93ab3f001@smtp-brevo.com';
    $mail->Password = 'PWQtHnv0ImJp7gEz';
    $mail->SMTPSecure = 'ssl';
    $mail->Port = 465;

    $mail->setFrom('rentmanager761@gmail.com', 'RentManager');
    $mail->addAddress('jishachacko26@gmail.com'); // Replace with a valid email for testing
    $mail->Subject = 'Test Email';
    $mail->Body = 'This is a test email from PHPMailer.';
    $mail->SMTPDebug = 2;
$mail->Debugoutput = 'html';


    $mail->send();
    echo 'Email sent successfully';
} catch (Exception $e) {
    echo "Failed to send email: {$mail->ErrorInfo}";
}