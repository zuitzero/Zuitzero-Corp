<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';
$hotelId = $_SESSION['hotel_id'] ?? 1;

if ($action === 'create') {
    $stmt = db()->prepare('INSERT INTO work_orders (hotel_id, room_id, category, title, description, priority) VALUES (?,?,?,?,?,?)');
    $stmt->execute([$hotelId, $data['room_id'] ?: null, $data['category'], $data['title'], $data['description'] ?? '', $data['priority'] ?? 'normal']);
    jsonResponse(['success' => true]);
} elseif ($action === 'update_status') {
    $updates = ['status' => $data['status']];
    if ($data['status'] === 'in_progress') $updates['started_at'] = date('Y-m-d H:i:s');
    if ($data['status'] === 'completed') $updates['completed_at'] = date('Y-m-d H:i:s');
    $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($updates)));
    $stmt = db()->prepare("UPDATE work_orders SET $set, updated_at = NOW() WHERE id = ?");
    $stmt->execute([...array_values($updates), $data['id']]);
    jsonResponse(['success' => true]);
} elseif ($action === 'assign') {
    $stmt = db()->prepare('UPDATE work_orders SET assigned_to = ?, status = "assigned", updated_at = NOW() WHERE id = ?');
    $stmt->execute([$data['assigned_to'], $data['id']]);
    jsonResponse(['success' => true]);
}
jsonResponse(['error' => 'Invalid action'], 400);
