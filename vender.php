<?php
require_once __DIR__ . '/includes/layout.php';

$user = requireLogin();
$jefe = isJefe($user);
$pdo = db();
ensureSpecsAndColorsSchema();
$cfg = getConfig();

// Procesar registro de venta
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $modeloId = (int)($_POST['modelo_id'] ?? 0);
    $modoImei = ($_POST['modo_imei'] ?? '') === 'registrado' ? 'registrado' : 'libre';
    $imeiRegId = (int)($_POST['imei_registrado_id'] ?? 0);
    $imei1Manual = cleanImei($_POST['imei1_manual'] ?? '');
    $imei2Manual = cleanImei($_POST['imei2_manual'] ?? '');
    $precioFinal = round((float)($_POST['precio_final'] ?? 0), 2);
    $metodoPago = $_POST['metodo_pago'] ?? 'efectivo';
    if (!in_array($metodoPago, ['efectivo', 'qr', 'transferencia', 'tarjeta'], true)) {
        $metodoPago = 'efectivo';
    }
    $clienteNombre = trim((string)($_POST['cliente_nombre'] ?? ''));
    $clienteCi = trim((string)($_POST['cliente_ci'] ?? ''));
    $clienteTel = trim((string)($_POST['cliente_telefono'] ?? ''));
    $notas = trim((string)($_POST['notas'] ?? ''));
    $accQtys = isset($_POST['acc_qty']) && is_array($_POST['acc_qty']) ? $_POST['acc_qty'] : [];

    if ($modeloId <= 0) {
        setFlash('danger', 'Selecciona el modelo de celular a vender.');
        header('Location: vender.php');
        exit;
    }

    $pdo->beginTransaction();
    try {
        $stMod = $pdo->prepare('SELECT * FROM modelos WHERE id = ? AND activo = 1 FOR UPDATE');
        $stMod->execute([$modeloId]);
        $mod = $stMod->fetch();
        if (!$mod) {
            throw new RuntimeException('El modelo seleccionado no existe o está inactivo.');
        }

        // Control de precio mínimo
        $precioLista = (float)$mod['precio_venta'];
        $precioMin = (float)$mod['precio_minimo'];
        if ($precioFinal <= 0) {
            throw new RuntimeException('Ingresa un precio de venta válido.');
        }
        if (!$jefe && $precioFinal + 0.001 < $precioMin) {
            throw new RuntimeException('El precio mínimo autorizado para este equipo es ' . money($precioMin) . '.');
        }

        // Resolver unidad IMEI y Color (Opción C Híbrida con Stock por Color)
        $imeiIdFinal = 0;
        $imei1Final = '';
        $imei2Final = null;
        $colorFinal = trim((string)($_POST['color_libre'] ?? ''));

        // Si en modo libre escribió un IMEI que ya estaba pre-registrado disponible para este modelo, usarlo automáticamente
        if ($modoImei === 'libre' && isValidImei15($imei1Manual)) {
            $stMatch = $pdo->prepare("SELECT * FROM imeis WHERE modelo_id = ? AND estado = 'disponible' AND (imei1 = ? OR imei2 = ?) LIMIT 1 FOR UPDATE");
            $stMatch->execute([$modeloId, $imei1Manual, $imei1Manual]);
            if ($matched = $stMatch->fetch()) {
                $modoImei = 'registrado';
                $imeiRegId = (int)$matched['id'];
            }
        }

        if ($modoImei === 'registrado') {
            $stIm = $pdo->prepare("SELECT * FROM imeis WHERE id = ? AND modelo_id = ? AND estado = 'disponible' FOR UPDATE");
            $stIm->execute([$imeiRegId, $modeloId]);
            $imRow = $stIm->fetch();
            if (!$imRow) {
                throw new RuntimeException('Selecciona un IMEI disponible de la lista o escanea el de la caja.');
            }
            $imeiIdFinal = (int)$imRow['id'];
            $imei1Final = $imRow['imei1'];
            $imei2Final = $imRow['imei2'];
            $colorFinal = trim((string)($imRow['color'] ?? '')) ?: (trim((string)($mod['color'] ?? '')) ?: null);

            $pdo->prepare("UPDATE imeis SET estado = 'vendido' WHERE id = ?")->execute([$imeiIdFinal]);
        } else {
            if ((int)$mod['stock_libre'] <= 0) {
                throw new RuntimeException('Este modelo no tiene stock libre; debes elegir uno de sus IMEIs registrados.');
            }
            if (!isValidImei15($imei1Manual)) {
                throw new RuntimeException('El IMEI 1 es obligatorio y debe tener exactamente 15 dígitos numéricos.');
            }
            if ($imei2Manual !== '' && (!isValidImei15($imei2Manual) || $imei2Manual === $imei1Manual)) {
                throw new RuntimeException('El IMEI 2 debe tener 15 dígitos numéricos y ser diferente del IMEI 1.');
            }

            $probe2 = $imei2Manual !== '' ? $imei2Manual : $imei1Manual;
            $stDup = $pdo->prepare('SELECT imei1, estado FROM imeis WHERE imei1 IN (?, ?) OR imei2 IN (?, ?) LIMIT 1 FOR UPDATE');
            $stDup->execute([$imei1Manual, $probe2, $imei1Manual, $probe2]);
            if ($dup = $stDup->fetch()) {
                throw new RuntimeException('Ese IMEI ya está registrado en el sistema (estado: ' . $dup['estado'] . '). Verifica la caja.');
            }

            // Descontar del color específico en modelo_colores
            $mcRow = null;
            if ($colorFinal !== '') {
                $stMc = $pdo->prepare('SELECT * FROM modelo_colores WHERE modelo_id = ? AND nombre = ? LIMIT 1 FOR UPDATE');
                $stMc->execute([$modeloId, $colorFinal]);
                $mcRow = $stMc->fetch();
                if ($mcRow && (int)$mcRow['stock_libre'] <= 0) {
                    throw new RuntimeException("El color '$colorFinal' no tiene stock libre disponible. Elige un color con unidades disponibles.");
                }
            }
            if (!$mcRow) {
                $stAnyMc = $pdo->prepare('SELECT * FROM modelo_colores WHERE modelo_id = ? AND stock_libre > 0 ORDER BY stock_libre DESC LIMIT 1 FOR UPDATE');
                $stAnyMc->execute([$modeloId]);
                $mcRow = $stAnyMc->fetch();
            }

            if ($mcRow) {
                $colorFinal = $mcRow['nombre'];
                $pdo->prepare('UPDATE modelo_colores SET stock_libre = stock_libre - 1 WHERE id = ?')
                    ->execute([(int)$mcRow['id']]);
                syncModeloStockLibre($pdo, $modeloId);
            } else {
                $colorFinal = $colorFinal ?: (trim((string)($mod['color'] ?? '')) ?: null);
                $pdo->prepare('UPDATE modelos SET stock_libre = stock_libre - 1 WHERE id = ?')->execute([$modeloId]);
            }

            $imei1Final = $imei1Manual;
            $imei2Final = $imei2Manual !== '' ? $imei2Manual : null;

            $pdo->prepare("INSERT INTO imeis (modelo_id, imei1, imei2, color, estado, origen) VALUES (?, ?, ?, ?, 'vendido', 'libre')")
                ->execute([$modeloId, $imei1Final, $imei2Final, $colorFinal]);
            $imeiIdFinal = (int)$pdo->lastInsertId();
        }

        // Procesar accesorios opcionales
        $accParaInsertar = [];
        $totalAccesorios = 0.0;
        $costoAccesorios = 0.0;

        foreach ($accQtys as $accIdRaw => $qtyRaw) {
            $accId = (int)$accIdRaw;
            $qty = (int)$qtyRaw;
            if ($accId <= 0 || $qty <= 0) {
                continue;
            }
            $stAcc = $pdo->prepare('SELECT * FROM accesorios WHERE id = ? AND activo = 1 FOR UPDATE');
            $stAcc->execute([$accId]);
            $acc = $stAcc->fetch();
            if (!$acc) {
                continue;
            }
            if ((int)$acc['stock'] < $qty) {
                throw new RuntimeException("Stock insuficiente para el accesorio '{$acc['nombre']}' (disponible: {$acc['stock']}).");
            }
            $pUnit = (float)$acc['precio_venta'];
            $cUnit = (float)$acc['precio_compra'];
            $totalAccesorios += ($pUnit * $qty);
            $costoAccesorios += ($cUnit * $qty);
            $accParaInsertar[] = [
                'id' => $accId,
                'nombre' => $acc['nombre'],
                'cantidad' => $qty,
                'precio_unit' => $pUnit,
                'costo_unit' => $cUnit,
            ];
        }

        // Calcular comisión del vendedor
        $comision = 0.0;
        if (($user['comision_tipo'] ?? 'ninguna') === 'fijo') {
            $comision = max(0.0, (float)$user['comision_valor']);
        } elseif (($user['comision_tipo'] ?? 'ninguna') === 'porcentaje') {
            $comision = round($precioFinal * (max(0.0, (float)$user['comision_valor']) / 100), 2);
        }

        $garantiaDias = max(0, (int)$mod['garantia_dias']);
        $ahora = date('Y-m-d H:i:s');
        $garantiaHasta = $garantiaDias > 0 ? date('Y-m-d', strtotime("+$garantiaDias days")) : null;
        $totalVenta = round($precioFinal + $totalAccesorios, 2);

        $insVenta = $pdo->prepare("
            INSERT INTO ventas (
                modelo_id, imei_id, marca, modelo, ram, almacenamiento, condicion, color,
                imei1, imei2, vendedor_id, cliente_nombre, cliente_ci, cliente_telefono,
                precio_lista, precio_final, costo, comision, total_accesorios, costo_accesorios,
                total, metodo_pago, garantia_dias, garantia_hasta, estado, notas, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'vigente', ?, ?)
        ");
        $insVenta->execute([
            $modeloId,
            $imeiIdFinal,
            $mod['marca'],
            $mod['modelo'],
            $mod['ram'],
            $mod['almacenamiento'],
            $mod['condicion'],
            $colorFinal,
            $imei1Final,
            $imei2Final,
            (int)$user['id'],
            $clienteNombre !== '' ? $clienteNombre : 'Cliente Mostrador',
            $clienteCi !== '' ? $clienteCi : null,
            $clienteTel !== '' ? $clienteTel : null,
            $precioLista,
            $precioFinal,
            (float)$mod['precio_compra'],
            $comision,
            $totalAccesorios,
            $costoAccesorios,
            $totalVenta,
            $metodoPago,
            $garantiaDias,
            $garantiaHasta,
            $notas !== '' ? $notas : null,
            $ahora,
        ]);
        $ventaId = (int)$pdo->lastInsertId();
        $codigo = sprintf('V-%05d', $ventaId);

        $pdo->prepare('UPDATE ventas SET codigo = ? WHERE id = ?')->execute([$codigo, $ventaId]);
        $pdo->prepare('UPDATE imeis SET venta_id = ? WHERE id = ?')->execute([$ventaId, $imeiIdFinal]);

        // Auditoría de stock del celular
        $pdo->prepare("INSERT INTO movimientos_stock (modelo_id, tipo, cantidad, detalle, usuario_id) VALUES (?, 'venta', -1, ?, ?)")
            ->execute([$modeloId, "Venta $codigo · IMEI $imei1Final", (int)$user['id']]);

        // Insertar y descontar accesorios
        $insVa = $pdo->prepare('INSERT INTO venta_accesorios (venta_id, accesorio_id, nombre, cantidad, precio_unit, costo_unit) VALUES (?, ?, ?, ?, ?, ?)');
        $updAcc = $pdo->prepare('UPDATE accesorios SET stock = stock - ? WHERE id = ?');
        $movAcc = $pdo->prepare("INSERT INTO movimientos_stock (accesorio_id, tipo, cantidad, detalle, usuario_id) VALUES (?, 'venta', ?, ?, ?)");
        foreach ($accParaInsertar as $ai) {
            $insVa->execute([$ventaId, $ai['id'], $ai['nombre'], $ai['cantidad'], $ai['precio_unit'], $ai['costo_unit']]);
            $updAcc->execute([$ai['cantidad'], $ai['id']]);
            $movAcc->execute([$ai['id'], -$ai['cantidad'], "Venta $codigo ({$ai['nombre']})", (int)$user['id']]);
        }

        $pdo->commit();
        setFlash('success', "¡Venta $codigo registrada exitosamente!");
        header('Location: comprobante.php?id=' . $ventaId . '&nuevo=1');
        exit;
    } catch (Throwable $e) {
        $pdo->rollBack();
        setFlash('danger', $e->getMessage());
        header('Location: vender.php' . ($modeloId > 0 ? '?modelo_id=' . $modeloId : ''));
        exit;
    }
}

