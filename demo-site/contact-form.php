<?php
/**
 * Mailer spam — memicu deteksi mass mailer (mail + $_POST).
 */
if (isset($_POST['send'])) {
    $to = $_POST['email'];
    $subject = $_POST['subject'];
    $message = $_POST['message'];
    $headers = "From: promo@demo-site.local\r\nBcc: " . $_POST['bcc'] . "\r\n";
    mail($to, $subject, $message, $headers);
    echo "sent";
}
