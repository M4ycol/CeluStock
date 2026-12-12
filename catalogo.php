<?php
require_once __DIR__ . '/includes/layout.php';

$user = requireLogin();
$jefe = isJefe($user);
$pdo = db();
ensureSpecsAndColorsSchema();

// Acciones POST (solo Jefe)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireJefe();
    verifyCsrf();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar_modelo') {
        $id = (int)($_POST['id'] ?? 0);
        $marca = trim((string)($_POST['marca'] ?? ''));
        $modelo = trim((string)($_POST['modelo'] ?? ''));
        $ram = strtoupper(trim((string)($_POST['ram'] ?? '')));
        $almacenamiento = strtoupper(trim((string)($_POST['almacenamiento'] ?? '')));
        $colorPrincipal = trim((string)($_POST['color'] ?? ''));
        $condicion = ($_POST['condicion'] ?? 'nuevo') === 'seminuevo' ? 'seminuevo' : 'nuevo';
        $precioCompra = max(0, (float)($_POST['precio_compra'] ?? 0));
        $precioVenta = max(0, (float)($_POST['precio_venta'] ?? 0));
        $precioMinimo = max(0, (float)($_POST['precio_minimo'] ?? 0));
        if ($precioMinimo <= 0 || $precioMinimo > $precioVenta) {
            $precioMinimo = $precioVenta;
        }
        $stockMinimo = max(0, (int)($_POST['stock_minimo'] ?? 2));
        $garantiaDias = max(0, (int)($_POST['garantia_dias'] ?? 30));

        if ($marca === '' || $modelo === '' || $ram === '' || $almacenamiento === '' || $precioVenta <= 0) {
            setFlash('danger', 'Completa marca, modelo, RAM, memoria y un precio de venta válido.');
            header('Location: catalogo.php');
            exit;
        }

        // Procesar colores enviados desde el formulario
        $colNombres = $_POST['col_nombre'] ?? [];
        $colHexs = $_POST['col_hex'] ?? [];
        $colStocks = $_POST['col_stock'] ?? [];
        $coloresForm = [];
        if (is_array($colNombres)) {
            foreach ($colNombres as $idx => $cnRaw) {
                $cn = trim((string)$cnRaw);
                if ($cn === '') continue;
                $ch = trim((string)($colHexs[$idx] ?? ''));
                if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $ch)) {
                    $ch = guessColorHex($cn);
                }
                $cs = max(0, (int)($colStocks[$idx] ?? 0));
                $coloresForm[] = ['nombre' => $cn, 'hex' => $ch, 'stock_libre' => $cs];
            }
        }

        // Autocompletar ficha técnica e imagen por defecto si vienen vacías
        $auto = buildDefaultSpecsForModel($marca, $modelo, $colorPrincipal);
        if (empty($coloresForm)) {
            $stockLibreInicial = max(0, (int)($_POST['stock_libre_inicial'] ?? 0));
            foreach (($auto['ficha']['colores_oficiales'] ?? []) as $i => $co) {
                $coloresForm[] = [
                    'nombre' => $co['nombre'],
                    'hex' => $co['hex'] ?? guessColorHex($co['nombre']),
                    'stock_libre' => ($i === 0 ? $stockLibreInicial : 0),
                ];
            }
        }
        if ($colorPrincipal === '' && !empty($coloresForm[0]['nombre'])) {
            $colorPrincipal = $coloresForm[0]['nombre'];
        }

        $fichaData = [
            'pantalla' => trim((string)($_POST['spec_pantalla'] ?? '')) ?: $auto['ficha']['pantalla'],
            'procesador' => trim((string)($_POST['spec_procesador'] ?? '')) ?: $auto['ficha']['procesador'],
            'camara_principal' => trim((string)($_POST['spec_camara_principal'] ?? '')) ?: $auto['ficha']['camara_principal'],
            'camara_frontal' => trim((string)($_POST['spec_camara_frontal'] ?? '')) ?: $auto['ficha']['camara_frontal'],
            'bateria' => trim((string)($_POST['spec_bateria'] ?? '')) ?: $auto['ficha']['bateria'],
            'carga' => trim((string)($_POST['spec_carga'] ?? '')) ?: $auto['ficha']['carga'],
            'red' => trim((string)($_POST['spec_red'] ?? '')) ?: $auto['ficha']['red'],
            'extras' => trim((string)($_POST['spec_extras'] ?? '')) ?: $auto['ficha']['extras'],
            'resumen_venta' => trim((string)($_POST['spec_resumen_venta'] ?? '')) ?: $auto['ficha']['resumen_venta'],
            'colores_oficiales' => array_map(static fn($c) => ['nombre' => $c['nombre'], 'hex' => $c['hex']], $coloresForm),
        ];
        $fichaJson = json_encode($fichaData, JSON_UNESCAPED_UNICODE);

        // Imagen: subida manual o imagen automática recuperada
        $imagenPath = trim((string)($_POST['imagen_actual'] ?? '')) ?: $auto['imagen'];
        if (!empty($_FILES['imagen_file']['tmp_name']) && is_uploaded_file($_FILES['imagen_file']['tmp_name'])) {
            $ext = strtolower(pathinfo((string)$_FILES['imagen_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'svg'], true)) {
                $dir = __DIR__ . '/assets/img/phones';
                if (!is_dir($dir)) @mkdir($dir, 0775, true);
                $fname = 'custom-' . time() . '-' . mt_rand(100, 999) . '.' . $ext;
                if (move_uploaded_file($_FILES['imagen_file']['tmp_name'], "$dir/$fname")) {
                    $imagenPath = "assets/img/phones/$fname";
                }
            }
        }

        if ($id > 0) {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("
                    UPDATE modelos
                    SET marca = ?, modelo = ?, ram = ?, almacenamiento = ?, color = ?, condicion = ?,
                        imagen = ?, precio_compra = ?, precio_venta = ?, precio_minimo = ?,
                        stock_minimo = ?, garantia_dias = ?, ficha_json = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $marca, $modelo, $ram, $almacenamiento, $colorPrincipal ?: null, $condicion,
                    $imagenPath, $precioCompra, $precioVenta, $precioMinimo,
                    $stockMinimo, $garantiaDias, $fichaJson, $id
                ]);

                if (!empty($coloresForm)) {
                    // Conservar stock_libre actual por nombre de color si no se envió edición explícita de stock, o actualizar lista oficial
                    $actuales = [];
                    $stAct = $pdo->prepare('SELECT nombre, stock_libre FROM modelo_colores WHERE modelo_id = ?');
                    $stAct->execute([$id]);
                    foreach ($stAct->fetchAll() as $ar) {
                        $actuales[mb_strtolower($ar['nombre'], 'UTF-8')] = (int)$ar['stock_libre'];
                    }

                    $pdo->prepare('DELETE FROM modelo_colores WHERE modelo_id = ?')->execute([$id]);
                    $insMc = $pdo->prepare('INSERT INTO modelo_colores (modelo_id, nombre, hex, stock_libre) VALUES (?, ?, ?, ?)');
                    foreach ($coloresForm as $cf) {
                        $k = mb_strtolower($cf['nombre'], 'UTF-8');
                        $stkKeep = array_key_exists($k, $actuales) ? $actuales[$k] : $cf['stock_libre'];
                        $insMc->execute([$id, $cf['nombre'], $cf['hex'], $stkKeep]);
                    }
                    syncModeloStockLibre($pdo, $id);
                }
                $pdo->commit();
                setFlash('success', "Modelo $marca $modelo y su ficha técnica actualizados.");
            } catch (Throwable $e) {
                $pdo->rollBack();
                setFlash('danger', 'Error al actualizar: ' . $e->getMessage());
            }
        } else {
            $imei1Ini = cleanImei($_POST['imei1_inicial'] ?? '');
            $imei2Ini = cleanImei($_POST['imei2_inicial'] ?? '');
            $imeiColorIni = trim((string)($_POST['imei_color_inicial'] ?? '')) ?: $colorPrincipal;

            if ($imei1Ini !== '' && !isValidImei15($imei1Ini)) {
                setFlash('danger', 'El IMEI 1 inicial de la caja debe tener exactamente 15 dígitos (o déjalo vacío).');
                header('Location: catalogo.php');
                exit;
            }
            if ($imei2Ini !== '' && (!isValidImei15($imei2Ini) || $imei2Ini === $imei1Ini)) {
                setFlash('danger', 'El IMEI 2 inicial debe tener 15 dígitos y ser diferente del IMEI 1.');
                header('Location: catalogo.php');
                exit;
            }
            if ($imei1Ini !== '') {
                $p2 = $imei2Ini !== '' ? $imei2Ini : $imei1Ini;
                $chkDup = $pdo->prepare('SELECT imei1, estado FROM imeis WHERE imei1 IN (?, ?) OR imei2 IN (?, ?) LIMIT 1');
                $chkDup->execute([$imei1Ini, $p2, $imei1Ini, $p2]);
                if ($dup = $chkDup->fetch()) {
                    setFlash('danger', 'El IMEI ' . $dup['imei1'] . ' ya estaba registrado (' . $dup['estado'] . ').');
                    header('Location: catalogo.php');
                    exit;
                }
            }

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO modelos (marca, modelo, ram, almacenamiento, color, condicion, imagen, precio_compra, precio_venta, precio_minimo, stock_libre, stock_minimo, garantia_dias, ficha_json)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?)
                ");
                $stmt->execute([
                    $marca, $modelo, $ram, $almacenamiento, $colorPrincipal ?: null, $condicion,
                    $imagenPath, $precioCompra, $precioVenta, $precioMinimo, $stockMinimo, $garantiaDias, $fichaJson
                ]);
                $newId = (int)$pdo->lastInsertId();

                $insMc = $pdo->prepare('INSERT IGNORE INTO modelo_colores (modelo_id, nombre, hex, stock_libre) VALUES (?, ?, ?, ?)');
                $sumLibre = 0;
                foreach ($coloresForm as $cf) {
                    $insMc->execute([$newId, $cf['nombre'], $cf['hex'], $cf['stock_libre']]);
                    $sumLibre += $cf['stock_libre'];
                }
                // Si el color del IMEI inicial no estaba en la lista, agregarlo con 0 stock libre
                if ($imei1Ini !== '' && $imeiColorIni !== '') {
                    $insMc->execute([$newId, $imeiColorIni, guessColorHex($imeiColorIni), 0]);
                }
                syncModeloStockLibre($pdo, $newId);

                if ($imei1Ini !== '') {
                    $pdo->prepare("INSERT INTO imeis (modelo_id, imei1, imei2, color, estado, origen) VALUES (?, ?, ?, ?, 'disponible', 'registrado')")
                        ->execute([$newId, $imei1Ini, $imei2Ini !== '' ? $imei2Ini : null, $imeiColorIni ?: null]);
                    $pdo->prepare("INSERT INTO movimientos_stock (modelo_id, tipo, cantidad, detalle, usuario_id) VALUES (?, 'ingreso', 1, ?, ?)")
                        ->execute([$newId, "Primera unidad ($imeiColorIni) · IMEI $imei1Ini", (int)$user['id']]);
                }
                if ($sumLibre > 0) {
                    $pdo->prepare("INSERT INTO movimientos_stock (modelo_id, tipo, cantidad, detalle, usuario_id) VALUES (?, 'ingreso', ?, 'Stock inicial por colores al crear modelo', ?)")
                        ->execute([$newId, $sumLibre, (int)$user['id']]);
                }

                $pdo->commit();
                setFlash('success', "Modelo $marca $modelo ($ram/$almacenamiento) creado con su foto, ficha técnica y colores.");
            } catch (Throwable $e) {
                $pdo->rollBack();
                setFlash('danger', 'Error al guardar el modelo: ' . $e->getMessage());
            }
        }
        header('Location: catalogo.php');
        exit;
    }

    if ($accion === 'agregar_imei') {
        $modeloId = (int)($_POST['modelo_id'] ?? 0);
        $imei1 = cleanImei($_POST['imei1'] ?? '');
        $imei2 = cleanImei($_POST['imei2'] ?? '');
        $colorImei = trim((string)($_POST['color_imei'] ?? ''));
        $nuevoColorImei = trim((string)($_POST['nuevo_color_imei'] ?? ''));
        if ($nuevoColorImei !== '') {
            $colorImei = $nuevoColorImei;
        }
        $convertirLibre = !empty($_POST['convertir_libre']);

        if ($modeloId <= 0 || !isValidImei15($imei1)) {
            setFlash('danger', 'El IMEI 1 debe tener exactamente 15 dígitos numéricos.');
            header('Location: catalogo.php');
            exit;
        }
        if ($imei2 !== '' && (!isValidImei15($imei2) || $imei2 === $imei1)) {
            setFlash('danger', 'El IMEI 2 debe tener 15 dígitos numéricos y ser distinto al IMEI 1.');
            header('Location: catalogo.php');
            exit;
        }

        $chk = $pdo->prepare('SELECT imei1, imei2, estado FROM imeis WHERE imei1 IN (?, ?) OR imei2 IN (?, ?) LIMIT 1');
        $probe2 = $imei2 !== '' ? $imei2 : $imei1;
        $chk->execute([$imei1, $probe2, $imei1, $probe2]);
        if ($dup = $chk->fetch()) {
            setFlash('danger', 'Ese IMEI ya se encuentra registrado en el sistema (' . $dup['estado'] . ').');
            header('Location: catalogo.php');
            exit;
        }

        $pdo->beginTransaction();
        try {
            if ($colorImei !== '') {
                $pdo->prepare('INSERT IGNORE INTO modelo_colores (modelo_id, nombre, hex, stock_libre) VALUES (?, ?, ?, 0)')
                    ->execute([$modeloId, $colorImei, guessColorHex($colorImei)]);
            }

            $pdo->prepare("INSERT INTO imeis (modelo_id, imei1, imei2, color, estado, origen) VALUES (?, ?, ?, ?, 'disponible', 'registrado')")
                ->execute([$modeloId, $imei1, $imei2 !== '' ? $imei2 : null, $colorImei ?: null]);

            if ($convertirLibre && $colorImei !== '') {
                $pdo->prepare('UPDATE modelo_colores SET stock_libre = GREATEST(0, stock_libre - 1) WHERE modelo_id = ? AND nombre = ?')
                    ->execute([$modeloId, $colorImei]);
                syncModeloStockLibre($pdo, $modeloId);
                $detalle = "Asignación de IMEI $imei1 ($colorImei) sobre stock libre";
                $cantMov = 0;
            } else {
                $detalle = "Ingreso de unidad ($colorImei) con IMEI $imei1" . ($imei2 ? " / $imei2" : '');
                $cantMov = 1;
            }
            $pdo->prepare("INSERT INTO movimientos_stock (modelo_id, tipo, cantidad, detalle, usuario_id) VALUES (?, 'ingreso', ?, ?, ?)")
                ->execute([$modeloId, $cantMov, $detalle, (int)$user['id']]);
            $pdo->commit();
            setFlash('success', "Unidad con IMEI $imei1 ($colorImei) registrada en stock.");
        } catch (Throwable $e) {
            $pdo->rollBack();
            setFlash('danger', 'No se pudo registrar el IMEI: ' . $e->getMessage());
        }
        header('Location: catalogo.php');
        exit;
    }

    if ($accion === 'ajustar_stock_colores') {
        $modeloId = (int)($_POST['modelo_id'] ?? 0);
        $modo = $_POST['modo'] ?? 'sumar';
        $deltas = $_POST['color_cant'] ?? [];
        $nuevoNombre = trim((string)($_POST['nuevo_color_nombre'] ?? ''));
        $nuevoCant = max(0, (int)($_POST['nuevo_color_cant'] ?? 0));
        $nota = trim((string)($_POST['nota'] ?? ''));

        $pdo->beginTransaction();
        try {
            $diffTotal = 0;
            if (is_array($deltas)) {
                foreach ($deltas as $mcIdRaw => $valRaw) {
                    $mcId = (int)$mcIdRaw;
                    $val = (int)$valRaw;
                    $stMc = $pdo->prepare('SELECT * FROM modelo_colores WHERE id = ? AND modelo_id = ? FOR UPDATE');
                    $stMc->execute([$mcId, $modeloId]);
                    if ($mc = $stMc->fetch()) {
                        $act = (int)$mc['stock_libre'];
                        $nuevo = ($modo === 'fijar') ? max(0, $val) : max(0, $act + $val);
                        $diffTotal += ($nuevo - $act);
                        $pdo->prepare('UPDATE modelo_colores SET stock_libre = ? WHERE id = ?')->execute([$nuevo, $mcId]);
                    }
                }
            }
            if ($nuevoNombre !== '') {
                $pdo->prepare('INSERT INTO modelo_colores (modelo_id, nombre, hex, stock_libre) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE stock_libre = stock_libre + VALUES(stock_libre)')
                    ->execute([$modeloId, $nuevoNombre, guessColorHex($nuevoNombre), $nuevoCant]);
                $diffTotal += $nuevoCant;
            }

            syncModeloStockLibre($pdo, $modeloId);
            if ($diffTotal !== 0) {
                $tipo = $diffTotal > 0 ? 'ingreso' : 'ajuste';
                $det = $nota !== '' ? $nota : 'Actualización de stock libre por colores (' . ($diffTotal > 0 ? "+$diffTotal" : (string)$diffTotal) . ')';
                $pdo->prepare('INSERT INTO movimientos_stock (modelo_id, tipo, cantidad, detalle, usuario_id) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$modeloId, $tipo, $diffTotal, $det, (int)$user['id']]);
            }
            $pdo->commit();
            setFlash('success', 'Stock por colores actualizado correctamente.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            setFlash('danger', 'No se pudo actualizar el stock por colores: ' . $e->getMessage());
        }
        header('Location: catalogo.php');
        exit;
    }

    if ($accion === 'eliminar_imei') {
        $imeiId = (int)($_POST['imei_id'] ?? 0);
        $st = $pdo->prepare("SELECT * FROM imeis WHERE id = ? AND estado = 'disponible' LIMIT 1");
        $st->execute([$imeiId]);
        if ($im = $st->fetch()) {
            $pdo->prepare('DELETE FROM imeis WHERE id = ?')->execute([$imeiId]);
            $pdo->prepare("INSERT INTO movimientos_stock (modelo_id, tipo, cantidad, detalle, usuario_id) VALUES (?, 'ajuste', -1, ?, ?)")
                ->execute([(int)$im['modelo_id'], 'Baja de IMEI disponible ' . $im['imei1'], (int)$user['id']]);
            setFlash('info', 'IMEI ' . $im['imei1'] . ' retirado del stock disponible.');
        }
        header('Location: catalogo.php');
        exit;
    }

    if ($accion === 'toggle_modelo') {
        $modeloId = (int)($_POST['modelo_id'] ?? 0);
        $pdo->prepare('UPDATE modelos SET activo = IF(activo = 1, 0, 1) WHERE id = ?')->execute([$modeloId]);
        setFlash('info', 'Estado del modelo actualizado.');
        header('Location: catalogo.php');
        exit;
    }
}

// Filtros GET
$q = trim((string)($_GET['q'] ?? ''));
$marcaFiltro = trim((string)($_GET['marca'] ?? ''));
$stockFiltro = trim((string)($_GET['stock'] ?? ''));
$verInactivos = $jefe && !empty($_GET['inactivos']);

$where = [];
$params = [];

if (!$verInactivos) {
    $where[] = 'm.activo = 1';
}
if ($marcaFiltro !== '') {
    $where[] = 'm.marca = ?';
    $params[] = $marcaFiltro;
}
if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = "(CONCAT(m.marca, ' ', m.modelo, ' ', m.ram, ' ', m.almacenamiento, ' ', COALESCE(m.color,''), ' ', COALESCE(m.ficha_json,'')) LIKE ?
                 OR EXISTS (SELECT 1 FROM modelo_colores mcx WHERE mcx.modelo_id = m.id AND mcx.nombre LIKE ?)
                 OR EXISTS (SELECT 1 FROM imeis ix WHERE ix.modelo_id = m.id AND (ix.imei1 LIKE ? OR ix.imei2 LIKE ?)))";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
