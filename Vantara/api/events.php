<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

switch ($action) {
    case 'create':
        $hotelId = $_SESSION['hotel_id'] ?? 1;
        $stmt = db()->prepare('INSERT INTO events (hotel_id, title, description, event_date, start_time, end_time, location, max_capacity) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$hotelId, $input['title'], $input['description'] ?? '', $input['event_date'], $input['start_time'], $input['end_time'] ?? null, $input['location'] ?? '', $input['max_capacity'] ?? null]);
        jsonResponse(['success' => true, 'id' => db()->lastInsertId()]);
        break;

    case 'send_invitations':
        $hotelId = $_SESSION['hotel_id'] ?? 1;
        // Invite all currently checked-in guests
        $stmt = db()->prepare('SELECT DISTINCT r.guest_id FROM reservations r WHERE r.hotel_id = ? AND r.status = "checked_in" AND r.guest_id NOT IN (SELECT guest_id FROM event_invitations WHERE event_id = ?)');
        $stmt->execute([$hotelId, $input['event_id']]);
        $guestIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $ins = db()->prepare('INSERT INTO event_invitations (event_id, guest_id) VALUES (?, ?)');
        foreach ($guestIds as $gid) {
            $ins->execute([$input['event_id'], $gid]);
        }
        jsonResponse(['success' => true, 'count' => count($guestIds)]);
        break;

    default:
        jsonResponse(['error' => 'Invalid action'], 400);
}
