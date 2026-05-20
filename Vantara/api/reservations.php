<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

switch ($action) {
    case 'create':
        $code = generateConfirmationCode();
        $hotelId = $_SESSION['hotel_id'] ?? 1;

        // Calculate total price
        $rtStmt = db()->prepare('SELECT base_price FROM room_types WHERE id = ?');
        $rtStmt->execute([$input['room_type_id']]);
        $basePrice = $rtStmt->fetchColumn();

        $nights = (strtotime($input['check_out']) - strtotime($input['check_in'])) / 86400;
        $total = $basePrice * max($nights, 1);

        $stmt = db()->prepare('INSERT INTO reservations (hotel_id, guest_id, room_type_id, confirmation_code, check_in, check_out, guests_count, status, source, total_price, notes) VALUES (?, ?, ?, ?, ?, ?, ?, "pending", "web", ?, ?)');
        $stmt->execute([$hotelId, $input['guest_id'], $input['room_type_id'], $code, $input['check_in'], $input['check_out'], $input['guests_count'] ?? 1, $total, $input['notes'] ?? null]);
        jsonResponse(['success' => true, 'id' => db()->lastInsertId(), 'code' => $code]);
        break;

    case 'update_status':
        $stmt = db()->prepare('UPDATE reservations SET status = ? WHERE id = ?');
        $stmt->execute([$input['status'], $input['id']]);

        // If checking in, assign room
        if ($input['status'] === 'checked_in') {
            $res = db()->prepare('SELECT room_type_id FROM reservations WHERE id = ?');
            $res->execute([$input['id']]);
            $rtId = $res->fetchColumn();

            $room = db()->prepare('SELECT id FROM rooms WHERE room_type_id = ? AND status = "available" LIMIT 1');
            $room->execute([$rtId]);
            $roomId = $room->fetchColumn();

            if ($roomId) {
                db()->prepare('UPDATE reservations SET room_id = ? WHERE id = ?')->execute([$roomId, $input['id']]);
                db()->prepare('UPDATE rooms SET status = "occupied" WHERE id = ?')->execute([$roomId]);
            }
        }

        // If checking out, free room
        if ($input['status'] === 'checked_out') {
            $res = db()->prepare('SELECT room_id FROM reservations WHERE id = ?');
            $res->execute([$input['id']]);
            $roomId = $res->fetchColumn();
            if ($roomId) {
                db()->prepare('UPDATE rooms SET status = "cleaning" WHERE id = ?')->execute([$roomId]);
            }
        }

        jsonResponse(['success' => true]);
        break;

    default:
        jsonResponse(['error' => 'Invalid action'], 400);
}
