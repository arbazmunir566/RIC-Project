<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/security.php';
sendSecurityHeaders();

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            http_response_code(419);
            exit('Invalid or expired form token.');
        }
    }
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['user']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function currentUser(): array
{
    return $_SESSION['user'] ?? [];
}

function hasRole(string $role): bool
{
    $userRoles = currentUser()['roles'] ?? [];
    return in_array($role, $userRoles, true);
}

function requireRole(array $roles): void
{
    requireLogin();
    foreach ($roles as $role) {
        if (hasRole($role)) {
            return;
        }
    }
    http_response_code(403);
    exit('You do not have permission to access this page.');
}

function hasPermission(string $permissionKey): bool
{
    if (hasRole('super_admin')) {
        return true;
    }
    try {
        $roleIds = [];
        $stmt = campusDb()->prepare(
            'SELECT r.id FROM roles r JOIN user_roles ur ON ur.role_id=r.id WHERE ur.user_id=:uid'
        );
        $stmt->execute(['uid' => currentUser()['id'] ?? 0]);
        $roleIds = array_column($stmt->fetchAll(), 'id');
        if (!$roleIds) {
            return false;
        }
        $placeholders = implode(',', array_fill(0, count($roleIds), '?'));
        $params = array_merge($roleIds, [$permissionKey]);
        $stmt = campusDb()->prepare(
            "SELECT COUNT(*) FROM role_permissions rp
             JOIN permissions p ON p.id=rp.permission_id
             WHERE rp.role_id IN ({$placeholders}) AND p.permission_key=?"
        );
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    } catch (Throwable $exception) {
        return false;
    }
}

function requirePermission(string $permissionKey): void
{
    requireLogin();
    if (!hasPermission($permissionKey)) {
        http_response_code(403);
        exit('You do not have permission to perform this operation.');
    }
}

function logActivity(string $action, string $module, ?string $recordReference = null, array $metadata = []): void
{
    try {
        $stmt = campusDb()->prepare(
            'INSERT INTO activity_logs (user_id, action, module, record_reference, metadata, ip_address)
             VALUES (:user_id, :action, :module, :record_reference, :metadata, :ip_address)'
        );
        $stmt->execute([
            'user_id' => currentUser()['id'] ?? null,
            'action' => $action,
            'module' => $module,
            'record_reference' => $recordReference,
            'metadata' => $metadata ? json_encode($metadata, JSON_UNESCAPED_UNICODE) : null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $exception) {
        // Audit logging must not break the primary operation.
    }
}
