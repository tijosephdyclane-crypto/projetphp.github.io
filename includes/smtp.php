<?php
require_once __DIR__ . '/../config/config.php';

function smtp_envoyer($destinataire, $sujet, $message)
{
    $socket = @fsockopen(SMTP_HOST, SMTP_PORT, $errno, $errstr, 5);
    if (!$socket) {
        return false;
    }

    fgets($socket, 512);

    fwrite($socket, "EHLO localhost\r\n");
    while ($ligne = fgets($socket, 512)) {
        if (substr($ligne, 3, 1) === ' ') {
            break;
        }
    }

    fwrite($socket, "MAIL FROM:<" . SMTP_FROM . ">\r\n");
    fgets($socket, 512);

    fwrite($socket, "RCPT TO:<" . $destinataire . ">\r\n");
    fgets($socket, 512);

    fwrite($socket, "DATA\r\n");
    fgets($socket, 512);

    $entetes = "From: " . SMTP_FROM . "\r\n";
    $entetes .= "To: " . $destinataire . "\r\n";
    $entetes .= "Subject: " . $sujet . "\r\n";
    $entetes .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $entetes .= "\r\n";

    fwrite($socket, $entetes . $message . "\r\n.\r\n");
    fgets($socket, 512);

    fwrite($socket, "QUIT\r\n");
    fclose($socket);

    return true;
}
