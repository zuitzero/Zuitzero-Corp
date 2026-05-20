<?php
/**
 * Vantara — Chat API with AI Response Engine
 * Handles guest messages (WhatsApp simulation) and staff replies
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$hotelId = 1;

switch ($action) {
    case 'guest_message':
        $guestId = $input['guest_id'] ?? null;
        $content = trim($input['content'] ?? '');
        if (!$content) { jsonResponse(['error' => 'Empty message'], 400); }

        // If new guest (from simulator), create one
        if (!$guestId) {
            $name = $input['guest_name'] ?? 'Huésped Demo';
            $phone = $input['guest_phone'] ?? '+52 555 000 0000';
            $stmt = db()->prepare('INSERT INTO guests (hotel_id, name, whatsapp, phone) VALUES (?, ?, ?, ?)');
            $stmt->execute([$hotelId, $name, $phone, $phone]);
            $guestId = db()->lastInsertId();
        }

        // Save incoming message
        $stmt = db()->prepare('INSERT INTO messages (hotel_id, guest_id, direction, content, message_type, intent) VALUES (?, ?, "incoming", ?, "text", ?)');
        $intent = detectIntent($content);
        $stmt->execute([$hotelId, $guestId, $content, $intent]);

        // Generate AI response
        $aiResponse = generateResponse($intent, $content, $guestId, $hotelId);

        // Save outgoing message
        $stmt = db()->prepare('INSERT INTO messages (hotel_id, guest_id, direction, content, message_type, intent) VALUES (?, ?, "outgoing", ?, "text", ?)');
        $stmt->execute([$hotelId, $guestId, $aiResponse['message'], $aiResponse['intent']]);

        // Handle reservation creation if applicable
        if ($aiResponse['create_reservation'] ?? false) {
            $resData = $aiResponse['reservation_data'];
            $code = generateConfirmationCode();
            $stmt = db()->prepare('INSERT INTO reservations (hotel_id, guest_id, room_type_id, confirmation_code, check_in, check_out, guests_count, status, source, total_price) VALUES (?, ?, ?, ?, ?, ?, ?, "pending", "whatsapp", ?)');
            $stmt->execute([$hotelId, $guestId, $resData['room_type_id'], $code, $resData['check_in'], $resData['check_out'], $resData['guests_count'], $resData['total_price']]);
        }

        jsonResponse([
            'success' => true,
            'guest_id' => $guestId,
            'response' => $aiResponse['message'],
            'intent' => $aiResponse['intent']
        ]);
        break;

    case 'staff_reply':
        $guestId = $input['guest_id'];
        $content = trim($input['content'] ?? '');
        if (!$content) { jsonResponse(['error' => 'Empty message'], 400); }

        $stmt = db()->prepare('INSERT INTO messages (hotel_id, guest_id, direction, content, message_type) VALUES (?, ?, "outgoing", ?, "text")');
        $stmt->execute([$hotelId, $guestId, $content]);
        jsonResponse(['success' => true]);
        break;

    case 'get_messages':
        $guestId = $input['guest_id'];
        $stmt = db()->prepare('SELECT * FROM messages WHERE hotel_id = ? AND guest_id = ? ORDER BY created_at ASC');
        $stmt->execute([$hotelId, $guestId]);
        jsonResponse(['success' => true, 'messages' => $stmt->fetchAll()]);
        break;

    default:
        jsonResponse(['error' => 'Invalid action'], 400);
}

/* ============================================
   AI RESPONSE ENGINE
   ============================================ */