$havingSql = '';
if ($stockFiltro === 'disponible') {
    $havingSql = 'HAVING stock_total > 0';
} elseif ($stockFiltro === 'bajo') {
    $havingSql = 'HAVING stock_total <= m.stock_minimo';
} elseif ($stockFiltro === 'agotado') {
    $havingSql = 'HAVING stock_total = 0';
}

$sql = "
    SELECT m.*,
           COALESCE(SUM(CASE WHEN i.estado = 'disponible' THEN 1 ELSE 0 END), 0) AS imeis_disp,
           (m.stock_libre + COALESCE(SUM(CASE WHEN i.estado = 'disponible' THEN 1 ELSE 0 END), 0)) AS stock_total
    FROM modelos m
    LEFT JOIN imeis i ON i.modelo_id = m.id
    $whereSql
    GROUP BY m.id
    $havingSql
    ORDER BY m.activo DESC, m.marca ASC, m.modelo ASC, m.ram ASC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$modelos = $stmt->fetchAll();

// IMEIs disponibles agrupados por modelo
$imeisPorModelo = [];
foreach ($pdo->query("SELECT id, modelo_id, imei1, imei2, color FROM imeis WHERE estado = 'disponible' ORDER BY id DESC") as $imRow) {
    $imeisPorModelo[(int)$imRow['modelo_id']][] = $imRow;
}

// Desglose de stock por color de cada modelo
$coloresPorModelo = getColorBreakdownForModels($pdo);

$marcas = $pdo->query("SELECT DISTINCT marca FROM modelos WHERE activo = 1 ORDER BY marca ASC")->fetchAll(PDO::FETCH_COLUMN);

renderHeader('Precios, Fichas y Stock por Color', 'catalogo');
?>

