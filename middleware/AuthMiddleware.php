<?php
declare(strict_types=1);

final class AuthMiddleware
{
    private static bool $sessionRefreshed = false;

    public static function refreshSession(): bool
    {
        if (empty($_SESSION['user']['id'])) {
            return false;
        }
        if (self::$sessionRefreshed) {
            return true;
        }

        $db = getDatabaseConnection();
        if (!$db) {
            throw new RuntimeException('Could not verify the authenticated account.');
        }
        $stmt = $db->prepare(
            'SELECT id,first_name,last_name,email,role,account_enabled,status,phone,department,position,password_changed_at
             FROM employees WHERE id=:id LIMIT 1'
        );
        $stmt->execute(['id'=>(string)$_SESSION['user']['id']]);
        $user = $stmt->fetch();
        $accountEnabled = is_array($user)
            && in_array($user['account_enabled'] ?? null, [true, 1, '1', 't', 'true'], true);
        if (!$user || !$accountEnabled || ($user['status'] ?? '') === 'Resigned') {
            unset($_SESSION['user'], $_SESSION['pending_login_otp']);
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            self::$sessionRefreshed = true;
            setFlash('Your account is no longer active. Sign in with an active account.', 'error');
            return false;
        }
        $sessionPasswordChangedAt = (string)($_SESSION['user']['password_changed_at'] ?? '');
        $passwordChangedAt = (string)($user['password_changed_at'] ?? '');
        if ($sessionPasswordChangedAt === '' || !hash_equals($passwordChangedAt, $sessionPasswordChangedAt)) {
            unset($_SESSION['user'], $_SESSION['pending_login_otp']);
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            self::$sessionRefreshed = true;
            setFlash('Your account password changed. Sign in again to continue.', 'error');
            return false;
        }

        $_SESSION['user'] = [
            'id'=>(string)$user['id'],
            'name'=>trim((string)$user['first_name'].' '.(string)$user['last_name']),
            'email'=>(string)$user['email'],
            'role'=>(string)$user['role'],
            'phone'=>(string)($user['phone'] ?? ''),
            'department'=>(string)($user['department'] ?? ''),
            'position'=>(string)($user['position'] ?? ''),
            'password_changed_at'=>$passwordChangedAt,
        ];
        self::$sessionRefreshed = true;
        return true;
    }

    public static function handle(): void
    {
        if (!self::refreshSession()) {
            redirect(url('index.php?page=login'));
        }
    }
}