function detectIntent(string $message): string {
    $msg = mb_strtolower($message);

    // Greeting
    if (preg_match('/(hola|buenos|buenas|hi|hello|hey|saludos|qué tal)/u', $msg)) {
        if (preg_match('/(precio|costo|tarifa|cuánto|cuanto|cotiz)/u', $msg)) return 'quote_request';
        if (preg_match('/(reserv|booking|book|apartar)/u', $msg)) return 'reservation_request';
        return 'greeting';
    }

    // Reservation
    if (preg_match('/(reserv|booking|book|apartar|quiero.*habitación|necesito.*habitación)/u', $msg)) {
        return 'reservation_request';
    }

    // Quote / Prices
    if (preg_match('/(precio|costo|tarifa|cuánto|cuanto|cotiz|rate|price)/u', $msg)) {
        return 'quote_request';
    }

    // Availability
    if (preg_match('/(disponib|availab|hay.*habitación|tienen.*cuarto)/u', $msg)) {
        return 'availability_check';
    }

    // Room Service
    if (preg_match('/(room.?service|servicio.*cuarto|comida|desayuno|cena|almuerzo|ordenar|pedir.*comida)/u', $msg)) {
        return 'room_service';
    }

    // Housekeeping
    if (preg_match('/(limpieza|toalla|sábana|housekeeping|limpiar|aseo)/u', $msg)) {
        return 'housekeeping';
    }

    // Check-in/out info
    if (preg_match('/(check.?in|check.?out|hora.*llegada|hora.*salida|registro)/u', $msg)) {
        return 'checkin_info';
    }

    // Events
    if (preg_match('/(evento|actividad|fiesta|show|espectáculo|jazz|degustación|pool.*party)/u', $msg)) {
        return 'events_info';
    }

    // Help / Staff
    if (preg_match('/(ayuda|help|asistencia|recepción|hablar.*persona|comunicar.*staff|problema|queja)/u', $msg)) {
        return 'help_request';
    }

    // Location
    if (preg_match('/(ubicación|dirección|cómo llego|dónde están|mapa|location|address)/u', $msg)) {
        return 'location_info';
    }

    // Amenities
    if (preg_match('/(amenidad|servicio|piscina|spa|gym|gimnasio|wifi|estacionamiento|restaurante)/u', $msg)) {
        return 'amenities_info';
    }

    // Thanks
    if (preg_match('/(gracias|thank|genial|perfecto|excelente)/u', $msg)) {
        return 'thanks';
    }

    // Cancel
    if (preg_match('/(cancelar|cancel)/u', $msg)) {
        return 'cancel_request';
    }

    return 'general';
}