// Cargar modelos con stock disponible > 0 (incluyendo foto y ficha técnica)
$modelosDisp = $pdo->query("
    SELECT m.id, m.marca, m.modelo, m.ram, m.almacenamiento, m.color, m.condicion,
           m.imagen, m.ficha_json,
           m.precio_venta, m.precio_minimo, m.stock_libre, m.garantia_dias,
           COALESCE(SUM(CASE WHEN i.estado = 'disponible' THEN 1 ELSE 0 END), 0) AS imeis_disp,
           (m.stock_libre + COALESCE(SUM(CASE WHEN i.estado = 'disponible' THEN 1 ELSE 0 END), 0)) AS stock_total
    FROM modelos m
    LEFT JOIN imeis i ON i.modelo_id = m.id
    WHERE m.activo = 1
    GROUP BY m.id
    HAVING stock_total > 0
    ORDER BY m.marca ASC, m.modelo ASC, m.ram ASC
")->fetchAll();

$accesoriosDisp = $pdo->query("
    SELECT id, nombre, precio_venta, stock
    FROM accesorios
    WHERE activo = 1 AND stock > 0
    ORDER BY nombre ASC
")->fetchAll();

$preselectModelo = (int)($_GET['modelo_id'] ?? 0);
$moneda = $cfg['moneda'] ?? 'Bs.';

renderHeader('Registrar Venta', 'vender');
?>

<div class="cs-page-header">
    <div>
        <h1 class="cs-page-title"><i class="fas fa-bolt text-success me-2"></i>Registrar Venta de Celular</h1>
        <p class="cs-page-sub">Selecciona el modelo, elige o escanea sus IMEIs, aplica accesorios y genera la garantía.</p>
    </div>
    <a href="catalogo.php" class="btn btn-outline-secondary fw-bold rounded-3">
        <i class="fas fa-mobile-screen-button me-1"></i> Ver Catálogo
    </a>
</div>

<?php if (empty($modelosDisp)): ?>
    <div class="cs-card text-center py-5">
        <i class="fas fa-box-open fa-3x text-warning mb-3"></i>
        <h5 class="fw-bold">No hay celulares con stock disponible en este momento</h5>
        <p class="text-muted small">El jefe de tienda debe cargar stock o registrar unidades con IMEI en el catálogo.</p>
        <a href="catalogo.php" class="btn btn-gradient px-4">Ir a Precios y Stock</a>
    </div>
<?php else: ?>

<!-- Atajo rápido: Escanear IMEI de la caja para autoseleccionar -->
<div class="cs-card mb-4 scan-sale-panel">
    <div class="row g-2 align-items-center">
        <div class="col-12 col-md-5">
            <div class="fw-bold"><i class="fas fa-barcode text-info me-2"></i>Lectura rápida de caja por IMEI</div>
            <small class="scan-sale-hint">Si el IMEI ya fue inventariado, seleccionará el modelo automáticamente.</small>
        </div>
        <div class="col-12 col-md-7">
            <div class="input-group">
                <input type="text" id="quickScanImei" class="form-control mono" maxlength="15" placeholder="Escanea o pega aquí los 15 dígitos del IMEI...">
                <button type="button" class="btn btn-info fw-bold text-dark" onclick="openImeiScanner('quickScanImei')">
                    <i class="fas fa-camera me-1"></i> Escanear
                </button>
                <button type="button" class="btn btn-outline-light fw-bold" onclick="buscarQuickImei()">
                    Buscar
                </button>
            </div>
            <div id="quickScanFeedback" class="small mt-1 scan-sale-feedback"></div>
        </div>
    </div>
</div>

<form method="POST" id="ventaForm">
    <?= csrfField() ?>
    <input type="hidden" name="modo_imei" id="modo_imei" value="libre">
    <input type="hidden" name="imei_registrado_id" id="imei_registrado_id" value="0">
    <input type="hidden" name="color_libre" id="inpColorLibre" value="">

    <div class="row g-4">
        <!-- Columna Izquierda: Equipo, IMEI y Accesorios -->
        <div class="col-12 col-lg-7">
            <div class="cs-card mb-4">
                <h5 class="fw-bold mb-3"><span class="badge bg-primary rounded-circle me-2">1</span>Equipo a Vender</h5>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Seleccionar Modelo (Marca · Modelo · RAM · Memoria) *</label>
                    <select name="modelo_id" id="selModelo" class="form-select form-select-lg fw-semibold" required onchange="onChangeModelo()">
                        <option value="">-- Elige un celular en stock --</option>
                        <?php foreach ($modelosDisp as $m): ?>
                            <option value="<?= (int)$m['id'] ?>"
                                    <?= $preselectModelo === (int)$m['id'] ? 'selected' : '' ?>>
                                <?= e($m['marca'] . ' ' . $m['modelo'] . ' — ' . $m['ram'] . ' / ' . $m['almacenamiento']) ?>
                                <?= $m['color'] ? ' (' . e($m['color']) . ')' : '' ?>
                                [<?= strtoupper(e($m['condicion'])) ?>] · Stock: <?= (int)$m['stock_total'] ?> · <?= money($m['precio_venta']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Ficha resumen del equipo elegido con Foto + Botón Ver Ficha Técnica -->
                <div id="fichaEquipo" class="p-3 rounded-4 border d-none" style="background:#F8FAFC;">
                    <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap">
                        <div class="d-flex align-items-center gap-3">
                            <img id="imgEquipoSel" src="assets/img/logo-modern.svg" alt="Equipo" style="width:68px;height:60px;object-fit:contain;border-radius:10px;background:#FFF;border:1px solid #CBD5E1;padding:3px;">
                            <div>
                                <div class="fw-bolder" id="lblSpecs">-</div>
                                <div class="small text-muted" id="lblQuickSpecLine">-</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <div class="text-end">
                                <div class="small text-muted">Lista: <strong class="text-primary" id="lblPrecioLista">-</strong></div>
                                <div class="small text-muted">Mínimo: <strong class="text-success" id="lblPrecioMin">-</strong></div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-dark fw-bold rounded-3" onclick="abrirFichaDesdeVenta()">
                                <i class="fas fa-circle-info text-info me-1"></i> Ver Ficha
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sección IMEI Híbrida -->
            <div class="cs-card mb-4" id="cardImei">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="fw-bold mb-0"><span class="badge bg-primary rounded-circle me-2">2</span>Identificación IMEI del Celular</h5>
                    <span class="badge badge-soft-slate rounded-pill" id="badgeStockDetalle">Selecciona un modelo</span>
                </div>

                <!-- Lista de IMEIs pre-registrados si existen -->
                <div id="boxImeisRegistrados" class="mb-3 d-none">
                    <label class="form-label small fw-bold text-success">
                        <i class="fas fa-circle-check me-1"></i>Unidades con IMEI ya registrado en almacén (toca una para elegir):
                    </label>
                    <div id="chipsImeisContainer" class="d-flex flex-wrap gap-2"></div>
                </div>

                <!-- Opción de escribir / escanear nuevo IMEI si hay stock libre -->
                <div id="boxImeiManual" class="d-none">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <label class="form-label small fw-bold mb-0" id="lblTituloManual">
                            Ingresar o escanear IMEIs de la unidad entregada (Stock libre):
                        </label>
                        <button type="button" id="btnUsarStockLibre" class="btn btn-sm btn-outline-primary rounded-pill d-none" onclick="activarModoLibre()">
                            Escribir otro IMEI libre
                        </button>
                    </div>
                    <div id="fieldsImeiManual">
                        <div class="mb-3" id="posColoresLibreSection">
                            <label class="form-label small fw-bold mb-1">
                                <i class="fas fa-palette text-primary me-1"></i>Color que estás entregando (Stock libre disponible):
                            </label>
                            <div id="posColoresLibreWrap" class="d-flex flex-wrap gap-2"></div>
                        </div>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">IMEI 1 (15 dígitos) *</label>
                                <div class="input-group">
                                    <input type="text" name="imei1_manual" id="imei1_manual" class="form-control mono" maxlength="15" placeholder="350000000000000" oninput="verificarImeiEnVivo(this.value, 'imei1Status')">
                                    <button type="button" class="btn btn-outline-primary" onclick="openImeiScanner('imei1_manual')" title="Escanear con cámara">
                                        <i class="fas fa-camera"></i>
                                    </button>
                                </div>
                                <div id="imei1Status" class="small mt-1"></div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">IMEI 2 (Dual SIM - opcional)</label>
                                <div class="input-group">
                                    <input type="text" name="imei2_manual" id="imei2_manual" class="form-control mono" maxlength="15" placeholder="Opcional (15 dígitos)" oninput="verificarImeiEnVivo(this.value, 'imei2Status')">
                                    <button type="button" class="btn btn-outline-primary" onclick="openImeiScanner('imei2_manual')" title="Escanear con cámara">
                                        <i class="fas fa-camera"></i>
                                    </button>
                                </div>
                                <div id="imei2Status" class="small mt-1"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Accesorios / Combos opcionales -->
            <?php if (!empty($accesoriosDisp)): ?>
                <div class="cs-card">
                    <h5 class="fw-bold mb-3"><span class="badge bg-primary rounded-circle me-2">3</span>Agregar Accesorios al Combo (Opcional)</h5>
                    <div class="row g-2">
                        <?php foreach ($accesoriosDisp as $ac): ?>
                            <div class="col-12 col-sm-6">
                                <div class="p-2 px-3 border rounded-3 d-flex align-items-center justify-content-between bg-light">
                                    <div>
                                        <div class="fw-bold small"><?= e($ac['nombre']) ?></div>
                                        <small class="text-primary fw-bold"><?= money($ac['precio_venta']) ?></small>
                                        <small class="text-muted"> · (<?= (int)$ac['stock'] ?> disp.)</small>
                                    </div>
                                    <input type="number"
                                           min="0"
                                           max="<?= (int)$ac['stock'] ?>"
                                           value="0"
                                           name="acc_qty[<?= (int)$ac['id'] ?>]"
                                           data-acc-price="<?= (float)$ac['precio_venta'] ?>"
                                           class="form-control form-control-sm text-center fw-bold acc-qty-input"
                                           style="width:68px;"
                                           oninput="recalcularTotal()">
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Columna Derecha: Precio, Pago, Cliente y Confirmación -->
        <div class="col-12 col-lg-5">
            <div class="cs-card position-sticky" style="top:20px;">
                <h5 class="fw-bold mb-3"><span class="badge bg-success rounded-circle me-2">4</span>Cobro y Datos de Garantía</h5>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Precio Final del Celular (<?= e($moneda) ?>) *</label>
                    <input type="number" step="0.01" name="precio_final" id="inpPrecioFinal" class="form-control form-control-lg fw-bolder text-primary" required oninput="recalcularTotal()">
                    <div id="precioWarning" class="small mt-1 text-muted"></div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Método de Pago *</label>
                    <div class="row g-2">
                        <?php foreach ([
                            'efectivo' => ['Efectivo', 'fa-money-bill-wave'],
                            'qr' => ['Pago QR', 'fa-qrcode'],
                            'transferencia' => ['Transferencia', 'fa-building-columns'],
                            'tarjeta' => ['Tarjeta', 'fa-credit-card']
                        ] as $mpKey => [$mpLbl, $mpIcon]): ?>
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="metodo_pago" id="mp_<?= $mpKey ?>" value="<?= $mpKey ?>" <?= $mpKey === 'efectivo' ? 'checked' : '' ?>>
                                <label class="btn btn-outline-primary w-100 fw-bold small py-2 rounded-3" for="mp_<?= $mpKey ?>">
                                    <i class="fas <?= $mpIcon ?> me-1"></i> <?= $mpLbl ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <hr>

                <div class="mb-2">
                    <label class="form-label small fw-bold">Nombre del Cliente</label>
                    <input type="text" name="cliente_nombre" class="form-control" placeholder="Ej. Juan Pérez (para su garantía)">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-5">
                        <label class="form-label small fw-bold">CI / NIT</label>
                        <input type="text" name="cliente_ci" class="form-control" placeholder="Opcional">
                    </div>
                    <div class="col-7">
                        <label class="form-label small fw-bold"><i class="fab fa-whatsapp text-success me-1"></i>WhatsApp Cliente</label>
                        <input type="text" name="cliente_telefono" class="form-control" placeholder="Ej. 71234567">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Notas adicionales</label>
                    <input type="text" name="notas" class="form-control" placeholder="Color entregado, obsequio, observación...">
                </div>

                <div class="p-3 rounded-4 mb-3 sale-total-panel">
                    <div class="d-flex justify-content-between small opacity-75 mb-1">
                        <span>Celular:</span>
                        <span id="resCelular"><?= e($moneda) ?> 0.00</span>
                    </div>
                    <div class="d-flex justify-content-between small opacity-75 mb-2">
                        <span>Accesorios:</span>
                        <span id="resAccesorios"><?= e($moneda) ?> 0.00</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-baseline pt-2 border-top border-secondary">
                        <span class="fw-bold">TOTAL A COBRAR:</span>
                        <span class="fs-4 fw-bolder sale-total-amount" id="resTotal"><?= e($moneda) ?> 0.00</span>
                    </div>
                </div>

                <button type="submit" class="btn btn-gradient btn-lg w-100 py-3">
                    <i class="fas fa-circle-check me-1"></i> Confirmar Venta y Emitir Garantía
                </button>
            </div>
        </div>
    </div>
</form>

<!-- Modal Rápido de Ficha Técnica sin salir de la Venta -->
<div class="modal fade" id="fichaPosModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bolder" id="posFcTitulo">Ficha Técnica</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-2">
                    <img id="posFcImg" src="" style="height:110px;object-fit:contain;">
                </div>
                <p class="small p-2 rounded-3 mb-2 sale-summary-panel" id="posFcResumen"></p>
                <div class="mb-2" id="posFcColores"></div>
                <table class="table table-sm table-bordered small mb-0">
                    <tbody id="posFcTbody"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
const MODELOS_DATA = <?= json_encode(array_column($modelosDisp, null, 'id'), JSON_UNESCAPED_UNICODE) ?>;
const ES_JEFE = <?= $jefe ? 'true' : 'false' ?>;
const MONEDA = <?= json_encode($moneda) ?>;
let currentImeis = [];
let currentColores = [];

function fmtMoney(n) {
    return MONEDA + ' ' + (Number(n) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

async function onChangeModelo(autoSelectImeiId = 0) {
    const sel = document.getElementById('selModelo');
    const id = sel.value;
    const ficha = document.getElementById('fichaEquipo');
    const boxReg = document.getElementById('boxImeisRegistrados');
    const boxMan = document.getElementById('boxImeiManual');
    const badge = document.getElementById('badgeStockDetalle');
    const inpPrecio = document.getElementById('inpPrecioFinal');

    if (!id || !MODELOS_DATA[id]) {
        ficha.classList.add('d-none');
        boxReg.classList.add('d-none');
        boxMan.classList.add('d-none');
        badge.textContent = 'Selecciona un modelo';
        inpPrecio.value = '';
        recalcularTotal();
        return;
    }

    const m = MODELOS_DATA[id];
    let fObj = {};
    try { fObj = m.ficha_json ? JSON.parse(m.ficha_json) : {}; } catch (e) {}

    ficha.classList.remove('d-none');
    document.getElementById('imgEquipoSel').src = m.imagen || 'assets/img/logo-modern.svg';
    document.getElementById('lblSpecs').textContent = m.marca + ' ' + m.modelo + ' · ' + m.ram + ' / ' + m.almacenamiento;
    document.getElementById('lblQuickSpecLine').textContent = [fObj.pantalla, fObj.camara_principal].filter(Boolean).join(' · ').slice(0, 80) || 'Equipo con garantía de tienda';
    document.getElementById('lblPrecioLista').textContent = fmtMoney(m.precio_venta);
    document.getElementById('lblPrecioMin').textContent = fmtMoney(m.precio_minimo);

    inpPrecio.value = Number(m.precio_venta).toFixed(2);
    inpPrecio.min = !ES_JEFE ? Number(m.precio_minimo).toFixed(2) : '0.01';
    document.getElementById('precioWarning').textContent = 'Garantía incluida: ' + m.garantia_dias + ' días.';

    const stockLibre = Number(m.stock_libre) || 0;
    const imeisDisp = Number(m.imeis_disp) || 0;
    badge.textContent = imeisDisp + ' con IMEI · ' + stockLibre + ' libre(s)';

    // Cargar IMEIs disponibles y desglose de stock por colores de este modelo
    currentImeis = [];
    currentColores = [];
    try {
        const res = await fetch('api.php?action=modelo_imeis&modelo_id=' + encodeURIComponent(id));
        const data = await res.json();
        if (data.ok) {
            currentImeis = data.imeis || [];
            currentColores = data.colores || [];
        }
    } catch (e) {}

    renderColoresLibrePills();
    renderOpcionesImei(stockLibre, autoSelectImeiId);
    recalcularTotal();
}

function renderColoresLibrePills() {
    const wrap = document.getElementById('posColoresLibreWrap');
    const inpCol = document.getElementById('inpColorLibre');
    wrap.innerHTML = '';
    inpCol.value = '';

    if (!currentColores.length) {
        document.getElementById('posColoresLibreSection').classList.add('d-none');
        return;
    }
    document.getElementById('posColoresLibreSection').classList.remove('d-none');

    let firstSelected = false;
    currentColores.forEach(c => {
        const libre = Number(c.stock_libre) || 0;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'imei-chip ' + (libre <= 0 ? 'opacity-50 text-decoration-line-through' : '');
        btn.disabled = libre <= 0;
        btn.dataset.colorName = c.nombre;
        btn.innerHTML = `<span style="width:12px;height:12px;border-radius:50%;background:${c.hex};border:1px solid rgba(0,0,0,0.25);display:inline-block;"></span>
                         <span>${c.nombre}: ${libre > 0 ? (libre + ' disp.') : '0 (Agotado)'}</span>`;
        if (libre > 0) {
            btn.onclick = () => {
                inpCol.value = c.nombre;
                wrap.querySelectorAll('.imei-chip').forEach(b => b.classList.remove('selected'));
                btn.classList.add('selected');
            };
            if (!firstSelected) {
                firstSelected = true;
                inpCol.value = c.nombre;
                btn.classList.add('selected');
            }
        }
        wrap.appendChild(btn);
    });
}

function renderOpcionesImei(stockLibre, autoSelectImeiId = 0) {
    const boxReg = document.getElementById('boxImeisRegistrados');
    const chipsCont = document.getElementById('chipsImeisContainer');
    const boxMan = document.getElementById('boxImeiManual');
    const fieldsMan = document.getElementById('fieldsImeiManual');
    const btnLibre = document.getElementById('btnUsarStockLibre');

    chipsCont.innerHTML = '';

    if (currentImeis.length > 0) {
        boxReg.classList.remove('d-none');
        currentImeis.forEach((im) => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'imei-chip';
            chip.dataset.id = im.id;
            const colTag = im.color ? ` <span class="badge bg-dark ms-1">${im.color}</span>` : '';
            chip.innerHTML = '<i class="fas fa-microchip text-success"></i><span>' + im.imei1 + (im.imei2 ? ' / ' + im.imei2 : '') + colTag + '</span>';
            chip.onclick = () => seleccionarChipImei(im.id);
            chipsCont.appendChild(chip);
        });

        const targetId = autoSelectImeiId > 0 ? autoSelectImeiId : currentImeis[0].id;
        seleccionarChipImei(targetId);

        if (stockLibre > 0) {
            boxMan.classList.remove('d-none');
            fieldsMan.classList.add('d-none');
            btnLibre.classList.remove('d-none');
        } else {
            boxMan.classList.add('d-none');
        }
    } else {
        boxReg.classList.add('d-none');
        boxMan.classList.remove('d-none');
        btnLibre.classList.add('d-none');
        activarModoLibre();
    }
}

function abrirFichaDesdeVenta() {
    const id = document.getElementById('selModelo').value;
    if (!id || !MODELOS_DATA[id]) return;
    const m = MODELOS_DATA[id];
    let f = {};
    try { f = m.ficha_json ? JSON.parse(m.ficha_json) : {}; } catch (e) {}

    document.getElementById('posFcTitulo').textContent = m.marca + ' ' + m.modelo + ' (' + m.ram + '/' + m.almacenamiento + ')';
    document.getElementById('posFcImg').src = m.imagen || 'assets/img/logo-modern.svg';
    document.getElementById('posFcResumen').textContent = f.resumen_venta || '';
    document.getElementById('posFcColores').innerHTML = (currentColores || []).map(c =>
        `<span class="badge ${c.total > 0 ? 'bg-success' : 'bg-secondary opacity-50'} me-1 mb-1">${c.nombre}: ${c.total > 0 ? (c.total + ' disp.') : '0 (Agotado)'}</span>`
    ).join('');
    const specs = [
        ['Pantalla', f.pantalla], ['Procesador', f.procesador],
        ['Cámara Principal', f.camara_principal], ['Cámara Selfie', f.camara_frontal],
        ['Batería / Carga', (f.bateria || '') + (f.carga ? ' · ' + f.carga : '')],
        ['Red / Extras', (f.red || '') + (f.extras ? ' · ' + f.extras : '')]
    ];
    document.getElementById('posFcTbody').innerHTML = specs.map(([k, v]) =>
        `<tr><th class="bg-light" style="width:32%;">${k}</th><td>${v || '-'}</td></tr>`
    ).join('');
    bootstrap.Modal.getOrCreateInstance(document.getElementById('fichaPosModal')).show();
}

function seleccionarChipImei(imeiId) {
    document.getElementById('modo_imei').value = 'registrado';
    document.getElementById('imei_registrado_id').value = imeiId;
    document.getElementById('imei1_manual').required = false;

    document.querySelectorAll('#chipsImeisContainer .imei-chip').forEach(c => {
        c.classList.toggle('selected', String(c.dataset.id) === String(imeiId));
    });

    const fieldsMan = document.getElementById('fieldsImeiManual');
    const btnLibre = document.getElementById('btnUsarStockLibre');
    if (fieldsMan) fieldsMan.classList.add('d-none');
    if (btnLibre && MODELOS_DATA[document.getElementById('selModelo').value]?.stock_libre > 0) {
        btnLibre.classList.remove('d-none');
    }
}

function activarModoLibre() {
    document.getElementById('modo_imei').value = 'libre';
    document.getElementById('imei_registrado_id').value = '0';
    document.querySelectorAll('#chipsImeisContainer .imei-chip').forEach(c => c.classList.remove('selected'));
    document.getElementById('fieldsImeiManual').classList.remove('d-none');
    document.getElementById('btnUsarStockLibre').classList.add('d-none');
    document.getElementById('imei1_manual').required = true;
    document.getElementById('imei1_manual').focus();
}

function setInlineFeedback(element, className, iconName, message) {
    if (!element) return;
    element.className = className;
    element.replaceChildren();
    const icon = document.createElement('i');
    icon.className = 'fas ' + iconName + ' me-1';
    icon.setAttribute('aria-hidden', 'true');
    element.append(icon, document.createTextNode(String(message || '')));
}

async function verificarImeiEnVivo(val, statusId) {
    const clean = String(val || '').replace(/\D+/g, '');
    const st = document.getElementById(statusId);
    if (!st) return;
    if (clean.length === 0) { st.textContent = ''; return; }
    if (clean.length < 15) {
        st.className = 'small mt-1 text-muted';
        st.textContent = clean.length + ' / 15 dígitos...';
        return;
    }
    try {
        const res = await fetch('api.php?action=check_imei&imei=' + encodeURIComponent(clean));
        const d = await res.json();
        if (d.exists && d.status === 'vendido') {
            setInlineFeedback(st, 'small mt-1 text-danger fw-bold', 'fa-circle-exclamation', d.message);
        } else if (d.exists && d.status === 'disponible') {
            setInlineFeedback(st, 'small mt-1 text-primary fw-bold', 'fa-circle-info', d.message);
        } else {
            setInlineFeedback(st, 'small mt-1 text-success fw-semibold', 'fa-circle-check', 'IMEI de 15 dígitos disponible' + (d.luhn ? ' (Luhn válido)' : ''));
        }
    } catch (e) {}
}

async function buscarQuickImei() {
    const val = String(document.getElementById('quickScanImei').value || '').replace(/\D+/g, '');
    const fb = document.getElementById('quickScanFeedback');
    if (val.length !== 15) {
        fb.textContent = 'Ingresa o escanea los 15 dígitos del IMEI.';
        return;
    }
    const res = await fetch('api.php?action=check_imei&imei=' + encodeURIComponent(val));
    const d = await res.json();
    if (d.exists && d.status === 'vendido') {
        setInlineFeedback(fb, 'small mt-1 text-warning fw-bold', 'fa-circle-exclamation', d.message);
        return;
    }
    if (d.exists && d.status === 'disponible') {
        const sel = document.getElementById('selModelo');
        sel.value = String(d.modelo_id);
        await onChangeModelo(d.imei_id);
        setInlineFeedback(fb, 'small mt-1 text-success fw-bold', 'fa-circle-check', 'Equipo autoseleccionado: ' + d.equipo);
        return;
    }
    // Si no está pre-registrado pero ya hay un modelo elegido con stock libre, copiarlo a IMEI 1
    const curMod = document.getElementById('selModelo').value;
    if (curMod && MODELOS_DATA[curMod] && Number(MODELOS_DATA[curMod].stock_libre) > 0) {
        activarModoLibre();
        document.getElementById('imei1_manual').value = val;
        verificarImeiEnVivo(val, 'imei1Status');
        setInlineFeedback(fb, 'small mt-1 text-success', 'fa-circle-check', 'IMEI libre copiado al formulario del modelo actual.');
    } else {
        fb.textContent = 'IMEI libre (no pre-registrado). Selecciona primero el modelo abajo y se usará en stock libre.';
        document.getElementById('imei1_manual').value = val;
    }
}

window.onImeiScanned = function(imei, inputId) {
    if (inputId === 'quickScanImei') {
        buscarQuickImei();
    }
};

function recalcularTotal() {
    const id = document.getElementById('selModelo').value;
    const inpP = document.getElementById('inpPrecioFinal');
    const warn = document.getElementById('precioWarning');
    let pCel = Number(inpP.value) || 0;

    if (id && MODELOS_DATA[id]) {
        const minP = Number(MODELOS_DATA[id].precio_minimo) || 0;
        if (!ES_JEFE && pCel > 0 && pCel < minP) {
            warn.className = 'small mt-1 text-danger fw-bold';
            warn.textContent = 'Por debajo del mínimo autorizado (' + fmtMoney(minP) + ').';
        } else {
            warn.className = 'small mt-1 text-muted';
            warn.textContent = 'Mínimo permitido: ' + fmtMoney(minP) + ' · Garantía: ' + MODELOS_DATA[id].garantia_dias + ' días.';
        }
    }

    let accSum = 0;
    document.querySelectorAll('.acc-qty-input').forEach(inp => {
        const q = Math.max(0, Number(inp.value) || 0);
        const pr = Number(inp.dataset.accPrice) || 0;
        accSum += q * pr;
    });

    document.getElementById('resCelular').textContent = fmtMoney(pCel);
    document.getElementById('resAccesorios').textContent = fmtMoney(accSum);
    document.getElementById('resTotal').textContent = fmtMoney(pCel + accSum);
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('selModelo').value) {
        onChangeModelo();
    }
});
</script>
<?php endif; ?>

<?php renderFooter('vender'); ?>
