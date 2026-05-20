<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$user = currentUser();
$hotelId = $user['hotel_id'];

$statusFilter = $_GET['status'] ?? 'all';
$where = 'r.hotel_id = ?';
$params = [$hotelId];
if ($statusFilter !== 'all') {
    $where .= ' AND r.status = ?';
    $params[] = $statusFilter;
}

$stmt = db()->prepare("SELECT r.*, g.name AS guest_name, g.whatsapp, g.email AS guest_email, rt.name AS room_type_name, rm.room_number FROM reservations r JOIN guests g ON r.guest_id = g.id JOIN room_types rt ON r.room_type_id = rt.id LEFT JOIN rooms rm ON r.room_id = rm.id WHERE $where ORDER BY r.created_at DESC");
$stmt->execute($params);
$reservations = $stmt->fetchAll();

$countStmt = db()->prepare('SELECT status, COUNT(*) as c FROM reservations WHERE hotel_id = ? GROUP BY status');
$countStmt->execute([$hotelId]);
$counts = [];
foreach ($countStmt->fetchAll() as $row) { $counts[$row['status']] = $row['c']; }
$totalCount = array_sum($counts);

$roomTypes = db()->prepare('SELECT * FROM room_types WHERE hotel_id = ?');
$roomTypes->execute([$hotelId]);
$roomTypes = $roomTypes->fetchAll();

$availableRooms = db()->prepare('SELECT r.*, rt.name as type_name FROM rooms r JOIN room_types rt ON r.room_type_id = rt.id WHERE r.hotel_id = ? AND r.status = "available" ORDER BY r.room_number');
$availableRooms->execute([$hotelId]);
$availableRooms = $availableRooms->fetchAll();

$guests = db()->prepare('SELECT id, name, whatsapp FROM guests WHERE hotel_id = ? ORDER BY name');
$guests->execute([$hotelId]);
$guestsList = $guests->fetchAll();

$currentPage = 'reservations';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservaciones — Vantara</title>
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
                    <h1>📅 Reservaciones</h1>
                    <p>Gestiona las reservas y estancias de tus huéspedes</p>
                </div>
                <div class="flex gap-2">
                    <button class="btn btn-primary" onclick="openNewReservationModal()">➕ Nueva Reservación</button>
                </div>
            </div>
            <!-- Tabs -->
            <div class="tabs">
                <a href="?status=all" class="tab <?= $statusFilter === 'all' ? 'active' : '' ?>">Todas (<?= $totalCount ?>)</a>
                <a href="?status=pending" class="tab <?= $statusFilter === 'pending' ? 'active' : '' ?>">Pendientes (<?= $counts['pending'] ?? 0 ?>)</a>
                <a href="?status=confirmed" class="tab <?= $statusFilter === 'confirmed' ? 'active' : '' ?>">Confirmadas (<?= $counts['confirmed'] ?? 0 ?>)</a>
                <a href="?status=checked_in" class="tab <?= $statusFilter === 'checked_in' ? 'active' : '' ?>">Check-in (<?= $counts['checked_in'] ?? 0 ?>)</a>
                <a href="?status=checked_out" class="tab <?= $statusFilter === 'checked_out' ? 'active' : '' ?>">Check-out (<?= $counts['checked_out'] ?? 0 ?>)</a>
                <a href="?status=cancelled" class="tab <?= $statusFilter === 'cancelled' ? 'active' : '' ?>">Canceladas (<?= $counts['cancelled'] ?? 0 ?>)</a>
            </div>

            <div class="card">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Huésped</th>
                                <th>Tipo / Hab.</th>
                                <th class="hide-sm">Check-in</th>
                                <th class="hide-sm">Check-out</th>
                                <th class="hide-md">Huésp.</th>
                                <th>Total</th>
                                <th>Estado</th>
                                <th class="hide-md">Fuente</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservations as $res): ?>
                            <tr>
                                <td><span class="font-semibold" style="color:var(--primary-400);"><?= $res['confirmation_code'] ?></span></td>
                                <td>
                                    <div class="cell-main"><?= sanitize($res['guest_name']) ?></div>
                                    <div class="cell-sub"><?= $res['whatsapp'] ?></div>
                                </td>
                                <td>
                                    <div class="cell-main"><?= $res['room_number'] ? 'Hab. ' . $res['room_number'] : '—' ?></div>
                                    <div class="cell-sub"><?= sanitize($res['room_type_name']) ?></div>
                                </td>
                                <td class="hide-sm"><?= formatDate($res['check_in']) ?></td>
                                <td class="hide-sm"><?= formatDate($res['check_out']) ?></td>
                                <td class="hide-md"><?= $res['guests_count'] ?></td>
                                <td><?= formatMoney($res['total_price']) ?></td>
                                <td><?= getStatusBadge($res['status']) ?></td>
                                <td class="hide-md">
                                    <?php
                                    $si = ['whatsapp'=>'💬','web'=>'🌐','phone'=>'📞','walkin'=>'🚶','ota'=>'🏢'];
                                    echo ($si[$res['source']] ?? '') . ' ' . ucfirst($res['source']);
                                    ?>
                                </td>
                                <td>
                                    <div class="flex gap-2">
                                        <?php if ($res['status'] === 'pending'): ?>
                                            <button class="btn btn-sm btn-primary" onclick="updateStatus(<?= $res['id'] ?>, 'confirmed')">Confirmar</button>
                                        <?php elseif ($res['status'] === 'confirmed'): ?>
                                            <button class="btn btn-sm btn-primary" onclick="updateStatus(<?= $res['id'] ?>, 'checked_in')">Check-in</button>
                                        <?php elseif ($res['status'] === 'checked_in'): ?>
                                            <button class="btn btn-sm btn-secondary" onclick="updateStatus(<?= $res['id'] ?>, 'checked_out')">Check-out</button>
                                        <?php endif; ?>
                                        <?php if ($res['status'] !== 'cancelled' && $res['status'] !== 'checked_out'): ?>
                                            <button class="btn btn-sm btn-ghost" onclick="updateStatus(<?= $res['id'] ?>, 'cancelled')" style="color:var(--danger);">✕</button>
                                        <?php endif; ?>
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