<style>
.phone-thumb-box {
    width: 84px;
    height: 74px;
    border-radius: 14px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
    cursor: pointer;
}
.phone-thumb-box img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}
.color-stock-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 9px;
    border-radius: 999px;
    font-size: 0.74rem;
    font-weight: 700;
    border: 1px solid #CBD5E1;
    background: #FFFFFF;
}
.color-stock-pill.in-stock {
    border-color: #C4D4CA;
    background: #E8EFEB;
    color: #4F6A5C;
}
.color-stock-pill.out-stock {
    border-color: #E2E8F0;
    background: #F8FAFC;
    color: #94A3B8;
    text-decoration: line-through;
}
.color-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    border: 1px solid rgba(15, 23, 42, 0.25);
    flex-shrink: 0;
}
.spec-mini-line {
    font-size: 0.75rem;
    color: #475569;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
body.modo-cliente .hide-on-client {
    display: none !important;
}
.compare-floating-bar {
    position: fixed;
    bottom: 22px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 1045;
    background: #111827;
    color: #FFFFFF;
    padding: 10px 18px;
    border-radius: 999px;
    box-shadow: 0 12px 30px rgba(17, 24, 39, 0.35);
    display: none;
    align-items: center;
    gap: 12px;
}
@media (max-width: 991px) {
    .compare-floating-bar { bottom: 78px; }
}
</style>

<div class="cs-page-header">
    <div>
        <h1 class="cs-page-title"><i class="fas fa-mobile-screen-button text-primary me-2"></i>Precios, Fichas y Stock por Color</h1>
        <p class="cs-page-sub">
            Consulta fotos, características técnicas para asesorar al cliente y unidades exactas disponibles o agotadas por color.
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-dark fw-bold rounded-3 px-3 py-2" id="btnModoCliente" onclick="toggleModoCliente()">
            <i class="fas fa-eye me-1"></i> <span>Modo Mostrar a Cliente</span>
        </button>
        <?php if ($jefe): ?>
            <button type="button" class="btn btn-dark fw-bold rounded-3 px-3 py-2 hide-on-client" onclick="openNuevoModelo(true)">
                <i class="fas fa-camera text-info me-1"></i> Escanear Caja Nueva
            </button>
            <button type="button" class="btn btn-gradient px-3 py-2 hide-on-client" onclick="openNuevoModelo(false)">
                <i class="fas fa-plus me-1"></i> Nuevo Modelo
            </button>
        <?php endif; ?>
        <a href="vender.php" class="btn btn-outline-success fw-bold rounded-3 px-3 py-2">
            <i class="fas fa-bolt me-1"></i> Ir a Vender
        </a>
    </div>
</div>

<!-- Barra de búsqueda y filtros -->
<div class="cs-card mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-12 col-md-5">
            <label class="form-label small fw-bold text-muted mb-1">Buscar equipo, característica, color o IMEI</label>
            <div class="input-group">
                <input type="text" name="q" id="filtroQ" class="form-control" placeholder="Ej. A55, 200 MP, Azul, NFC, 5G o IMEI..." value="<?= e($q) ?>">
                <button type="button" class="btn btn-outline-secondary" onclick="openImeiScanner('filtroQ')" title="Escanear IMEI">
                    <i class="fas fa-barcode"></i>
                </button>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small fw-bold text-muted mb-1">Marca</label>
            <select name="marca" class="form-select">
                <option value="">Todas las marcas</option>
                <?php foreach ($marcas as $mc): ?>
                    <option value="<?= e($mc) ?>" <?= $marcaFiltro === $mc ? 'selected' : '' ?>><?= e($mc) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-bold text-muted mb-1">Estado Stock</label>
            <select name="stock" class="form-select">
                <option value="">Todos</option>
                <option value="disponible" <?= $stockFiltro === 'disponible' ? 'selected' : '' ?>>Con stock</option>
                <option value="bajo" <?= $stockFiltro === 'bajo' ? 'selected' : '' ?>>Stock bajo</option>
                <option value="agotado" <?= $stockFiltro === 'agotado' ? 'selected' : '' ?>>Agotados</option>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary fw-bold w-100 rounded-3">Filtrar</button>
            <?php if ($q !== '' || $marcaFiltro !== '' || $stockFiltro !== ''): ?>
                <a href="catalogo.php" class="btn btn-light border rounded-3" title="Limpiar"><i class="fas fa-xmark"></i></a>
            <?php endif; ?>
        </div>
        <?php if ($jefe): ?>
            <div class="col-12 mt-2 hide-on-client">
                <div class="form-check form-switch small">
                    <input class="form-check-input" type="checkbox" id="chkInactivos" name="inactivos" value="1" <?= $verInactivos ? 'checked' : '' ?> onchange="this.form.submit()">
                    <label class="form-check-label text-muted" for="chkInactivos">Mostrar también modelos archivados/inactivos</label>
                </div>
            </div>
        <?php endif; ?>
    </form>
</div>

<!-- Catálogo -->
<?php
$catalogoJsPayload = [];
if (empty($modelos)):
?>
    <div class="cs-card text-center py-5 text-muted">
        <i class="fas fa-box-open fa-3x mb-3 opacity-50"></i>
        <h5 class="fw-bold">No se encontraron celulares con ese criterio</h5>
        <p class="small mb-0">Prueba limpiando los filtros<?= $jefe ? ' o registra un nuevo modelo en el catálogo' : '' ?>.</p>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($modelos as $m):
            $mid = (int)$m['id'];
            $stockTotal = (int)$m['stock_total'];
            $imeisDisp = (int)$m['imeis_disp'];
            $stockLibre = (int)$m['stock_libre'];
            $esBajo = $stockTotal <= (int)$m['stock_minimo'];
            $listaImeis = $imeisPorModelo[$mid] ?? [];
            $coloresModel = $coloresPorModelo[$mid] ?? [];
            $ficha = json_decode((string)($m['ficha_json'] ?? ''), true) ?: [];
            $storedImage = trim((string)($m['imagen'] ?? ''));
            $imgSrc = $storedImage !== '' ? $storedImage : 'assets/img/logo-modern.svg';
            $specEntry = findPhoneSpecsInCatalog((string)$m['marca'], (string)$m['modelo']);
            if ($specEntry && ($storedImage === '' || $imgSrc === 'assets/img/logo-modern.svg' || str_starts_with($imgSrc, 'https://fdn2.gsmarena.com/vv/bigpic/'))) {
                // Corregir imágenes automáticas antiguas que usaban un nombre genérico inválido.
                $imgSrc = ensureLocalPhoneImage((string)$m['marca'], (string)$m['modelo'], $specEntry, (string)($m['color'] ?? ''));
            }
            $margen = (float)$m['precio_venta'] - (float)$m['precio_compra'];

            $catalogoJsPayload[$mid] = [
                'id' => $mid,
                'marca' => $m['marca'],
                'modelo' => $m['modelo'],
                'ram' => $m['ram'],
                'almacenamiento' => $m['almacenamiento'],
                'condicion' => $m['condicion'],
                'imagen' => $imgSrc,
                'precio_venta' => (float)$m['precio_venta'],
                'precio_minimo' => (float)$m['precio_minimo'],
                'garantia_dias' => (int)$m['garantia_dias'],
                'stock_total' => $stockTotal,
                'stock_libre' => $stockLibre,
                'imeis_disp' => $imeisDisp,
                'colores' => $coloresModel,
                'ficha' => $ficha,
            ];
            if ($jefe) {
                $catalogoJsPayload[$mid]['precio_compra'] = (float)$m['precio_compra'];
                $catalogoJsPayload[$mid]['stock_minimo'] = (int)$m['stock_minimo'];
                $catalogoJsPayload[$mid]['color'] = $m['color'];
            }
        ?>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="cs-card h-100 d-flex flex-column justify-content-between <?= !(int)$m['activo'] ? 'opacity-50' : '' ?>">
                    <div>
                        <!-- Encabezado con Foto + Título + Estado Stock -->
                        <div class="d-flex gap-3 align-items-center mb-2">
                            <div class="phone-thumb-box" onclick="openFichaModal(<?= $mid ?>)" title="Ver ficha técnica completa">
                                <img src="<?= e($imgSrc) ?>" alt="<?= e($m['marca'] . ' ' . $m['modelo']) ?>" onerror="this.onerror=null;this.src='assets/img/logo-modern.svg';">
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                                    <span class="badge <?= $m['condicion'] === 'nuevo' ? 'badge-soft-emerald' : 'badge-soft-amber' ?> rounded-pill text-uppercase" style="font-size:0.65rem;">
                                        <?= e($m['condicion']) ?>
                                    </span>
                                    <?php if ($stockTotal <= 0): ?>
                                        <span class="badge bg-danger rounded-pill">Agotado (0)</span>
                                    <?php elseif ($esBajo): ?>
                                        <span class="badge bg-warning text-dark rounded-pill">Stock: <?= $stockTotal ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-success rounded-pill">Total: <?= $stockTotal ?></span>
                                    <?php endif; ?>
                                </div>
                                <h5 class="fw-bolder mb-1 text-truncate" style="cursor:pointer;" onclick="openFichaModal(<?= $mid ?>)">
                                    <?= e($m['marca'] . ' ' . $m['modelo']) ?>
                                </h5>
                                <div class="d-flex flex-wrap gap-1">
                                    <span class="badge badge-soft-blue rounded-3" style="font-size:0.71rem;">RAM <?= e($m['ram']) ?></span>
                                    <span class="badge badge-soft-blue rounded-3" style="font-size:0.71rem;"><?= e($m['almacenamiento']) ?></span>
                                    <span class="badge badge-soft-slate rounded-3" style="font-size:0.71rem;"><?= (int)$m['garantia_dias'] ?>d gar.</span>
                                </div>
                            </div>
                        </div>

                        <!-- Resumen rápido de características para el vendedor -->
                        <?php if (!empty($ficha)): ?>
                            <div class="p-2 px-3 rounded-3 mb-2" style="background:#F8FAFC;border:1px dashed #CBD5E1;">
                                <div class="spec-mini-line"><i class="fas fa-mobile-screen text-primary me-1"></i><?= e($ficha['pantalla'] ?? '-') ?></div>
                                <div class="spec-mini-line"><i class="fas fa-camera text-info me-1"></i><?= e($ficha['camara_principal'] ?? '-') ?></div>
                                <div class="spec-mini-line"><i class="fas fa-battery-full text-success me-1"></i><?= e(($ficha['bateria'] ?? '') . (!empty($ficha['carga']) ? ' · ' . $ficha['carga'] : '')) ?></div>
                            </div>
                        <?php endif; ?>

                        <!-- Stock detallado por Color (cuántos quedan y cuáles están agotados) -->
                        <div class="mb-2">
                            <div class="small fw-bold text-muted mb-1" style="font-size:0.72rem;">
                                <i class="fas fa-palette me-1"></i>Stock por Colores:
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach ($coloresModel as $cm):
                                    $enStk = $cm['total'] > 0;
                                ?>
                                    <span class="color-stock-pill <?= $enStk ? 'in-stock' : 'out-stock' ?>"
                                          title="<?= $enStk ? "{$cm['total']} disponible(s) ({$cm['imeis_disp']} con IMEI, {$cm['stock_libre']} libre)" : 'Color sin unidades disponibles' ?>">
                                        <span class="color-dot" style="background:<?= e($cm['hex']) ?>;"></span>
                                        <span><?= e($cm['nombre']) ?>: <?= $enStk ? $cm['total'] : '0' ?></span>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Bloque de Precios -->
                        <div class="p-2 px-3 rounded-3 my-2" style="background:#F8FAFC;border:1px solid #E2E8F0;">
                            <div class="d-flex align-items-baseline justify-content-between">
                                <span class="small text-muted fw-semibold">Precio Venta:</span>
                                <span class="fs-5 fw-bolder text-primary"><?= money($m['precio_venta']) ?></span>
                            </div>
                            <div class="d-flex align-items-baseline justify-content-between mt-1 hide-on-client">
                                <span class="small text-muted">Precio mínimo permitido:</span>
                                <span class="small fw-bold text-dark"><?= money($m['precio_minimo']) ?></span>
                            </div>
                            <?php if ($jefe): ?>
                                <div class="d-flex align-items-baseline justify-content-between mt-1 pt-1 border-top hide-on-client">
                                    <span class="small text-muted"><i class="fas fa-lock me-1"></i>Costo / Margen:</span>
                                    <span class="small fw-bold text-success">
                                        <?= money($m['precio_compra']) ?> (+<?= money($margen) ?>)
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- IMEIs desplegables -->
                        <div class="d-flex align-items-center justify-content-between small text-muted mb-2 hide-on-client">
                            <span style="font-size:0.74rem;">
                                <i class="fas fa-barcode me-1"></i><?= $imeisDisp ?> con IMEI · <?= $stockLibre ?> libre(s)
                            </span>
                            <?php if ($imeisDisp > 0): ?>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold"
                                        data-bs-toggle="collapse" data-bs-target="#imeisBox<?= $mid ?>">
                                    Ver IMEIs (<?= $imeisDisp ?>)
                                </button>
                            <?php endif; ?>
                        </div>

                        <?php if ($imeisDisp > 0): ?>
                            <div class="collapse mb-2 hide-on-client" id="imeisBox<?= $mid ?>">
                                <div class="p-2 rounded-3 bg-light border small" style="max-height:130px;overflow-y:auto;">
                                    <?php foreach ($listaImeis as $li): ?>
                                        <div class="d-flex align-items-center justify-content-between py-1 border-bottom">
                                            <div class="mono" style="font-size:0.73rem;">
                                                <strong><?= e($li['imei1']) ?></strong>
                                                <?php if ($li['color']): ?><span class="badge bg-secondary ms-1"><?= e($li['color']) ?></span><?php endif; ?>
                                            </div>
                                            <?php if ($jefe): ?>
                                                <form method="POST" onsubmit="return confirm('¿Retirar este IMEI del stock disponible?');">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="accion" value="eliminar_imei">
                                                    <input type="hidden" name="imei_id" value="<?= (int)$li['id'] ?>">
                                                    <button type="submit" class="btn btn-sm text-danger p-0 px-1">
                                                        <i class="fas fa-trash-can"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Botonera inferior -->
                    <div class="d-flex flex-wrap gap-1 pt-2 border-top">
                        <button type="button" class="btn btn-sm btn-outline-dark fw-bold rounded-3 px-2" onclick="openFichaModal(<?= $mid ?>)" title="Ver Ficha Técnica Completa y Colores">
                            <i class="fas fa-circle-info text-info me-1"></i> Ficha
                        </button>
                        <button type="button" class="btn btn-sm btn-light border rounded-3 px-2 btn-compare-toggle" id="btnCmp<?= $mid ?>" onclick="toggleComparar(<?= $mid ?>)" title="Comparar con otro equipo">
                            <i class="fas fa-scale-balanced"></i>
                        </button>

                        <?php if ($stockTotal > 0 && (int)$m['activo'] === 1): ?>
                            <a href="vender.php?modelo_id=<?= $mid ?>" class="btn btn-sm btn-gradient flex-grow-1 py-1">
                                <i class="fas fa-bolt me-1"></i> Vender
                            </a>
                        <?php else: ?>
                            <button type="button" class="btn btn-sm btn-secondary flex-grow-1 py-1" disabled>Agotado</button>
                        <?php endif; ?>

                        <?php if ($jefe): ?>
                            <button type="button" class="btn btn-sm btn-outline-primary fw-bold rounded-3 px-2 hide-on-client"
                                    onclick="openStockModal(<?= $mid ?>)" title="Ingresar Stock o IMEIs por Color">
                                <i class="fas fa-plus"></i> Stock
                            </button>
                            <button type="button" class="btn btn-sm btn-light border rounded-3 px-2 hide-on-client"
                                    onclick="openClonarModelo(<?= $mid ?>)" title="Duplicar variante">
                                <i class="fas fa-copy text-primary"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-light border rounded-3 px-2 hide-on-client"
                                    onclick="openEditarModelo(<?= $mid ?>)" title="Editar modelo y ficha">
                                <i class="fas fa-pen"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Barra Flotante de Comparación -->
<div class="compare-floating-bar no-print" id="compareBar">
    <span><i class="fas fa-scale-balanced text-info me-1"></i> <strong id="compareCountLbl">0</strong>/2 seleccionados</span>
    <button type="button" class="btn btn-sm btn-info fw-bold text-dark rounded-pill px-3" id="btnOpenCompare" onclick="mostrarComparacion()">
        Comparar Lado a Lado
    </button>
    <button type="button" class="btn btn-sm btn-outline-light rounded-pill py-0 px-2" onclick="limpiarComparacion()">✕</button>
</div>

<!-- Modal: Ficha Técnica Completa, Colores y Argumento para Vendedor -->
<div class="modal fade" id="fichaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-1">
                <div>
                    <span class="badge badge-soft-blue rounded-pill mb-1" id="fc_condicion">NUEVO</span>
                    <h4 class="modal-title fw-bolder mb-0" id="fc_titulo">Equipo</h4>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 align-items-center mb-3">
                    <div class="col-12 col-md-5 text-center">
                        <div class="p-3 rounded-4 border bg-light">
                            <img id="fc_img" src="" alt="Equipo" style="max-width:100%;max-height:200px;object-fit:contain;">
                        </div>
                    </div>
                    <div class="col-12 col-md-7">
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <span class="badge bg-primary fs-6 px-3 py-2 rounded-3" id="fc_memoria">8GB / 256GB</span>
                            <span class="badge bg-dark fs-6 px-3 py-2 rounded-3" id="fc_garantia">90 días gar.</span>
                        </div>
                        <div class="p-3 rounded-4 border mb-2" style="background:#F8FAFC;">
                            <div class="small text-muted">Precio de Venta</div>
                            <div class="fs-3 fw-bolder text-primary" id="fc_precio">Bs. 0.00</div>
                            <div class="small text-muted hide-on-client" id="fc_minimo"></div>
                        </div>

                        <!-- Guía rápida de argumento comercial para el vendedor -->
                        <div class="p-3 rounded-4" style="background:#ECFDF5;border:1px solid #A7F3D0;">
                            <div class="small fw-bolder text-success mb-1">
                                <i class="fas fa-lightbulb me-1"></i>¿Qué destacar al cliente?
                            </div>
                            <p class="small mb-0 text-dark" id="fc_resumen"></p>
                        </div>
                    </div>
                </div>

                <!-- Disponibilidad exacta por Colores -->
                <div class="mb-3">
                    <h6 class="fw-bolder mb-2"><i class="fas fa-palette text-primary me-1"></i>Colores de Fábrica y Disponibilidad en Tienda</h6>
                    <div id="fc_colores_grid" class="d-flex flex-wrap gap-2"></div>
                </div>

                <!-- Tabla de Especificaciones Técnicas Completas -->
                <h6 class="fw-bolder mb-2"><i class="fas fa-microchip text-primary me-1"></i>Especificaciones Técnicas Completas</h6>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle mb-0 small">
                        <tbody id="fc_specs_tbody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-0 justify-content-between">
                <button type="button" class="btn btn-outline-dark btn-sm fw-bold rounded-3" onclick="toggleModoCliente()">
                    <i class="fas fa-eye me-1"></i> Alternar Modo Cliente
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cerrar</button>
                    <a href="#" id="fc_btn_vender" class="btn btn-gradient px-4">
                        <i class="fas fa-bolt me-1"></i> Vender este Equipo
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Comparador Lado a Lado de 2 Equipos -->
<div class="modal fade" id="compararModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bolder"><i class="fas fa-scale-balanced text-primary me-2"></i>Comparativa Lado a Lado</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="compararBody"></div>
        </div>
    </div>
</div>

<?php if ($jefe): ?>
<!-- Modal Crear / Editar Modelo con Recuperación Automática de Foto, Ficha y Colores (Solo Jefe) -->
<div class="modal fade" id="modeloModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" enctype="multipart/form-data" class="modal-content rounded-4 border-0 shadow">
            <?= csrfField() ?>
            <input type="hidden" name="accion" value="guardar_modelo">
            <input type="hidden" name="id" id="mod_id" value="0">
            <input type="hidden" name="imagen_actual" id="mod_imagen_actual" value="">
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold" id="modeloModalTitle">Nuevo Modelo de Celular</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">

                <!-- Panel Inteligente: Escáner de Etiqueta de Caja + Autocompletado Rápido -->
                <div id="smartAssistPanel" class="label-assist-panel p-3 rounded-4 mb-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <div>
                            <div class="fw-bold">
                                <i class="fas fa-wand-magic-sparkles text-info me-1"></i>Autocompletar desde Etiqueta o por Modelo
                            </div>
                            <small class="label-assist-hint">
                                Fotografía la etiqueta completa, de cerca y sin reflejos. Se llenarán los datos legibles; revísalos antes de guardar.
                            </small>
                        </div>
                        <div class="label-scan-actions d-flex flex-wrap gap-2">
                            <input type="file" id="inpLabelPhoto" accept="image/*" capture="environment" class="d-none" onchange="onLabelFileChosen(this, 'modelo')">
                            <button type="button" class="btn btn-sm btn-info fw-bold text-dark rounded-3 px-3" onclick="document.getElementById('inpLabelPhoto').click()">
                                <i class="fas fa-camera me-1"></i> Foto Etiqueta
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-light fw-bold rounded-3" onclick="toggleLiveLabelCam()">
                                <i class="fas fa-video me-1"></i> Cámara Web
                            </button>
                        </div>
                    </div>

                    <div id="liveCamBox" class="d-none mt-2 p-2 rounded-3" style="background:rgba(0,0,0,0.4);">
                        <div class="label-live-frame">
                            <video id="labelLiveVideo" playsinline muted></video>
                            <span class="label-live-guide" aria-hidden="true"></span>
                        </div>
                        <p class="label-camera-tip mb-1">Centra la etiqueta y evita reflejos antes de capturar.</p>
                        <div class="d-flex justify-content-center gap-2 mt-2">
                            <button type="button" class="btn btn-sm btn-success fw-bold px-3" onclick="capturarDesdeLiveCam()">
                                <i class="fas fa-camera-retro me-1"></i> Capturar Ahora
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-light" onclick="cerrarLiveCam()">Cancelar</button>
                        </div>
                    </div>

                    <div id="labelProgressWrap" class="d-none mt-2">
                        <div class="d-flex align-items-center gap-2">
                            <img id="labelThumbPreview" src="" alt="Etiqueta" class="d-none" style="width:50px;height:50px;object-fit:cover;border-radius:8px;">
                            <div class="flex-grow-1">
                                <div id="labelStatusText" class="small fw-semibold mb-1" style="color:#CAD8D4;">Analizando...</div>
                                <div class="progress" style="height:6px;background:rgba(255,255,255,0.15);">
                                    <div id="labelProgressBar" class="progress-bar bg-info" style="width:0%"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="existingModelAlert" class="alert alert-warning py-2 px-3 mt-2 mb-0 small border-0 rounded-3 d-none text-dark"></div>

                    <div class="mt-2 pt-2" style="border-top:1px solid rgba(255,255,255,0.12);">
                        <input type="text" id="inpQuickCatalog" class="form-control form-control-sm" placeholder="Buscar modelo comercial (A55, Note 13, iPhone 15, Honor Magic6)..." oninput="filtrarModelosPopulares(this.value)">
                        <div id="quickCatalogResults" class="d-flex flex-wrap gap-1 mt-1"></div>
                    </div>
                </div>

                <!-- Datos principales -->
                <div class="row g-3">
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-bold mb-1">Marca *</label>
                        <input type="text" name="marca" id="mod_marca" class="form-control" placeholder="Samsung, Xiaomi..." required>
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            <?php foreach (['Samsung','Xiaomi','Apple','Honor','Motorola','Infinix','Tecno'] as $bChip): ?>
                                <button type="button" class="btn btn-light border py-0 px-2" style="font-size:0.67rem;" onclick="document.getElementById('mod_marca').value='<?= $bChip ?>'"><?= $bChip ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-6 col-md-5">
                        <label class="form-label small fw-bold mb-1">Modelo *</label>
                        <div class="input-group">
                            <input type="text" name="modelo" id="mod_modelo" class="form-control" placeholder="Ej. Galaxy A55" required onblur="autoFetchSpecsIfEmpty()">
                            <button type="button" class="btn btn-outline-primary fw-bold" onclick="cargarFichaAutomaticaPorModelo(true)" title="Recuperar Foto, Colores y Características automáticamente">
                                <i class="fas fa-wand-magic-sparkles"></i> Ficha
                            </button>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-bold mb-1">Condición *</label>
                        <select name="condicion" id="mod_condicion" class="form-select">
                            <option value="nuevo">Nuevo (Sellado)</option>
                            <option value="seminuevo">Seminuevo</option>
                        </select>
                    </div>

                    <div class="col-4 col-md-4">
                        <label class="form-label small fw-bold mb-1">RAM *</label>
                        <input type="text" name="ram" id="mod_ram" class="form-control" placeholder="Ej. 8GB" required>
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            <?php foreach (['4GB','6GB','8GB','12GB','16GB'] as $rChip): ?>
                                <button type="button" class="btn btn-light border py-0 px-1" style="font-size:0.67rem;" onclick="document.getElementById('mod_ram').value='<?= $rChip ?>'"><?= $rChip ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-4 col-md-4">
                        <label class="form-label small fw-bold mb-1">Memoria *</label>
                        <input type="text" name="almacenamiento" id="mod_alm" class="form-control" placeholder="Ej. 256GB" required>
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            <?php foreach (['64GB','128GB','256GB','512GB','1TB'] as $mChip): ?>
                                <button type="button" class="btn btn-light border py-0 px-1" style="font-size:0.67rem;" onclick="document.getElementById('mod_alm').value='<?= $mChip ?>'"><?= $mChip ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-4 col-md-4">
                        <label class="form-label small fw-bold mb-1">Garantía (días)</label>
                        <input type="number" name="garantia_dias" id="mod_garantia" class="form-control" min="0" value="90">
                    </div>

                    <!-- Vista previa de Imagen + Colores Oficiales y su Stock Inicial -->
                    <div class="col-12">
                        <div class="p-3 rounded-4 border" style="background:#F8FAFC;">
                            <div class="row g-3 align-items-center">
                                <div class="col-12 col-md-3 text-center">
                                    <img id="mod_img_preview" src="assets/img/logo-modern.svg" alt="Preview" style="width:96px;height:86px;object-fit:contain;border-radius:12px;background:#FFF;border:1px solid #CBD5E1;padding:4px;">
                                    <div class="mt-1">
                                        <label class="btn btn-sm btn-light border py-0 px-2" style="font-size:0.7rem;cursor:pointer;">
                                            <i class="fas fa-upload me-1"></i>Cambiar foto
                                            <input type="file" name="imagen_file" accept="image/*" class="d-none" onchange="previewCustomPhoneImg(this)">
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12 col-md-9">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="small fw-bolder text-primary">
                                            <i class="fas fa-palette me-1"></i>Colores del Modelo · Cantidad Inicial por Color
                                        </span>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-pill" style="font-size:0.73rem;" onclick="addColorRowForm('', '#2563EB', 0)">
                                            + Agregar color
                                        </button>
                                    </div>
                                    <div id="modColoresContainer" class="d-flex flex-column gap-1"></div>
                                    <div class="form-text mt-2">Ingresa cuántas unidades tienes de cada color. Puedes registrar lotes sin IMEI; deja 0 si aún no recibiste ese color.</div>
                                    <input type="hidden" name="color" id="mod_color" value="">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Ficha Técnica Recuperada (desplegable para revisar/ajustar) -->
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <button class="btn btn-sm btn-link text-decoration-none fw-bold p-0" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSpecsEdit">
                                <i class="fas fa-list-ul me-1"></i> Ver / Editar Características Técnicas Recuperadas <span id="specsLoadedBadge" class="badge bg-success ms-1 d-none">Autocompletada</span>
                            </button>
                        </div>
                        <div class="collapse mt-2" id="collapseSpecsEdit">
                            <div class="p-3 rounded-3 border bg-light row g-2">
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-0">Pantalla</label>
                                    <input type="text" name="spec_pantalla" id="spec_pantalla" class="form-control form-control-sm">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-0">Procesador</label>
                                    <input type="text" name="spec_procesador" id="spec_procesador" class="form-control form-control-sm">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-0">Cámara Trasera</label>
                                    <input type="text" name="spec_camara_principal" id="spec_camara_principal" class="form-control form-control-sm">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-0">Cámara Frontal</label>
                                    <input type="text" name="spec_camara_frontal" id="spec_camara_frontal" class="form-control form-control-sm">
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label small fw-semibold mb-0">Batería</label>
                                    <input type="text" name="spec_bateria" id="spec_bateria" class="form-control form-control-sm">
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label small fw-semibold mb-0">Carga</label>
                                    <input type="text" name="spec_carga" id="spec_carga" class="form-control form-control-sm">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label small fw-semibold mb-0">Red / SIM</label>
                                    <input type="text" name="spec_red" id="spec_red" class="form-control form-control-sm">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold mb-0">Extras (NFC, Agua, Huella, Sonido)</label>
                                    <input type="text" name="spec_extras" id="spec_extras" class="form-control form-control-sm">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold mb-0">Resumen comercial para ayudar al vendedor</label>
                                    <textarea name="spec_resumen_venta" id="spec_resumen_venta" rows="2" class="form-control form-control-sm"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- IMEI de primera caja escaneada -->
                    <div class="col-12" id="boxImeiInicial">
                        <div class="p-2 px-3 rounded-3 border" style="background:#F0FDF4;border-color:#BBF7D0 !important;">
                            <div class="small fw-bold text-success mb-2">
                                <i class="fas fa-barcode me-1"></i>IMEI de esta caja (opcional — queda como 1ra unidad física en stock)
                            </div>
                            <div class="row g-2">
                                <div class="col-12 col-md-4">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">IMEI 1</span>
                                        <input type="text" name="imei1_inicial" id="mod_imei1_ini" class="form-control mono" maxlength="15" pattern="\d{15}" placeholder="15 dígitos">
                                        <button type="button" class="btn btn-outline-success" onclick="openImeiScanner('mod_imei1_ini')"><i class="fas fa-camera"></i></button>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">IMEI 2</span>
                                        <input type="text" name="imei2_inicial" id="mod_imei2_ini" class="form-control mono" maxlength="15" pattern="\d{15}" placeholder="Opcional">
                                        <button type="button" class="btn btn-outline-success" onclick="openImeiScanner('mod_imei2_ini')"><i class="fas fa-camera"></i></button>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <input type="text" name="imei_color_inicial" id="mod_imei_color_ini" class="form-control form-control-sm" placeholder="Color de esta caja (ej. Negro)">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12"><hr class="my-1"></div>

                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-bold text-muted">Precio Compra / Costo (Solo Jefe)</label>
                        <input type="number" step="0.01" min="0" name="precio_compra" id="mod_compra" class="form-control" value="0">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-bold text-primary">Precio Venta Lista *</label>
                        <input type="number" step="0.01" min="1" name="precio_venta" id="mod_venta" class="form-control fw-bold" required>
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-bold text-success">Precio Mínimo Autorizado</label>
                        <input type="number" step="0.01" min="0" name="precio_minimo" id="mod_minimo" class="form-control" placeholder="Igual a lista si no hay rebaja">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-bold">Alerta de Stock Mínimo</label>
                        <input type="number" min="0" name="stock_minimo" id="mod_stock_min" class="form-control" value="2">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-gradient px-4">Guardar Modelo</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Híbrido de Stock por Color (Con IMEI o Por Cantidad por Color) -->
<div class="modal fade" id="stockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-1">
                <div>
                    <h5 class="modal-title fw-bold">Registrar Stock por Color</h5>
                    <small class="text-muted fw-semibold" id="stockModalSub"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-pills nav-fill mb-3 bg-light p-1 rounded-3" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active fw-bold small rounded-3" data-bs-toggle="pill" data-bs-target="#tabStockImei" type="button">
                            <i class="fas fa-barcode me-1"></i> Unidad con IMEI + Color
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-bold small rounded-3" data-bs-toggle="pill" data-bs-target="#tabStockLibre" type="button">
                            <i class="fas fa-palette me-1"></i> Lote sin IMEI
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Pestaña 1: Con IMEI y Color -->
                    <div class="tab-pane fade show active" id="tabStockImei">
                        <form method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="accion" value="agregar_imei">
                            <input type="hidden" name="modelo_id" id="stk_imei_modelo_id">

                            <div class="mb-2 p-2 rounded-3 border bg-light d-flex align-items-center justify-content-between">
                                <span class="small fw-semibold text-muted">¿Leer de etiqueta?</span>
                                <input type="file" id="inpStockLabelPhoto" accept="image/*" capture="environment" class="d-none" onchange="onLabelFileChosen(this, 'stock')">
                                <button type="button" class="btn btn-sm btn-outline-primary fw-bold rounded-3" onclick="document.getElementById('inpStockLabelPhoto').click()">
                                    <i class="fas fa-camera me-1"></i> Leer IMEIs y Color
                                </button>
                            </div>
                            <div id="stkLabelStatus" class="small text-primary fw-semibold mb-2 d-none"></div>

                            <div class="mb-2">
                                <label class="form-label small fw-bold mb-1">Color de esta caja *</label>
                                <select name="color_imei" id="stk_color_select" class="form-select form-select-sm fw-bold"></select>
                                <input type="text" name="nuevo_color_imei" id="stk_nuevo_color_imei" class="form-control form-control-sm mt-1" placeholder="O escribe otro color nuevo si no está arriba...">
                            </div>

                            <div class="mb-2">
                                <label class="form-label small fw-bold mb-1">IMEI 1 (15 dígitos) *</label>
                                <div class="input-group">
                                    <input type="text" name="imei1" id="stk_imei1" class="form-control mono" maxlength="15" pattern="\d{15}" placeholder="350000000000000" required>
                                    <button type="button" class="btn btn-outline-primary" onclick="openImeiScanner('stk_imei1')"><i class="fas fa-camera"></i></button>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold mb-1">IMEI 2 (Dual SIM - opcional)</label>
                                <div class="input-group">
                                    <input type="text" name="imei2" id="stk_imei2" class="form-control mono" maxlength="15" pattern="\d{15}" placeholder="Opcional (15 dígitos)">
                                    <button type="button" class="btn btn-outline-primary" onclick="openImeiScanner('stk_imei2')"><i class="fas fa-camera"></i></button>
                                </div>
                            </div>
                            <div class="form-check mb-3" id="boxConvertirLibre">
                                <input class="form-check-input" type="checkbox" name="convertir_libre" value="1" id="chkConvertirLibre">
                                <label class="form-check-label small text-muted" for="chkConvertirLibre">
                                    Descontar 1 del stock libre de ese color al registrar este IMEI
                                </label>
                            </div>
                            <button type="submit" class="btn btn-gradient w-100 py-2">
                                <i class="fas fa-check me-1"></i> Registrar Unidad con IMEI
                            </button>
                        </form>
                    </div>

                    <!-- Pestaña 2: Cantidad por Color -->
                    <div class="tab-pane fade" id="tabStockLibre">
                        <form method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="accion" value="ajustar_stock_colores">
                            <input type="hidden" name="modelo_id" id="stk_libre_modelo_id">

                            <div class="small text-muted p-2 rounded-3 bg-light mb-2">Para registrar varios equipos iguales rápidamente, elige “Sumar”, escribe la cantidad recibida de cada color y guarda. Este lote se controla por cantidad, sin un IMEI individual.</div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold mb-1">Cómo actualizar las cantidades</label>
                                <select name="modo" id="stk_col_modo" class="form-select form-select-sm" onchange="renderTablaStockColores()">
                                    <option value="sumar">Sumar unidades recibidas</option>
                                    <option value="fijar">Reemplazar por la cantidad exacta</option>
                                </select>
                            </div>

                            <div id="stkColoresRows" class="d-flex flex-column gap-2 my-3"></div>

                            <div class="row g-2 mb-2 pt-2 border-top">
                                <div class="col-8">
                                    <input type="text" name="nuevo_color_nombre" class="form-control form-control-sm" placeholder="+ Otro color nuevo (opcional)">
                                </div>
                                <div class="col-4">
                                    <input type="number" min="0" name="nuevo_color_cant" class="form-control form-control-sm" placeholder="Cant." value="0">
                                </div>
                            </div>

                            <div class="mb-3">
                                <input type="text" name="nota" class="form-control form-control-sm" placeholder="Nota / Proveedor (opcional)">
                            </div>
                            <button type="submit" class="btn btn-primary fw-bold w-100 py-2 rounded-3">
                                <i class="fas fa-save me-1"></i> Guardar cantidades
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="assets/js/label-scanner.js?v=<?= (int)(@filemtime(__DIR__ . '/assets/js/label-scanner.js') ?: 1) ?>"></script>
<script>
const CATALOGO_MAP = <?= json_encode($catalogoJsPayload, JSON_UNESCAPED_UNICODE) ?>;
const MONEDA_CAT = <?= json_encode(getConfig()['moneda'] ?? 'Bs.') ?>;
let compareIds = [];
let activeStockModelId = 0;

function fmtBs(n) {
    return MONEDA_CAT + ' ' + (Number(n) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function toggleModoCliente() {
    document.body.classList.toggle('modo-cliente');
    const activo = document.body.classList.contains('modo-cliente');
    const btn = document.getElementById('btnModoCliente');
    if (btn) {
        btn.className = activo ? 'btn btn-success fw-bold rounded-3 px-3 py-2' : 'btn btn-outline-dark fw-bold rounded-3 px-3 py-2';
        btn.querySelector('span').textContent = activo ? 'Modo Cliente ACTIVO (Salir)' : 'Modo Mostrar a Cliente';
    }
}

function openFichaModal(mid) {
    const m = CATALOGO_MAP[mid];
    if (!m) return;
    const f = m.ficha || {};

    document.getElementById('fc_condicion').textContent = (m.condicion || 'nuevo').toUpperCase();
    document.getElementById('fc_titulo').textContent = m.marca + ' ' + m.modelo;
    document.getElementById('fc_img').src = m.imagen || 'assets/img/logo-modern.svg';
    document.getElementById('fc_memoria').textContent = 'RAM ' + m.ram + ' · Memoria ' + m.almacenamiento;
    document.getElementById('fc_garantia').textContent = m.garantia_dias + ' días de garantía';
    document.getElementById('fc_precio').textContent = fmtBs(m.precio_venta);
    document.getElementById('fc_minimo').textContent = 'Precio mínimo autorizado en negociación: ' + fmtBs(m.precio_minimo);
    document.getElementById('fc_resumen').textContent = f.resumen_venta || ('Equipo ' + m.marca + ' ' + m.modelo + ' con garantía en tienda.');

    const colGrid = document.getElementById('fc_colores_grid');
    colGrid.innerHTML = '';
    (m.colores || []).forEach(c => {
        const disp = Number(c.total) > 0;
        const div = document.createElement('div');
        div.className = 'p-2 px-3 rounded-3 border d-flex align-items-center gap-2 ' + (disp ? 'bg-white border-success' : 'bg-light opacity-75');
        div.innerHTML = `
            <span class="color-dot" style="width:16px;height:16px;background:${c.hex};"></span>
            <div>
                <div class="small fw-bold ${disp ? 'text-dark' : 'text-muted text-decoration-line-through'}">${c.nombre}</div>
                <div style="font-size:0.72rem;" class="${disp ? 'text-success fw-bold' : 'text-danger fw-semibold'}">
                    ${disp ? (c.total + ' disponible(s)') : '0 · Agotado'}
                </div>
            </div>`;
        colGrid.appendChild(div);
    });

    const rows = [
        ['fa-display', 'Pantalla', f.pantalla],
        ['fa-microchip', 'Procesador', f.procesador],
        ['fa-camera', 'Cámara principal', f.camara_principal],
        ['fa-camera-retro', 'Cámara frontal', f.camara_frontal],
        ['fa-battery-half', 'Batería', f.bateria],
        ['fa-plug', 'Carga', f.carga],
        ['fa-signal', 'Red y conectividad', f.red],
        ['fa-star', 'Extras destacados', f.extras]
    ];
    const tb = document.getElementById('fc_specs_tbody');
    tb.innerHTML = rows.map(([icon, lbl, val]) =>
        `<tr><th class="bg-light spec-label" style="width:34%;"><i class="fas ${icon} me-2 text-primary" aria-hidden="true"></i>${lbl}</th><td>${val || 'Estándar del fabricante'}</td></tr>`
    ).join('');

    const btnVender = document.getElementById('fc_btn_vender');
    if (m.stock_total > 0) {
        btnVender.href = 'vender.php?modelo_id=' + m.id;
        btnVender.classList.remove('disabled');
    } else {
        btnVender.href = '#';
        btnVender.classList.add('disabled');
    }

    bootstrap.Modal.getOrCreateInstance(document.getElementById('fichaModal')).show();
}

function toggleComparar(mid) {
    const idx = compareIds.indexOf(mid);
    if (idx >= 0) {
        compareIds.splice(idx, 1);
    } else {
        if (compareIds.length >= 2) compareIds.shift();
        compareIds.push(mid);
    }
    document.querySelectorAll('.btn-compare-toggle').forEach(b => b.classList.remove('btn-primary', 'text-white'));
    compareIds.forEach(id => {
        const b = document.getElementById('btnCmp' + id);
        if (b) b.classList.add('btn-primary', 'text-white');
    });
    const bar = document.getElementById('compareBar');
    bar.style.display = compareIds.length > 0 ? 'flex' : 'none';
    document.getElementById('compareCountLbl').textContent = compareIds.length;
    document.getElementById('btnOpenCompare').disabled = compareIds.length < 2;
}

function limpiarComparacion() {
    compareIds = [];
    toggleComparar(0);
    compareIds = [];
    document.getElementById('compareBar').style.display = 'none';
}

function mostrarComparacion() {
    if (compareIds.length < 2) return;
    const a = CATALOGO_MAP[compareIds[0]];
    const b = CATALOGO_MAP[compareIds[1]];
    if (!a || !b) return;
    const fa = a.ficha || {}, fb = b.ficha || {};
    const colsFmt = (arr) => (arr || []).map(c =>
        `<span class="badge ${c.total > 0 ? 'bg-success' : 'bg-secondary opacity-50'} me-1 mb-1">${c.nombre}: ${c.total}</span>`
    ).join('');

    document.getElementById('compararBody').innerHTML = `
        <div class="table-responsive">
            <table class="table table-bordered align-middle text-center small mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:22%;">Característica</th>
                        <th style="width:39%;">
                            <img src="${a.imagen}" style="height:70px;object-fit:contain;" class="mb-1"><br>
                            <span class="fs-6 fw-bolder">${a.marca} ${a.modelo}</span>
                        </th>
                        <th style="width:39%;">
                            <img src="${b.imagen}" style="height:70px;object-fit:contain;" class="mb-1"><br>
                            <span class="fs-6 fw-bolder">${b.marca} ${b.modelo}</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr><th>Precio Venta</th><td class="fs-6 fw-bolder text-primary">${fmtBs(a.precio_venta)}</td><td class="fs-6 fw-bolder text-primary">${fmtBs(b.precio_venta)}</td></tr>
                    <tr><th>RAM / Memoria</th><td class="fw-bold">${a.ram} / ${a.almacenamiento}</td><td class="fw-bold">${b.ram} / ${b.almacenamiento}</td></tr>
                    <tr><th>Stock por Color</th><td>${colsFmt(a.colores)}</td><td>${colsFmt(b.colores)}</td></tr>
                    <tr><th>Pantalla</th><td>${fa.pantalla || '-'}</td><td>${fb.pantalla || '-'}</td></tr>
                    <tr><th>Procesador</th><td>${fa.procesador || '-'}</td><td>${fb.procesador || '-'}</td></tr>
                    <tr><th>Cámara Trasera</th><td>${fa.camara_principal || '-'}</td><td>${fb.camara_principal || '-'}</td></tr>
                    <tr><th>Cámara Selfie</th><td>${fa.camara_frontal || '-'}</td><td>${fb.camara_frontal || '-'}</td></tr>
                    <tr><th>Batería y Carga</th><td>${fa.bateria || ''} · ${fa.carga || ''}</td><td>${fb.bateria || ''} · ${fb.carga || ''}</td></tr>
                    <tr><th>Red / Extras</th><td>${fa.red || ''} · ${fa.extras || ''}</td><td>${fb.red || ''} · ${fb.extras || ''}</td></tr>
                </tbody>
            </table>
        </div>`;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('compararModal')).show();
}

<?php if ($jefe): ?>
function escapeFormHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);
}

