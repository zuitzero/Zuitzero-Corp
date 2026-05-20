<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$user = currentUser(); $hotelId = $user['hotel_id'];

// Get active reservations with folio totals
$resStmt = db()->prepare('SELECT r.*, g.name AS guest_name, rm.room_number, rt.name AS type_name, COALESCE((SELECT SUM(total) FROM folio_charges WHERE reservation_id = r.id AND status = "active"),0) AS folio_total FROM reservations r JOIN guests g ON r.guest_id = g.id JOIN room_types rt ON r.room_type_id = rt.id LEFT JOIN rooms rm ON r.room_id = rm.id WHERE r.hotel_id = ? AND r.status IN ("checked_in","confirmed") ORDER BY r.check_in');
$resStmt->execute([$hotelId]); $reservations = $resStmt->fetchAll();

$selectedRes = $_GET['res'] ?? ($reservations[0]['id'] ?? null);
$charges = []; $resFolio = null;
if ($selectedRes) {
    $chStmt = db()->prepare('SELECT fc.*, pp.name AS product_name FROM folio_charges fc LEFT JOIN pos_products pp ON fc.product_id = pp.id WHERE fc.reservation_id = ? AND fc.status = "active" ORDER BY fc.created_at DESC');
    $chStmt->execute([$selectedRes]); $charges = $chStmt->fetchAll();
    foreach ($reservations as $r) { if ($r['id'] == $selectedRes) { $resFolio = $r; break; } }
}

$products = db()->prepare('SELECT * FROM pos_products WHERE hotel_id = ? AND is_active = 1 ORDER BY category, name');
$products->execute([$hotelId]); $products = $products->fetchAll();

$subtotal = array_sum(array_column($charges, 'total'));
$tax = $subtotal * 0.16;
$grandTotal = $subtotal + $tax;
$currentPage = 'billing';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facturación — Vantara</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-layout">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <main class="main-content">
        <?php include __DIR__ . '/topbar.php'; ?>
        <div class="content-area">
            <div class="page-header">
                <div><h1>💰 Facturación & POS</h1><p>Folios de cargos por reservación activa</p></div>
            </div>

            <div class="dashboard-grid">
                <!-- Reservation List -->
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Reservaciones Activas</h3></div>
                    <?php foreach ($reservations as $r): ?>
                    <a href="?res=<?= $r['id'] ?>" style="text-decoration:none;">
                        <div class="request-item" style="<?= $r['id'] == $selectedRes ? 'background:rgba(139,92,246,.06);border-radius:var(--radius-md);padding:12px;' : '' ?>">
                            <div class="request-icon">🏨</div>
                            <div class="request-info">
                                <div class="request-title"><?= sanitize($r['guest_name']) ?></div>
                                <div class="request-desc"><?= $r['room_number'] ? 'Hab. '.$r['room_number'] : '' ?> · <?= $r['confirmation_code'] ?></div>
                            </div>
                            <div class="text-sm font-semibold" style="color:var(--emerald-400);"><?= formatMoney($r['folio_total']) ?></div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                    <?php if (empty($reservations)): ?>
                        <div class="empty-state" style="padding:30px;"><div class="empty-icon">📋</div><h3>Sin reservaciones activas</h3></div>
                    <?php endif; ?>
                </div>

                <!-- Folio Detail -->
                <div class="card" style="grid-column:span 1;">
                    <?php if ($resFolio): ?>
                    <div class="card-header">
                        <h3 class="card-title">Folio: <?= $resFolio['confirmation_code'] ?></h3>
                        <button class="btn btn-sm btn-primary" onclick="openModal('addChargeModal')">+ Agregar Cargo</button>
                    </div>

                    <div class="table-container" style="border:none;margin-bottom:16px;">
                        <table class="table" style="min-width:auto;">
                            <thead><tr><th>Concepto</th><th>Cant.</th><th>Precio U.</th><th>Total</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($charges as $ch): ?>
                                <tr>
                                    <td><div class="cell-main"><?= sanitize($ch['description']) ?></div><div class="cell-sub"><?= ucfirst($ch['category'] ?? '') ?></div></td>
                                    <td><?= $ch['quantity'] ?></td>
                                    <td><?= formatMoney($ch['unit_price']) ?></td>
                                    <td class="font-semibold"><?= formatMoney($ch['total']) ?></td>
                                    <td><button class="btn btn-ghost btn-sm" onclick="voidCharge(<?= $ch['id'] ?>)" style="color:var(--danger);">✕</button></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($charges)): ?>
                                <tr><td colspan="5" class="text-center text-muted" style="padding:30px;">Sin cargos</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Totals -->
                    <div style="border-top:1px solid var(--border-color);padding-top:16px;">
                        <div class="flex justify-between mb-2"><span class="text-muted">Subtotal</span><span class="font-semibold"><?= formatMoney($subtotal) ?></span></div>
                        <div class="flex justify-between mb-2"><span class="text-muted">IVA (16%)</span><span class="font-semibold"><?= formatMoney($tax) ?></span></div>
                        <div class="flex justify-between mb-2"><span class="text-muted">Habitación</span><span class="font-semibold"><?= formatMoney($resFolio['total_price'] ?? 0) ?></span></div>
                        <div class="flex justify-between" style="border-top:2px solid var(--primary-500);padding-top:12px;margin-top:8px;">
                            <span class="font-bold text-lg">TOTAL</span>
                            <span class="font-bold text-lg" style="color:var(--primary-400);"><?= formatMoney($grandTotal + ($resFolio['total_price'] ?? 0)) ?></span>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="empty-state"><div class="empty-icon">💰</div><h3>Selecciona una reservación</h3><p>Elige una reservación activa para ver su folio de cargos.</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<?php if ($selectedRes): ?>
