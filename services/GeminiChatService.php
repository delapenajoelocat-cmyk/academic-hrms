<?php
declare(strict_types=1);

final class GeminiChatException extends RuntimeException
{
    public function __construct(string $message, public readonly int $httpStatus = 502)
    {
        parent::__construct($message);
    }
}

final class GeminiChatService
{
    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/';
    private const SYSTEM_INSTRUCTION = 'You are Agnes HR Insights, a helpful general-purpose assistant for HR staff at a school. Answer general questions clearly and concisely. The user messages are the only context you receive; you have no access to HRMS records, tools, or external data. Do not make or recommend decisions about specific people involving hiring, promotion, pay, discipline, or termination. Do not infer protected characteristics. If a user includes personal or confidential HR information, do not analyze or repeat it; remind them not to share such data and offer general guidance instead.';

    public function reply(array $history): string
    {
        $apiKey = trim((string)(getenv('GEMINI_API_KEY') ?: ''));
        if (preg_match('/^[A-Za-z0-9_-]{20,}$/',$apiKey) !== 1) {
            throw new GeminiChatException('Gemini is not configured. Ask an administrator to check the server setup.', 503);
        }
        if (!function_exists('curl_init')) {
            throw new GeminiChatException('The Gemini connection is unavailable on this server.', 503);
        }

        $model = trim((string)(getenv('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite'));
        if (!preg_match('/^[A-Za-z0-9._-]{1,100}$/', $model)) {
            throw new GeminiChatException('The Gemini model configuration is invalid.', 503);
        }

        $contents = [];
        foreach ($history as $message) {
            $contents[] = [
                'role' => $message['role'],
                'parts' => [['text' => $message['text']]],
            ];
        }

        try {
            $body = json_encode([
                'systemInstruction' => ['parts' => [['text' => self::SYSTEM_INSTRUCTION]]],
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.4,
                    'maxOutputTokens' => 500,
                ],
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $exception) {
            throw new GeminiChatException('The message could not be prepared for Gemini.', 400);
        }

        $handle = curl_init(self::ENDPOINT.rawurlencode($model).':generateContent');
        if ($handle === false) {
            throw new GeminiChatException('The Gemini connection could not be started.', 503);
        }

        $configured = curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: '.$apiKey,
            ],
        ]);
        if (!$configured) {
            curl_close($handle);
            throw new GeminiChatException('The Gemini request could not be configured.', 503);
        }
        $raw = curl_exec($handle);
        $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $transportError = curl_error($handle);
        $transportFailed = $raw === false;
        curl_close($handle);

        if ($transportFailed) {
            error_log('Gemini chat transport failed: '.substr($transportError,0,200));
            throw new GeminiChatException('Gemini could not be reached. Please try again shortly.', 502);
        }

        if ($status < 200 || $status >= 300) {
            error_log('Gemini chat upstream request failed with HTTP '.$status.'.');
            if ($status === 429) {
                throw new GeminiChatException('Gemini is temporarily rate-limited or its free-tier quota has been reached. Please try again later.', 429);
            }
            if ($status === 401 || $status === 403) {
                throw new GeminiChatException('Gemini rejected the API key. Ask an administrator to check its configuration.', 502);
            }
            if ($status === 404) {
                throw new GeminiChatException('The configured Gemini model is unavailable. Ask an administrator to check the model setting.', 502);
            }
            throw new GeminiChatException('Gemini could not complete the request. Please try again later.', 502);
        }

        try {
            $response = json_decode((string)$raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            error_log('Gemini chat returned an invalid JSON response.');
            throw new GeminiChatException('Gemini returned an unreadable response. Please try again.', 502);
        }

        $parts = $response['candidates'][0]['content']['parts'] ?? [];
        $text = '';
        foreach ($parts as $part) {
            if (isset($part['text']) && is_string($part['text'])) {
                $text .= $part['text'];
            }
        }
        $text = trim($text);
        if ($text === '') {
            throw new GeminiChatException('Gemini could not answer that message. Try rephrasing it.', 422);
        }

        return mb_substr($text, 0, 3000, 'UTF-8');
    }
}
