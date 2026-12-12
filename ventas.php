<?php
require_once __DIR__ . '/includes/layout.php';

$user = requireLogin();
$jefe = isJefe($user);
$pdo = db();

// Anulación de venta (Solo Jefe)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'anular_venta') {
    requireJefe();
    verifyCsrf();

    $ventaId = (int)($_POST['venta_id'] ?? 0);
    $motivo = trim((string)($_POST['motivo'] ?? 'Anulación administrativa'));

    $pdo->beginTransaction();
    try {
        $stV = $pdo->prepare("SELECT * FROM ventas WHERE id = ? AND estado = 'vigente' FOR UPDATE");
        $stV->execute([$ventaId]);
        $v = $stV->fetch();
        if (!$v) {
            throw new RuntimeException('La venta no existe o ya fue anulada.');
        }

        // Restaurar IMEI o Stock Libre según origen
        $stIm = $pdo->prepare('SELECT * FROM imeis WHERE id = ? FOR UPDATE');
        $stIm->execute([(int)$v['imei_id']]);
        $im = $stIm->fetch();

        if ($im) {
            if ($im['origen'] === 'registrado') {
                $pdo->prepare("UPDATE imeis SET estado = 'disponible', venta_id = NULL WHERE id = ?")
                    ->execute([(int)$im['id']]);
            } else {
                // Fue cargado al vuelo desde stock libre: liberar el IMEI y devolver +1 a su color en stock_libre
                $colRestaurar = trim((string)($v['color'] ?? $im['color'] ?? ''));
                $pdo->prepare('DELETE FROM imeis WHERE id = ?')->execute([(int)$im['id']]);
                if ($colRestaurar !== '') {
                    $pdo->prepare('INSERT INTO modelo_colores (modelo_id, nombre, hex, stock_libre) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE stock_libre = stock_libre + 1')
                        ->execute([(int)$v['modelo_id'], $colRestaurar, guessColorHex($colRestaurar)]);
                    syncModeloStockLibre($pdo, (int)$v['modelo_id']);
                } else {
                    $pdo->prepare('UPDATE modelos SET stock_libre = stock_libre + 1 WHERE id = ?')
                        ->execute([(int)$v['modelo_id']]);
                }
            }
        } else {
            $pdo->prepare('UPDATE modelos SET stock_libre = stock_libre + 1 WHERE id = ?')
                ->execute([(int)$v['modelo_id']]);
        }

        $pdo->prepare("INSERT INTO movimientos_stock (modelo_id, tipo, cantidad, detalle, usuario_id) VALUES (?, 'anulacion', 1, ?, ?)")
            ->execute([(int)$v['modelo_id'], "Anulación {$v['codigo']}: $motivo", (int)$user['id']]);

        // Restaurar stock de accesorios incluidos
        $stVa = $pdo->prepare('SELECT * FROM venta_accesorios WHERE venta_id = ?');
        $stVa->execute([$ventaId]);
        foreach ($stVa->fetchAll() as $va) {
            $pdo->prepare('UPDATE accesorios SET stock = stock + ? WHERE id = ?')
                ->execute([(int)$va['cantidad'], (int)$va['accesorio_id']]);
            $pdo->prepare("INSERT INTO movimientos_stock (accesorio_id, tipo, cantidad, detalle, usuario_id) VALUES (?, 'anulacion', ?, ?, ?)")
                ->execute([(int)$va['accesorio_id'], (int)$va['cantidad'], "Anulación {$v['codigo']}", (int)$user['id']]);
        }

        $pdo->prepare("UPDATE ventas SET estado = 'anulada', motivo_anulacion = ?, anulada_por = ?, anulada_at = NOW() WHERE id = ?")
            ->execute([$motivo, (int)$user['id'], $ventaId]);

        $pdo->commit();
        setFlash('info', "Venta {$v['codigo']} anulada. El stock y el IMEI fueron restaurados.");
    } catch (Throwable $e) {
        $pdo->rollBack();
        setFlash('danger', 'No se pudo anular: ' . $e->getMessage());
    }
    header('Location: ventas.php');
    exit;
}

// Filtros de fecha, vendedor y pago
$hoy = date('Y-m-d');
$desde = $_GET['desde'] ?? $hoy;
$hasta = $_GET['hasta'] ?? $hoy;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) $desde = $hoy;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) $hasta = $hoy;

$vendedorFiltro = $jefe ? (int)($_GET['vendedor_id'] ?? 0) : (int)$user['id'];
$metodoFiltro = trim((string)($_GET['metodo'] ?? ''));

