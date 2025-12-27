<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'phpmailer/src/Exception.php';
require 'phpmailer/src/PHPMailer.php';
require 'phpmailer/src/SMTP.php';

function sendResetEmail($email, $reset_link) {

    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;

        // ENTER YOUR GMAIL + APP PASSWORD HERE
        $mail->Username   = 'YOUR_GMAIL@gmail.com';
        $mail->Password   = 'YOUR_16_CHARACTER_APP_PASSWORD';

        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        // Recipients
        $mail->setFrom('YOUR_GMAIL@gmail.com', 'Room Rental System');
        $mail->addAddress($email);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Request';
        $mail->Body    = "
            <h3>Password Reset</h3>
            <p>Click the link below to reset your password:</p>
            <a href='$reset_link'>Reset Password</a>
            <br><br>
            <p>This link is valid for 1 hour.</p>
        ";

        return $mail->send();

    } catch (Exception $e) {
        return false;
    }
}
