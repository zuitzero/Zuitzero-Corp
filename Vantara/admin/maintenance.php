<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$user = currentUser(); $hotelId = $user['hotel_id'];

$statusFilter = $_GET['status'] ?? 'all';
$where = 'wo.hotel_id = ?'; $params = [$hotelId];
if ($statusFilter !== 'all') { $where .= ' AND wo.status = ?'; $params[] = $statusFilter; }

$stmt = db()->prepare("SELECT wo.*, r.room_number, u.name AS assignee_name FROM work_orders wo LEFT JOIN rooms r ON wo.room_id = r.id LEFT JOIN users u ON wo.assigned_to = u.id WHERE $where ORDER BY FIELD(wo.priority,'urgent','high','normal','low'), wo.created_at DESC");
$stmt->execute($params); $orders = $stmt->fetchAll();

$rooms = db()->prepare('SELECT id, room_number FROM rooms WHERE hotel_id = ? ORDER BY room_number');
$rooms->execute([$hotelId]); $rooms = $rooms->fetchAll();
$techs = db()->prepare('SELECT id, name FROM users WHERE hotel_id = ? AND role IN ("technician","staff") AND is_active = 1');
$techs->execute([$hotelId]); $techs = $techs->fetchAll();

$countStmt = db()->prepare('SELECT status, COUNT(*) as c FROM work_orders WHERE hotel_id = ? GROUP BY status');
$countStmt->execute([$hotelId]); $counts = [];
foreach ($countStmt->fetchAll() as $row) $counts[$row['status']] = $row['c'];
$totalCount = array_sum($counts);

$currentPage = 'maintenance';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mantenimiento — Vantara</title>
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
                <div><h1>🔧 Órdenes de Mantenimiento</h1><p>Gestiona reparaciones y trabajo preventivo</p></div>
                <button class="btn btn-primary" onclick="openModal('addWOModal')">➕ Nueva Orden</button>
            </div>

            <div class="tabs">
                <a href="?status=all" class="tab <?= $statusFilter==='all'?'active':'' ?>">Todas (<?= $totalCount ?>)</a>
                <a href="?status=open" class="tab <?= $statusFilter==='open'?'active':'' ?>">Abiertas (<?= $counts['open'] ?? 0 ?>)</a>
                <a href="?status=assigned" class="tab <?= $statusFilter==='assigned'?'active':'' ?>">Asignadas (<?= $counts['assigned'] ?? 0 ?>)</a>
                <a href="?status=in_progress" class="tab <?= $statusFilter==='in_progress'?'active':'' ?>">En Proceso (<?= $counts['in_progress'] ?? 0 ?>)</a>
                <a href="?status=completed" class="tab <?= $statusFilter==='completed'?'active':'' ?>">Completadas (<?= $counts['completed'] ?? 0 ?>)</a>
            </div>

            <div class="card">
                <div class="table-container">
                    <table class="table">
                        <thead><tr><th>ID</th><th>Habitación</th><th>Categoría</th><th>Descripción</th><th>Prioridad</th><th>Asignado a</th><th>Estado</th><th>Creada</th><th>Acciones</th></tr></thead>
                        <tbody>
                            <?php foreach ($orders as $wo): ?>
                            <tr>
                                <td class="font-semibold">#<?= $wo['id'] ?></td>
                                <td><?= $wo['room_number'] ? 'Hab. '.$wo['room_number'] : '—' ?></td>
                                <td><?= getMaintenanceCategory($wo['category']) ?></td>
                                <td><div class="cell-main"><?= sanitize($wo['title']) ?></div><div class="cell-sub"><?= sanitize($wo['description'] ?? '') ?></div></td>
                                <td><?= getPriorityBadge($wo['priority']) ?></td>
                                <td><?= $wo['assignee_name'] ? sanitize($wo['assignee_name']) : '<span class="text-muted">—</span>' ?></td>
                                <td><?= getStatusBadge($wo['status']) ?></td>
                                <td class="text-sm text-muted"><?= timeAgo($wo['created_at']) ?></td>
                                <td>
                                    <div class="flex gap-2">
                                        <?php if ($wo['status'] === 'open'): ?>
                                            <select class="form-control" style="width:auto;padding:4px 8px;font-size:.75rem;" onchange="assignWO(<?= $wo['id'] ?>,this.value)">
                                                <option value="">Asignar...</option>
                                                <?php foreach ($techs as $t): ?><option value="<?= $t['id'] ?>"><?= sanitize($t['name']) ?></option><?php endforeach; ?>
                                            </select>
                                        <?php elseif ($wo['status'] === 'assigned'): ?>
                                            <button class="btn btn-sm btn-primary" onclick="updateWO(<?= $wo['id'] ?>,'in_progress')">Iniciar</button>
                                        <?php elseif ($wo['status'] === 'in_progress'): ?>
                                            <button class="btn btn-sm btn-accent" onclick="updateWO(<?= $wo['id'] ?>,'completed')">Completar</button>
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

<div class="modal-overlay" id="addWOModal">
    <div class="modal">
        <div class="modal-header"><h3>➕ Nueva Orden de Trabajo</h3><button class="btn btn-ghost btn-icon sm" onclick="closeModal('addWOModal')">✕</button></div>
        <div class="modal-body">
            <form id="addWOForm">
                <div class="form-group"><label class="form-label">Habitación</label>
                    <select name="room_id" class="form-control"><option value="">Sin habitación</option>
                        <?php foreach ($rooms as $r): ?><option value="<?= $r['id'] ?>">Hab. <?= $r['room_number'] ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Categoría</label>
                    <select name="category" class="form-control" required>
                        <option value="plumbing">🔧 Plomería</option><option value="electrical">⚡ Eléctrico</option>
                        <option value="hvac">❄️ Aire Acondicionado</option><option value="furniture">🪑 Mobiliario</option>
                        <option value="painting">🎨 Pintura</option><option value="general">🔩 General</option>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Título</label><input type="text" name="title" class="form-control" required placeholder="Ej: Fuga en baño"></div>
                <div class="form-group"><label class="form-label">Descripción</label><textarea name="description" class="form-control" rows="2"></textarea></div>
                <div class="form-group"><label class="form-label">Prioridad</label>
                    <select name="priority" class="form-control"><option value="normal">Normal</option><option value="low">Baja</option><option value="high">Alta</option><option value="urgent">Urgente</option></select>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('addWOModal')">Cancelar</button>
            <button class="btn btn-primary" onclick="submitWO()">Crear Orden</button>
        </div>
    </div>
</div>

<script>
function openModal(id){document.getElementById(id).classList.add('active')}
function closeModal(id){document.getElementById(id).classList.remove('active')}
function updateWO(id,status){
    fetch('<?= BASE_URL ?>/api/maintenance.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'update_status',id,status})}).then(r=>r.json()).then(d=>{if(d.success)location.reload()});
}
function assignWO(id,userId){
    if(!userId)return;
    fetch('<?= BASE_URL ?>/api/maintenance.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'assign',id,assigned_to:userId})}).then(r=>r.json()).then(d=>{if(d.success)location.reload()});
}
function submitWO(){
    const data=Object.fromEntries(new FormData(document.getElementById('addWOForm')));data.action='create';
    fetch('<?= BASE_URL ?>/api/maintenance.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)}).then(r=>r.json()).then(d=>{if(d.success)location.reload();else alert(d.error)});
}
</script>
</body></html>
