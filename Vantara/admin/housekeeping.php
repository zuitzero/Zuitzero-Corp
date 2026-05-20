<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$user = currentUser(); $hotelId = $user['hotel_id'];

$tasks = db()->prepare('SELECT ht.*, r.room_number, r.floor, rt.name AS type_name, u.name AS assignee_name FROM housekeeping_tasks ht JOIN rooms r ON ht.room_id = r.id JOIN room_types rt ON r.room_type_id = rt.id LEFT JOIN users u ON ht.assigned_to = u.id WHERE ht.hotel_id = ? ORDER BY FIELD(ht.priority,"urgent","high","normal","low"), ht.created_at DESC');
$tasks->execute([$hotelId]);
$tasks = $tasks->fetchAll();

$staff = db()->prepare('SELECT id, name FROM users WHERE hotel_id = ? AND role IN ("housekeeper","staff") AND is_active = 1');
$staff->execute([$hotelId]); $staff = $staff->fetchAll();

$statuses = ['dirty'=>'Sucias','cleaning'=>'Limpiando','clean'=>'Limpias','inspected'=>'Inspeccionadas'];
$grouped = []; foreach ($statuses as $k=>$v) $grouped[$k] = [];
foreach ($tasks as $t) { if (isset($grouped[$t['status']])) $grouped[$t['status']][] = $t; }
$currentPage = 'housekeeping';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ama de Llaves — Vantara</title>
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
                <div><h1>🧹 Ama de Llaves</h1><p>Gestión de limpieza y estado de habitaciones</p></div>
            </div>

            <div class="kanban-board">
                <?php foreach ($statuses as $sKey => $sLabel): ?>
                <div class="kanban-column">
                    <div class="kanban-column-header">
                        <span><?= $sLabel ?></span>
                        <span class="count"><?= count($grouped[$sKey]) ?></span>
                    </div>
                    <?php foreach ($grouped[$sKey] as $task): ?>
                    <div class="kanban-card">
                        <div class="flex justify-between items-center mb-2">
                            <span class="font-bold" style="font-size:1.1rem;"><?= $task['room_number'] ?></span>
                            <?= getPriorityBadge($task['priority']) ?>
                        </div>
                        <div class="text-xs text-muted mb-2"><?= sanitize($task['type_name']) ?> · <?= $task['floor'] ?>° piso</div>
                        <?php if ($task['assignee_name']): ?>
                            <div class="text-xs" style="color:var(--primary-400);">👤 <?= sanitize($task['assignee_name']) ?></div>
                        <?php else: ?>
                            <div class="text-xs text-muted">Sin asignar</div>
                        <?php endif; ?>
                        <?php if ($task['notes']): ?>
                            <div class="text-xs text-muted mt-2" style="font-style:italic;"><?= sanitize($task['notes']) ?></div>
                        <?php endif; ?>
                        <div class="flex gap-2 mt-3">
                            <?php
                            $next = ['dirty'=>'cleaning','cleaning'=>'clean','clean'=>'inspected'];
                            if (isset($next[$sKey])): ?>
                                <button class="btn btn-sm btn-primary" onclick="updateHKStatus(<?= $task['id'] ?>,'<?= $next[$sKey] ?>')" style="flex:1;">→ <?= $statuses[$next[$sKey]] ?></button>
                            <?php endif; ?>
                            <?php if (!$task['assigned_to'] && $sKey !== 'inspected'): ?>
                                <select class="form-control" style="width:auto;padding:4px 8px;font-size:.75rem;" onchange="assignHK(<?= $task['id'] ?>,this.value)">
                                    <option value="">Asignar</option>
                                    <?php foreach ($staff as $s): ?>
                                        <option value="<?= $s['id'] ?>"><?= sanitize($s['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($grouped[$sKey])): ?>
                        <div class="text-center text-muted text-xs" style="padding:20px;">Vacío</div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>
<script>
function updateHKStatus(id, status) {
    fetch('<?= BASE_URL ?>/api/housekeeping.php', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body:JSON.stringify({action:'update_status',id,status})
    }).then(r=>r.json()).then(d=>{ if(d.success) location.reload(); });
}
function assignHK(id, userId) {
    if(!userId) return;
    fetch('<?= BASE_URL ?>/api/housekeeping.php', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body:JSON.stringify({action:'assign',id,assigned_to:userId})
    }).then(r=>r.json()).then(d=>{ if(d.success) location.reload(); });
}
</script>
</body></html>