<!-- New Reservation Modal -->
<div class="modal-overlay" id="newResModal">
    <div class="modal">
        <div class="modal-header">
            <h3>➕ Nueva Reservación</h3>
            <button class="btn btn-ghost btn-icon sm" onclick="closeModal('newResModal')">✕</button>
        </div>
        <div class="modal-body">
            <form id="newResForm">
                <div class="form-group">
                    <label class="form-label">Huésped</label>
                    <select name="guest_id" class="form-control" required>
                        <option value="">Seleccionar huésped...</option>
                        <?php foreach ($guestsList as $g): ?>
                            <option value="<?= $g['id'] ?>"><?= sanitize($g['name']) ?> (<?= $g['whatsapp'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Tipo de Habitación</label>
                    <select name="room_type_id" class="form-control" required>
                        <?php foreach ($roomTypes as $rt): ?>
                            <option value="<?= $rt['id'] ?>"><?= sanitize($rt['name']) ?> — <?= formatMoney($rt['base_price']) ?>/noche</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex gap-3">
                    <div class="form-group flex-1">
                        <label class="form-label">Check-in</label>
                        <input type="date" name="check_in" class="form-control" required>
                    </div>
                    <div class="form-group flex-1">
                        <label class="form-label">Check-out</label>
                        <input type="date" name="check_out" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Número de Huéspedes</label>
                    <input type="number" name="guests_count" class="form-control" value="1" min="1" max="10" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Notas</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Notas especiales..."></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('newResModal')">Cancelar</button>
            <button class="btn btn-primary" onclick="submitReservation()">Crear Reservación</button>
        </div>
    </div>
</div>

<script>
function openNewReservationModal() {
    document.getElementById('newResModal').classList.add('active');
}
function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}
function updateStatus(id, status) {
    if (status === 'cancelled' && !confirm('¿Cancelar esta reservación?')) return;
    fetch('<?= BASE_URL ?>/api/reservations.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'update_status', id, status})
    }).then(r => r.json()).then(d => {
        if (d.success) location.reload();
        else alert(d.error || 'Error');
    });
}
function submitReservation() {
    const form = document.getElementById('newResForm');
    const data = Object.fromEntries(new FormData(form));
    data.action = 'create';
    fetch('<?= BASE_URL ?>/api/reservations.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    }).then(r => r.json()).then(d => {
        if (d.success) location.reload();
        else alert(d.error || 'Error');
    });
}
</script>
</body>
</html>
