<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$user = currentUser();
$hotelId = $user['hotel_id'];
$query = $_GET['q'] ?? '';

$guests = [];
$reservations = [];
$rooms = [];

if ($query) {
    $q = "%$query%";
    
    // Search Guests
    $gStmt = db()->prepare('SELECT * FROM guests WHERE hotel_id = ? AND (name LIKE ? OR email LIKE ? OR whatsapp LIKE ?) LIMIT 10');
    $gStmt->execute([$hotelId, $q, $q, $q]);
    $guests = $gStmt->fetchAll();
    
    // Search Reservations
    $rStmt = db()->prepare('SELECT r.*, g.name as guest_name, rt.name as type_name FROM reservations r JOIN guests g ON r.guest_id = g.id JOIN room_types rt ON r.room_type_id = rt.id WHERE r.hotel_id = ? AND (r.confirmation_code LIKE ? OR g.name LIKE ?) LIMIT 10');
    $rStmt->execute([$hotelId, $q, $q]);
    $reservations = $rStmt->fetchAll();
    
    // Search Rooms
    $rmStmt = db()->prepare('SELECT r.*, rt.name as type_name FROM rooms r JOIN room_types rt ON r.room_type_id = rt.id WHERE r.hotel_id = ? AND (r.room_number LIKE ? OR rt.name LIKE ?) LIMIT 10');
    $rmStmt->execute([$hotelId, $q, $q]);
    $rooms = $rmStmt->fetchAll();
}

$currentPage = 'search';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultados de búsqueda — Vantara</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <main class="main-content">
        <?php include __DIR__ . '/topbar.php'; ?>
        <div class="content-area">
            <div class="page-header">
                <h1>Resultados para "<?= sanitize($query) ?>"</h1>
                <p>Encontramos <?= count($guests) + count($reservations) + count($rooms) ?> resultados</p>
            </div>

            <?php if (empty($guests) && empty($reservations) && empty($rooms)): ?>
                <div class="card" style="padding: 60px; text-align: center;">
                    <div style="font-size: 3rem; margin-bottom: 20px;">🔍</div>
                    <h3>No se encontraron resultados</h3>
                    <p class="text-muted">Intenta con otros términos como el nombre del huésped o el código de confirmación.</p>
                </div>
            <?php endif; ?>

            <?php if (!empty($guests)): ?>
            <section style="margin-bottom: 32px;">
                <h3 class="mb-3">👥 Huéspedes</h3>
                <div class="card">
                    <div class="table-container">
                        <table class="table">
                            <thead><tr><th>Nombre</th><th>WhatsApp</th><th>Email</th><th>País</th></tr></thead>
                            <tbody>
                                <?php foreach ($guests as $g): ?>
                                <tr>
                                    <td><a href="<?= BASE_URL ?>/admin/guests.php?id=<?= $g['id'] ?>" class="font-semibold"><?= sanitize($g['name']) ?></a></td>
                                    <td><?= $g['whatsapp'] ?></td>
                                    <td><?= sanitize($g['email']) ?></td>
                                    <td><?= sanitize($g['country']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <?php if (!empty($reservations)): ?>
            <section style="margin-bottom: 32px;">
                <h3 class="mb-3">📅 Reservaciones</h3>
                <div class="card">
                    <div class="table-container">
                        <table class="table">
                            <thead><tr><th>Código</th><th>Huésped</th><th>Habitación</th><th>Estado</th></tr></thead>
                            <tbody>
                                <?php foreach ($reservations as $r): ?>
                                <tr>
                                    <td><span class="font-semibold text-primary"><?= $r['confirmation_code'] ?></span></td>
                                    <td><?= sanitize($r['guest_name']) ?></td>
                                    <td><?= sanitize($r['type_name']) ?></td>
                                    <td><?= getStatusBadge($r['status']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <?php if (!empty($rooms)): ?>
            <section>
                <h3 class="mb-3">🏨 Habitaciones</h3>
                <div class="rooms-grid">
                    <?php foreach ($rooms as $room): ?>
                    <div class="room-cell <?= $room['status'] ?>">
                        <div class="room-number"><?= $room['room_number'] ?></div>
                        <div class="room-type"><?= sanitize($room['type_name']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>
