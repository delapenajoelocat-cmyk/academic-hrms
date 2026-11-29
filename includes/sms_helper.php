<?php
declare(strict_types=1);

/**
 * Backward-compatible SMS entry point for module integrations.
 * Credentials stay in environment variables; message delivery is logged in sms_logs.
 */
function sendSmsNotification(string $recipient, string $message, string $eventType = 'system'): bool
{
    return (new SmsService())->send($recipient, $message, $eventType);
}