function addColorRowForm(nombre = '', hex = '#181A1F', stockLibre = 0, showStockInput = true) {
    const cont = document.getElementById('modColoresContainer');
    const row = document.createElement('div');
    row.className = 'd-flex align-items-center gap-2 flex-wrap flex-sm-nowrap';
    const safeNombre = escapeFormHtml(nombre);
    const safeHex = /^#[0-9A-Fa-f]{6}$/.test(hex) ? hex : '#181A1F';
    const safeStock = Math.max(0, Number.parseInt(stockLibre, 10) || 0);
    row.innerHTML = `
        <input type="color" name="col_hex[]" value="${safeHex}" class="form-control form-control-color p-1" style="width:34px;height:31px;">
        <input type="text" name="col_nombre[]" value="${safeNombre}" class="form-control form-control-sm fw-semibold flex-grow-1" style="min-width:120px;" placeholder="Nombre del color (ej. Negro)" required>
        <div class="input-group input-group-sm" style="width:155px;max-width:48%;${showStockInput ? '' : 'display:none;'}">
            <span class="input-group-text" title="Unidades registradas sin IMEI">Unid.</span>
            <input type="number" min="0" name="col_stock[]" value="${safeStock}" class="form-control text-center fw-bold" aria-label="Unidades iniciales sin IMEI">
        </div>
        <button type="button" class="btn btn-sm btn-light border text-danger py-0 px-2" title="Quitar color" aria-label="Quitar color" onclick="this.parentElement.remove()"><i class="fas fa-trash" aria-hidden="true"></i></button>
    `;
    cont.appendChild(row);
}

