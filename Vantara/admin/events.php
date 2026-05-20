<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$user = currentUser();
$hotelId = $user['hotel_id'];

$events = db()->prepare('SELECT e.*, (SELECT COUNT(*) FROM event_invitations WHERE event_id = e.id) AS invited, (SELECT COUNT(*) FROM event_invitations WHERE event_id = e.id AND status = "accepted") AS accepted FROM events e WHERE e.hotel_id = ? ORDER BY e.event_date DESC');
$events->execute([$hotelId]);
$events = $events->fetchAll();

$guests = db()->prepare('SELECT id, name FROM guests WHERE hotel_id = ? ORDER BY name');
$guests->execute([$hotelId]);
$guestsList = $guests->fetchAll();

$months = ['','Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
$currentPage = 'events';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eventos — Vantara</title>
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
                    <h1>🎉 Eventos del Hotel</h1>
                    <p>Organiza actividades y envía invitaciones masivas</p>
                </div>
                <div class="flex gap-2">
                    <button class="btn btn-primary" onclick="openModal('addEventModal')">➕ Nuevo Evento</button>
                </div>
            </div>
            <div class="section-grid">
                <?php foreach ($events as $event): ?>
                <div class="glass-card event-card">
                    <div class="flex gap-4 items-center mb-3">
                        <div class="event-date-badge">
                            <span class="day"><?= date('d', strtotime($event['event_date'])) ?></span>
                            <span class="month"><?= $months[(int)date('m', strtotime($event['event_date']))] ?></span>
                        </div>
                        <div style="flex:1;">
                            <h3 style="font-size:1.1rem; margin-bottom:4px;"><?= sanitize($event['title']) ?></h3>
                            <div class="text-sm text-muted">
                                🕐 <?= formatTime($event['start_time']) ?><?= $event['end_time'] ? ' — ' . formatTime($event['end_time']) : '' ?>
                                &nbsp;·&nbsp; 📍 <?= sanitize($event['location']) ?>
                            </div>
                        </div>
                        <?php if (strtotime($event['event_date']) >= strtotime('today')): ?>
                            <span class="badge badge-success">Activo</span>
                        <?php else: ?>
                            <span class="badge badge-secondary">Pasado</span>
                        <?php endif; ?>
                    </div>
                    <p class="text-sm text-muted mb-3"><?= sanitize($event['description']) ?></p>
                    <div class="flex justify-between items-center">
                        <div class="flex gap-3">
                            <span class="text-xs text-muted">👥 <?= $event['accepted'] ?>/<?= $event['invited'] ?> confirmados</span>
                            <?php if ($event['max_capacity']): ?>
                                <span class="text-xs text-muted">📊 Cap. <?= $event['max_capacity'] ?></span>
                            <?php endif; ?>
                        </div>
                        <button class="btn btn-sm btn-secondary" onclick="sendInvitations(<?= $event['id'] ?>)">📨 Enviar Invitaciones</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>

<div class="modal-overlay" id="addEventModal">
    <div class="modal">
        <div class="modal-header">
            <h3>➕ Nuevo Evento</h3>
            <button class="btn btn-ghost btn-icon sm" onclick="closeModal('addEventModal')">✕</button>
        </div>
        <div class="modal-body">
            <form id="addEventForm">
                <div class="form-group">
                    <label class="form-label">Título</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Descripción</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="flex gap-3">
                    <div class="form-group flex-1">
                        <label class="form-label">Fecha</label>
                        <input type="date" name="event_date" class="form-control" required>
                    </div>
                    <div class="form-group flex-1">
                        <label class="form-label">Hora Inicio</label>
                        <input type="time" name="start_time" class="form-control" required>
                    </div>
                </div>
                <div class="flex gap-3">
                    <div class="form-group flex-1">
                        <label class="form-label">Ubicación</label>
                        <input type="text" name="location" class="form-control">
                    </div>
                    <div class="form-group flex-1">
                        <label class="form-label">Capacidad Máx.</label>
                        <input type="number" name="max_capacity" class="form-control" min="1">
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('addEventModal')">Cancelar</button>
            <button class="btn btn-primary" onclick="submitEvent()">Crear Evento</button>
        </div>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function submitEvent() {
    const data = Object.fromEntries(new FormData(document.getElementById('addEventForm')));
    data.action = 'create';
    fetch('<?= BASE_URL ?>/api/events.php', {
        method: 'POST', headers: {'Content-Type':'application/json'},
        body: JSON.stringify(data)
    }).then(r => r.json()).then(d => { if (d.success) location.reload(); else alert(d.error); });
}
function sendInvitations(eventId) {
    if (confirm('¿Enviar invitación a todos los huéspedes actualmente hospedados?')) {
        fetch('<?= BASE_URL ?>/api/events.php', {
            method: 'POST', headers: {'Content-Type':'application/json'},
            body: JSON.stringify({action: 'send_invitations', event_id: eventId})
        }).then(r => r.json()).then(d => {
            if (d.success) { alert('¡Invitaciones enviadas a ' + d.count + ' huéspedes!'); location.reload(); }
        });
    }
}
</script>
</body>
</html>
