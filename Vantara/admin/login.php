<?php
/**
 * Vantara 2.0 — Admin Login (Premium Redesign)
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (isset($_GET['logout'])) { logout(); }
if (isLoggedIn()) { header('Location: ' . BASE_URL . '/admin/'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    if (loginUser($email, $password)) { header('Location: ' . BASE_URL . '/admin/'); exit; }
    else { $error = 'Credenciales incorrectas. Inténtalo de nuevo.'; }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión — Vantara</title>
    <meta name="description" content="Accede al panel de gestión de tu hotel con Vantara">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css">
    <style>
        .login-bg-orb { position:absolute; border-radius:50%; filter:blur(80px); pointer-events:none; animation:float 8s ease-in-out infinite; }
        .login-bg-orb.one { width:500px; height:500px; background:rgba(139,92,246,.1); top:-15%; right:-10%; animation-delay:0s; }
        .login-bg-orb.two { width:350px; height:350px; background:rgba(16,185,129,.08); bottom:-10%; left:-5%; animation-delay:2s; }
        .login-bg-orb.three { width:200px; height:200px; background:rgba(59,130,246,.06); top:40%; left:20%; animation-delay:4s; }
        @keyframes float { 0%,100%{transform:translate(0,0)} 50%{transform:translate(20px,-20px)} }
        .login-card { animation:fadeIn .6s ease-out; }
        .login-version { font-size:.7rem; color:var(--text-muted); margin-top:8px; }
    </style>
</head>
<body>
    <div class="login-page">
        <div class="login-bg-orb one"></div>
        <div class="login-bg-orb two"></div>
        <div class="login-bg-orb three"></div>

        <div class="login-card glass-card">
            <div class="login-header">
                <div class="login-logo">V</div>
                <h1 class="text-gradient">Vantara</h1>
                <p>Panel de Gestión Hotelera</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error">⚠️ <?= sanitize($error) ?></div>
            <?php endif; ?>

            <form method="POST" id="loginForm">
                <div class="form-group">
                    <label class="form-label" for="email">Correo Electrónico</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="admin@vantara.com" required autofocus value="<?= sanitize($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Contraseña</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;margin-top:8px;">Iniciar Sesión</button>
            </form>

            <div class="login-footer">
                <p>Demo: admin@vantara.com / admin123</p>
                <p class="login-version">Vantara v2.0</p>
            </div>
        </div>
    </div>
</body>
</html>
