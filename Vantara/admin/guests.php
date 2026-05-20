<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$user = currentUser();
$hotelId = $user['hotel_id'];

$guests = db()->prepare('SELECT g.*, (SELECT COUNT(*) FROM reservations WHERE guest_id = g.id) AS res_count, (SELECT MAX(check_out) FROM reservations WHERE guest_id = g.id) AS last_stay FROM guests g WHERE g.hotel_id = ? ORDER BY g.created_at DESC');
$guests->execute([$hotelId]);
$guests = $guests->fetchAll();
$currentPage = 'guests';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Huéspedes — Vantara</title>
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
                    <h1>👥 Directorio de Huéspedes</h1>
                    <p>Listado completo de clientes y su historial de estancia</p>
                </div>
                <div class="flex gap-2">
                    <button class="btn btn-primary" onclick="openModal('addGuestModal')">➕ Nuevo Huésped</button>
                </div>
            </div>
            <div class="stats-grid" style="grid-template-columns: repeat(3,1fr); margin-bottom:24px;">
                <div class="glass-card stat-card emerald">
                    <div class="stat-icon">👥</div>
                    <div class="stat-value"><?= count($guests) ?></div>
                    <div class="stat-label">Total Huéspedes</div>
                </div>
                <div class="glass-card stat-card amber">
                    <div class="stat-icon">⭐</div>
                    <div class="stat-value"><?= count(array_filter($guests, fn($g) => $g['vip'])) ?></div>
                    <div class="stat-label">Huéspedes VIP</div>
                </div>
                <div class="glass-card stat-card blue">
                    <div class="stat-icon">🔄</div>
                    <div class="stat-value"><?= count(array_filter($guests, fn($g) => $g['total_stays'] > 1)) ?></div>
                    <div class="stat-label">Recurrentes</div>
                </div>
            </div>

            <div class="card">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr><th>Huésped</th><th>WhatsApp</th><th class="hide-md">Email</th><th class="hide-md">País</th><th>Estadías</th><th class="hide-sm">Última Visita</th><th>Estado</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($guests as $g): ?>
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <div class="avatar" style="background: linear-gradient(135deg, hsl(<?= crc32($g['name']) % 360 ?>, 60%, 40%), hsl(<?= crc32($g['name']) % 360 ?>, 60%, 30%));">
                                            <?= strtoupper(mb_substr($g['name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div class="cell-main"><?= sanitize($g['name']) ?></div>
                                            <?php if ($g['vip']): ?><span class="vip-badge">⭐ VIP</span><?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($g['whatsapp']): ?>
                                        <a href="https://wa.me/<?= preg_replace('/\D/', '', $g['whatsapp']) ?>" target="_blank" class="text-primary" style="text-decoration:none;">
                                            💬 <?= $g['whatsapp'] ?>
                                        </a>
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                                <td class="hide-md">
                                    <?php if ($g['email']): ?>
                                        <a href="mailto:<?= sanitize($g['email']) ?>" class="text-secondary" style="text-decoration:none;">
                                            ✉️ <?= sanitize($g['email']) ?>
                                        </a>
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                                <td class="hide-md"><?= sanitize($g['country'] ?: '—') ?></td>
                                <td class="font-semibold text-center"><?= $g['total_stays'] ?></td>
                                <td class="hide-sm"><?= $g['last_stay'] ? formatDate($g['last_stay']) : '—' ?></td>
                                <td><?php if ($g['res_count'] > 0): ?><span class="badge badge-success">Activo</span><?php else: ?><span class="badge badge-secondary">Inactivo</span><?php endif; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<div class="modal-overlay" id="addGuestModal">
    <div class="modal">
        <div class="modal-header">
            <h3>➕ Nuevo Huésped</h3>
            <button class="btn btn-ghost btn-icon sm" onclick="closeModal('addGuestModal')">✕</button>
        </div>
        <div class="modal-body">
            <form id="addGuestForm">
                <div class="form-group">
                    <label class="form-label">Nombre Completo</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="flex gap-3">
                    <div class="form-group flex-1">
                        <label class="form-label">WhatsApp</label>
                        <input type="text" name="whatsapp" class="form-control" placeholder="+52 ...">
                    </div>
                    <div class="form-group flex-1">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">País</label>
                    <input type="text" name="country" class="form-control" value="México">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('addGuestModal')">Cancelar</button>
            <button class="btn btn-primary" onclick="submitGuest()">Agregar</button>
        </div>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function submitGuest() {
    const data = Object.fromEntries(new FormData(document.getElementById('addGuestForm')));
    data.action = 'create';
    fetch('<?= BASE_URL ?>/api/guests.php', {
        method: 'POST', headers: {'Content-Type':'application/json'},
        body: JSON.stringify(data)
    }).then(r => r.json()).then(d => { if (d.success) location.reload(); else alert(d.error); });
}
</script>
</body>
</html>
