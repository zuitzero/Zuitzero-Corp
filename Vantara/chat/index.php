<?php
/**
 * Vantara — WhatsApp Chat Simulator (Demo)
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$hotel = db()->prepare('SELECT * FROM hotels WHERE id = 1');
$hotel->execute();
$hotel = $hotel->fetch();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat WhatsApp — Vantara Demo</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/chat.css">
    <style>
        body { background: var(--bg-primary); }
        .demo-container {
            max-width: 480px;
            margin: 0 auto;
            height: 100vh;
            display: flex;
            flex-direction: column;
            border-left: 1px solid var(--border-color);
            border-right: 1px solid var(--border-color);
        }
        .demo-header {
            padding: 16px 20px;
            background: linear-gradient(135deg, rgba(16,185,129,0.1), rgba(16,185,129,0.05));
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .demo-header .back-btn {
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 1.2rem;
        }
        .demo-avatar {
            width: 44px; height: 44px;
            background: linear-gradient(135deg, var(--primary-500), var(--primary-700));
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 800; color: white; font-size: 1.1rem;
            flex-shrink: 0;
        }
        .demo-info h3 { font-size: 1rem; font-weight: 700; }
        .demo-info span { font-size: 0.8rem; color: var(--primary-400); }
        .chat-messages { flex: 1; overflow-y: auto; padding: 20px; display: flex; flex-direction: column; gap: 6px; }
        .message { max-width: 85%; padding: 10px 14px; border-radius: 12px; font-size: 0.9rem; line-height: 1.5; animation: fadeIn 0.3s ease-out; word-wrap: break-word; white-space: pre-line; }
        .message.incoming { align-self: flex-start; background: var(--bg-card); border: 1px solid var(--border-color); border-bottom-left-radius: 4px; }
        .message.outgoing { align-self: flex-end; background: linear-gradient(135deg, var(--primary-700), var(--primary-800)); border-bottom-right-radius: 4px; }
        .message .msg-time { font-size: 0.6875rem; color: rgba(255,255,255,0.4); margin-top: 4px; text-align: right; }
        .chat-input { padding: 14px 16px; border-top: 1px solid var(--border-color); display: flex; gap: 10px; background: var(--bg-secondary); }
        .chat-input input {
            flex: 1; padding: 12px 18px;
            background: var(--bg-glass); border: 1px solid var(--border-color);
            border-radius: var(--radius-full); color: var(--text-primary);
            font-size: 0.9375rem; font-family: 'Inter', sans-serif; outline: none;
        }
        .chat-input input:focus { border-color: var(--primary-500); }
        .send-btn {
            width: 44px; height: 44px;
            background: linear-gradient(135deg, var(--primary-500), var(--primary-600));
            border: none; border-radius: 50%; color: white; font-size: 1.2rem; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            transition: all var(--transition-fast); flex-shrink: 0;
        }
        .send-btn:hover { transform: scale(1.05); box-shadow: 0 4px 14px rgba(16,185,129,0.4); }
        .typing-indicator { display: none; align-self: flex-start; gap: 4px; padding: 12px 16px; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 12px; border-bottom-left-radius: 4px; }
        .typing-indicator span { width: 8px; height: 8px; background: var(--text-muted); border-radius: 50%; animation: typingBounce 1.4s infinite; }
        .typing-indicator span:nth-child(2) { animation-delay: 0.2s; }
        .typing-indicator span:nth-child(3) { animation-delay: 0.4s; }
        .quick-actions { display: flex; gap: 8px; flex-wrap: wrap; padding: 10px 16px; overflow-x: auto; }
        .quick-btn {
            padding: 7px 14px;
            background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.2);
            border-radius: var(--radius-full); color: var(--primary-400);
            font-size: 0.8rem; cursor: pointer; white-space: nowrap;
            transition: all var(--transition-fast); font-family: 'Inter', sans-serif;
        }
        .quick-btn:hover { background: rgba(16,185,129,0.2); border-color: var(--primary-400); }
    </style>
</head>
<body>
    <div class="demo-container">
        <div class="demo-header">
            <a href="<?= BASE_URL ?>/admin/" class="back-btn">←</a>
            <div class="demo-avatar">V</div>
            <div class="demo-info">
                <h3><?= sanitize($hotel['name']) ?></h3>
                <span>🟢 En línea — Vantara AI</span>
            </div>
        </div>

        <div class="chat-messages" id="chatMessages">
            <div class="message incoming">
                <div>¡Hola! 👋 Bienvenido/a a <strong><?= sanitize($hotel['name']) ?></strong>

Soy <strong>Vantara</strong>, tu asistente virtual. Puedo ayudarte con:

📋 Consultar tarifas
📅 Hacer reservaciones
🛎️ Room service
🎉 Eventos del hotel
📍 Ubicación e información
👤 Contactar personal

¡Escríbeme lo que necesites! 😊</div>
                <div class="msg-time">Ahora</div>
            </div>
        </div>

        <div class="typing-indicator" id="typingIndicator">
            <span></span><span></span><span></span>
        </div>

        <div class="quick-actions">
            <button class="quick-btn" onclick="sendQuick('¿Cuáles son los precios?')">💰 Precios</button>
            <button class="quick-btn" onclick="sendQuick('Quiero hacer una reservación')">📅 Reservar</button>
            <button class="quick-btn" onclick="sendQuick('¿Tienen disponibilidad?')">🏨 Disponibilidad</button>
            <button class="quick-btn" onclick="sendQuick('¿Qué eventos tienen?')">🎉 Eventos</button>
            <button class="quick-btn" onclick="sendQuick('Necesito room service')">🍽️ Room Service</button>
            <button class="quick-btn" onclick="sendQuick('¿Cuál es el horario de check-in?')">🕐 Check-in</button>
            <button class="quick-btn" onclick="sendQuick('¿Dónde están ubicados?')">📍 Ubicación</button>
            <button class="quick-btn" onclick="sendQuick('Necesito ayuda')">🆘 Ayuda</button>
        </div>

        <div class="chat-input">
            <input type="text" id="messageInput" placeholder="Escribe un mensaje..." onkeypress="if(event.key==='Enter')sendMessage()">
            <button class="send-btn" onclick="sendMessage()">➤</button>
        </div>
    </div>

    <script>
    let guestId = null;
    const chatMessages = document.getElementById('chatMessages');
    const typingIndicator = document.getElementById('typingIndicator');
    const messageInput = document.getElementById('messageInput');

    function sendQuick(text) {
        messageInput.value = text;
        sendMessage();
    }

    function addMessage(content, type = 'outgoing') {
        const div = document.createElement('div');
        div.className = `message ${type}`;
        const time = new Date().toLocaleTimeString('es-MX', {hour: '2-digit', minute: '2-digit'});
        div.innerHTML = `<div>${formatMessage(content)}</div><div class="msg-time">${time}</div>`;
        chatMessages.insertBefore(div, typingIndicator);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function formatMessage(text) {
        return text
            .replace(/\*([^*]+)\*/g, '<strong>$1</strong>')
            .replace(/_([^_]+)_/g, '<em>$1</em>')
            .replace(/\n/g, '<br>');
    }

    function showTyping() {
        typingIndicator.style.display = 'flex';
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function hideTyping() {
        typingIndicator.style.display = 'none';
    }

    async function sendMessage() {
        const content = messageInput.value.trim();
        if (!content) return;
        messageInput.value = '';
        addMessage(content, 'outgoing');
        showTyping();

        try {
            const res = await fetch('<?= BASE_URL ?>/api/chat.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'guest_message',
                    guest_id: guestId,
                    guest_name: 'Huésped Demo',
                    content: content
                })
            });
            const data = await res.json();
            guestId = data.guest_id;

            // Simulate typing delay
            const delay = Math.min(data.response.length * 15, 2500);
            await new Promise(r => setTimeout(r, delay));

            hideTyping();
            addMessage(data.response, 'incoming');
        } catch (e) {
            hideTyping();
            addMessage('Lo siento, hubo un error. Intenta de nuevo.', 'incoming');
        }
    }
    </script>
</body>
</html>
