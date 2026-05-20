<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$user = currentUser();
$hotelId = $user['hotel_id'];

// Get guests with messages
$guestsStmt = db()->prepare('SELECT g.*, (SELECT COUNT(*) FROM messages WHERE guest_id = g.id AND direction = "incoming" AND is_read = 0) AS unread, (SELECT content FROM messages WHERE guest_id = g.id ORDER BY created_at DESC LIMIT 1) AS last_message, (SELECT created_at FROM messages WHERE guest_id = g.id ORDER BY created_at DESC LIMIT 1) AS last_message_at FROM guests g WHERE g.id IN (SELECT DISTINCT guest_id FROM messages WHERE hotel_id = ?) ORDER BY last_message_at DESC');
$guestsStmt->execute([$hotelId]);
$chatGuests = $guestsStmt->fetchAll();

$selectedGuest = $_GET['guest'] ?? ($chatGuests[0]['id'] ?? null);

$messages = [];
$selectedGuestData = null;
if ($selectedGuest) {
    $msgStmt = db()->prepare('SELECT * FROM messages WHERE hotel_id = ? AND guest_id = ? ORDER BY created_at ASC');
    $msgStmt->execute([$hotelId, $selectedGuest]);
    $messages = $msgStmt->fetchAll();

    $gStmt = db()->prepare('SELECT * FROM guests WHERE id = ?');
    $gStmt->execute([$selectedGuest]);
    $selectedGuestData = $gStmt->fetch();

    // Mark as read
    db()->prepare('UPDATE messages SET is_read = 1 WHERE hotel_id = ? AND guest_id = ? AND direction = "incoming"')->execute([$hotelId, $selectedGuest]);
}
$currentPage = 'messages';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mensajes — Vantara</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/chat.css">
</head>
<body>
<div class="dashboard-layout">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <main class="main-content" style="display:flex; flex-direction:column; height: 100vh;">
        <?php include __DIR__ . '/topbar.php'; ?>
        <div class="chat-layout" style="flex:1; min-height:0;">
            <!-- Contact List -->
            <div class="chat-contacts">
                <div class="chat-contacts-header">
                    <h2>💬 Conversaciones</h2>
                    <span class="badge badge-primary"><?= count($chatGuests) ?></span>
                </div>
                <div class="chat-search">
                    <input type="text" placeholder="Buscar conversación..." id="searchContacts" oninput="filterContacts(this.value)">
                </div>
                <div class="contacts-list">
                    <?php foreach ($chatGuests as $cg): ?>
                    <a href="?guest=<?= $cg['id'] ?>" class="contact-item <?= $cg['id'] == $selectedGuest ? 'active' : '' ?>" style="text-decoration:none;">
                        <div class="contact-avatar" style="background: linear-gradient(135deg, hsl(<?= crc32($cg['name']) % 360 ?>, 60%, 40%), hsl(<?= crc32($cg['name']) % 360 ?>, 60%, 30%));">
                            <?= strtoupper(mb_substr($cg['name'], 0, 1)) ?>
                        </div>
                        <div class="contact-info">
                            <div class="contact-name">
                                <?= sanitize($cg['name']) ?>
                                <?php if ($cg['vip']): ?><span class="vip-badge" style="font-size:0.6rem;padding:1px 5px;">VIP</span><?php endif; ?>
                            </div>
                            <div class="contact-preview"><?= sanitize(mb_substr($cg['last_message'] ?? '', 0, 40)) ?></div>
                        </div>
                        <div class="contact-meta">
                            <span class="contact-time"><?= $cg['last_message_at'] ? timeAgo($cg['last_message_at']) : '' ?></span>
                            <?php if ($cg['unread'] > 0): ?>
                                <span class="unread-count"><?= $cg['unread'] ?></span>
                            <?php endif; ?>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Chat Window -->
            <div class="chat-window" id="chatWindow">
                <?php if ($selectedGuestData): ?>
                <div class="chat-header">
                    <button class="back-to-contacts" onclick="toggleContacts(true)">←</button>
                    <div class="contact-avatar" style="width:44px;height:44px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;color:white;background:linear-gradient(135deg, hsl(<?= crc32($selectedGuestData['name']) % 360 ?>, 60%, 40%), hsl(<?= crc32($selectedGuestData['name']) % 360 ?>, 60%, 30%));">
                        <?= strtoupper(mb_substr($selectedGuestData['name'], 0, 1)) ?>
                    </div>
                    <div class="chat-user-info">
                        <div class="chat-user-name"><?= sanitize($selectedGuestData['name']) ?></div>
                        <div class="chat-user-status"><?= $selectedGuestData['whatsapp'] ?></div>
                    </div>
                </div>
                <div class="chat-messages" id="chatMessages">
                    <?php foreach ($messages as $msg): ?>
                    <div class="message <?= $msg['direction'] ?>">
                        <div><?= nl2br(sanitize($msg['content'])) ?></div>
                        <div class="message-time"><?= formatDateTime($msg['created_at']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="chat-input">
                    <input type="text" id="staffMessage" placeholder="Escribe un mensaje..." onkeypress="if(event.key==='Enter')sendStaffMessage()">
                    <button class="send-btn" onclick="sendStaffMessage()">➤</button>
                </div>
                <?php else: ?>
                <div class="chat-empty">
                    <div class="chat-empty-icon">💬</div>
                    <h3>Selecciona una conversación</h3>
                    <p class="text-muted">Elige un huésped para ver su historial de mensajes</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('chatMessages');
    if (el) el.scrollTop = el.scrollHeight;
});

function filterContacts(q) {
    document.querySelectorAll('.contact-item').forEach(c => {
        c.style.display = c.textContent.toLowerCase().includes(q.toLowerCase()) ? '' : 'none';
    });
}

function toggleContacts(show) {
    const contacts = document.querySelector('.chat-contacts');
    if (show) contacts.classList.remove('hidden');
    else contacts.classList.add('hidden');
}

// On mobile, if a guest is selected, hide contacts by default
if (window.innerWidth <= 768 && <?= $selectedGuest ? 'true' : 'false' ?>) {
    toggleContacts(false);
}

function sendStaffMessage() {
    const input = document.getElementById('staffMessage');
    const content = input.value.trim();
    if (!content) return;
    input.value = '';

    fetch('<?= BASE_URL ?>/api/chat.php', {
        method: 'POST', headers: {'Content-Type':'application/json'},
        body: JSON.stringify({action:'staff_reply', guest_id: <?= $selectedGuest ?: 0 ?>, content})
    }).then(r => r.json()).then(d => {
        if (d.success) {
            const container = document.getElementById('chatMessages');
            const div = document.createElement('div');
            div.className = 'message outgoing';
            div.innerHTML = `<div>${content}</div><div class="message-time">Ahora</div>`;
            container.appendChild(div);
            container.scrollTop = container.scrollHeight;
        }
    });
}
</script>
</body>
</html>
