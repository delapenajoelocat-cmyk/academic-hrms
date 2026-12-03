
<?php
declare(strict_types=1);

final class SmtpMailer
{
    public function send(string $recipient, string $subject, string $body): void
    {
        $apiKey = trim((string)(getenv('BREVO_API_KEY') ?: ''));
        $fromEmail = trim((string)(getenv('BREVO_FROM_EMAIL') ?: ''));
        $fromName = trim((string)(getenv('BREVO_FROM_NAME') ?: 'St. Agnes Academy HRMS'));

        if ($apiKey === '' || $fromEmail === '') {
            throw new RuntimeException('Brevo email delivery is not configured.');
        }

        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) ||
            !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Email recipient or sender address is invalid.');
        }

        foreach ([$fromName, $subject, $recipient, $fromEmail] as $value) {
            if (preg_match('/[\r\n]/', $value)) {
                throw new RuntimeException('Email configuration contains invalid characters.');
            }
        }

        if (!function_exists('curl_init')) {
            throw new RuntimeException('PHP cURL extension is not available.');
        }

        $payload = [
            'sender' => [
                'name' => $fromName,
                'email' => $fromEmail,
            ],
            'to' => [
                ['email' => $recipient],
            ],
            'subject' => $subject,
            'textContent' => $body,
        ];

        $jsonPayload = json_encode($payload);

        if ($jsonPayload === false) {
            throw new RuntimeException('Could not prepare the email message.');
        }

        $curl = curl_init('https://api.brevo.com/v3/smtp/email');

        if ($curl === false) {
            throw new RuntimeException('Could not initialize email delivery.');
        }

        try {
            curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $jsonPayload,
                CURLOPT_HTTPHEADER => [
                    'accept: application/json',
                    'api-key: ' . $apiKey,
                    'content-type: application/json',
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);

            $response = curl_exec($curl);
            $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);

            if ($response === false) {
                throw new RuntimeException(
                    'Email delivery connection failed: ' . curl_error($curl)
                );
            }

            if ($httpCode < 200 || $httpCode >= 300) {
                $responseData = json_decode($response, true);
                $errorMessage = is_array($responseData)
                    ? (string)($responseData['message'] ?? 'Email provider rejected the request.')
                    : 'Email provider rejected the request.';

                throw new RuntimeException(
                    'Brevo email delivery failed (HTTP ' .
                    $httpCode . '): ' . $errorMessage
                );
            }
        } finally {
            curl_close($curl);
        }
    }
}
