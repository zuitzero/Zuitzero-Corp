<?php
/**
 * Vantara 2.0 — Utility Functions
 */

function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function formatDate(string $date, string $format = 'd/m/Y'): string {
    return date($format, strtotime($date));
}

function formatDateTime(string $datetime): string {
    return date('d/m/Y H:i', strtotime($datetime));
}

function formatMoney(float $amount): string {
    return '$' . number_format($amount, 2, '.', ',') . ' MXN';
}

function formatTime(string $time): string {
    return date('g:i A', strtotime($time));
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function generateConfirmationCode(): string {
    $year = date('Y');
    $random = str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    return "VNT-{$year}-{$random}";
}

function getStatusBadge(string $status): string {
    $map = [
        'pending' => ['class' => 'badge-warning', 'label' => 'Pendiente'],
        'confirmed' => ['class' => 'badge-info', 'label' => 'Confirmada'],
        'checked_in' => ['class' => 'badge-success', 'label' => 'Check-in'],
        'checked_out' => ['class' => 'badge-secondary', 'label' => 'Check-out'],
        'cancelled' => ['class' => 'badge-danger', 'label' => 'Cancelada'],
        'no_show' => ['class' => 'badge-danger', 'label' => 'No Show'],
        'available' => ['class' => 'badge-success', 'label' => 'Disponible'],
        'occupied' => ['class' => 'badge-warning', 'label' => 'Ocupada'],
        'maintenance' => ['class' => 'badge-danger', 'label' => 'Mantenimiento'],
        'cleaning' => ['class' => 'badge-info', 'label' => 'Limpieza'],
        'inspected' => ['class' => 'badge-primary', 'label' => 'Inspeccionada'],
        'dirty' => ['class' => 'badge-danger', 'label' => 'Sucia'],
        'in_progress' => ['class' => 'badge-info', 'label' => 'En Proceso'],
        'completed' => ['class' => 'badge-success', 'label' => 'Completado'],
        'accepted' => ['class' => 'badge-success', 'label' => 'Aceptada'],
        'declined' => ['class' => 'badge-danger', 'label' => 'Rechazada'],
        'open' => ['class' => 'badge-warning', 'label' => 'Abierta'],
        'assigned' => ['class' => 'badge-info', 'label' => 'Asignada'],
        'closed' => ['class' => 'badge-secondary', 'label' => 'Cerrada'],
        'paid' => ['class' => 'badge-success', 'label' => 'Pagado'],
        'void' => ['class' => 'badge-danger', 'label' => 'Anulado'],
    ];
    $badge = $map[$status] ?? ['class' => 'badge-secondary', 'label' => ucfirst($status)];
    return '<span class="badge ' . $badge['class'] . '">' . $badge['label'] . '</span>';
}

function getServiceIcon(string $type): string {
    $icons = [
        'room_service' => '🍽️', 'housekeeping' => '🧹', 'maintenance' => '🔧',
        'concierge' => '🛎️', 'spa' => '💆', 'laundry' => '👔',
        'transport' => '🚗', 'other' => '📋',
    ];
    return $icons[$type] ?? '📋';
}

function getPriorityBadge(string $priority): string {
    $map = [
        'urgent' => ['class' => 'badge-danger', 'label' => 'Urgente'],
        'high' => ['class' => 'badge-warning', 'label' => 'Alta'],
        'normal' => ['class' => 'badge-info', 'label' => 'Normal'],
        'low' => ['class' => 'badge-secondary', 'label' => 'Baja'],
    ];
    $b = $map[$priority] ?? ['class' => 'badge-secondary', 'label' => ucfirst($priority)];
    return '<span class="badge ' . $b['class'] . '">' . $b['label'] . '</span>';
}

function getMaintenanceCategory(string $cat): string {
    $cats = [
        'plumbing' => '🔧 Plomería', 'electrical' => '⚡ Eléctrico',
        'hvac' => '❄️ Aire Acondicionado', 'furniture' => '🪑 Mobiliario',
        'painting' => '🎨 Pintura', 'general' => '🔩 General',
    ];
    return $cats[$cat] ?? ucfirst($cat);
}

function timeAgo(string $datetime): string {
    $now = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);

    if ($diff->y > 0) return "Hace {$diff->y} año" . ($diff->y > 1 ? 's' : '');
    if ($diff->m > 0) return "Hace {$diff->m} mes" . ($diff->m > 1 ? 'es' : '');
    if ($diff->d > 0) return "Hace {$diff->d} día" . ($diff->d > 1 ? 's' : '');
    if ($diff->h > 0) return "Hace {$diff->h} hora" . ($diff->h > 1 ? 's' : '');
    if ($diff->i > 0) return "Hace {$diff->i} min";
    return 'Ahora';
}