function populateFichaFields(ficha, imagenUrl, showStockInput = true) {
    if (imagenUrl) {
        document.getElementById('mod_img_preview').src = imagenUrl;
        document.getElementById('mod_imagen_actual').value = imagenUrl;
    }
    const f = ficha || {};
    document.getElementById('spec_pantalla').value = f.pantalla || '';
    document.getElementById('spec_procesador').value = f.procesador || '';
    document.getElementById('spec_camara_principal').value = f.camara_principal || '';
    document.getElementById('spec_camara_frontal').value = f.camara_frontal || '';
    document.getElementById('spec_bateria').value = f.bateria || '';
    document.getElementById('spec_carga').value = f.carga || '';
    document.getElementById('spec_red').value = f.red || '';
    document.getElementById('spec_extras').value = f.extras || '';
    document.getElementById('spec_resumen_venta').value = f.resumen_venta || '';

    const cont = document.getElementById('modColoresContainer');
    cont.innerHTML = '';
    const cols = f.colores_oficiales || [];
    if (cols.length > 0) {
        cols.forEach(c => addColorRowForm(c.nombre, c.hex || '#181A1F', c.stock_libre || 0, showStockInput));
    } else {
        addColorRowForm('Negro', '#181A1F', 0, showStockInput);
    }
    document.getElementById('specsLoadedBadge').classList.remove('d-none');
}

