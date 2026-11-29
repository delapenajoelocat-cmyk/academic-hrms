<?php
declare(strict_types=1);

final class SmtpMailer
{
    public function send(string $recipient, string $subject, string $body): void
    {
        $host = trim((string)(getenv('SMTP_HOST') ?: ''));
        $port = (int)(getenv('SMTP_PORT') ?: 587);
        $encryption = strtolower(trim((string)(getenv('SMTP_ENCRYPTION') ?: 'tls')));
        $username = (string)(getenv('SMTP_USERNAME') ?: '');
        $password = (string)(getenv('SMTP_PASSWORD') ?: '');
        $fromEmail = trim((string)(getenv('SMTP_FROM_EMAIL') ?: ''));
        $fromName = trim((string)(getenv('SMTP_FROM_NAME') ?: 'St. Agnes Academy HRMS'));

        if ($host === '' || $username === '' || $password === '' || $fromEmail === '') {
            throw new RuntimeException('SMTP email delivery is not configured.');
        }
        if ($port < 1 || $port > 65535 || !in_array($encryption, ['tls','ssl'], true)) {
            throw new RuntimeException('SMTP email delivery configuration is invalid.');
        }
        if (strcasecmp($host, 'smtp.gmail.com') === 0) {
            $password = preg_replace('/\s+/', '', $password) ?? $password;
            if (strlen($password) !== 16) {
                throw new RuntimeException('Gmail SMTP requires a 16-character Google App Password in SMTP_PASSWORD.');
            }
            if (strcasecmp($username, $fromEmail) !== 0) {
                throw new RuntimeException('For Gmail SMTP, SMTP_USERNAME and SMTP_FROM_EMAIL must match.');
            }
        }
        foreach ([$host, $username, $fromEmail, $recipient, $fromName] as $headerValue) {
            if (preg_match('/[\r\n]/', $headerValue)) {
                throw new RuntimeException('SMTP email delivery configuration is invalid.');
            }
        }
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('SMTP recipient or sender email address is invalid.');
        }

        $address = ($encryption === 'ssl' ? 'ssl://' : 'tcp://').$host.':'.$port;
        $context = stream_context_create(['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'peer_name' => $host,
            'SNI_enabled' => true,
        ]]);
        $socket = @stream_socket_client($address, $errorCode, $errorMessage, 10, STREAM_CLIENT_CONNECT, $context);
        if (!is_resource($socket)) {
            throw new RuntimeException('Could not connect to the configured SMTP server: '.$errorMessage, $errorCode);
        }

        stream_set_timeout($socket, 10);
        try {
            $this->expect($socket, [220]);
            $this->command($socket, 'EHLO hrms.local', [250]);
            if ($encryption === 'tls') {
                $this->command($socket, 'STARTTLS', [220]);
                if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                    throw new RuntimeException('Could not establish a secure SMTP connection.');
                }
                $this->command($socket, 'EHLO hrms.local', [250]);
            }
            $this->command($socket, 'AUTH LOGIN', [334]);
            $this->command($socket, base64_encode($username), [334]);
            $this->command($socket, base64_encode($password), [235]);
            $this->command($socket, 'MAIL FROM:<'.$fromEmail.'>', [250]);
            $this->command($socket, 'RCPT TO:<'.$recipient.'>', [250, 251]);
            $this->command($socket, 'DATA', [354]);

            $encodedName = '=?UTF-8?B?'.base64_encode($fromName).'?=';
            $encodedSubject = '=?UTF-8?B?'.base64_encode($subject).'?=';
            $message = implode("\r\n", [
                'From: '.$encodedName.' <'.$fromEmail.'>',
                'To: <'.$recipient.'>',
                'Subject: '.$encodedSubject,
                'Date: '.date(DATE_RFC2822),
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
                '',
                str_replace(["\r\n", "\r", "\n"], "\r\n", $body),
            ]);
            $message = preg_replace('/(?m)^\./', '..', $message) ?? $message;
            $this->write($socket, $message."\r\n.\r\n");
            $this->expect($socket, [250]);
            $this->command($socket, 'QUIT', [221]);
        } finally {
            fclose($socket);
        }
    }

    private function command($socket, string $command, array $expectedCodes): string
    {
        $this->write($socket, $command."\r\n");
        return $this->expect($socket, $expectedCodes);
    }

    private function write($socket, string $data): void
    {
        $length = strlen($data);
        $offset = 0;
        while ($offset < $length) {
            $written = fwrite($socket, substr($data, $offset));
            if ($written === false || $written === 0) {
                throw new RuntimeException('Could not communicate with the SMTP server.');
            }
            $offset += $written;
        }
    }

    private function expect($socket, array $expectedCodes): string
    {
        $response = '';
        do {
            $line = fgets($socket, 4096);
            if ($line === false) {
                $metadata = stream_get_meta_data($socket);
                $reason = !empty($metadata['timed_out']) ? 'SMTP server timed out.' : 'SMTP server closed the connection.';
                throw new RuntimeException($reason);
            }
            $response .= $line;
        } while (isset($line[3]) && $line[3] === '-');

        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new RuntimeException('SMTP server rejected the email: '.trim($response));
        }
        return $response;
    }
}
