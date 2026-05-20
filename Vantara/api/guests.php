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
        $stmt = db()->prepare('INSERT INTO guests (hotel_id, name, whatsapp, phone, email, country) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$hotelId, $input['name'], $input['whatsapp'] ?? null, $input['whatsapp'] ?? null, $input['email'] ?? null, $input['country'] ?? 'México']);
        jsonResponse(['success' => true, 'id' => db()->lastInsertId()]);
        break;

    default:
        jsonResponse(['error' => 'Invalid action'], 400);
}