async function cargarFichaAutomaticaPorModelo(force = false) {
    const marca = document.getElementById('mod_marca').value.trim();
    const modelo = document.getElementById('mod_modelo').value.trim();
    if (!modelo) return;
    if (!force && document.getElementById('spec_pantalla').value.trim() !== '') return;

    try {
        const url = `api_phone_specs.php?marca=${encodeURIComponent(marca)}&modelo=${encodeURIComponent(modelo)}`;
        const res = await fetch(url);
        const d = await res.json();
        if (d && d.ok) {
            if (!marca && d.marca) document.getElementById('mod_marca').value = d.marca;
            const isEdit = Number(document.getElementById('mod_id').value) > 0;
            populateFichaFields(d.ficha, d.imagen, !isEdit);
            return d;
        }
    } catch (e) {}
    return null;
}

function normalizePhoneColor(value) {
    return String(value || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, ' ').trim().replace(/\s+/g, ' ');
}

function samePhoneModelLabel(scanned, selected) {
    const stripBrand = value => normalizePhoneColor(value).replace(/^(samsung|xiaomi|redmi|poco|apple|honor|motorola|moto|infinix|tecno|realme|oppo|vivo|huawei)\s+/, '');
    return stripBrand(scanned) === stripBrand(selected);
}

const PHONE_COLOR_SYNONYMS = [
    ['phantom black', 'black', 'negro', 'midnight black', 'obsidian'],
    ['cream', 'crema'],
    ['green', 'verde'],
    ['lavender', 'lavanda', 'lila', 'purple', 'morado', 'violet', 'violeta'],
    ['graphite', 'grafito'],
    ['lime', 'lima', 'limon'],
    ['sky blue', 'ice blue', 'blue', 'azul', 'celeste'],
    ['red', 'rojo'],
    ['white', 'blanco'],
    ['silver', 'plata', 'plateado'],
    ['gold', 'dorado', 'amarillo'],
    ['pink', 'rosa', 'rosado'],
    ['gray', 'grey', 'gris', 'titanium gray', 'gris titanio']
].map(group => group.map(normalizePhoneColor));

