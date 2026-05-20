<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$user = currentUser(); $hotelId = $user['hotel_id'];

// KPIs
$totalRooms = db()->prepare('SELECT COUNT(*) FROM rooms WHERE hotel_id = ?'); $totalRooms->execute([$hotelId]); $totalRooms = $totalRooms->fetchColumn();
$occupiedRooms = db()->prepare('SELECT COUNT(*) FROM rooms WHERE hotel_id = ? AND status = "occupied"'); $occupiedRooms->execute([$hotelId]); $occupiedRooms = $occupiedRooms->fetchColumn();
$occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 1) : 0;

$monthRevenue = db()->prepare('SELECT COALESCE(SUM(total_price),0) FROM reservations WHERE hotel_id = ? AND status IN ("confirmed","checked_in","checked_out") AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())');
$monthRevenue->execute([$hotelId]); $monthRevenue = $monthRevenue->fetchColumn();

$folioRevenue = db()->prepare('SELECT COALESCE(SUM(total),0) FROM folio_charges WHERE hotel_id = ? AND status = "active" AND MONTH(created_at) = MONTH(NOW())');
$folioRevenue->execute([$hotelId]); $folioRevenue = $folioRevenue->fetchColumn();

$totalGuestsMonth = db()->prepare('SELECT COUNT(*) FROM reservations WHERE hotel_id = ? AND status IN ("checked_in","checked_out") AND MONTH(check_in) = MONTH(NOW())');
$totalGuestsMonth->execute([$hotelId]); $totalGuestsMonth = $totalGuestsMonth->fetchColumn();

$adr = $occupiedRooms > 0 ? $monthRevenue / max($occupiedRooms, 1) : 0;
$revpar = $totalRooms > 0 ? $monthRevenue / $totalRooms : 0;

// Monthly revenue data (last 6 months)
$monthlyData = db()->prepare('SELECT DATE_FORMAT(created_at, "%Y-%m") AS month, SUM(total_price) AS revenue, COUNT(*) AS bookings FROM reservations WHERE hotel_id = ? AND status IN ("confirmed","checked_in","checked_out") AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY month ORDER BY month');
$monthlyData->execute([$hotelId]); $monthlyData = $monthlyData->fetchAll();

// Source distribution
$sourceData = db()->prepare('SELECT source, COUNT(*) AS count FROM reservations WHERE hotel_id = ? GROUP BY source');
$sourceData->execute([$hotelId]); $sourceData = $sourceData->fetchAll();

// Top guests
$topGuests = db()->prepare('SELECT g.name, g.vip, COUNT(r.id) AS stays, SUM(r.total_price) AS total_spent FROM guests g JOIN reservations r ON g.id = r.guest_id WHERE g.hotel_id = ? GROUP BY g.id ORDER BY total_spent DESC LIMIT 5');
$topGuests->execute([$hotelId]); $topGuests = $topGuests->fetchAll();

// Survey avg
$surveyAvg = db()->prepare('SELECT AVG(overall_rating) AS avg_rating, COUNT(*) AS total FROM guest_surveys WHERE hotel_id = ?');
$surveyAvg->execute([$hotelId]); $surveyAvg = $surveyAvg->fetch();

$months_labels = []; $revenue_values = []; $booking_values = [];
foreach ($monthlyData as $md) {
    $months_labels[] = date('M Y', strtotime($md['month'].'-01'));
    $revenue_values[] = (float)$md['revenue'];
    $booking_values[] = (int)$md['bookings'];
}