<div class="modal-overlay" id="addChargeModal">
    <div class="modal">
        <div class="modal-header"><h3>+ Agregar Cargo</h3><button class="btn btn-ghost btn-icon sm" onclick="closeModal('addChargeModal')">✕</button></div>
        <div class="modal-body">
            <form id="addChargeForm">
                <div class="form-group"><label class="form-label">Producto / Servicio</label>
                    <select name="product_id" class="form-control" id="productSelect" onchange="fillProduct(this)">
                        <option value="">— Cargo manual —</option>
                        <?php $cats = []; foreach ($products as $p) { $cats[$p['category']][] = $p; }
                        foreach ($cats as $cat => $items): ?>
                            <optgroup label="<?= ucfirst($cat) ?>">
                                <?php foreach ($items as $p): ?>
                                    <option value="<?= $p['id'] ?>" data-price="<?= $p['price'] ?>" data-name="<?= sanitize($p['name']) ?>"><?= sanitize($p['name']) ?> — <?= formatMoney($p['price']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Descripción</label><input type="text" name="description" id="chargeDesc" class="form-control" required></div>
                <div class="flex gap-3">
                    <div class="form-group flex-1"><label class="form-label">Cantidad</label><input type="number" name="quantity" class="form-control" value="1" min="1" id="chargeQty" oninput="calcTotal()"></div>
                    <div class="form-group flex-1"><label class="form-label">Precio Unitario</label><input type="number" name="unit_price" class="form-control" step="0.01" id="chargePrice" oninput="calcTotal()"></div>
                </div>
                <div class="form-group"><label class="form-label">Categoría</label>
                    <select name="category" class="form-control"><option value="restaurant">Restaurante</option><option value="bar">Bar</option><option value="spa">Spa</option><option value="minibar">Minibar</option><option value="laundry">Lavandería</option><option value="room_service">Room Service</option><option value="other">Otro</option></select>
                </div>
                <div class="alert alert-info" id="chargeTotal" style="display:none;">Total: $0.00</div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('addChargeModal')">Cancelar</button>
            <button class="btn btn-primary" onclick="submitCharge()">Agregar</button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function openModal(id){document.getElementById(id).classList.add('active')}
function closeModal(id){document.getElementById(id).classList.remove('active')}
function fillProduct(sel){
    const opt=sel.selectedOptions[0];
    if(opt.dataset.price){document.getElementById('chargeDesc').value=opt.dataset.name;document.getElementById('chargePrice').value=opt.dataset.price;calcTotal();}
}
function calcTotal(){
    const q=parseFloat(document.getElementById('chargeQty').value)||0;
    const p=parseFloat(document.getElementById('chargePrice').value)||0;
    const el=document.getElementById('chargeTotal'); el.style.display='flex'; el.textContent='Total: $'+(q*p).toFixed(2)+' MXN';
}
function submitCharge(){
    const data=Object.fromEntries(new FormData(document.getElementById('addChargeForm')));
    data.action='add_charge'; data.reservation_id=<?= $selectedRes ?>;
    fetch('<?= BASE_URL ?>/api/billing.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)}).then(r=>r.json()).then(d=>{if(d.success)location.reload();else alert(d.error||'Error')});
}
function voidCharge(id){
    if(!confirm('¿Anular este cargo?'))return;
    fetch('<?= BASE_URL ?>/api/billing.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'void',id})}).then(r=>r.json()).then(d=>{if(d.success)location.reload()});
}
</script>
</body></html>
