<?php
require_once __DIR__ . '/includes/layout.php';

$user = requireLogin();
$pdo = db();

$q = trim((string)($_GET['q'] ?? ''));
$qDigits = cleanImei($q);
$ventasEncontradas = [];
$stockEncontrado = null;

if ($q !== '') {
    $params = [];
    $conds = ['v.codigo = ?', 'v.cliente_ci = ?', 'v.cliente_nombre LIKE ?'];
    $params[] = $q;
    $params[] = $q;
    $params[] = '%' . $q . '%';

    if ($qDigits !== '') {
        $conds[] = 'v.imei1 = ?';
        $conds[] = 'v.imei2 = ?';
        $conds[] = 'v.imei1 LIKE ?';
        $conds[] = 'v.imei2 LIKE ?';
        $conds[] = 'v.cliente_telefono LIKE ?';
        $params[] = $qDigits;
        $params[] = $qDigits;
        $params[] = '%' . $qDigits . '%';
        $params[] = '%' . $qDigits . '%';
        $params[] = '%' . $qDigits . '%';
    }

    $sql = "
        SELECT v.*, u.nombre AS vendedor_nombre
        FROM ventas v
        JOIN usuarios u ON u.id = v.vendedor_id
        WHERE " . implode(' OR ', $conds) . "
        ORDER BY v.id DESC
        LIMIT 15
    ";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $ventasEncontradas = $st->fetchAll();

    if ($qDigits !== '' && strlen($qDigits) >= 8) {
        $stStk = $pdo->prepare("
            SELECT i.*, m.marca, m.modelo, m.ram, m.almacenamiento, m.precio_venta
            FROM imeis i
            JOIN modelos m ON m.id = i.modelo_id
            WHERE (i.imei1 = ? OR i.imei2 = ?) AND i.estado = 'disponible'
            LIMIT 1
        ");
        $stStk->execute([$qDigits, $qDigits]);
        $stockEncontrado = $stStk->fetch();
    }
}

$hoyTs = strtotime(date('Y-m-d'));

renderHeader('Verificador de Garantía por IMEI', 'garantia');
?>

<div class="cs-page-header">
    <div>
        <h1 class="cs-page-title"><i class="fas fa-shield-halved text-primary me-2"></i>Verificador Rápido de Garantía</h1>
        <p class="cs-page-sub">Escanea o escribe el IMEI del celular (o código de venta / CI) para comprobar al instante su garantía.</p>
    </div>
</div>

<div class="cs-card mb-4">
    <form method="GET" id="garantiaForm" class="row g-2 align-items-center">
        <div class="col-12 col-md-9">
            <div class="input-group input-group-lg">
                <span class="input-group-text bg-light"><i class="fas fa-barcode text-primary"></i></span>
                <input type="text" name="q" id="inpGarantia" class="form-control mono" placeholder="Ingresa o escanea IMEI de 15 dígitos, N° V-00001, CI o cliente..." value="<?= e($q) ?>" autofocus>
                <button type="button" class="btn btn-outline-primary fw-bold" onclick="openImeiScanner('inpGarantia')">
                    <i class="fas fa-camera me-1"></i> Escanear
                </button>
            </div>
        </div>
        <div class="col-12 col-md-3 d-grid">
            <button type="submit" class="btn btn-gradient btn-lg">
                <i class="fas fa-magnifying-glass me-1"></i> Verificar
            </button>
        </div>
    </form>
</div>

<?php if ($q !== ''): ?>
    <?php if ($stockEncontrado): ?>
        <div class="cs-card mb-3 border-info" style="background:#F0F9FF;">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <span class="badge bg-info text-dark fw-bold mb-2"><i class="fas fa-box me-1" aria-hidden="true"></i>Equipo en inventario (no vendido aún)</span>
                    <h5 class="fw-bolder mb-1"><?= e($stockEncontrado['marca'] . ' ' . $stockEncontrado['modelo'] . ' (' . $stockEncontrado['ram'] . '/' . $stockEncontrado['almacenamiento'] . ')') ?></h5>
                    <div class="mono small">IMEI 1: <strong><?= e($stockEncontrado['imei1']) ?></strong> <?= $stockEncontrado['imei2'] ? '· IMEI 2: <strong>' . e($stockEncontrado['imei2']) . '</strong>' : '' ?></div>
                </div>
                <a href="vender.php?modelo_id=<?= (int)$stockEncontrado['modelo_id'] ?>" class="btn btn-gradient">
                    <i class="fas fa-bolt me-1"></i> Vender este equipo
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if (empty($ventasEncontradas) && !$stockEncontrado): ?>
        <div class="cs-card text-center py-5">
            <i class="fas fa-circle-xmark fa-3x text-danger mb-3"></i>
            <h5 class="fw-bold">No existe ninguna venta registrada para "<?= e($q) ?>"</h5>
            <p class="text-muted small mb-0">Este IMEI o código no fue vendido por la tienda.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($ventasEncontradas as $v):
        $anulada = ($v['estado'] === 'anulada');
        $tieneGar = !empty($v['garantia_hasta']);
        $expTs = $tieneGar ? strtotime($v['garantia_hasta']) : 0;
        $diasRestantes = $tieneGar ? (int)floor(($expTs - $hoyTs) / 86400) : -1;
        $vigente = !$anulada && $tieneGar && $diasRestantes >= 0;
    ?>
        <div class="cs-card mb-3" style="border-left: 6px solid <?= $anulada ? '#AD6C6D' : ($vigente ? '#718C7D' : '#A98559') ?>;">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <?php if ($anulada): ?>
                        <span class="badge bg-danger fs-6 px-3 py-2 rounded-pill"><i class="fas fa-ban me-1" aria-hidden="true"></i>Venta anulada</span>
                    <?php elseif ($vigente): ?>
                        <span class="badge bg-success fs-6 px-3 py-2 rounded-pill">
                            <i class="fas fa-circle-check me-1" aria-hidden="true"></i>Garantía vigente (<?= $diasRestantes === 0 ? 'Vence hoy' : 'Quedan ' . $diasRestantes . ' días' ?>)
                        </span>
                    <?php elseif ($tieneGar): ?>
                        <span class="badge bg-warning text-dark fs-6 px-3 py-2 rounded-pill">
                            <i class="fas fa-clock me-1" aria-hidden="true"></i>Garantía vencida (hace <?= abs($diasRestantes) ?> días)
                        </span>
                    <?php else: ?>
                        <span class="badge bg-secondary fs-6 px-3 py-2 rounded-pill">SIN GARANTÍA REGISTRADA</span>
                    <?php endif; ?>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-dark mono px-3 py-2"><?= e($v['codigo']) ?></span>
                    <a href="comprobante.php?id=<?= (int)$v['id'] ?>" class="btn btn-sm btn-outline-primary fw-bold rounded-3">
                        <i class="fas fa-print me-1"></i> Ver Comprobante
                    </a>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-12 col-md-5">
                    <div class="small text-muted">Equipo Vendido</div>
                    <h5 class="fw-bolder mb-1"><?= e($v['marca'] . ' ' . $v['modelo']) ?></h5>
                    <div class="small fw-semibold">
                        RAM: <?= e($v['ram']) ?> · Memoria: <?= e($v['almacenamiento']) ?> · <?= ucfirst(e($v['condicion'])) ?>
                    </div>
                    <div class="mt-2 p-2 rounded-3 bg-light border mono small">
                        <div><strong>IMEI 1:</strong> <?= e($v['imei1']) ?></div>
                        <?php if ($v['imei2']): ?><div><strong>IMEI 2:</strong> <?= e($v['imei2']) ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="small text-muted">Datos de Compra</div>
                    <div><strong>Cliente:</strong> <?= e($v['cliente_nombre'] ?: 'Mostrador') ?></div>
                    <?php if ($v['cliente_ci']): ?><div><strong>CI:</strong> <?= e($v['cliente_ci']) ?></div><?php endif; ?>
                    <?php if ($v['cliente_telefono']): ?><div><strong>Teléfono:</strong> <?= e($v['cliente_telefono']) ?></div><?php endif; ?>
                    <div><strong>Vendedor:</strong> <?= e($v['vendedor_nombre']) ?></div>
                </div>
                <div class="col-12 col-md-3">
                    <div class="small text-muted">Fechas e Importe</div>
                    <div><strong>Vendido:</strong> <?= date('d/m/Y H:i', strtotime($v['created_at'])) ?></div>
                    <?php if ($tieneGar): ?>
                        <div><strong>Garantía hasta:</strong> <?= date('d/m/Y', $expTs) ?></div>
                    <?php endif; ?>
                    <div class="mt-1"><strong>Total pagado:</strong> <span class="text-primary fw-bolder"><?= money($v['total']) ?></span></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<script>
window.onImeiScanned = function(imei, inputId) {
    if (inputId === 'inpGarantia') {
        document.getElementById('garantiaForm').submit();
    }
};
</script>

<?php renderFooter('garantia'); ?>
