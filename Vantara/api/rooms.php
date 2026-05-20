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
        $stmt = db()->prepare('INSERT INTO rooms (hotel_id, room_type_id, room_number, floor) VALUES (?, ?, ?, ?)');
        $stmt->execute([$hotelId, $input['room_type_id'], $input['room_number'], $input['floor'] ?? 1]);
        jsonResponse(['success' => true, 'id' => db()->lastInsertId()]);
        break;

    case 'update_status':
        $stmt = db()->prepare('UPDATE rooms SET status = ? WHERE id = ?');
        $stmt->execute([$input['status'], $input['id']]);
        jsonResponse(['success' => true]);
        break;

    default:
        jsonResponse(['error' => 'Invalid action'], 400);
}
