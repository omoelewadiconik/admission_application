<?php
// Shared helpers for the admissions dashboard.

require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function dash(?string $value): string
{
    $value = trim((string) $value);
    return $value !== '' ? h($value) : '—';
}

function candidateName(array $row): string
{
    return trim($row['firstname'] . ' ' . ($row['othernames'] ?? '') . ' ' . $row['surname']);
}

function currentAdmin(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    return [
        'id'        => (int) $_SESSION['admin_id'],
        'username'  => (string) ($_SESSION['admin_username'] ?? ''),
        'full_name' => (string) ($_SESSION['admin_name'] ?? 'Admissions Officer'),
    ];
}

function requireAdmin(): array
{
    $admin = currentAdmin();
    if (!$admin) {
        header('Location: admin_login.php');
        exit;
    }
    return $admin;
}

function attemptAdminLogin(PDO $pdo, string $username, string $password): bool
{
    $stmt = $pdo->prepare(
        'SELECT id, username, password_hash, full_name, is_active
         FROM admins
         WHERE username = :username
         LIMIT 1'
    );
    $stmt->execute([':username' => $username]);
    $row = $stmt->fetch();

    if (!$row || !(int) $row['is_active']) {
        return false;
    }
    if (!password_verify($password, (string) $row['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $row['id'];
    $_SESSION['admin_username'] = (string) $row['username'];
    $_SESSION['admin_name'] = (string) $row['full_name'];

    $touch = $pdo->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = :id');
    $touch->execute([':id' => (int) $row['id']]);

    return true;
}

function logoutAdmin(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function dashboardQuery(string $q): string
{
    $q = trim($q);
    return $q === '' ? '' : '&q=' . urlencode($q);
}

function admissionStatuses(): array
{
    return [
        'pending'  => 'Pending',
        'accepted' => 'Accepted',
        'rejected' => 'Rejected',
    ];
}

function admissionStatusLabel(?string $status): string
{
    $status = strtolower(trim((string) $status));
    return admissionStatuses()[$status] ?? 'Pending';
}