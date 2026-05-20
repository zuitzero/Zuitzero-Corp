<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

if ($action === 'update_status') {
    $stmt = db()->prepare('UPDATE housekeeping_tasks SET status = ?, updated_at = NOW() WHERE id = ?');
    $stmt->execute([$data['status'], $data['id']]);
    jsonResponse(['success' => true]);
} elseif ($action === 'assign') {
    $stmt = db()->prepare('UPDATE housekeeping_tasks SET assigned_to = ?, updated_at = NOW() WHERE id = ?');
    $stmt->execute([$data['assigned_to'], $data['id']]);
    jsonResponse(['success' => true]);
}
jsonResponse(['error' => 'Invalid action'], 400);
