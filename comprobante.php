<?php
require_once __DIR__ . '/includes/layout.php';

$user = requireLogin();
$jefe = isJefe($user);
$pdo = db();
$cfg = getConfig();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT v.*, u.nombre AS vendedor_nombre
    FROM ventas v
    JOIN usuarios u ON u.id = v.vendedor_id
    WHERE v.id = ?
    LIMIT 1
");
$stmt->execute([$id]);
$venta = $stmt->fetch();

if (!$venta) {
    setFlash('warning', 'No se encontró el comprobante solicitado.');
    header('Location: ventas.php');
    exit;
}

$stAcc = $pdo->prepare('SELECT * FROM venta_accesorios WHERE venta_id = ?');
$stAcc->execute([$id]);
$accesorios = $stAcc->fetchAll();

// Preparar enlace directo de WhatsApp con detalle del equipo, IMEIs y garantía
$tienda = $cfg['nombre_tienda'] ?: 'CeluStock';
$msgWa = "📱 *COMPROBANTE Y GARANTÍA - {$tienda}*\n"
    . "N° Operación: *{$venta['codigo']}*\n"
    . "Fecha: " . date('d/m/Y H:i', strtotime($venta['created_at'])) . "\n"
    . "Cliente: " . ($venta['cliente_nombre'] ?: 'Mostrador') . "\n\n"
    . "*DETALLE DEL EQUIPO:*\n"
    . "• Modelo: *{$venta['marca']} {$venta['modelo']}*\n"
    . "• Memoria / RAM: *{$venta['ram']} / {$venta['almacenamiento']}* (" . ucfirst($venta['condicion']) . ")" . (!empty($venta['color']) ? " · Color: *{$venta['color']}*" : "") . "\n"
    . "• IMEI 1: `{$venta['imei1']}`\n"
    . ($venta['imei2'] ? "• IMEI 2: `{$venta['imei2']}`\n" : '')
    . "• Precio equipo: " . money($venta['precio_final']) . "\n";

if (!empty($accesorios)) {
    $msgWa .= "\n*ACCESORIOS:*\n";
    foreach ($accesorios as $ac) {
        $msgWa .= "• {$ac['cantidad']}x {$ac['nombre']} (" . money($ac['cantidad'] * $ac['precio_unit']) . ")\n";
    }
}

$msgWa .= "\n💰 *TOTAL PAGADO:* " . money($venta['total']) . " (" . strtoupper($venta['metodo_pago']) . ")\n";
if ($venta['garantia_hasta']) {
    $msgWa .= "🛡️ *Garantía vigente hasta:* " . date('d/m/Y', strtotime($venta['garantia_hasta'])) . " ({$venta['garantia_dias']} días)\n";
}
$msgWa .= "\nGracias por su compra en *{$tienda}*.";

$telClean = preg_replace('/\D+/', '', (string)$venta['cliente_telefono']);
$codPais = preg_replace('/\D+/', '', (string)($cfg['codigo_pais'] ?: '591'));
if ($telClean !== '' && strlen($telClean) === 8) {
    $telClean = $codPais . $telClean;
}
$waUrl = 'https://wa.me/' . $telClean . '?text=' . rawurlencode($msgWa);

renderHeader('Comprobante ' . $venta['codigo'], 'ventas');
?>

<style>
.receipt-wrapper {
    max-width: 680px;
    margin: 0 auto;
    background: #FFFFFF;
    border-radius: 18px;
    border: 1px solid #E2E8F0;
    padding: 32px;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.07);
}
.receipt-wrapper.ticket-80mm {
    max-width: 330px;
    padding: 18px 14px;
    font-size: 0.84rem;
    border-radius: 6px;
}
.imei-box {
    background: #F8FAFC;
    border: 1.5px dashed #4F46E5;
    border-radius: 12px;
    padding: 12px 16px;
}
@media print {
    .receipt-wrapper {
        box-shadow: none !important;
        border: none !important;
        margin: 0 auto !important;
    }
}
</style>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 no-print" style="max-width:680px;margin:0 auto;">
    <div class="d-flex gap-2">
        <a href="vender.php" class="btn btn-outline-primary fw-bold rounded-3">
            <i class="fas fa-plus me-1"></i> Nueva Venta
        </a>
        <a href="ventas.php" class="btn btn-light border fw-bold rounded-3">
            Historial / Caja
        </a>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-light border fw-semibold rounded-3" onclick="toggleTicketMode()">
            <i class="fas fa-receipt me-1"></i> Formato Ticket / Hoja
        </button>
        <a href="<?= e($waUrl) ?>" target="_blank" class="btn btn-success fw-bold rounded-3">
            <i class="fab fa-whatsapp me-1"></i> Enviar por WhatsApp
        </a>
        <button type="button" class="btn btn-primary fw-bold rounded-3" onclick="window.print()">
            <i class="fas fa-print me-1"></i> Imprimir
        </button>
    </div>
</div>