$currentPage = 'reports';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes — Vantara</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
</head>
<body>
<div class="dashboard-layout">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <main class="main-content">
        <?php include __DIR__ . '/topbar.php'; ?>
        <div class="content-area">
            <div class="page-header">
                <div><h1>📊 Reportes & Analíticas</h1><p>Métricas clave de rendimiento del hotel</p></div>
            </div>

            <!-- KPI Cards -->
            <div class="kpi-grid">
                <div class="glass-card kpi-card"><div class="kpi-value" style="color:var(--primary-400);"><?= $occupancyRate ?>%</div><div class="kpi-label">Tasa de Ocupación</div></div>
                <div class="glass-card kpi-card"><div class="kpi-value" style="color:var(--emerald-400);"><?= formatMoney($monthRevenue) ?></div><div class="kpi-label">Ingresos del Mes (Hab.)</div></div>
                <div class="glass-card kpi-card"><div class="kpi-value" style="color:var(--accent-400);"><?= formatMoney($folioRevenue) ?></div><div class="kpi-label">Ingresos POS del Mes</div></div>
                <div class="glass-card kpi-card"><div class="kpi-value"><?= formatMoney($revpar) ?></div><div class="kpi-label">RevPAR</div></div>
                <div class="glass-card kpi-card"><div class="kpi-value"><?= formatMoney($adr) ?></div><div class="kpi-label">ADR (Tarifa Promedio)</div></div>
                <div class="glass-card kpi-card"><div class="kpi-value"><?= $surveyAvg['avg_rating'] ? number_format($surveyAvg['avg_rating'],1) . ' ⭐' : 'N/A' ?></div><div class="kpi-label">Satisfacción (<?= $surveyAvg['total'] ?? 0 ?> encuestas)</div></div>
            </div>

            <div class="dashboard-grid">
                <!-- Revenue Chart -->
                <div class="card" style="grid-column:span 2;">
                    <div class="card-header"><h3 class="card-title">📈 Ingresos Mensuales</h3></div>
                    <div class="chart-container"><canvas id="revenueChart" height="80"></canvas></div>
                </div>

                <!-- Source Distribution -->
                <div class="card">
                    <div class="card-header"><h3 class="card-title">📡 Fuentes de Reserva</h3></div>
                    <div class="chart-container" style="max-width:280px;margin:0 auto;"><canvas id="sourceChart"></canvas></div>
                </div>

                <!-- Top Guests -->
                <div class="card">
                    <div class="card-header"><h3 class="card-title">🏆 Top Huéspedes</h3></div>
                    <?php foreach ($topGuests as $i => $tg): ?>
                    <div class="request-item">
                        <div class="request-icon" style="font-size:1.2rem;width:30px;"><?= $i + 1 ?></div>
                        <div class="request-info">
                            <div class="request-title"><?= sanitize($tg['name']) ?> <?= $tg['vip'] ? '<span class="vip-badge">VIP</span>' : '' ?></div>
                            <div class="request-desc"><?= $tg['stays'] ?> estadías</div>
                        </div>
                        <div class="font-semibold" style="color:var(--emerald-400);"><?= formatMoney($tg['total_spent']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>
</div>
<script>
const chartColors = {
    violet:'rgba(139,92,246,0.8)', violetBg:'rgba(139,92,246,0.15)',
    emerald:'rgba(16,185,129,0.8)', emeraldBg:'rgba(16,185,129,0.15)',
};
Chart.defaults.color = '#94a3b8';
Chart.defaults.borderColor = 'rgba(255,255,255,0.06)';

new Chart(document.getElementById('revenueChart'), {
    type:'bar', data:{
        labels:<?= json_encode($months_labels) ?>,
        datasets:[{label:'Ingresos',data:<?= json_encode($revenue_values) ?>,backgroundColor:chartColors.violetBg,borderColor:chartColors.violet,borderWidth:2,borderRadius:8,barPercentage:.6}]
    },options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{callback:v=>'$'+v.toLocaleString()}}}}
});

const srcLabels=<?= json_encode(array_column($sourceData,'source')) ?>;
const srcValues=<?= json_encode(array_map('intval',array_column($sourceData,'count'))) ?>;
new Chart(document.getElementById('sourceChart'), {
    type:'doughnut', data:{labels:srcLabels,datasets:[{data:srcValues,backgroundColor:['rgba(139,92,246,.7)','rgba(16,185,129,.7)','rgba(59,130,246,.7)','rgba(245,158,11,.7)','rgba(239,68,68,.7)'],borderWidth:0}]},
    options:{responsive:true,plugins:{legend:{position:'bottom',labels:{padding:12,font:{size:11}}}}}
});
</script>
</body></html>
