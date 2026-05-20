<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';
$hotelId = $_SESSION['hotel_id'] ?? 1;

if ($action === 'add_charge') {
    $qty = max(1, (int)($data['quantity'] ?? 1));
    $price = (float)($data['unit_price'] ?? 0);
    $total = $qty * $price;
    $stmt = db()->prepare('INSERT INTO folio_charges (hotel_id, reservation_id, product_id, description, quantity, unit_price, total, category, charged_by) VALUES (?,?,?,?,?,?,?,?,?)');
    $stmt->execute([$hotelId, $data['reservation_id'], $data['product_id'] ?: null, $data['description'], $qty, $price, $total, $data['category'] ?? 'other', $_SESSION['user_id'] ?? null]);
    jsonResponse(['success' => true]);
} elseif ($action === 'void') {
    $stmt = db()->prepare('UPDATE folio_charges SET status = "void" WHERE id = ?');
    $stmt->execute([$data['id']]);
    jsonResponse(['success' => true]);
}
jsonResponse(['error' => 'Invalid action'], 400);
