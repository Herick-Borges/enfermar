<?php
require_once __DIR__ . '/../config/mail.php';

class MailHelper {
    public static function send($to, $subject, $body) {
        // In a real production environment with Composer, use PHPMailer.
        // For this environment without Composer, we'll use a simple socket-based approach 
        // or PHP's mail() if configured. 
        // However, standard mail() often fails on local XAMPP without config.
        // Here we implement a basic socket SMTP client for demonstration/portability.
        
        try {
            $socket = fsockopen(SMTP_HOST, SMTP_PORT, $errno, $errstr, 30);
            if (!$socket) throw new Exception("Could not connect to SMTP host");

            self::readResponse($socket); // Banner

            self::sendCommand($socket, "EHLO " . gethostname());
            self::sendCommand($socket, "STARTTLS");
            stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            self::sendCommand($socket, "EHLO " . gethostname());

            self::sendCommand($socket, "AUTH LOGIN");
            self::sendCommand($socket, base64_encode(SMTP_USER));
            self::sendCommand($socket, base64_encode(SMTP_PASS));

            self::sendCommand($socket, "MAIL FROM: <" . SMTP_FROM_EMAIL . ">");
            self::sendCommand($socket, "RCPT TO: <$to>");
            self::sendCommand($socket, "DATA");

            $message = "MIME-Version: 1.0\r\n";
            $message .= "Content-type: text/html; charset=utf-8\r\n";
            $message .= "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM_EMAIL . ">\r\n";
            $message .= "To: <$to>\r\n";
            $message .= "Subject: $subject\r\n\r\n";
            $message .= "$body\r\n";
            $message .= ".";

            self::sendCommand($socket, $message);
            self::sendCommand($socket, "QUIT");
            fclose($socket);
            
            return true;
        } catch (Exception $e) {
            error_log("SMTP Error: " . $e->getMessage());
            return false;
        }
    }

    private static function sendCommand($socket, $cmd) {
        fwrite($socket, $cmd . "\r\n");
        return self::readResponse($socket);
    }

    private static function readResponse($socket) {
        $response = "";
        while ($str = fgets($socket, 515)) {
            $response .= $str;
            if (substr($str, 3, 1) == " ") break;
        }
        return $response;
    }
}
