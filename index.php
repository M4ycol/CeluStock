<?php
require_once __DIR__ . '/includes/layout.php';

$user = requireLogin();
$jefe = isJefe($user);
$pdo = db();
$hoy = date('Y-m-d');

// Estadísticas del día
if ($jefe) {
    $stmtHoy = $pdo->prepare("
        SELECT COUNT(*) AS cant,
               COALESCE(SUM(total), 0) AS ingresos,
               COALESCE(SUM(CASE WHEN metodo_pago = 'efectivo' THEN total ELSE 0 END), 0) AS efectivo,
               COALESCE(SUM((precio_final - costo) + (total_accesorios - costo_accesorios) - comision), 0) AS ganancia,
               COALESCE(SUM(comision), 0) AS comisiones
        FROM ventas
        WHERE DATE(created_at) = ? AND estado = 'vigente'
    ");
    $stmtHoy->execute([$hoy]);
} else {
    $stmtHoy = $pdo->prepare("
        SELECT COUNT(*) AS cant,
               COALESCE(SUM(total), 0) AS ingresos,
               COALESCE(SUM(CASE WHEN metodo_pago = 'efectivo' THEN total ELSE 0 END), 0) AS efectivo,
               COALESCE(SUM(comision), 0) AS comisiones
        FROM ventas
        WHERE DATE(created_at) = ? AND vendedor_id = ? AND estado = 'vigente'
    ");
    $stmtHoy->execute([$hoy, (int)$user['id']]);
}
$kpiHoy = $stmtHoy->fetch();

// Stock total de celulares disponibles
$stockResumen = $pdo->query("
    SELECT COALESCE(SUM(t.stock_total), 0) AS unidades,
           COALESCE(SUM(t.stock_total * t.precio_compra), 0) AS valor_costo,
           COUNT(*) AS modelos_activos
    FROM (
        SELECT m.id, m.precio_compra,
               (m.stock_libre + COALESCE(SUM(CASE WHEN i.estado = 'disponible' THEN 1 ELSE 0 END), 0)) AS stock_total
        FROM modelos m
        LEFT JOIN imeis i ON i.modelo_id = m.id
        WHERE m.activo = 1
        GROUP BY m.id, m.precio_compra, m.stock_libre
    ) t
")->fetch();

// Modelos con stock bajo
$alertasStock = $pdo->query("
    SELECT m.id, m.marca, m.modelo, m.ram, m.almacenamiento, m.condicion, m.precio_venta, m.stock_minimo,
           (m.stock_libre + COALESCE(SUM(CASE WHEN i.estado = 'disponible' THEN 1 ELSE 0 END), 0)) AS stock_total
    FROM modelos m
    LEFT JOIN imeis i ON i.modelo_id = m.id
    WHERE m.activo = 1
    GROUP BY m.id
    HAVING stock_total <= m.stock_minimo
    ORDER BY stock_total ASC, m.marca ASC
    LIMIT 8
")->fetchAll();

// Últimas ventas registradas
if ($jefe) {
    $stmtVentas = $pdo->query("
        SELECT v.*, u.nombre AS vendedor_nombre
        FROM ventas v
        JOIN usuarios u ON u.id = v.vendedor_id
        ORDER BY v.id DESC
        LIMIT 8
    ");
} else {
    $stmtVentas = $pdo->prepare("
        SELECT v.*, u.nombre AS vendedor_nombre
        FROM ventas v
        JOIN usuarios u ON u.id = v.vendedor_id
        WHERE v.vendedor_id = ?
        ORDER BY v.id DESC
        LIMIT 8
    ");
    $stmtVentas->execute([(int)$user['id']]);
}
$ultimasVentas = $stmtVentas->fetchAll();

renderHeader('Panel Principal', 'inicio');
?>

<div class="cs-page-header">
    <div>
        <h1 class="cs-page-title">Hola, <?= e($user['nombre']) ?> 👋</h1>
        <p class="cs-page-sub">
            <?= $jefe ? 'Resumen general de ventas, ganancias y control de inventario con IMEI.' : 'Consulta precios actualizados, stock disponible y registra tus ventas.' ?>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="vender.php" class="btn btn-gradient px-3 py-2">
            <i class="fas fa-bolt me-1"></i> Nueva Venta
        </a>
        <a href="catalogo.php" class="btn btn-outline-primary fw-bold rounded-3 px-3 py-2">
            <i class="fas fa-magnifying-glass me-1"></i> Ver Precios / Stock
        </a>
        <a href="garantia.php" class="btn btn-outline-secondary fw-bold rounded-3 px-3 py-2">
            <i class="fas fa-barcode me-1"></i> Consultar IMEI
        </a>
    </div>
</div>

<!-- Buscador rápido de modelos o IMEI -->
<div class="cs-card mb-4">
    <form action="catalogo.php" method="GET" class="row g-2 align-items-center">
        <div class="col-12 col-md-9">
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-primary"></i></span>
                <input type="text" name="q" class="form-control border-start-0" placeholder="Buscar precio o stock rápido por marca, modelo, RAM, memoria o IMEI (ej. Redmi Note 13 256GB)...">
            </div>
        </div>
        <div class="col-12 col-md-3 d-grid">
            <button type="submit" class="btn btn-primary fw-bold rounded-3">
                Consultar Catálogo
            </button>
        </div>
    </form>
</div>

<!-- KPIs -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="cs-kpi">
            <div class="cs-kpi-icon kpi-blue"><i class="fas fa-bag-shopping"></i></div>
            <div>
                <div class="cs-kpi-label"><?= $jefe ? 'Ventas de Hoy' : 'Mis Ventas de Hoy' ?></div>
                <div class="cs-kpi-val"><?= money($kpiHoy['ingresos']) ?></div>
                <small class="text-muted"><?= (int)$kpiHoy['cant'] ?> equipo(s) vendido(s)</small>
            </div>
        </div>
    </div>

    <?php if ($jefe): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="cs-kpi">
                <div class="cs-kpi-icon kpi-emerald"><i class="fas fa-sack-dollar"></i></div>
                <div>
                    <div class="cs-kpi-label">Ganancia Neta Hoy</div>
                    <div class="cs-kpi-val text-success"><?= money($kpiHoy['ganancia']) ?></div>
                    <small class="text-muted">Comisiones: <?= money($kpiHoy['comisiones']) ?></small>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="cs-kpi">
                <div class="cs-kpi-icon kpi-emerald"><i class="fas fa-money-bill-wave"></i></div>
                <div>
                    <div class="cs-kpi-label">Efectivo a Entregar Hoy</div>
                    <div class="cs-kpi-val"><?= money($kpiHoy['efectivo']) ?></div>
                    <small class="text-success fw-semibold">Mi comisión hoy: <?= money($kpiHoy['comisiones']) ?></small>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="cs-kpi">
            <div class="cs-kpi-icon kpi-indigo"><i class="fas fa-boxes-stacked"></i></div>
            <div>
                <div class="cs-kpi-label">Equipos Disponibles</div>
                <div class="cs-kpi-val"><?= (int)$stockResumen['unidades'] ?> uds.</div>
                <small class="text-muted">
                    <?= $jefe ? 'Costo inv.: ' . money($stockResumen['valor_costo']) : (int)$stockResumen['modelos_activos'] . ' modelos en catálogo' ?>
                </small>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="cs-kpi">
            <div class="cs-kpi-icon <?= count($alertasStock) > 0 ? 'kpi-amber' : 'kpi-emerald' ?>">
                <i class="fas fa-bell"></i>
            </div>
            <div>
                <div class="cs-kpi-label">Alertas de Stock Bajo</div>
                <div class="cs-kpi-val"><?= count($alertasStock) ?> modelo(s)</div>
                <small class="text-muted">
                    <a href="catalogo.php?stock=bajo" class="text-decoration-none fw-semibold">Revisar reposición →</a>
                </small>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Últimas Ventas -->
    <div class="col-12 col-lg-8">
        <div class="cs-card h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h5 class="fw-bold mb-0"><i class="fas fa-receipt text-primary me-2"></i>Últimas Ventas</h5>
                <a href="ventas.php" class="btn btn-sm btn-outline-primary rounded-pill fw-bold">Ver todas / Caja</a>
            </div>
            <?php if (empty($ultimasVentas)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-mobile-retro fa-2x mb-2 opacity-50"></i>
                    <p class="mb-2">Aún no hay ventas registradas.</p>
                    <a href="vender.php" class="btn btn-sm btn-gradient px-3">Registrar primera venta</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr class="small text-uppercase text-muted">
                                <th>Equipo / Specs</th>
                                <th>IMEI 1</th>
                                <?php if ($jefe): ?><th>Vendedor</th><?php endif; ?>
                                <th>Pago</th>
                                <th class="text-end">Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ultimasVentas as $v): ?>
                                <tr class="<?= $v['estado'] === 'anulada' ? 'opacity-50 text-decoration-line-through' : '' ?>">
                                    <td>
                                        <div class="fw-bold"><?= e($v['marca'] . ' ' . $v['modelo']) ?></div>
                                        <small class="text-muted"><?= e($v['ram'] . ' / ' . $v['almacenamiento']) ?></small>
                                    </td>
                                    <td><span class="mono small fw-semibold"><?= e($v['imei1']) ?></span></td>
                                    <?php if ($jefe): ?>
                                        <td><small class="fw-semibold"><?= e($v['vendedor_nombre']) ?></small></td>
                                    <?php endif; ?>
                                    <td>
                                        <span class="badge badge-soft-blue rounded-pill text-uppercase" style="font-size:0.68rem;">
                                            <?= e($v['metodo_pago']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold"><?= money($v['total']) ?></td>
                                    <td class="text-end">
                                        <a href="comprobante.php?id=<?= (int)$v['id'] ?>" class="btn btn-sm btn-light border rounded-3" title="Ver comprobante y garantía">
                                            <i class="fas fa-print"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Alertas de Stock Bajo -->
    <div class="col-12 col-lg-4">
        <div class="cs-card h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h5 class="fw-bold mb-0"><i class="fas fa-triangle-exclamation text-warning me-2"></i>Stock Bajo</h5>
                <?php if ($jefe): ?>
                    <a href="catalogo.php" class="btn btn-sm btn-outline-secondary rounded-pill fw-bold">+ Cargar</a>
                <?php endif; ?>
            </div>
            <?php if (empty($alertasStock)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-circle-check fa-2x text-success mb-2"></i>
                    <p class="mb-0 small">Todos los modelos tienen buen nivel de stock.</p>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($alertasStock as $al): ?>
                        <div class="p-2 px-3 rounded-3 border d-flex align-items-center justify-content-between" style="background:#FFFBEB;border-color:#FDE68A !important;">
                            <div>
                                <div class="fw-bold small"><?= e($al['marca'] . ' ' . $al['modelo']) ?></div>
                                <div class="text-muted" style="font-size:0.75rem;">
                                    <?= e($al['ram'] . ' · ' . $al['almacenamiento']) ?> — <?= money($al['precio_venta']) ?>
                                </div>
                            </div>
                            <span class="badge <?= (int)$al['stock_total'] === 0 ? 'bg-danger' : 'bg-warning text-dark' ?> rounded-pill">
                                <?= (int)$al['stock_total'] === 0 ? 'Agotado' : (int)$al['stock_total'] . ' ud.' ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php renderFooter('inicio'); ?>
