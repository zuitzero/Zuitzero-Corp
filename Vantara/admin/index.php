<?php
/**
 * Vantara — Admin Dashboard
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Handle logout
if (isset($_GET['logout'])) { logout(); }

requireLogin();

$user = currentUser();
$hotelId = $user['hotel_id'];

// Stats
$totalRooms = db()->prepare('SELECT COUNT(*) FROM rooms WHERE hotel_id = ?');
$totalRooms->execute([$hotelId]);
$totalRooms = $totalRooms->fetchColumn();

$occupiedRooms = db()->prepare('SELECT COUNT(*) FROM rooms WHERE hotel_id = ? AND status = "occupied"');
$occupiedRooms->execute([$hotelId]);
$occupiedRooms = $occupiedRooms->fetchColumn();

$occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100) : 0;

$activeReservations = db()->prepare('SELECT COUNT(*) FROM reservations WHERE hotel_id = ? AND status IN ("confirmed","checked_in")');
$activeReservations->execute([$hotelId]);
$activeReservations = $activeReservations->fetchColumn();

$totalGuests = db()->prepare('SELECT COUNT(*) FROM guests WHERE hotel_id = ?');
$totalGuests->execute([$hotelId]);
$totalGuests = $totalGuests->fetchColumn();

$monthRevenue = db()->prepare('SELECT COALESCE(SUM(total_price), 0) FROM reservations WHERE hotel_id = ? AND status IN ("confirmed","checked_in","checked_out") AND MONTH(created_at) = MONTH(NOW())');
$monthRevenue->execute([$hotelId]);
$monthRevenue = $monthRevenue->fetchColumn();

// Recent reservations
$recentRes = db()->prepare('SELECT r.*, g.name AS guest_name, g.whatsapp, rt.name AS room_type_name, rm.room_number FROM reservations r JOIN guests g ON r.guest_id = g.id JOIN room_types rt ON r.room_type_id = rt.id LEFT JOIN rooms rm ON r.room_id = rm.id WHERE r.hotel_id = ? ORDER BY r.created_at DESC LIMIT 5');
$recentRes->execute([$hotelId]);
$recentReservations = $recentRes->fetchAll();

// Rooms
$roomsStmt = db()->prepare('SELECT r.*, rt.name AS type_name FROM rooms r JOIN room_types rt ON r.room_type_id = rt.id WHERE r.hotel_id = ? ORDER BY r.room_number');
$roomsStmt->execute([$hotelId]);
$rooms = $roomsStmt->fetchAll();

// Pending requests
$reqStmt = db()->prepare('SELECT sr.*, g.name AS guest_name FROM service_requests sr JOIN guests g ON sr.guest_id = g.id WHERE sr.hotel_id = ? AND sr.status IN ("pending","in_progress") ORDER BY FIELD(sr.priority, "urgent","high","normal","low"), sr.created_at DESC LIMIT 5');
$reqStmt->execute([$hotelId]);
$pendingReqs = $reqStmt->fetchAll();

// Upcoming events
$eventsStmt = db()->prepare('SELECT * FROM events WHERE hotel_id = ? AND event_date >= CURDATE() AND is_active = 1 ORDER BY event_date LIMIT 3');
$eventsStmt->execute([$hotelId]);
$upcomingEvents = $eventsStmt->fetchAll();

$currentPage = 'dashboard';

$months = ['','Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Vantara</title>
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
                        <h1>¡Bienvenido, <?= sanitize(explode(' ', $user['name'])[0]) ?>! 👋</h1>
                        <p>Aquí tienes el resumen de tu hotel hoy</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="<?= BASE_URL ?>/admin/reservations.php?action=new" class="btn btn-primary">➕ Nueva Reservación</a>
                    </div>
                </div>

                <!-- Stats -->
                <div class="stats-grid">
                    <div class="glass-card stat-card emerald">
                        <div class="stat-icon">📅</div>
                        <div class="stat-value"><?= $activeReservations ?></div>
                        <div class="stat-label">Reservaciones Activas</div>
                        <div class="stat-change up">↑ 12% vs ayer</div>
                    </div>
                    <div class="glass-card stat-card blue">
                        <div class="stat-icon">🏨</div>
                        <div class="stat-value"><?= $occupancyRate ?>%</div>
                        <div class="stat-label">Ocupación (<?= $occupiedRooms ?>/<?= $totalRooms ?>)</div>
                        <div class="stat-change up">↑ 5% vs semana</div>
                    </div>
                    <div class="glass-card stat-card amber">
                        <div class="stat-icon">💰</div>
                        <div class="stat-value"><?= formatMoney($monthRevenue) ?></div>
                        <div class="stat-label">Ingresos del Mes</div>
                        <div class="stat-change up">↑ 18% vs mes ant.</div>
                    </div>
                    <div class="glass-card stat-card purple">
                        <div class="stat-icon">👥</div>
                        <div class="stat-value"><?= $totalGuests ?></div>
                        <div class="stat-label">Huéspedes Registrados</div>
                        <div class="stat-change up">↑ 3 nuevos</div>
                    </div>
                </div>

                <!-- Dashboard Grid -->
                <div class="dashboard-grid">
                    <!-- Recent Reservations -->
                    <div class="card" style="grid-column: span 2;">
                        <div class="card-header">
                            <h3 class="card-title">📅 Reservaciones Recientes</h3>
                            <a href="<?= BASE_URL ?>/admin/reservations.php" class="btn btn-ghost btn-sm">Ver todas →</a>
                        </div>
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Huésped</th>
                                        <th>Habitación</th>
                                        <th class="hide-sm">Check-in</th>
                                        <th class="hide-sm">Check-out</th>
                                        <th>Total</th>
                                        <th>Estado</th>
                                        <th class="hide-md">Fuente</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentReservations as $res): ?>
                                    <tr>
                                        <td><span class="font-semibold" style="color: var(--primary-400);"><?= $res['confirmation_code'] ?></span></td>
                                        <td>
                                            <div class="cell-main"><?= sanitize($res['guest_name']) ?></div>
                                            <div class="cell-sub">
                                                <a href="https://wa.me/<?= preg_replace('/\D/', '', $res['whatsapp']) ?>" target="_blank" style="text-decoration:none; color:inherit;">
                                                    <?= $res['whatsapp'] ?>
                                                </a>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="cell-main"><?= $res['room_number'] ? 'Hab. ' . $res['room_number'] : 'Sin asignar' ?></div>
                                            <div class="cell-sub"><?= sanitize($res['room_type_name']) ?></div>
                                        </td>
                                        <td class="hide-sm"><?= formatDate($res['check_in'], 'd M') ?></td>
                                        <td class="hide-sm"><?= formatDate($res['check_out'], 'd M') ?></td>
                                        <td class="font-semibold"><?= formatMoney($res['total_price']) ?></td>
                                        <td><?= getStatusBadge($res['status']) ?></td>
                                        <td class="hide-md">
                                            <?php
                                            $sourceIcons = ['whatsapp' => '💬', 'web' => '🌐', 'phone' => '📞', 'walkin' => '🚶', 'ota' => '🏢'];
                                            echo ($sourceIcons[$res['source']] ?? '📋') . ' ' . ucfirst($res['source']);
                                            ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Room Map -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">🏨 Mapa de Habitaciones</h3>
                            <a href="<?= BASE_URL ?>/admin/rooms.php" class="btn btn-ghost btn-sm">Gestionar →</a>
                        </div>
                        <div class="flex gap-3 mb-4" style="flex-wrap: wrap;">
                            <span class="text-xs flex items-center gap-2"><span style="color:#4ade80;">●</span> Disponible</span>
                            <span class="text-xs flex items-center gap-2"><span style="color:#fbbf24;">●</span> Ocupada</span>
                            <span class="text-xs flex items-center gap-2"><span style="color:#f87171;">●</span> Mantenimiento</span>
                            <span class="text-xs flex items-center gap-2"><span style="color:#60a5fa;">●</span> Limpieza</span>
                        </div>
                        <div class="rooms-grid">
                            <?php foreach ($rooms as $room): ?>
                            <div class="room-cell <?= $room['status'] ?>">
                                <div class="room-number"><?= $room['room_number'] ?></div>
                                <div class="room-type"><?= sanitize($room['type_name']) ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Pending Requests -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">🛎️ Solicitudes Pendientes</h3>
                            <a href="<?= BASE_URL ?>/admin/requests.php" class="btn btn-ghost btn-sm">Ver todas →</a>
                        </div>

                        <?php if (empty($pendingReqs)): ?>
                            <div class="empty-state" style="padding: 30px;">
                                <div class="empty-icon">✅</div>
                                <h3>Sin solicitudes pendientes</h3>
                            </div>
                        <?php else: ?>
                            <?php foreach ($pendingReqs as $req): ?>
                            <div class="request-item">
                                <div class="request-icon"><?= getServiceIcon($req['type']) ?></div>
                                <div class="request-info">
                                    <div class="request-title"><?= sanitize($req['title']) ?></div>
                                    <div class="request-desc"><?= sanitize($req['guest_name']) ?> — <?= sanitize($req['description']) ?></div>
                                    <div class="request-meta">
                                        <?= getStatusBadge($req['status']) ?>
                                        <span><?= timeAgo($req['created_at']) ?></span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Events -->
                <?php if (!empty($upcomingEvents)): ?>
                <div class="card" style="margin-bottom: 32px;">
                    <div class="card-header">
                        <h3 class="card-title">🎉 Próximos Eventos</h3>
                        <a href="<?= BASE_URL ?>/admin/events.php" class="btn btn-ghost btn-sm">Ver todos →</a>
                    </div>
                    <div class="section-grid">
                        <?php foreach ($upcomingEvents as $event): ?>
                        <div class="glass-card event-card flex gap-4 items-center" style="padding: 16px;">
                            <div class="event-date-badge">
                                <span class="day"><?= date('d', strtotime($event['event_date'])) ?></span>
                                <span class="month"><?= $months[(int)date('m', strtotime($event['event_date']))] ?></span>
                            </div>
                            <div style="flex: 1;">
                                <div class="font-semibold" style="margin-bottom: 2px;"><?= sanitize($event['title']) ?></div>
                                <div class="text-sm text-muted"><?= formatTime($event['start_time']) ?> — <?= sanitize($event['location']) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