<div class="receipt-wrapper" id="receiptBox">
    <?php if ($venta['estado'] === 'anulada'): ?>
        <div class="alert alert-danger text-center fw-bold py-2 mb-3">
            VENTA ANULADA — <?= e($venta['motivo_anulacion'] ?: 'Sin motivo especificado') ?>
        </div>
    <?php endif; ?>

    <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-3 flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <img src="assets/img/logo-modern.svg" alt="Logo" style="width:52px;height:52px;border-radius:13px;">
            <div>
                <h4 class="fw-bolder mb-0"><?= e($tienda) ?></h4>
                <?php if ($cfg['direccion']): ?><div class="small text-muted"><?= e($cfg['direccion']) ?></div><?php endif; ?>
                <?php if ($cfg['telefono']): ?><div class="small text-muted">Tel: <?= e($cfg['telefono']) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="text-end">
            <div class="badge bg-dark fs-6 px-3 py-2 rounded-3 mono"><?= e($venta['codigo']) ?></div>
            <div class="small text-muted mt-1"><?= date('d/m/Y H:i', strtotime($venta['created_at'])) ?></div>
        </div>
    </div>

    <div class="row g-2 small mb-3">
        <div class="col-12 col-sm-6">
            <div><span class="text-muted">Cliente:</span> <strong><?= e($venta['cliente_nombre'] ?: 'Cliente Mostrador') ?></strong></div>
            <?php if ($venta['cliente_ci']): ?><div><span class="text-muted">CI / NIT:</span> <?= e($venta['cliente_ci']) ?></div><?php endif; ?>
            <?php if ($venta['cliente_telefono']): ?><div><span class="text-muted">Teléfono:</span> <?= e($venta['cliente_telefono']) ?></div><?php endif; ?>
        </div>
        <div class="col-12 col-sm-6 text-sm-end">
            <div><span class="text-muted">Atendido por:</span> <strong><?= e($venta['vendedor_nombre']) ?></strong></div>
            <div><span class="text-muted">Método de pago:</span> <strong class="text-uppercase"><?= e($venta['metodo_pago']) ?></strong></div>
        </div>
    </div>

    <!-- Detalle principal del Celular e IMEIs -->
    <div class="imei-box mb-3">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div>
                <div class="small text-uppercase text-primary fw-bold">Equipo Entregado</div>
                <h5 class="fw-bolder mb-1"><?= e($venta['marca'] . ' ' . $venta['modelo']) ?></h5>
                <div class="small fw-semibold text-dark">
                    RAM: <strong><?= e($venta['ram']) ?></strong> · Memoria: <strong><?= e($venta['almacenamiento']) ?></strong> · Condición: <strong class="text-uppercase"><?= e($venta['condicion']) ?></strong>
                    <?php if (!empty($venta['color'])): ?> · Color: <strong><?= e($venta['color']) ?></strong><?php endif; ?>
                </div>
            </div>
            <div class="fs-5 fw-bolder text-dark"><?= money($venta['precio_final']) ?></div>
        </div>
        <hr class="my-2">
        <div class="row g-2 small">
            <div class="col-12 col-sm-6">
                <span class="text-muted fw-semibold">IMEI 1:</span>
                <span class="mono fw-bolder fs-6 ms-1"><?= e($venta['imei1']) ?></span>
            </div>
            <?php if ($venta['imei2']): ?>
                <div class="col-12 col-sm-6">
                    <span class="text-muted fw-semibold">IMEI 2:</span>
                    <span class="mono fw-bolder fs-6 ms-1"><?= e($venta['imei2']) ?></span>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($accesorios)): ?>
        <div class="mb-3">
            <div class="small fw-bold text-uppercase text-muted mb-1">Accesorios Incluidos</div>
            <table class="table table-sm mb-0">
                <tbody>
                    <?php foreach ($accesorios as $ac): ?>
                        <tr>
                            <td><?= (int)$ac['cantidad'] ?>x <?= e($ac['nombre']) ?></td>
                            <td class="text-end text-muted"><?= money($ac['precio_unit']) ?> c/u</td>
                            <td class="text-end fw-semibold"><?= money($ac['cantidad'] * $ac['precio_unit']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center p-3 rounded-3 mb-3" style="background:#F1F5F9;">
        <span class="fw-bold">TOTAL PAGADO</span>
        <span class="fs-4 fw-bolder text-success"><?= money($venta['total']) ?></span>
    </div>

    <!-- Certificado de Garantía -->
    <div class="p-3 rounded-3 border small" style="background:#FFFBEB;border-color:#FDE68A !important;">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
            <strong class="text-dark"><i class="fas fa-shield-halved text-warning me-1"></i>CERTIFICADO DE GARANTÍA</strong>
            <?php if ($venta['garantia_hasta']): ?>
                <span class="badge bg-success">
                    Válida hasta el <?= date('d/m/Y', strtotime($venta['garantia_hasta'])) ?> (<?= (int)$venta['garantia_dias'] ?> días)
                </span>
            <?php else: ?>
                <span class="badge bg-secondary">Sin cobertura de garantía adicional</span>
            <?php endif; ?>
        </div>
        <p class="mb-0 text-muted" style="font-size:0.76rem;line-height:1.4;">
            <?= e($cfg['texto_garantia']) ?>
        </p>
    </div>

    <?php if ($venta['notas']): ?>
        <div class="small text-muted mt-2"><strong>Observaciones:</strong> <?= e($venta['notas']) ?></div>
    <?php endif; ?>

    <div class="row mt-4 pt-3 text-center small text-muted">
        <div class="col-6">
            <div style="border-top:1px solid #CBD5E1;max-width:180px;margin:24px auto 4px;"></div>
            Entregué Conforme (<?= e($tienda) ?>)
        </div>
        <div class="col-6">
            <div style="border-top:1px solid #CBD5E1;max-width:180px;margin:24px auto 4px;"></div>
            Recibí Conforme (Cliente)
        </div>
    </div>
</div>

<script>
function toggleTicketMode() {
    document.getElementById('receiptBox').classList.toggle('ticket-80mm');
}
</script>

<?php renderFooter('ventas'); ?>
