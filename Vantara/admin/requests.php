<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$user = currentUser();
$hotelId = $user['hotel_id'];

$statusFilter = $_GET['status'] ?? 'all';
$where = 'sr.hotel_id = ?';
$params = [$hotelId];
if ($statusFilter !== 'all') { $where .= ' AND sr.status = ?'; $params[] = $statusFilter; }

$stmt = db()->prepare("SELECT sr.*, g.name AS guest_name, g.whatsapp, rm.room_number FROM service_requests sr JOIN guests g ON sr.guest_id = g.id LEFT JOIN reservations res ON sr.reservation_id = res.id LEFT JOIN rooms rm ON res.room_id = rm.id WHERE $where ORDER BY FIELD(sr.priority, 'urgent','high','normal','low'), sr.created_at DESC");
$stmt->execute($params);
$requests = $stmt->fetchAll();

$countStmt = db()->prepare('SELECT status, COUNT(*) as c FROM service_requests WHERE hotel_id = ? GROUP BY status');
$countStmt->execute([$hotelId]);
$counts = [];
foreach ($countStmt->fetchAll() as $row) { $counts[$row['status']] = $row['c']; }
$totalCount = array_sum($counts);

$currentPage = 'requests';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitudes — Vantara</title>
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
                    <h1>🛎️ Solicitudes de Servicio</h1>
                    <p>Atiende los requerimientos de tus huéspedes en tiempo real</p>
                </div>
            </div>
            <div class="tabs">
                <a href="?status=all" class="tab <?= $statusFilter==='all'?'active':'' ?>">Todas (<?= $totalCount ?>)</a>
                <a href="?status=pending" class="tab <?= $statusFilter==='pending'?'active':'' ?>">Pendientes (<?= $counts['pending'] ?? 0 ?>)</a>
                <a href="?status=in_progress" class="tab <?= $statusFilter==='in_progress'?'active':'' ?>">En Proceso (<?= $counts['in_progress'] ?? 0 ?>)</a>
                <a href="?status=completed" class="tab <?= $statusFilter==='completed'?'active':'' ?>">Completadas (<?= $counts['completed'] ?? 0 ?>)</a>
            </div>

            <div class="card">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr><th>Tipo</th><th>Solicitud</th><th>Huésped</th><th>Hab.</th><th>Prioridad</th><th>Estado</th><th>Creada</th><th>Acciones</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $req): ?>
                            <tr>
                                <td><span style="font-size:1.5rem;"><?= getServiceIcon($req['type']) ?></span></td>
                                <td>
                                    <div class="cell-main"><?= sanitize($req['title']) ?></div>
                                    <div class="cell-sub"><?= sanitize($req['description']) ?></div>
                                </td>
                                <td><?= sanitize($req['guest_name']) ?></td>
                                <td><?= $req['room_number'] ?? '—' ?></td>
                                <td>
                                    <?php
                                    $pBadges = ['urgent'=>'badge-danger','high'=>'badge-warning','normal'=>'badge-info','low'=>'badge-secondary'];
                                    $pLabels = ['urgent'=>'Urgente','high'=>'Alta','normal'=>'Normal','low'=>'Baja'];
                                    ?>
                                    <span class="badge <?= $pBadges[$req['priority']] ?? 'badge-secondary' ?>"><?= $pLabels[$req['priority']] ?? $req['priority'] ?></span>
                                </td>
                                <td><?= getStatusBadge($req['status']) ?></td>
                                <td class="text-sm text-muted"><?= timeAgo($req['created_at']) ?></td>
                                <td>
                                    <div class="flex gap-2">
                                        <?php if ($req['status'] === 'pending'): ?>
                                            <button class="btn btn-sm btn-primary" onclick="updateReqStatus(<?= $req['id'] ?>,'in_progress')">Atender</button>
                                        <?php elseif ($req['status'] === 'in_progress'): ?>
                                            <button class="btn btn-sm btn-primary" onclick="updateReqStatus(<?= $req['id'] ?>,'completed')">Completar</button>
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

<script>
function updateReqStatus(id, status) {
    fetch('<?= BASE_URL ?>/api/services.php', {
        method: 'POST', headers: {'Content-Type':'application/json'},
        body: JSON.stringify({action: 'update_status', id, status})
    }).then(r => r.json()).then(d => { if (d.success) location.reload(); });
}
</script>
</body>
</html>
