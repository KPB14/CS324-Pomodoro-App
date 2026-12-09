<?php
declare(strict_types=1);

function sendResetMail(string $recipient, string $link): bool
{
    $subject = 'Reset your Pomodoro password';
    $body = "Use this link within 30 minutes:\r\n$link\r\n";
    $sender = getenv('GMAIL_SMTP_USER');
    $password = getenv('GMAIL_SMTP_APP_PASSWORD');
    // Fall back to PHP mail.
    if ($sender === false && $password === false) {
        $sent = @mail($recipient, $subject, $body);
        if (!$sent) {
            error_log('Pomodoro reset mail: PHP mail() failed; Gmail SMTP is not configured.');
        }
        return $sent;
    }
    $password = preg_replace('/\s+/', '', (string)$password);
    if (!filter_var($sender, FILTER_VALIDATE_EMAIL) || !$password
        || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        error_log('Pomodoro reset mail: Gmail SMTP settings or recipient address are invalid.');
        return false;
    }
    if (!function_exists('curl_version') || !in_array('smtp', curl_version()['protocols'], true)) {
        error_log('Pomodoro reset mail: this PHP runtime does not support cURL SMTP.');
        return false;
    }

    $message = implode("\r\n", [
        'Date: ' . date(DATE_RFC2822),
        "From: Pomotimer <$sender>",
        "To: <$recipient>",
        "Subject: $subject",
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        '',
        $body,
    ]);
    // Stream the message to Gmail.
    $offset = 0;
    $smtp = curl_init('smtp://smtp.gmail.com:587');
    curl_setopt_array($smtp, [
        CURLOPT_USERNAME => $sender,
        CURLOPT_PASSWORD => $password,
        CURLOPT_USE_SSL => CURLUSESSL_ALL,
        CURLOPT_MAIL_FROM => "<$sender>",
        CURLOPT_MAIL_RCPT => ["<$recipient>"],
        CURLOPT_UPLOAD => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_READFUNCTION => static function ($handle, $stream, int $length) use ($message, &$offset): string {
            $chunk = substr($message, $offset, $length);
            $offset += strlen($chunk);
            return $chunk;
        },
    ]);
    $sent = curl_exec($smtp) !== false;
    if (!$sent) {
        error_log('Gmail SMTP failed (cURL error ' . curl_errno($smtp) . ').');
    } else {
        error_log('Pomodoro reset mail: Gmail SMTP accepted the message.');
    }
    return $sent;
}