$where = ['DATE(v.created_at) >= ?', 'DATE(v.created_at) <= ?'];
$params = [$desde, $hasta];

if ($vendedorFiltro > 0) {
    $where[] = 'v.vendedor_id = ?';
    $params[] = $vendedorFiltro;
}
if (in_array($metodoFiltro, ['efectivo', 'qr', 'transferencia', 'tarjeta'], true)) {
    $where[] = 'v.metodo_pago = ?';
    $params[] = $metodoFiltro;
}

$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("
    SELECT v.*, u.nombre AS vendedor_nombre
    FROM ventas v
    JOIN usuarios u ON u.id = v.vendedor_id
    WHERE $whereSql
    ORDER BY v.id DESC
");
$stmt->execute($params);
$ventas = $stmt->fetchAll();

// Calcular totales de cierre de caja (solo ventas vigentes)
$resumen = [
    'equipos' => 0,
    'efectivo' => 0.0,
    'qr' => 0.0,
    'transferencia' => 0.0,
    'tarjeta' => 0.0,
    'total' => 0.0,
    'comisiones' => 0.0,
    'ganancia' => 0.0,
];
$porVendedor = [];

foreach ($ventas as $v) {
    if ($v['estado'] !== 'vigente') {
        continue;
    }
    $tot = (float)$v['total'];
    $com = (float)$v['comision'];
    $gan = ((float)$v['precio_final'] - (float)$v['costo']) + ((float)$v['total_accesorios'] - (float)$v['costo_accesorios']) - $com;
    $mp = $v['metodo_pago'];

    $resumen['equipos']++;
    $resumen[$mp] = ($resumen[$mp] ?? 0) + $tot;
    $resumen['total'] += $tot;
    $resumen['comisiones'] += $com;
    $resumen['ganancia'] += $gan;

    $vid = (int)$v['vendedor_id'];
    if (!isset($porVendedor[$vid])) {
        $porVendedor[$vid] = [
            'nombre' => $v['vendedor_nombre'],
            'equipos' => 0,
            'efectivo' => 0.0,
            'digital' => 0.0,
            'total' => 0.0,
            'comision' => 0.0,
            'ganancia' => 0.0,
        ];
    }
    $porVendedor[$vid]['equipos']++;
    if ($mp === 'efectivo') {
        $porVendedor[$vid]['efectivo'] += $tot;
    } else {
        $porVendedor[$vid]['digital'] += $tot;
    }
    $porVendedor[$vid]['total'] += $tot;
    $porVendedor[$vid]['comision'] += $com;
    $porVendedor[$vid]['ganancia'] += $gan;
}

$vendedoresList = $jefe ? $pdo->query('SELECT id, nombre FROM usuarios ORDER BY nombre ASC')->fetchAll() : [];

renderHeader('Ventas y Cierre de Caja', 'ventas');
?>

<div class="cs-page-header">
    <div>
        <h1 class="cs-page-title">
            <i class="fas fa-cash-register text-primary me-2"></i><?= $jefe ? 'Ventas y Cierre de Caja' : 'Mis Ventas y Entrega de Caja' ?>
        </h1>
        <p class="cs-page-sub">
            Período: <strong><?= date('d/m/Y', strtotime($desde)) ?></strong> al <strong><?= date('d/m/Y', strtotime($hasta)) ?></strong>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2 no-print">
        <a href="?desde=<?= $hoy ?>&hasta=<?= $hoy ?>" class="btn btn-sm btn-outline-primary fw-bold rounded-pill px-3">Hoy</a>
        <a href="?desde=<?= date('Y-m-d', strtotime('-1 day')) ?>&hasta=<?= date('Y-m-d', strtotime('-1 day')) ?>" class="btn btn-sm btn-outline-secondary fw-bold rounded-pill px-3">Ayer</a>
        <a href="?desde=<?= date('Y-m-01') ?>&hasta=<?= $hoy ?>" class="btn btn-sm btn-outline-secondary fw-bold rounded-pill px-3">Este Mes</a>
        <button type="button" class="btn btn-sm btn-dark fw-bold rounded-pill px-3" onclick="window.print()">
            <i class="fas fa-print me-1"></i> Imprimir Cierre
        </button>
    </div>
</div>

<!-- Filtros -->
<div class="cs-card mb-4 no-print">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
            <label class="form-label small fw-bold text-muted mb-1">Desde</label>
            <input type="date" name="desde" class="form-control" value="<?= e($desde) ?>">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small fw-bold text-muted mb-1">Hasta</label>
            <input type="date" name="hasta" class="form-control" value="<?= e($hasta) ?>">
        </div>
        <?php if ($jefe): ?>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold text-muted mb-1">Vendedor</label>
                <select name="vendedor_id" class="form-select">
                    <option value="0">Todos los vendedores</option>
                    <?php foreach ($vendedoresList as $vl): ?>
                        <option value="<?= (int)$vl['id'] ?>" <?= $vendedorFiltro === (int)$vl['id'] ? 'selected' : '' ?>>
                            <?= e($vl['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="col-6 col-md-<?= $jefe ? '2' : '4' ?>">
            <label class="form-label small fw-bold text-muted mb-1">Método Pago</label>
            <select name="metodo" class="form-select">
                <option value="">Todos</option>
                <option value="efectivo" <?= $metodoFiltro === 'efectivo' ? 'selected' : '' ?>>Efectivo</option>
                <option value="qr" <?= $metodoFiltro === 'qr' ? 'selected' : '' ?>>QR</option>
                <option value="transferencia" <?= $metodoFiltro === 'transferencia' ? 'selected' : '' ?>>Transferencia</option>
                <option value="tarjeta" <?= $metodoFiltro === 'tarjeta' ? 'selected' : '' ?>>Tarjeta</option>
            </select>
        </div>
        <div class="col-12 col-md-<?= $jefe ? '1' : '2' ?> d-grid">
            <button type="submit" class="btn btn-primary fw-bold rounded-3">Ver</button>
        </div>
    </form>
</div>

<!-- Tarjetas de Cuadre de Caja -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="cs-kpi">
            <div class="cs-kpi-icon kpi-emerald"><i class="fas fa-money-bill-wave"></i></div>
            <div>
                <div class="cs-kpi-label">Efectivo en Mano</div>
                <div class="cs-kpi-val text-success"><?= money($resumen['efectivo']) ?></div>
                <small class="text-muted">Dinero físico en caja</small>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="cs-kpi">
            <div class="cs-kpi-icon kpi-blue"><i class="fas fa-qrcode"></i></div>
            <div>
                <div class="cs-kpi-label">QR / Transf. / Tarjeta</div>
                <div class="cs-kpi-val"><?= money($resumen['qr'] + $resumen['transferencia'] + $resumen['tarjeta']) ?></div>
                <small class="text-muted">QR: <?= money($resumen['qr']) ?></small>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="cs-kpi">
            <div class="cs-kpi-icon kpi-indigo"><i class="fas fa-coins"></i></div>
            <div>
                <div class="cs-kpi-label">Total Recaudado (<?= $resumen['equipos'] ?> eq.)</div>
                <div class="cs-kpi-val"><?= money($resumen['total']) ?></div>
                <small class="text-muted"><?= $jefe ? 'Comisiones: ' . money($resumen['comisiones']) : 'Mi comisión: ' . money($resumen['comisiones']) ?></small>
            </div>
        </div>
    </div>
    <?php if ($jefe): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="cs-kpi">
                <div class="cs-kpi-icon kpi-amber"><i class="fas fa-chart-line"></i></div>
                <div>
                    <div class="cs-kpi-label">Ganancia Neta Tienda</div>
                    <div class="cs-kpi-val text-primary"><?= money($resumen['ganancia']) ?></div>
                    <small class="text-muted">Descontando costo y comisión</small>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($jefe && count($porVendedor) > 0): ?>
<!-- Cierre Desglosado por Vendedor -->
<div class="cs-card mb-4">
    <h5 class="fw-bold mb-3"><i class="fas fa-user-check text-primary me-2"></i>Rendición de Caja por Trabajador</h5>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase text-muted">
                    <th>Trabajador</th>
                    <th class="text-center">Celulares</th>
                    <th class="text-end">Efectivo a Entregar</th>
                    <th class="text-end">QR / Digital</th>
                    <th class="text-end">Total Vendido</th>
                    <th class="text-end">Comisión</th>
                    <th class="text-end">Ganancia Neta</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($porVendedor as $pv): ?>
                    <tr>
                        <td class="fw-bold"><?= e($pv['nombre']) ?></td>
                        <td class="text-center"><span class="badge badge-soft-blue rounded-pill px-3"><?= $pv['equipos'] ?></span></td>
                        <td class="text-end fw-bold text-success"><?= money($pv['efectivo']) ?></td>
                        <td class="text-end"><?= money($pv['digital']) ?></td>
                        <td class="text-end fw-bold"><?= money($pv['total']) ?></td>
                        <td class="text-end text-warning fw-semibold"><?= money($pv['comision']) ?></td>
                        <td class="text-end fw-bolder text-primary"><?= money($pv['ganancia']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Detalle de Ventas -->
<div class="cs-card">
    <h5 class="fw-bold mb-3"><i class="fas fa-list-check text-primary me-2"></i>Detalle de Operaciones (<?= count($ventas) ?>)</h5>
    <?php if (empty($ventas)): ?>
        <div class="text-center py-4 text-muted">No hay ventas en el rango seleccionado.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase text-muted">
                        <th>Código / Fecha</th>
                        <th>Celular (RAM / Memoria)</th>
                        <th>IMEIs</th>
                        <th>Cliente</th>
                        <?php if ($jefe): ?><th>Vendedor</th><?php endif; ?>
                        <th>Pago</th>
                        <th class="text-end">Total</th>
                        <?php if ($jefe): ?><th class="text-end">Ganancia</th><?php endif; ?>
                        <th class="text-end no-print">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ventas as $v):
                        $anulada = ($v['estado'] === 'anulada');
                        $gananciaFila = ((float)$v['precio_final'] - (float)$v['costo']) + ((float)$v['total_accesorios'] - (float)$v['costo_accesorios']) - (float)$v['comision'];
                    ?>
                        <tr class="<?= $anulada ? 'opacity-50' : '' ?>">
                            <td>
                                <div class="fw-bold mono"><?= e($v['codigo']) ?></div>
                                <small class="text-muted"><?= date('d/m/Y H:i', strtotime($v['created_at'])) ?></small>
                                <?php if ($anulada): ?><br><span class="badge bg-danger">Anulada</span><?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-bold"><?= e($v['marca'] . ' ' . $v['modelo']) ?></div>
                                <small class="text-muted"><?= e($v['ram'] . ' / ' . $v['almacenamiento']) ?> · <?= ucfirst(e($v['condicion'])) ?></small>
                            </td>
                            <td class="mono small">
                                <div><?= e($v['imei1']) ?></div>
                                <?php if ($v['imei2']): ?><div class="text-muted"><?= e($v['imei2']) ?></div><?php endif; ?>
                            </td>
                            <td>
                                <div class="small fw-semibold"><?= e($v['cliente_nombre'] ?: 'Mostrador') ?></div>
                                <?php if ($v['cliente_telefono']): ?><small class="text-muted"><?= e($v['cliente_telefono']) ?></small><?php endif; ?>
                            </td>
                            <?php if ($jefe): ?>
                                <td><small class="fw-semibold"><?= e($v['vendedor_nombre']) ?></small></td>
                            <?php endif; ?>
                            <td>
                                <span class="badge badge-soft-blue rounded-pill text-uppercase" style="font-size:0.68rem;">
                                    <?= e($v['metodo_pago']) ?>
                                </span>
                            </td>
                            <td class="text-end fw-bold"><?= money($v['total']) ?></td>
                            <?php if ($jefe): ?>
                                <td class="text-end fw-bold <?= $gananciaFila >= 0 ? 'text-success' : 'text-danger' ?>">
                                    <?= $anulada ? '—' : money($gananciaFila) ?>
                                </td>
                            <?php endif; ?>
                            <td class="text-end no-print">
                                <a href="comprobante.php?id=<?= (int)$v['id'] ?>" class="btn btn-sm btn-light border rounded-3" title="Comprobante / WhatsApp">
                                    <i class="fas fa-receipt"></i>
                                </a>
                                <?php if ($jefe && !$anulada): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-3"
                                            onclick="openAnularModal(<?= (int)$v['id'] ?>, '<?= e($v['codigo']) ?>')"
                                            title="Anular venta y devolver a stock">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($jefe): ?>
<div class="modal fade no-print" id="anularModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content rounded-4 border-0 shadow">
            <?= csrfField() ?>
            <input type="hidden" name="accion" value="anular_venta">
            <input type="hidden" name="venta_id" id="anular_venta_id">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold text-danger">
                    <i class="fas fa-triangle-exclamation me-1"></i> Anular Venta <span id="anular_codigo"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    Al anular la venta, el celular (y su IMEI) junto con los accesorios incluidos volverán automáticamente al stock disponible.
                </p>
                <label class="form-label small fw-bold">Motivo de anulación *</label>
                <input type="text" name="motivo" class="form-control" placeholder="Ej. Error en cobro o devolución inmediata" required>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger fw-bold rounded-3">Confirmar Anulación</button>
            </div>
        </form>
    </div>
</div>
<script>
function openAnularModal(id, codigo) {
    document.getElementById('anular_venta_id').value = id;
    document.getElementById('anular_codigo').textContent = codigo;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('anularModal')).show();
}
</script>
<?php endif; ?>

<?php renderFooter('ventas'); ?>
