<?php
declare(strict_types=1);

function getDatabaseConnection(): ?PDO
{
    static $db = null;
    if ($db instanceof PDO) {
        return $db;
    }

    try {
        $db = createSupabasePostgresConnection();
        return $db;
    } catch (Throwable $e) {
        error_log('Supabase PostgreSQL connection failed; SQLSTATE '.$e->getCode());
        return null;
    }
}

function createSupabasePostgresConnection(): PDO
{
    $connectionString = trim((string)(getenv('SUPABASE_DB_URL') ?: ''));
    $parts = parse_url($connectionString);
    if (!is_array($parts)
        || !in_array(strtolower((string)($parts['scheme'] ?? '')), ['postgres', 'postgresql'], true)
        || empty($parts['host'])
        || empty($parts['user'])
        || !array_key_exists('pass', $parts)
        || empty($parts['path'])
    ) {
        throw new InvalidArgumentException('SUPABASE_DB_URL is missing or invalid.');
    }

    parse_str((string)($parts['query'] ?? ''), $query);
    if (strtolower((string)($query['sslmode'] ?? '')) !== 'require') {
        throw new InvalidArgumentException('SUPABASE_DB_URL must require SSL.');
    }

    $dsn = sprintf(
        'pgsql:host=%s;port=%d;dbname=%s;sslmode=require;connect_timeout=10',
        rawurldecode((string)$parts['host']),
        (int)($parts['port'] ?? 5432),
        rawurldecode(ltrim((string)$parts['path'], '/'))
    );

    return new PDO(
        $dsn,
        rawurldecode((string)$parts['user']),
        rawurldecode((string)$parts['pass']),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => true,
        ]
    );
}

function generateUuid(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    $hex = bin2hex($bytes);
    return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'
        .substr($hex, 16, 4).'-'.substr($hex, 20);
}

function dbReady(): bool
{
    try {
        $db = getDatabaseConnection();
        if (!$db) {
            return false;
        }
        $stmt = $db->prepare('SELECT 1');
        $stmt->execute();
        return true;
    } catch (Throwable) {
        return false;
    }
}