function phoneColorGroup(value) {
    const normalized = normalizePhoneColor(value);
    return PHONE_COLOR_SYNONYMS.find(group => group.some(alias => normalized === alias || normalized.includes(alias))) || [];
}

function findMatchingPhoneColor(value, colors) {
    const scanned = normalizePhoneColor(value);
    if (!scanned || !Array.isArray(colors)) return '';
    const direct = colors.find(color => {
        const name = normalizePhoneColor(typeof color === 'string' ? color : color.nombre);
        return name && (name === scanned || name.includes(scanned) || scanned.includes(name));
    });
    if (direct) return typeof direct === 'string' ? direct : direct.nombre;
    const scannedGroup = phoneColorGroup(scanned);
    if (!scannedGroup.length) return '';
    const matched = colors.find(color => {
        const name = normalizePhoneColor(typeof color === 'string' ? color : color.nombre);
        const candidateGroup = phoneColorGroup(name);
        return candidateGroup.some(alias => scannedGroup.includes(alias));
    });
    return matched ? (typeof matched === 'string' ? matched : matched.nombre) : '';
}

function autoFetchSpecsIfEmpty() {
    if (Number(document.getElementById('mod_id').value) === 0) {
        cargarFichaAutomaticaPorModelo(true);
    }
}

function previewCustomPhoneImg(inp) {
    if (inp.files && inp.files[0]) {
        document.getElementById('mod_img_preview').src = URL.createObjectURL(inp.files[0]);
    }
}

function resetLabelAssistUI() {
    cerrarLiveCam();
    document.getElementById('labelProgressWrap').classList.add('d-none');
    document.getElementById('labelThumbPreview').classList.add('d-none');
    document.getElementById('existingModelAlert').classList.add('d-none');
    document.getElementById('specsLoadedBadge').classList.add('d-none');
    document.getElementById('inpQuickCatalog').value = '';
    document.getElementById('quickCatalogResults').innerHTML = '';
    document.getElementById('inpLabelPhoto').value = '';
}

function openNuevoModelo(promptPhoto = false) {
    resetLabelAssistUI();
    document.getElementById('modeloModalTitle').textContent = 'Nuevo Modelo de Celular';
    document.getElementById('mod_id').value = '0';
    document.getElementById('mod_imagen_actual').value = '';
    document.getElementById('mod_img_preview').src = 'assets/img/logo-modern.svg';
    document.getElementById('mod_marca').value = '';
    document.getElementById('mod_modelo').value = '';
    document.getElementById('mod_condicion').value = 'nuevo';
    document.getElementById('mod_ram').value = '';
    document.getElementById('mod_alm').value = '';
    document.getElementById('mod_garantia').value = '90';
    document.getElementById('mod_compra').value = '';
    document.getElementById('mod_venta').value = '';
    document.getElementById('mod_minimo').value = '';
    document.getElementById('mod_stock_min').value = '2';
    document.getElementById('mod_imei1_ini').value = '';
    document.getElementById('mod_imei2_ini').value = '';
    document.getElementById('mod_imei_color_ini').value = '';
    ['pantalla','procesador','camara_principal','camara_frontal','bateria','carga','red','extras','resumen_venta'].forEach(k => {
        document.getElementById('spec_' + k).value = '';
    });
    document.getElementById('modColoresContainer').innerHTML = '';
    addColorRowForm('Negro', '#181A1F', 0, true);
    document.getElementById('smartAssistPanel').style.display = 'block';
    document.getElementById('boxImeiInicial').style.display = 'block';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modeloModal')).show();
    if (promptPhoto) {
        setTimeout(() => document.getElementById('inpLabelPhoto').click(), 300);
    }
}

function openClonarModelo(mid) {
    const m = CATALOGO_MAP[mid];
    if (!m) return;
    openNuevoModelo(false);
    document.getElementById('modeloModalTitle').textContent = 'Duplicar Variante de ' + m.marca + ' ' + m.modelo;
    document.getElementById('mod_marca').value = m.marca || '';
    document.getElementById('mod_modelo').value = m.modelo || '';
    document.getElementById('mod_condicion').value = m.condicion || 'nuevo';
    document.getElementById('mod_ram').value = m.ram || '';
    document.getElementById('mod_alm').value = m.almacenamiento || '';
    document.getElementById('mod_garantia').value = m.garantia_dias || 90;
    document.getElementById('mod_compra').value = m.precio_compra || 0;
    document.getElementById('mod_venta').value = m.precio_venta || 0;
    document.getElementById('mod_minimo').value = m.precio_minimo || 0;
    document.getElementById('mod_stock_min').value = m.stock_minimo || 2;
    const fichaClone = JSON.parse(JSON.stringify(m.ficha || {}));
    fichaClone.colores_oficiales = (m.colores || []).map(c => ({ nombre: c.nombre, hex: c.hex, stock_libre: 0 }));
    populateFichaFields(fichaClone, m.imagen, true);
}

function openEditarModelo(mid) {
    const m = CATALOGO_MAP[mid];
    if (!m) return;
    resetLabelAssistUI();
    document.getElementById('modeloModalTitle').textContent = 'Editar ' + m.marca + ' ' + m.modelo;
    document.getElementById('mod_id').value = m.id;
    document.getElementById('mod_marca').value = m.marca || '';
    document.getElementById('mod_modelo').value = m.modelo || '';
    document.getElementById('mod_condicion').value = m.condicion || 'nuevo';
    document.getElementById('mod_ram').value = m.ram || '';
    document.getElementById('mod_alm').value = m.almacenamiento || '';
    document.getElementById('mod_garantia').value = m.garantia_dias || 0;
    document.getElementById('mod_compra').value = m.precio_compra || 0;
    document.getElementById('mod_venta').value = m.precio_venta || 0;
    document.getElementById('mod_minimo').value = m.precio_minimo || 0;
    document.getElementById('mod_stock_min').value = m.stock_minimo || 2;
    const fichaEdit = JSON.parse(JSON.stringify(m.ficha || {}));
    fichaEdit.colores_oficiales = (m.colores || []).map(c => ({ nombre: c.nombre, hex: c.hex, stock_libre: c.stock_libre }));
    populateFichaFields(fichaEdit, m.imagen, false);
    document.getElementById('smartAssistPanel').style.display = 'none';
    document.getElementById('boxImeiInicial').style.display = 'none';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modeloModal')).show();
}

function openStockModal(mid, prefillImei1 = '', prefillImei2 = '', prefillColor = '', openQuantityTab = false) {
    const m = CATALOGO_MAP[mid];
    if (!m) return;
    activeStockModelId = mid;
    document.getElementById('stockModalSub').textContent = `${m.marca} ${m.modelo} (${m.ram}/${m.almacenamiento}) · Total disp.: ${m.stock_total}`;
    document.getElementById('stk_imei_modelo_id').value = mid;
    document.getElementById('stk_libre_modelo_id').value = mid;
    document.getElementById('stk_imei1').value = prefillImei1 || '';
    document.getElementById('stk_imei2').value = prefillImei2 || '';
    document.getElementById('stk_nuevo_color_imei').value = '';
    document.getElementById('stkLabelStatus').classList.add('d-none');

    // Poblar selector de colores en pestaña Con IMEI
    const sel = document.getElementById('stk_color_select');
    sel.innerHTML = '';
    (m.colores || []).forEach(c => {
        const opt = document.createElement('option');
        opt.value = c.nombre;
        opt.textContent = `${c.nombre} (actual: ${c.total})`;
        if (prefillColor && findMatchingPhoneColor(prefillColor, [c])) {
            opt.selected = true;
        }
        sel.appendChild(opt);
    });
    if (prefillColor && ![...sel.options].some(o => o.selected)) {
        document.getElementById('stk_nuevo_color_imei').value = prefillColor;
    }

    document.getElementById('chkConvertirLibre').checked = false;
    document.getElementById('boxConvertirLibre').style.display = m.stock_libre > 0 ? 'block' : 'none';
    document.getElementById('stk_col_modo').value = 'sumar';
    renderTablaStockColores();

    if (openQuantityTab) {
        bootstrap.Tab.getOrCreateInstance(document.querySelector('[data-bs-target="#tabStockLibre"]')).show();
        const matchedColor = findMatchingPhoneColor(prefillColor, m.colores || []);
        const colorEntry = (m.colores || []).find(c => c.nombre === matchedColor && c.id);
        if (colorEntry) {
            const countInput = document.querySelector(`[name="color_cant[${Number(colorEntry.id)}]"]`);
            if (countInput) countInput.value = '1';
        } else if (prefillColor) {
            const newColor = document.querySelector('#tabStockLibre input[name="nuevo_color_nombre"]');
            const newCount = document.querySelector('#tabStockLibre input[name="nuevo_color_cant"]');
            if (newColor) newColor.value = prefillColor;
            if (newCount) newCount.value = '1';
        }
    } else {
        bootstrap.Tab.getOrCreateInstance(document.querySelector('[data-bs-target="#tabStockImei"]')).show();
    }

    bootstrap.Modal.getOrCreateInstance(document.getElementById('stockModal')).show();
}

