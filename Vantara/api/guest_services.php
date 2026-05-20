<?php
/**
 * Vantara — Guest Services API
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

switch ($action) {
    case 'create':
        $hotelId = 1;
        $stmt = db()->prepare('INSERT INTO service_requests (hotel_id, guest_id, reservation_id, type, title, description) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $hotelId,
            $input['guest_id'],
            $input['reservation_id'] ?: null,
            $input['type'],
            $input['title'] ?: ucfirst(str_replace('_', ' ', $input['type'])),
            $input['description'] ?? ''
        ]);
        jsonResponse(['success' => true, 'id' => db()->lastInsertId()]);
        break;

    default:
        jsonResponse(['error' => 'Invalid action'], 400);
}
