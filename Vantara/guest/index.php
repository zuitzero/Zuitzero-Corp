<?php
/**
 * Vantara — Guest Portal
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$hotelId = 1;
$hotel = db()->prepare('SELECT * FROM hotels WHERE id = ?');
$hotel->execute([$hotelId]);
$hotel = $hotel->fetch();

// Demo: show first checked-in guest
$guestId = $_GET['guest'] ?? 1;
$guest = db()->prepare('SELECT * FROM guests WHERE id = ?');
$guest->execute([$guestId]);
$guest = $guest->fetch();

$reservation = db()->prepare('SELECT r.*, rt.name AS room_type_name, rt.amenities AS room_amenities, rm.room_number, rm.floor FROM reservations r JOIN room_types rt ON r.room_type_id = rt.id LEFT JOIN rooms rm ON r.room_id = rm.id WHERE r.guest_id = ? AND r.status IN ("confirmed","checked_in") ORDER BY r.check_in DESC LIMIT 1');
$reservation->execute([$guestId]);
$reservation = $reservation->fetch();

$services = db()->prepare('SELECT * FROM service_requests WHERE guest_id = ? ORDER BY created_at DESC LIMIT 5');
$services->execute([$guestId]);
$services = $services->fetchAll();

$events = db()->prepare('SELECT e.*, ei.status AS invite_status FROM events e LEFT JOIN event_invitations ei ON e.id = ei.event_id AND ei.guest_id = ? WHERE e.hotel_id = ? AND e.event_date >= CURDATE() AND e.is_active = 1 ORDER BY e.event_date');
$events->execute([$guestId, $hotelId]);
$events = $events->fetchAll();

$months = ['','Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
$amenities = json_decode($reservation['room_amenities'] ?? '[]', true) ?: [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Estadía — <?= sanitize($hotel['name']) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
    <style>
        body { background: var(--bg-primary); }
        .portal { max-width: 600px; margin: 0 auto; padding: 20px 16px; }
        .portal-header { text-align: center; padding: 32px 0 24px; }
        .portal-logo {
            width: 56px; height: 56px;
            background: linear-gradient(135deg, var(--primary-500), var(--primary-700));
            border-radius: var(--radius-lg);
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 1.5rem; font-weight: 800; color: white;
            box-shadow: 0 8px 24px rgba(16,185,129,0.3);
            margin-bottom: 16px;
        }
        .portal-header h1 { font-size: 1.5rem; font-weight: 800; margin-bottom: 4px; }
        .portal-header p { color: var(--text-secondary); font-size: 0.9rem; }
        .section { margin-bottom: 24px; }
        .section-title { font-size: 1rem; font-weight: 700; margin-bottom: 12px; display: flex; align-items: center; gap: 8px; }
        .info-card {
            background: linear-gradient(135deg, rgba(255,255,255,0.06) 0%, rgba(255,255,255,0.02) 100%);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 20px;
            margin-bottom: 12px;
        }
        .info-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.04); }
        .info-row:last-child { border-bottom: none; }
        .info-label { color: var(--text-muted); font-size: 0.875rem; }
        .info-value { font-weight: 600; font-size: 0.9rem; text-align: right; }
        .action-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .action-btn {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            padding: 20px 12px; gap: 10px;
            background: var(--bg-glass); border: 1px solid var(--border-color);
            border-radius: var(--radius-lg); cursor: pointer;
            transition: all var(--transition-fast); text-decoration: none; color: var(--text-primary);
        }
        .action-btn:hover { background: var(--bg-glass-hover); border-color: var(--border-color-hover); transform: translateY(-2px); color: var(--text-primary); }
        .action-btn .action-icon { font-size: 2rem; }
        .action-btn .action-label { font-size: 0.875rem; font-weight: 600; }
        .event-item {
            display: flex; gap: 14px; padding: 14px; align-items: center;
            background: var(--bg-glass); border: 1px solid var(--border-color);
            border-radius: var(--radius-md); margin-bottom: 10px;
            transition: all var(--transition-fast);
        }
        .event-item:hover { background: var(--bg-glass-hover); }
        .event-date { display: flex; flex-direction: column; align-items: center; padding: 8px 12px; background: linear-gradient(135deg, var(--primary-600), var(--primary-700)); border-radius: var(--radius-sm); min-width: 50px; }
        .event-date .day { font-size: 1.25rem; font-weight: 800; color: white; line-height: 1; }
        .event-date .month { font-size: 0.65rem; text-transform: uppercase; color: var(--primary-200); }
        .service-item { display: flex; gap: 12px; padding: 12px 0; border-bottom: 1px solid rgba(255,255,255,0.04); }
        .service-item:last-child { border-bottom: none; }
        .back-link { display: inline-flex; align-items: center; gap: 6px; color: var(--text-secondary); font-size: 0.875rem; margin-bottom: 8px; }
        .amenity-tag { display: inline-block; padding: 4px 10px; background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.2); border-radius: var(--radius-full); font-size: 0.75rem; color: var(--primary-400); margin: 3px; }
        .chat-fab {
            position: fixed; bottom: 24px; right: 24px;
            width: 56px; height: 56px;
            background: linear-gradient(135deg, #25d366, #128c7e);
            border-radius: 50%; border: none;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem; color: white; cursor: pointer;
            box-shadow: 0 6px 20px rgba(37,211,102,0.4);
            transition: all var(--transition-fast); text-decoration: none;
            z-index: 100;
        }
        .chat-fab:hover { transform: scale(1.1); box-shadow: 0 8px 28px rgba(37,211,102,0.5); color: white; }
        
        @media (max-width: 480px) {
            .portal { padding: 16px 12px; }
            .portal-header { padding: 24px 0 16px; }
            .action-grid { grid-template-columns: 1fr; }
            .info-card { padding: 16px; }
            .info-value { font-size: 0.8125rem; }
            .modal { width: 95%; }
        }
    </style>
</head>
<body>
    <div class="portal">
        <a href="<?= BASE_URL ?>/admin/" class="back-link">← Volver al panel</a>

        <div class="portal-header">
            <div class="portal-logo">V</div>
            <h1>¡Bienvenido/a, <?= sanitize(explode(' ', $guest['name'])[0]) ?>! 🌟</h1>
            <p><?= sanitize($hotel['name']) ?></p>
        </div>

        <?php if ($reservation): ?>
        <!-- Reservation Info -->
        <div class="section">
            <div class="section-title">📋 Tu Reservación</div>
            <div class="info-card">
                <div class="info-row">
                    <span class="info-label">Confirmación</span>
                    <span class="info-value" style="color: var(--primary-400);"><?= $reservation['confirmation_code'] ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Habitación</span>
                    <span class="info-value"><?= $reservation['room_number'] ? $reservation['room_number'] . ' · ' . sanitize($reservation['room_type_name']) : sanitize($reservation['room_type_name']) ?></span>
                </div>
                <?php if ($reservation['floor']): ?>
                <div class="info-row">
                    <span class="info-label">Piso</span>
                    <span class="info-value"><?= $reservation['floor'] ?>° piso</span>
                </div>
                <?php endif; ?>
                <div class="info-row">
                    <span class="info-label">Check-in</span>
                    <span class="info-value">📥 <?= formatDate($reservation['check_in'], 'd M Y') ?> · <?= formatTime($hotel['checkin_time']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Check-out</span>
                    <span class="info-value">📤 <?= formatDate($reservation['check_out'], 'd M Y') ?> · <?= formatTime($hotel['checkout_time']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Huéspedes</span>
                    <span class="info-value">👥 <?= $reservation['guests_count'] ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Estado</span>
                    <span class="info-value"><?= getStatusBadge($reservation['status']) ?></span>
                </div>
            </div>
        </div>

        <!-- Room Amenities -->
        <?php if (!empty($amenities)): ?>
        <div class="section">
            <div class="section-title">✨ Amenidades de tu Habitación</div>
            <div class="info-card" style="padding: 16px;">
                <?php foreach ($amenities as $a): ?>
                    <span class="amenity-tag"><?= sanitize($a) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="section">
            <div class="section-title">⚡ Servicios Rápidos</div>
            <div class="action-grid">
                <button class="action-btn" onclick="requestService('room_service')">
                    <span class="action-icon">🍽️</span>
                    <span class="action-label">Room Service</span>
                </button>
                <button class="action-btn" onclick="requestService('housekeeping')">
                    <span class="action-icon">🧹</span>
                    <span class="action-label">Limpieza</span>
                </button>
                <button class="action-btn" onclick="requestService('maintenance')">
                    <span class="action-icon">🔧</span>
                    <span class="action-label">Mantenimiento</span>
                </button>
                <button class="action-btn" onclick="requestService('concierge')">
                    <span class="action-icon">🛎️</span>
                    <span class="action-label">Concierge</span>
                </button>
            </div>
        </div>

        <!-- Events -->
        <?php if (!empty($events)): ?>
        <div class="section">
            <div class="section-title">🎉 Eventos del Hotel</div>
            <?php foreach ($events as $event): ?>
            <div class="event-item">
                <div class="event-date">
                    <span class="day"><?= date('d', strtotime($event['event_date'])) ?></span>
                    <span class="month"><?= $months[(int)date('m', strtotime($event['event_date']))] ?></span>
                </div>
                <div style="flex:1;">
                    <div class="font-semibold" style="font-size:0.9rem; margin-bottom:2px;"><?= sanitize($event['title']) ?></div>
                    <div class="text-xs text-muted">🕐 <?= formatTime($event['start_time']) ?> · 📍 <?= sanitize($event['location']) ?></div>
                </div>
                <?php if ($event['invite_status']): ?>
                    <?= getStatusBadge($event['invite_status']) ?>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Recent Requests -->
        <?php if (!empty($services)): ?>
        <div class="section">
            <div class="section-title">📝 Mis Solicitudes</div>
            <div class="info-card">
                <?php foreach ($services as $sr): ?>
                <div class="service-item">
                    <span style="font-size:1.3rem;"><?= getServiceIcon($sr['type']) ?></span>
                    <div style="flex:1;">
                        <div class="font-semibold" style="font-size:0.875rem;"><?= sanitize($sr['title']) ?></div>
                        <div class="text-xs text-muted mt-1"><?= timeAgo($sr['created_at']) ?></div>
                    </div>
                    <?= getStatusBadge($sr['status']) ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Hotel Info -->
        <div class="section">
            <div class="section-title">🏨 Información del Hotel</div>
            <div class="info-card">
                <div class="info-row">
                    <span class="nav-label">Dirección</span>
                    <a href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($hotel['address'] . ', ' . $hotel['city']) ?>" target="_blank" class="info-value text-primary" style="max-width:60%; text-align:right; text-decoration:none;">
                        📍 <?= sanitize($hotel['address']) ?>, <?= sanitize($hotel['city']) ?>
                    </a>
                </div>
                <div class="info-row">
                    <span class="info-label">Teléfono</span>
                    <a href="tel:<?= preg_replace('/\D/', '', $hotel['phone']) ?>" class="info-value text-secondary" style="text-decoration:none;">
                        📞 <?= $hotel['phone'] ?>
                    </a>
                </div>
                <div class="info-row">
                    <span class="info-label">WhatsApp</span>
                    <a href="https://wa.me/<?= preg_replace('/\D/', '', $hotel['whatsapp']) ?>" target="_blank" class="info-value text-primary" style="text-decoration:none;">
                        💬 <?= $hotel['whatsapp'] ?>
                    </a>
                </div>
                <div class="info-row">
                    <span class="info-label">Check-in</span>
                    <span class="info-value"><?= formatTime($hotel['checkin_time']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Check-out</span>
                    <span class="info-value"><?= formatTime($hotel['checkout_time']) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- WhatsApp FAB -->
    <a href="<?= BASE_URL ?>/chat/" class="chat-fab" title="Chat con Vantara">💬</a>

    <!-- Service Request Modal -->
    <div class="modal-overlay" id="serviceModal">
        <div class="modal" style="max-width:440px;">
            <div class="modal-header">
                <h3 id="serviceModalTitle">Solicitud</h3>
                <button class="btn btn-ghost btn-icon sm" onclick="closeModal()">✕</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="serviceType">
                <div class="form-group">
                    <label class="form-label">¿Qué necesitas?</label>
                    <input type="text" id="serviceTitle" class="form-control" placeholder="Ej: Toallas extra">
                </div>
                <div class="form-group">
                    <label class="form-label">Detalles (opcional)</label>
                    <textarea id="serviceDesc" class="form-control" rows="3" placeholder="Describe tu solicitud..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal()">Cancelar</button>
                <button class="btn btn-primary" onclick="submitService()">Enviar Solicitud</button>
            </div>
        </div>
    </div>

    <script>
    const typeLabels = { room_service: '🍽️ Room Service', housekeeping: '🧹 Limpieza', maintenance: '🔧 Mantenimiento', concierge: '🛎️ Concierge' };

    function requestService(type) {
        document.getElementById('serviceType').value = type;
        document.getElementById('serviceModalTitle').textContent = typeLabels[type] || 'Solicitud';
        document.getElementById('serviceModal').classList.add('active');
    }

    function closeModal() { document.getElementById('serviceModal').classList.remove('active'); }

    function submitService() {
        const data = {
            action: 'create',
            guest_id: <?= $guestId ?>,
            reservation_id: <?= $reservation['id'] ?? 'null' ?>,
            type: document.getElementById('serviceType').value,
            title: document.getElementById('serviceTitle').value,
            description: document.getElementById('serviceDesc').value
        };

        fetch('<?= BASE_URL ?>/api/guest_services.php', {
            method: 'POST', headers: {'Content-Type':'application/json'},
            body: JSON.stringify(data)
        }).then(r => r.json()).then(d => {
            if (d.success) { alert('¡Solicitud enviada! Nuestro equipo la atenderá pronto. 🎉'); location.reload(); }
            else alert(d.error || 'Error');
        });
    }
    </script>
</body>
</html>
