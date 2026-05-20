<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

switch ($action) {
    case 'update_status':
        $stmt = db()->prepare('UPDATE service_requests SET status = ?, completed_at = IF(? = "completed", NOW(), NULL) WHERE id = ?');
        $stmt->execute([$input['status'], $input['status'], $input['id']]);
        jsonResponse(['success' => true]);
        break;

    default:
        jsonResponse(['error' => 'Invalid action'], 400);
}