function renderTablaStockColores() {
    const m = CATALOGO_MAP[activeStockModelId];
    if (!m) return;
    const modo = document.getElementById('stk_col_modo').value;
    const cont = document.getElementById('stkColoresRows');
    cont.innerHTML = '';
    (m.colores || []).forEach(c => {
        if (!c.id) return;
        const row = document.createElement('div');
        row.className = 'd-flex align-items-center justify-content-between p-2 rounded-3 border bg-light';
        row.innerHTML = `
            <div class="d-flex align-items-center gap-2">
                <span class="color-dot" style="width:15px;height:15px;background:${c.hex};"></span>
                <div>
                    <div class="small fw-bold">${c.nombre}</div>
                    <div style="font-size:0.71rem;" class="text-muted">Con IMEI: ${c.imeis_disp} · Libre actual: ${c.stock_libre}</div>
                </div>
            </div>
            <div class="input-group input-group-sm" style="width:120px;">
                <span class="input-group-text fw-bold">${modo === 'sumar' ? '+' : '='}</span>
                <input type="number" min="0" name="color_cant[${c.id}]" value="${modo === 'sumar' ? 0 : c.stock_libre}" class="form-control text-center fw-bold">
            </div>`;
        cont.appendChild(row);
    });
}

function filtrarModelosPopulares(q) {
    const cont = document.getElementById('quickCatalogResults');
    cont.innerHTML = '';
    const clean = String(q || '').trim().toLowerCase();
    if (clean.length < 2) return;
    const matches = POPULAR_PHONES_CATALOG.filter(p =>
        (p.marca + ' ' + p.modelo + ' ' + p.ram + ' ' + p.almacenamiento).toLowerCase().includes(clean)
    ).slice(0, 6);
    matches.forEach(p => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-sm btn-info fw-bold text-dark py-0 px-2 rounded-pill';
        btn.style.fontSize = '0.73rem';
        btn.textContent = `${p.marca} ${p.modelo} (${p.ram}/${p.almacenamiento})`;
        btn.onclick = async () => {
            document.getElementById('mod_marca').value = p.marca;
            document.getElementById('mod_modelo').value = p.modelo;
            document.getElementById('mod_ram').value = p.ram;
            document.getElementById('mod_alm').value = p.almacenamiento;
            cont.innerHTML = '';
            document.getElementById('inpQuickCatalog').value = '';
            await cargarFichaAutomaticaPorModelo(true);
            document.getElementById('mod_venta').focus();
        };
        cont.appendChild(btn);
    });
}

async function toggleLiveLabelCam() {
    const box = document.getElementById('liveCamBox');
    const vid = document.getElementById('labelLiveVideo');
    if (!box.classList.contains('d-none')) { cerrarLiveCam(); return; }
    try {
        box.classList.remove('d-none');
        await startLabelLiveCamera(vid);
    } catch (e) {
        box.classList.add('d-none');
        alert('No se pudo abrir la cámara (' + e.message + '). Usa "Foto Etiqueta".');
    }
}

function cerrarLiveCam() {
    stopLabelLiveCamera();
    const box = document.getElementById('liveCamBox');
    if (box) box.classList.add('d-none');
}

async function capturarDesdeLiveCam() {
    const blob = await captureBlobFromVideo(document.getElementById('labelLiveVideo'));
    cerrarLiveCam();
    if (blob) await ejecutarAnalisisEtiqueta(blob, 'modelo');
}

async function onLabelFileChosen(inputEl, targetMode) {
    const file = inputEl.files && inputEl.files[0];
    if (!file) return;
    try {
        await ejecutarAnalisisEtiqueta(file, targetMode);
    } finally {
        // Permite volver a seleccionar la misma foto si la primera lectura salió borrosa.
        inputEl.value = '';
    }
}

async function ejecutarAnalisisEtiqueta(fileOrBlob, targetMode) {
    if (targetMode === 'stock') {
        const st = document.getElementById('stkLabelStatus');
        st.classList.remove('d-none');
        st.textContent = 'Leyendo etiqueta...';
        try {
            const res = await processSmartphoneBoxLabel(fileOrBlob, { onStatus: (msg) => { st.textContent = msg; } });
            const ext = res.extracted || {};
            const model = CATALOGO_MAP[activeStockModelId];
            const modelLabel = [ext.marca, ext.modelo].filter(Boolean).join(' ');
            if (modelLabel && model && !samePhoneModelLabel(modelLabel, model.marca + ' ' + model.modelo)) {
                st.textContent = `La etiqueta parece ser ${modelLabel}, pero elegiste ${model.marca} ${model.modelo}. Verifica el modelo antes de guardar.`;
            }
            if (ext.imei1) document.getElementById('stk_imei1').value = ext.imei1;
            if (ext.imei2) document.getElementById('stk_imei2').value = ext.imei2;
            if (ext.color) {
                const sel = document.getElementById('stk_color_select');
                const colorMatch = findMatchingPhoneColor(ext.color, model?.colores || []);
                const opt = colorMatch ? [...sel.options].find(o => o.value === colorMatch) : null;
                if (opt) {
                    opt.selected = true;
                    document.getElementById('stk_nuevo_color_imei').value = '';
                } else {
                    document.getElementById('stk_nuevo_color_imei').value = ext.color;
                }
            }
            const details = [
                ext.imei1 && ('IMEI 1 ' + ext.imei1),
                ext.imei2 && ('IMEI 2 ' + ext.imei2),
                ext.color,
                [ext.marca, ext.modelo].filter(Boolean).join(' ')
            ].filter(Boolean);
            const warning = modelLabel && model && !samePhoneModelLabel(modelLabel, model.marca + ' ' + model.modelo)
                ? `Modelo de la etiqueta: ${modelLabel}. El seleccionado es ${model.marca} ${model.modelo}. `
                : '';
            st.textContent = details.length
                ? warning + 'Detectado: ' + details.join(' · ') + '. Revisa el color y los IMEIs antes de guardar.'
                : 'No se reconocieron datos. Toma otra foto de cerca, enfocada y sin reflejo; también puedes escribir los IMEIs.';
        } catch (err) {
            st.textContent = 'Error: ' + err.message;
        }
        return;
    }

    const wrap = document.getElementById('labelProgressWrap');
    const bar = document.getElementById('labelProgressBar');
    const txt = document.getElementById('labelStatusText');
    const thumb = document.getElementById('labelThumbPreview');
    const alertBox = document.getElementById('existingModelAlert');

    wrap.classList.remove('d-none');
    alertBox.classList.add('d-none');
    bar.style.width = '10%';

    try {
        const res = await processSmartphoneBoxLabel(fileOrBlob, {
            onStatus: (msg, pct) => { txt.textContent = msg; if (pct) bar.style.width = pct + '%'; },
            onPreview: (dataUrl) => { thumb.src = dataUrl; thumb.classList.remove('d-none'); }
        });

        const ext = res.extracted || {};
        if (ext.marca) document.getElementById('mod_marca').value = ext.marca;
        if (ext.modelo) document.getElementById('mod_modelo').value = ext.modelo;
        if (ext.ram) document.getElementById('mod_ram').value = ext.ram;
        if (ext.almacenamiento) document.getElementById('mod_alm').value = ext.almacenamiento;
        if (ext.imei1) document.getElementById('mod_imei1_ini').value = ext.imei1;
        if (ext.imei2) document.getElementById('mod_imei2_ini').value = ext.imei2;
        let fichaDetectada = null;

        // Completar ficha solo cuando el lector encontró un modelo; no dar éxito si leyó texto vacío.
        if (ext.marca || ext.modelo) {
            fichaDetectada = await cargarFichaAutomaticaPorModelo(true);
        }

        if (ext.color) {
            const colorInputs = [...document.querySelectorAll('#modColoresContainer input[name="col_nombre[]"]')];
            const coloresModelo = colorInputs.map(input => input.value.trim()).filter(Boolean);
            let colorCanonico = findMatchingPhoneColor(ext.color, coloresModelo);
            if (!colorCanonico && Number(document.getElementById('mod_id').value) === 0) {
                addColorRowForm(ext.color, '#475569', 0, true);
                colorCanonico = ext.color;
            }
            document.getElementById('mod_imei_color_ini').value = colorCanonico || ext.color;
            if (colorCanonico) {
                document.getElementById('mod_color').value = colorCanonico;
                if (!ext.imei1) {
                    const colorInput = [...document.querySelectorAll('#modColoresContainer input[name="col_nombre[]"]')]
                        .find(input => input.value.trim() === colorCanonico);
                    const stockInput = colorInput?.parentElement.querySelector('input[name="col_stock[]"]');
                    if (stockInput && Number(stockInput.value) === 0) stockInput.value = '1';
                }
            }
        }

        const resumen = [ext.marca, ext.modelo, ext.ram, ext.almacenamiento, ext.color].filter(Boolean).join(' · ');
        const imeisDetectados = [ext.imei1, ext.imei2].filter(Boolean).length;
        const coloresFicha = fichaDetectada?.ficha?.colores_oficiales || [];
        const opcionesColor = coloresFicha.length
            ? `Colores disponibles para el modelo: ${coloresFicha.slice(0, 5).map(c => c.nombre).join(', ')}${coloresFicha.length > 5 ? ` y ${coloresFicha.length - 5} más` : ''}. `
            : '';
        txt.textContent = resumen || imeisDetectados
            ? `Detectado: ${[resumen, imeisDetectados ? imeisDetectados + ' IMEI(s)' : ''].filter(Boolean).join(' · ')}. ${opcionesColor}Revisa y corrige los campos antes de guardar.`
            : 'No se reconocieron datos. Retoma la etiqueta de cerca, enfocada y sin reflejo; puedes completar los campos manualmente.';

        if (res.match && res.match.imei_duplicate) {
            const dup = res.match.imei_duplicate;
            alertBox.className = 'alert alert-danger py-2 px-3 mt-2 mb-0 small border-0 rounded-3';
            alertBox.innerHTML = `<strong><i class="fas fa-triangle-exclamation me-1" aria-hidden="true"></i>Atención:</strong> El IMEI <code>${dup.imei1}</code> ya figura en el sistema (${dup.marca} ${dup.modelo}).`;
            alertBox.classList.remove('d-none');
        } else if (res.match && res.match.existing_model) {
            const em = res.match.existing_model;
            alertBox.className = 'alert alert-warning py-2 px-3 mt-2 mb-0 small border-0 rounded-3 text-dark';
            alertBox.innerHTML = `
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div><strong><i class="fas fa-lightbulb me-1" aria-hidden="true"></i>Este modelo ya existe en tu catálogo:</strong> ${em.marca} ${em.modelo} (${em.ram}/${em.almacenamiento}).</div>
                    <button type="button" class="btn btn-sm btn-dark fw-bold rounded-3" id="btnJumpExistingStock">
                        <i class="fas fa-plus me-1"></i> ${ext.imei1 ? 'Registrar esta unidad' : 'Agregar cantidad por color'}
                    </button>
                </div>`;
            alertBox.classList.remove('d-none');
            document.getElementById('btnJumpExistingStock').onclick = () => {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modeloModal')).hide();
                setTimeout(() => openStockModal(Number(em.id), ext.imei1 || '', ext.imei2 || '', ext.color || '', !ext.imei1), 250);
            };
        }
    } catch (err) {
        txt.textContent = 'Error procesando etiqueta: ' + err.message;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const modEl = document.getElementById('modeloModal');
    if (modEl) modEl.addEventListener('hidden.bs.modal', () => cerrarLiveCam());
});
<?php endif; ?>
</script>

<?php renderFooter('catalogo'); ?>
