<?php
/**
 * Vantara — Authentication Helpers
 */

require_once __DIR__ . '/db.php';

function loginUser(string $email, string $password): bool {
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        error_log("Login failed: User not found for email: " . $email);
    } else if (!password_verify($password, $user['password'])) {
        error_log("Login failed: Password mismatch for email: " . $email);
    }

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['hotel_id'] = $user['hotel_id'];

        // Update last login
        $stmt = db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
        $stmt->execute([$user['id']]);

        return true;
    }
    return false;
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

function currentUser(): array {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'name' => $_SESSION['user_name'] ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'role' => $_SESSION['user_role'] ?? '',
        'hotel_id' => $_SESSION['hotel_id'] ?? null,
    ];
}

function logout(): void {
    session_destroy();
    header('Location: ' . BASE_URL . '/admin/login.php');
    exit;
}

function getHotelInfo(): array {
    $hotelId = $_SESSION['hotel_id'] ?? 1;
    $stmt = db()->prepare('SELECT * FROM hotels WHERE id = ?');
    $stmt->execute([$hotelId]);
    return $stmt->fetch() ?: [];
}