function generateResponse(string $intent, string $message, int $guestId, int $hotelId): array {
    $hotel = db()->prepare('SELECT * FROM hotels WHERE id = ?');
    $hotel->execute([$hotelId]);
    $hotel = $hotel->fetch();

    $guest = db()->prepare('SELECT * FROM guests WHERE id = ?');
    $guest->execute([$guestId]);
    $guest = $guest->fetch();

    $guestName = $guest ? explode(' ', $guest['name'])[0] : 'amigo/a';

    // Get room types
    $rtStmt = db()->prepare('SELECT * FROM room_types WHERE hotel_id = ? ORDER BY base_price');
    $rtStmt->execute([$hotelId]);
    $roomTypes = $rtStmt->fetchAll();

    $result = ['intent' => $intent . '_response', 'create_reservation' => false];

    switch ($intent) {
        case 'greeting':
            $result['message'] = "¡Hola {$guestName}! 👋 Bienvenido/a a *{$hotel['name']}*\n\nSoy Vantara, tu asistente virtual. ¿En qué puedo ayudarte?\n\n" .
                "📋 Consultar *tarifas y disponibilidad*\n" .
                "📅 Hacer una *reservación*\n" .
                "🏨 Información del *hotel*\n" .
                "🛎️ *Room service* o *solicitudes*\n" .
                "🎉 *Eventos* del hotel\n" .
                "👤 Hablar con *personal del hotel*\n\n" .
                "Solo escríbeme lo que necesites 😊";
            break;

        case 'quote_request':
            $priceList = "";
            foreach ($roomTypes as $rt) {
                $icons = ['Estándar' => '🏨', 'Superior' => '🌊', 'Suite Junior' => '✨', 'Suite Presidencial' => '👑'];
                $icon = $icons[$rt['name']] ?? '🛏️';
                $price = number_format($rt['base_price'], 0, '', ',');
                $priceList .= "{$icon} *{$rt['name']}* — \${$price} MXN/noche (hasta {$rt['max_guests']} huéspedes)\n";
            }
            $result['message'] = "¡Con gusto {$guestName}! 😊 Estas son nuestras tarifas:\n\n{$priceList}\n" .
                "Todas las habitaciones incluyen desayuno buffet, WiFi y acceso a la piscina.\n\n" .
                "¿Te gustaría hacer una reservación? Solo dime las fechas y tipo de habitación 📅";
            break;

        case 'availability_check':
            $available = db()->prepare('SELECT COUNT(*) FROM rooms WHERE hotel_id = ? AND status = "available"');
            $available->execute([$hotelId]);
            $count = $available->fetchColumn();

            $result['message'] = "¡Sí {$guestName}! Tenemos *{$count} habitaciones disponibles* actualmente 🎉\n\n";
            foreach ($roomTypes as $rt) {
                $avail = db()->prepare('SELECT COUNT(*) FROM rooms WHERE room_type_id = ? AND status = "available"');
                $avail->execute([$rt['id']]);
                $c = $avail->fetchColumn();
                $result['message'] .= "{$rt['name']}: {$c} disponible(s)\n";
            }
            $result['message'] .= "\n¿Te gustaría reservar alguna? Dime las fechas y el tipo de habitación que prefieres 😊";
            break;

        case 'reservation_request':
            $result['message'] = "¡Perfecto {$guestName}! Me encantaría ayudarte con tu reservación 📅\n\n" .
                "Para hacerla, necesito algunos datos:\n\n" .
                "1️⃣ *Fechas* — ¿Cuándo llegas y cuándo te vas?\n" .
                "2️⃣ *Tipo de habitación* — ¿Cuál prefieres?\n";
            foreach ($roomTypes as $rt) {
                $price = number_format($rt['base_price'], 0, '', ',');
                $result['message'] .= "   • {$rt['name']} — \${$price}/noche\n";
            }
            $result['message'] .= "3️⃣ *Huéspedes* — ¿Cuántas personas serán?\n\n" .
                "Puedes decirme todo en un solo mensaje, por ejemplo:\n_\"Quiero la Suite Junior del 1 al 5 de abril para 2 personas\"_";
            break;

        case 'room_service':
            $result['message'] = "¡Por supuesto {$guestName}! 🍽️ Nuestro room service está disponible las 24 horas.\n\n" .
                "Puedes pedir:\n" .
                "🥐 *Desayuno* — 7:00 AM - 11:00 AM\n" .
                "🥗 *Comida/Cena* — 12:00 PM - 11:00 PM\n" .
                "🍫 *Snacks y bebidas* — 24 horas\n\n" .
                "Dime qué te gustaría ordenar y lo enviaremos a tu habitación lo más pronto posible 😊";

            // Create a service request
            $reservation = db()->prepare('SELECT id FROM reservations WHERE guest_id = ? AND status = "checked_in" LIMIT 1');
            $reservation->execute([$guestId]);
            $resId = $reservation->fetchColumn();

            if ($resId) {
                $sr = db()->prepare('INSERT INTO service_requests (hotel_id, guest_id, reservation_id, type, title, description) VALUES (?, ?, ?, "room_service", "Pedido de room service", ?)');
                $sr->execute([$hotelId, $guestId, $resId, $message]);
            }
            break;

        case 'housekeeping':
            $result['message'] = "¡Claro {$guestName}! 🧹 Enviaré al equipo de limpieza a tu habitación.\n\n" .
                "¿Necesitas algo específico?\n" .
                "🧴 Toallas adicionales\n" .
                "🛏️ Cambio de sábanas\n" .
                "🧹 Limpieza general\n" .
                "🧊 Amenidades del baño\n\n" .
                "Nuestro equipo estará contigo en aproximadamente 15-20 minutos ⏰";

            $reservation = db()->prepare('SELECT id FROM reservations WHERE guest_id = ? AND status = "checked_in" LIMIT 1');
            $reservation->execute([$guestId]);
            $resId = $reservation->fetchColumn();

            if ($resId) {
                $sr = db()->prepare('INSERT INTO service_requests (hotel_id, guest_id, reservation_id, type, title, description) VALUES (?, ?, ?, "housekeeping", "Solicitud de limpieza", ?)');
                $sr->execute([$hotelId, $guestId, $resId, $message]);
            }
            break;

        case 'checkin_info':
            $checkin = date('g:i A', strtotime($hotel['checkin_time']));
            $checkout = date('g:i A', strtotime($hotel['checkout_time']));
            $result['message'] = "Aquí tienes la información de horarios {$guestName} 🕐\n\n" .
                "📥 *Check-in:* A partir de las {$checkin}\n" .
                "📤 *Check-out:* Antes de las {$checkout}\n\n" .
                "Si necesitas un early check-in o late checkout, contáctanos con anticipación y haremos lo posible por acomodarte 😊\n\n" .
                "📍 *Dirección:* {$hotel['address']}, {$hotel['city']}, {$hotel['state']}";
            break;

        case 'events_info':
            $events = db()->prepare('SELECT * FROM events WHERE hotel_id = ? AND event_date >= CURDATE() AND is_active = 1 ORDER BY event_date LIMIT 4');
            $events->execute([$hotelId]);
            $eventsList = $events->fetchAll();

            if (empty($eventsList)) {
                $result['message'] = "Por el momento no tenemos eventos programados, {$guestName}. Pero te avisaremos cuando los haya 🎉";
            } else {
                $months = ['','ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'];
                $result['message'] = "¡Tenemos eventos increíbles próximamente {$guestName}! 🎉\n\n";
                foreach ($eventsList as $ev) {
                    $day = date('d', strtotime($ev['event_date']));
                    $month = $months[(int)date('m', strtotime($ev['event_date']))];
                    $time = date('g:i A', strtotime($ev['start_time']));
                    $result['message'] .= "🎪 *{$ev['title']}*\n";
                    $result['message'] .= "   📅 {$day} {$month} · 🕐 {$time} · 📍 {$ev['location']}\n";
                    $result['message'] .= "   {$ev['description']}\n\n";
                }
                $result['message'] .= "¿Te gustaría reservar lugar en alguno? 😊";
            }
            break;

        case 'help_request':
            $result['message'] = "¡Entendido {$guestName}! 🙋 Te conecto con nuestro personal.\n\n" .
                "Mientras tanto, puedes:\n" .
                "📞 Llamar a recepción: {$hotel['phone']}\n" .
                "📱 WhatsApp directo: {$hotel['whatsapp']}\n\n" .
                "Un miembro de nuestro equipo se pondrá en contacto contigo en los próximos minutos. ¡Estamos para servirte! 🤝";
            break;

        case 'location_info':
            $result['message'] = "¡Aquí nos encuentras {$guestName}! 📍\n\n" .
                "🏨 *{$hotel['name']}*\n" .
                "📬 {$hotel['address']}\n" .
                "🌆 {$hotel['city']}, {$hotel['state']}\n\n" .
                "📞 Teléfono: {$hotel['phone']}\n" .
                "📧 Email: {$hotel['email']}\n\n" .
                "¡Te esperamos! 🎉";
            break;

        case 'amenities_info':
            $amenities = json_decode($hotel['amenities'] ?? '[]', true) ?: [];
            $result['message'] = "¡{$hotel['name']} tiene todo para ti {$guestName}! ✨\n\n*Amenidades:*\n";
            foreach ($amenities as $a) {
                $result['message'] .= "✅ {$a}\n";
            }
            $result['message'] .= "\n¿Necesitas más información sobre algún servicio? 😊";
            break;

        case 'thanks':
            $responses = [
                "¡Con mucho gusto {$guestName}! 😊 Si necesitas algo más, aquí estoy. ¡Que disfrutes tu estadía! 🌟",
                "¡Es un placer ayudarte {$guestName}! 🤗 No dudes en escribirme si necesitas cualquier cosa. ¡Disfruta! ✨",
                "¡Para eso estoy {$guestName}! 😄 Recuerda que puedes contactarme las 24 horas. ¡Pásala increíble! 🎉"
            ];
            $result['message'] = $responses[array_rand($responses)];
            break;

        case 'cancel_request':
            $result['message'] = "Lamento escuchar eso {$guestName} 😔\n\n" .
                "Para cancelar tu reservación, necesito tu *código de confirmación* (ejemplo: VNT-2026-001).\n\n" .
                "Ten en cuenta nuestra política de cancelación:\n" .
                "• Cancelación gratuita hasta 48h antes del check-in\n" .
                "• Después se aplica cargo de 1 noche\n\n" .
                "¿Deseas continuar con la cancelación?";
            break;

        default:
            $result['message'] = "¡Gracias por tu mensaje {$guestName}! 😊\n\n" .
                "No estoy seguro de haber entendido completamente. ¿Podrías decirme más sobre lo que necesitas?\n\n" .
                "Te puedo ayudar con:\n" .
                "📋 *Tarifas* — Consultar precios\n" .
                "📅 *Reservaciones* — Hacer o modificar\n" .
                "🛎️ *Servicios* — Room service, limpieza\n" .
                "🎉 *Eventos* — Actividades del hotel\n" .
                "📍 *Ubicación* — Cómo llegar\n" .
                "👤 *Ayuda* — Hablar con personal";
            break;
    }

    return $result;
}
