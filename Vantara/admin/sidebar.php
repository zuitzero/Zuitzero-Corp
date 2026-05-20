<?php
/**
 * Vantara 2.0 — Sidebar with SVG Lucide icons + new modules
 */
$user = currentUser();
$hotel = getHotelInfo();

$unreadStmt = db()->prepare('SELECT COUNT(*) FROM messages WHERE hotel_id = ? AND direction = "incoming" AND is_read = 0');
$unreadStmt->execute([$user['hotel_id']]);
$unreadMessages = $unreadStmt->fetchColumn();

$pendingStmt = db()->prepare('SELECT COUNT(*) FROM service_requests WHERE hotel_id = ? AND status IN ("pending","in_progress")');
$pendingStmt->execute([$user['hotel_id']]);
$pendingRequests = $pendingStmt->fetchColumn();
?>

<div class="mobile-sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-logo">V</div>
        <div class="brand-info">
            <h2>Vantara</h2>
            <span>Hotel Platform v2.0</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section">
            <div class="nav-section-title">Principal</div>
            <a href="<?= BASE_URL ?>/admin/" class="nav-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span> Dashboard
            </a>
            <a href="<?= BASE_URL ?>/admin/reservations.php" class="nav-item <?= $currentPage === 'reservations' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span> Reservaciones
            </a>
            <a href="<?= BASE_URL ?>/admin/rooms.php" class="nav-item <?= $currentPage === 'rooms' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg></span> Habitaciones
            </a>
            <a href="<?= BASE_URL ?>/admin/guests.php" class="nav-item <?= $currentPage === 'guests' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span> Huéspedes
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Operaciones</div>
            <a href="<?= BASE_URL ?>/admin/housekeeping.php" class="nav-item <?= $currentPage === 'housekeeping' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M3 12h18"/><path d="M3 18h18"/><circle cx="6" cy="6" r="1"/><circle cx="6" cy="12" r="1"/><circle cx="6" cy="18" r="1"/></svg></span> Ama de Llaves
            </a>
            <a href="<?= BASE_URL ?>/admin/maintenance.php" class="nav-item <?= $currentPage === 'maintenance' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg></span> Mantenimiento
            </a>
            <a href="<?= BASE_URL ?>/admin/billing.php" class="nav-item <?= $currentPage === 'billing' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span> Facturación
            </a>
            <a href="<?= BASE_URL ?>/admin/requests.php" class="nav-item <?= $currentPage === 'requests' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg></span> Solicitudes
                <?php if ($pendingRequests > 0): ?>
                    <span class="nav-badge"><?= $pendingRequests ?></span>
                <?php endif; ?>
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Comunicación</div>
            <a href="<?= BASE_URL ?>/admin/messages.php" class="nav-item <?= $currentPage === 'messages' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span> Mensajes
                <?php if ($unreadMessages > 0): ?>
                    <span class="nav-badge"><?= $unreadMessages ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= BASE_URL ?>/admin/events.php" class="nav-item <?= $currentPage === 'events' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></span> Eventos
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Análisis</div>
            <a href="<?= BASE_URL ?>/admin/reports.php" class="nav-item <?= $currentPage === 'reports' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></span> Reportes
            </a>
        </div>

        <div class="nav-section">
            <div class="nav-section-title">Demo</div>
            <a href="<?= BASE_URL ?>/chat/" class="nav-item <?= $currentPage === 'chat' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg></span> Chat WhatsApp
            </a>
            <a href="<?= BASE_URL ?>/guest/" class="nav-item <?= $currentPage === 'guest_portal' ? 'active' : '' ?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg></span> Portal Huésped
            </a>
        </div>
    </nav>

    <div class="sidebar-footer">
        <a href="<?= BASE_URL ?>/admin/settings.php" class="nav-item <?= $currentPage === 'settings' ? 'active' : '' ?>" style="margin-bottom:8px;">
            <span class="nav-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></span> Configuración
        </a>
        <a href="<?= BASE_URL ?>/admin/login.php?logout=1" class="sidebar-user">
            <div class="avatar user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
            <div class="user-info">
                <div class="user-name"><?= sanitize($user['name']) ?></div>
                <div class="user-role"><?= ucfirst($user['role']) ?></div>
            </div>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        </a>
    </div>
</aside>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('active');
}
</script>
