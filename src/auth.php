<?php
declare(strict_types=1);

function current_user(): ?array
{
    static $cachedId = null;
    static $cachedUser = null;

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $id = (int) $_SESSION['user_id'];
    if ($cachedId === $id && $cachedUser !== null) {
        return $cachedUser;
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    if (!$user || (int) $user['is_blocked'] === 1) {
        unset($_SESSION['user_id']);
        $cachedId = null;
        $cachedUser = null;
        return null;
    }

    $cachedId = $id;
    $cachedUser = $user;
    return $user;
}

function attempt_login(string $email, string $password): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? COLLATE NOCASE LIMIT 1');
    $stmt->execute([trim($email)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return null;
    }

    if ((int) $user['is_blocked'] === 1) {
        return null;
    }

    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $rehash = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $rehash->execute([password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
    }

    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['_csrf'] = bin2hex(random_bytes(24));
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
    }

    session_destroy();
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash_set('error', 'Сначала войдите в личный кабинет.');
        redirect('/login');
    }
    return $user;
}

/**
 * @param string|string[] $roles
 */
function require_role(string|array $roles): array
{
    $user = require_login();
    $allowed = is_array($roles) ? $roles : [$roles];

    if (!in_array($user['role'], $allowed, true)) {
        flash_set('error', 'У вас нет доступа к этому разделу.');
        redirect(role_home((string) $user['role']));
    }

    return $user;
}

function update_user_password(int $userId, string $newPassword): void
{
    $stmt = db()->prepare('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?');
    $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
}

function validate_new_password(string $password): ?string
{
    if (mb_strlen($password) < 8) {
        return 'Пароль должен содержать не менее 8 символов.';
    }
    if (!preg_match('/[A-Za-zА-Яа-я]/u', $password) || !preg_match('/\d/', $password)) {
        return 'Пароль должен содержать хотя бы одну букву и одну цифру.';
    }
    return null;
}
