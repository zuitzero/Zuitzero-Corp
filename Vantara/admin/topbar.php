<?php
/**
 * Vantara 2.0 — Topbar with SVG icons, breadcrumbs, search shortcut
 */
$pageNames = [
    'dashboard'=>'Dashboard','reservations'=>'Reservaciones','rooms'=>'Habitaciones',
    'guests'=>'Huéspedes','messages'=>'Mensajes','events'=>'Eventos',
    'requests'=>'Solicitudes','settings'=>'Configuración','search'=>'Búsqueda',
    'housekeeping'=>'Ama de Llaves','maintenance'=>'Mantenimiento',
    'billing'=>'Facturación','reports'=>'Reportes'
];
$pageName = $pageNames[$currentPage ?? 'dashboard'] ?? 'Vantara';
?>
<div class="topbar">
    <div class="topbar-left">
        <button class="menu-toggle" onclick="toggleSidebar()">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <form class="topbar-search" action="<?= BASE_URL ?>/admin/search.php" method="GET">
            <span class="search-icon"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></span>
            <input type="text" name="q" placeholder="Buscar huéspedes, reservaciones..." value="<?= sanitize($_GET['q'] ?? '') ?>">
            <span class="search-shortcut hide-mobile">⌘K</span>
        </form>
    </div>
    <div class="topbar-right">
        <div class="dropdown-wrapper">
            <button class="topbar-btn" data-tooltip="Notificaciones" id="notifBtn">
                <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                <?php if (($unreadMessages + $pendingRequests) > 0): ?>
                    <span class="notification-dot"></span>
                <?php endif; ?>
            </button>
            <div class="dropdown-menu" id="notifDropdown">
                <div class="dropdown-header">Notificaciones</div>
                <?php if ($unreadMessages > 0): ?>
                <a href="<?= BASE_URL ?>/admin/messages.php" class="dropdown-item">
                    <span class="icon">💬</span>
                    <div>
                        <div class="title"><?= $unreadMessages ?> mensajes nuevos</div>
                        <div class="desc">Tienes mensajes sin leer de huéspedes.</div>
                    </div>
                </a>
                <?php endif; ?>
                <?php if ($pendingRequests > 0): ?>
                <a href="<?= BASE_URL ?>/admin/requests.php" class="dropdown-item">
                    <span class="icon">🛎️</span>
                    <div>
                        <div class="title"><?= $pendingRequests ?> solicitudes</div>
                        <div class="desc">Hay servicios pendientes por atender.</div>
                    </div>
                </a>
                <?php endif; ?>
                <?php if (($unreadMessages + $pendingRequests) === 0): ?>
                <div class="dropdown-empty">Sin notificaciones nuevas</div>
                <?php endif; ?>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/admin/settings.php" class="topbar-btn" data-tooltip="Configuración">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9c.28.47.73.82 1.26.93H21a2 2 0 0 1 0 4h-.09c-.53.11-.98.46-1.26.93z"/></svg>
        </a>
    </div>
</div>

<script>
document.getElementById('notifBtn')?.addEventListener('click', function(e) {
    e.stopPropagation();
    document.getElementById('notifDropdown')?.classList.toggle('active');
});
document.addEventListener('click', function() {
    document.getElementById('notifDropdown')?.classList.remove('active');
});
// Cmd+K shortcut
document.addEventListener('keydown', function(e) {
    if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
        e.preventDefault();
        document.querySelector('.topbar-search input')?.focus();
    }
});
</script>
