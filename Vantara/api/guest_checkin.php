<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

if ($action === 'checkin') {
    $stmt = db()->prepare('UPDATE guests SET id_type = ?, id_number = ?, digital_checkin_done = 1, updated_at = NOW() WHERE id = ?');
    $stmt->execute([$data['id_type'] ?? 'INE', $data['id_number'] ?? '', $data['guest_id']]);
    jsonResponse(['success' => true]);
} elseif ($action === 'survey') {
    $stmt = db()->prepare('INSERT INTO guest_surveys (hotel_id, guest_id, reservation_id, overall_rating, room_rating, service_rating, cleanliness_rating, comments) VALUES (?,?,?,?,?,?,?,?)');
    $stmt->execute([1, $data['guest_id'], $data['reservation_id'] ?? null, $data['overall'], $data['room'], $data['service'], $data['cleanliness'], $data['comments'] ?? '']);
    jsonResponse(['success' => true]);
}
jsonResponse(['error' => 'Invalid action'], 400);
