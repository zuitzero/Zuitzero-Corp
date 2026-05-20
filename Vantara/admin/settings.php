<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$user = currentUser();
$hotelId = $user['hotel_id'];

// Handle Hotel Info Update
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_hotel'])) {
    $stmt = db()->prepare('UPDATE hotels SET name = ?, address = ?, city = ?, phone = ?, whatsapp = ?, checkin_time = ?, checkout_time = ? WHERE id = ?');
    $stmt->execute([
        $_POST['name'], $_POST['address'], $_POST['city'], $_POST['phone'], 
        $_POST['whatsapp'], $_POST['checkin_time'], $_POST['checkout_time'], $hotelId
    ]);
    $message = '¡Configuración del hotel actualizada con éxito! 🎉';
}

// Handle Room Type Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_room_type'])) {
    $stmt = db()->prepare('UPDATE room_types SET base_price = ? WHERE id = ? AND hotel_id = ?');
    $stmt->execute([$_POST['base_price'], $_POST['type_id'], $hotelId]);
    $message = 'Tarifa actualizada correctamente.';
}

$hotel = getHotelInfo();
$roomTypes = db()->prepare('SELECT * FROM room_types WHERE hotel_id = ?');
$roomTypes->execute([$hotelId]);
$roomTypes = $roomTypes->fetchAll();

$currentPage = 'settings';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración — Vantara</title>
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
                <h1>⚙️ Configuración del Hotel</h1>
                <p>Personaliza la información y políticas de tu establecimiento</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success mt-4"><?= $message ?></div>
            <?php endif; ?>

            <div class="dashboard-grid">
                <!-- Hotel Details -->
                <div class="card" style="grid-column: span 2;">
                    <div class="card-header"><h3>🏢 Información General</h3></div>
                    <form action="" method="POST" style="padding: 24px;">
                        <input type="hidden" name="update_hotel" value="1">
                        <div class="form-group">
                            <label class="form-label">Nombre del Hotel</label>
                            <input type="text" name="name" class="form-control" value="<?= sanitize($hotel['name']) ?>" required>
                        </div>
                        <div class="flex gap-4">
                            <div class="form-group flex-1">
                                <label class="form-label">Dirección</label>
                                <input type="text" name="address" class="form-control" value="<?= sanitize($hotel['address']) ?>" required>
                            </div>
                            <div class="form-group flex-1">
                                <label class="form-label">Ciudad</label>
                                <input type="text" name="city" class="form-control" value="<?= sanitize($hotel['city']) ?>" required>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="form-group flex-1">
                                <label class="form-label">Teléfono</label>
                                <input type="text" name="phone" class="form-control" value="<?= sanitize($hotel['phone']) ?>">
                            </div>
                            <div class="form-group flex-1">
                                <label class="form-label">WhatsApp (para IA)</label>
                                <input type="text" name="whatsapp" class="form-control" value="<?= sanitize($hotel['whatsapp']) ?>">
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="form-group flex-1">
                                <label class="form-label">Horario Check-in</label>
                                <input type="time" name="checkin_time" class="form-control" value="<?= $hotel['checkin_time'] ?>">
                            </div>
                            <div class="form-group flex-1">
                                <label class="form-label">Horario Check-out</label>
                                <input type="time" name="checkout_time" class="form-control" value="<?= $hotel['checkout_time'] ?>">
                            </div>
                        </div>
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                        </div>
                    </form>
                </div>

                <!-- Room Types Rate Management -->
                <div class="card">
                    <div class="card-header"><h3>💰 Tarifas por Tipo</h3></div>
                    <div style="padding: 24px;">
                        <?php foreach ($roomTypes as $rt): ?>
                        <form action="" method="POST" class="mb-4" style="padding-bottom:16px; border-bottom:1px solid var(--border-color);">
                            <input type="hidden" name="update_room_type" value="1">
                            <input type="hidden" name="type_id" value="<?= $rt['id'] ?>">
                            <div class="font-semibold mb-2"><?= sanitize($rt['name']) ?></div>
                            <div class="flex gap-2">
                                <div class="form-group flex-1" style="margin-bottom:0;">
                                    <input type="number" name="base_price" class="form-control" value="<?= $rt['base_price'] ?>" step="0.01">
                                </div>
                                <button type="submit" class="btn btn-secondary btn-sm">Actualizar</button>
                            </div>
                        </form>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>
