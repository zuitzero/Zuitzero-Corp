<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$user = currentUser();
$hotelId = $user['hotel_id'];

$roomTypes = db()->prepare('SELECT * FROM room_types WHERE hotel_id = ? ORDER BY base_price');
$roomTypes->execute([$hotelId]);
$roomTypes = $roomTypes->fetchAll();

$rooms = db()->prepare('SELECT r.*, rt.name AS type_name, rt.base_price FROM rooms r JOIN room_types rt ON r.room_type_id = rt.id WHERE r.hotel_id = ? ORDER BY r.room_number');
$rooms->execute([$hotelId]);
$rooms = $rooms->fetchAll();

$statusFilter = $_GET['status'] ?? 'all';
$currentPage = 'rooms';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Habitaciones — Vantara</title>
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
                <div>
                    <h1>🏨 Habitaciones</h1>
                    <p>Control de disponibilidad y estado de tu inventario</p>
                </div>
                <div class="flex gap-2">
                    <button class="btn btn-primary" onclick="openModal('addRoomModal')">➕ Agregar Habitación</button>
                </div>
            </div>
            <!-- Room Types Summary -->
            <div class="stats-grid" style="margin-bottom: 32px;">
                <?php
                $colors = ['emerald','blue','amber','purple'];
                $icons = ['🛏️','🌊','✨','👑'];
                foreach ($roomTypes as $i => $rt):
                    $count = 0;
                    foreach ($rooms as $r) { if ($r['room_type_id'] == $rt['id']) $count++; }
                ?>
                <div class="glass-card stat-card <?= $colors[$i % 4] ?>">
                    <div class="stat-icon"><?= $icons[$i % 4] ?></div>
                    <div class="stat-value"><?= $count ?></div>
                    <div class="stat-label"><?= sanitize($rt['name']) ?></div>
                    <div class="text-sm text-muted mt-1"><?= formatMoney($rt['base_price']) ?>/noche</div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Room Map -->
            <div class="card" style="margin-bottom: 24px;">
                <div class="card-header">
                    <h3 class="card-title">Mapa Visual</h3>
                    <div class="flex gap-3">
                        <span class="text-xs flex items-center gap-2"><span style="color:#4ade80;">●</span> Disponible</span>
                        <span class="text-xs flex items-center gap-2"><span style="color:#fbbf24;">●</span> Ocupada</span>
                        <span class="text-xs flex items-center gap-2"><span style="color:#f87171;">●</span> Mantenimiento</span>
                        <span class="text-xs flex items-center gap-2"><span style="color:#60a5fa;">●</span> Limpieza</span>
                    </div>
                </div>
                <div class="rooms-grid">
                    <?php foreach ($rooms as $room): ?>
                    <div class="room-cell <?= $room['status'] ?>" onclick="editRoom(<?= htmlspecialchars(json_encode($room)) ?>)">
                        <div class="room-number"><?= $room['room_number'] ?></div>
                        <div class="room-type"><?= sanitize($room['type_name']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Room List Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Lista de Habitaciones</h3>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr><th>Habitación</th><th class="hide-sm">Piso</th><th>Tipo</th><th>Precio</th><th>Estado</th><th>Acciones</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rooms as $room): ?>
                            <tr>
                                <td class="font-semibold"><?= $room['room_number'] ?></td>
                                <td class="hide-sm"><?= $room['floor'] ?>° piso</td>
                                <td><?= sanitize($room['type_name']) ?></td>
                                <td><?= formatMoney($room['base_price']) ?></td>
                                <td><?= getStatusBadge($room['status']) ?></td>
                                <td>
                                    <div class="flex gap-2">
                                        <select class="form-control" style="width:auto;padding:4px 8px;font-size:0.8rem;" onchange="changeRoomStatus(<?= $room['id'] ?>, this.value)">
                                            <option value="available" <?= $room['status']==='available'?'selected':'' ?>>Disponible</option>
                                            <option value="occupied" <?= $room['status']==='occupied'?'selected':'' ?>>Ocupada</option>
                                            <option value="maintenance" <?= $room['status']==='maintenance'?'selected':'' ?>>Mantenimiento</option>
                                            <option value="cleaning" <?= $room['status']==='cleaning'?'selected':'' ?>>Limpieza</option>
                                        </select>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Add Room Modal -->
<div class="modal-overlay" id="addRoomModal">
    <div class="modal">
        <div class="modal-header">
            <h3>➕ Agregar Habitación</h3>
            <button class="btn btn-ghost btn-icon sm" onclick="closeModal('addRoomModal')">✕</button>
        </div>
        <div class="modal-body">
            <form id="addRoomForm">
                <div class="form-group">
                    <label class="form-label">Número de Habitación</label>
                    <input type="text" name="room_number" class="form-control" placeholder="Ej: 501" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Piso</label>
                    <input type="number" name="floor" class="form-control" value="1" min="1" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Tipo de Habitación</label>
                    <select name="room_type_id" class="form-control" required>
                        <?php foreach ($roomTypes as $rt): ?>
                            <option value="<?= $rt['id'] ?>"><?= sanitize($rt['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('addRoomModal')">Cancelar</button>
            <button class="btn btn-primary" onclick="submitRoom()">Agregar</button>
        </div>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }

function changeRoomStatus(id, status) {
    fetch('<?= BASE_URL ?>/api/rooms.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'update_status', id, status})
    }).then(r => r.json()).then(d => { if (d.success) location.reload(); });
}

function submitRoom() {
    const data = Object.fromEntries(new FormData(document.getElementById('addRoomForm')));
    data.action = 'create';
    fetch('<?= BASE_URL ?>/api/rooms.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    }).then(r => r.json()).then(d => { if (d.success) location.reload(); else alert(d.error); });
}
</script>
</body>
</html>
