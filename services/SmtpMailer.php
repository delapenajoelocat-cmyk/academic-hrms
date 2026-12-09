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

        if (
            !filter_var($recipient, FILTER_VALIDATE_EMAIL) ||
            !filter_var($fromEmail, FILTER_VALIDATE_EMAIL) ||
            preg_match('/[\r\n]/', $fromName) ||
            preg_match('/[\r\n]/', $subject)
        ) {
            throw new RuntimeException('Invalid email sender, recipient, or subject.');
        }

        if (!function_exists('curl_init')) {
            throw new RuntimeException('PHP cURL extension is not available.');
        }

        $payload = [
            'sender' => [
                'name' => $fromName,
                'email' => $fromEmail
            ],
            'to' => [
                ['email' => $recipient]
            ],
            'subject' => $subject,
            'textContent' => $body
        ];

        $curl = curl_init('https://api.brevo.com/v3/smtp/email');

        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'accept: application/json',
                'api-key: ' . $apiKey,
                'content-type: application/json'
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20
        ]);

        $response = curl_exec($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);

        curl_close($curl);

        if ($response === false) {
            throw new RuntimeException('Brevo connection failed: ' . $curlError);
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new RuntimeException(
                'Brevo rejected the email. HTTP ' . $httpCode . ': ' . $response
            );
        }
    }
}