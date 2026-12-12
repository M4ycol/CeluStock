<?php
require_once __DIR__ . '/includes/auth.php';
header('Content-Type: application/json; charset=UTF-8');

$user = currentUser();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'No autenticado']);
    exit;
}

$action = $_GET['action'] ?? '';
$pdo = db();

if ($action === 'modelo_imeis') {
    ensureSpecsAndColorsSchema();
    $modeloId = (int)($_GET['modelo_id'] ?? 0);
    $stmt = $pdo->prepare("SELECT id, imei1, imei2, color FROM imeis WHERE modelo_id = ? AND estado = 'disponible' ORDER BY id ASC");
    $stmt->execute([$modeloId]);
    $imeis = $stmt->fetchAll();

    $colMap = getColorBreakdownForModels($pdo);
    $colores = $colMap[$modeloId] ?? [];

    echo json_encode(['ok' => true, 'imeis' => $imeis, 'colores' => $colores], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'check_imei') {
    $imei = cleanImei($_GET['imei'] ?? '');
    if (!isValidImei15($imei)) {
        echo json_encode(['ok' => true, 'valid_format' => false, 'message' => 'El IMEI debe tener exactamente 15 dígitos numéricos.']);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT i.id, i.modelo_id, i.imei1, i.imei2, i.estado, m.marca, m.modelo, m.ram, m.almacenamiento
        FROM imeis i
        JOIN modelos m ON m.id = i.modelo_id
        WHERE i.imei1 = ? OR i.imei2 = ?
        LIMIT 1
    ");
    $stmt->execute([$imei, $imei]);
    $row = $stmt->fetch();

    if (!$row) {
        echo json_encode([
            'ok' => true,
            'valid_format' => true,
            'luhn' => isLuhnImei($imei),
            'exists' => false,
            'status' => 'libre',
            'message' => 'IMEI libre y listo para usar.'
        ], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode([
            'ok' => true,
            'valid_format' => true,
            'luhn' => isLuhnImei($imei),
            'exists' => true,
            'status' => $row['estado'],
            'imei_id' => (int)$row['id'],
            'modelo_id' => (int)$row['modelo_id'],
            'equipo' => $row['marca'] . ' ' . $row['modelo'] . ' (' . $row['ram'] . '/' . $row['almacenamiento'] . ')',
            'message' => $row['estado'] === 'vendido'
                ? 'Este IMEI ya figura como VENDIDO (' . $row['marca'] . ' ' . $row['modelo'] . ').'
                : 'IMEI registrado en stock para ' . $row['marca'] . ' ' . $row['modelo'] . '.'
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Acción inválida']);
