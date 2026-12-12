<?php
/**
 * CeluStock - Analizador de etiqueta de caja de celular (Visión IA Gemini opcional + cruce con catálogo local).
 */
require_once __DIR__ . '/includes/auth.php';
header('Content-Type: application/json; charset=UTF-8');

$user = currentUser();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'No autenticado']);
    exit;
}

$raw = file_get_contents('php://input');
$body = json_decode((string)$raw, true);
if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Solicitud JSON inválida']);
    exit;
}

$pdo = db();
$cfg = getConfig();
$action = $body['action'] ?? 'analyze';

/**
 * Busca si ya existe en el catálogo un modelo que coincida con marca+modelo+ram+almacenamiento,
 * y verifica si imei1 o imei2 ya están registrados.
 */
function matchCatalogAndImeis(PDO $pdo, array $fields): array {
    $marca = trim((string)($fields['marca'] ?? ''));
    $modelo = trim((string)($fields['modelo'] ?? ''));
    $ram = strtoupper(trim((string)($fields['ram'] ?? '')));
    $alm = strtoupper(trim((string)($fields['almacenamiento'] ?? '')));
    $imei1 = cleanImei($fields['imei1'] ?? '');
    $imei2 = cleanImei($fields['imei2'] ?? '');

    $existingModel = null;
    if ($marca !== '' && $modelo !== '') {
        $sql = "
            SELECT m.*,
                   COALESCE(SUM(CASE WHEN i.estado = 'disponible' THEN 1 ELSE 0 END), 0) AS imeis_disp
            FROM modelos m
            LEFT JOIN imeis i ON i.modelo_id = m.id
            WHERE m.activo = 1
              AND LOWER(m.marca) = LOWER(?)
              AND LOWER(m.modelo) = LOWER(?)
              " . ($ram !== '' ? "AND UPPER(m.ram) = ?" : "") . "
              " . ($alm !== '' ? "AND UPPER(m.almacenamiento) = ?" : "") . "
            GROUP BY m.id
            ORDER BY m.id ASC
            LIMIT 1
        ";
        $params = [$marca, $modelo];
        if ($ram !== '') $params[] = $ram;
        if ($alm !== '') $params[] = $alm;
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $existingModel = $st->fetch() ?: null;
    }

    $imeiDup = null;
    if (isValidImei15($imei1) || isValidImei15($imei2)) {
        $p1 = isValidImei15($imei1) ? $imei1 : $imei2;
        $p2 = isValidImei15($imei2) ? $imei2 : $p1;
        $stIm = $pdo->prepare("
            SELECT i.imei1, i.imei2, i.estado, m.marca, m.modelo
            FROM imeis i
            JOIN modelos m ON m.id = i.modelo_id
            WHERE i.imei1 IN (?, ?) OR i.imei2 IN (?, ?)
            LIMIT 1
        ");
        $stIm->execute([$p1, $p2, $p1, $p2]);
        $imeiDup = $stIm->fetch() ?: null;
    }

    return [
        'existing_model' => $existingModel,
        'imei_duplicate' => $imeiDup,
    ];
}

if ($action === 'match_only') {
    $fields = is_array($body['fields'] ?? null) ? $body['fields'] : [];
    echo json_encode([
        'ok' => true,
        'match' => matchCatalogAndImeis($pdo, $fields),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$apiKey = trim((string)($cfg['gemini_api_key'] ?? ''));
if ($apiKey === '') {
    $apiKey = trim((string)(getenv('GEMINI_API_KEY') ?: ''));
}

$imageDataUrl = (string)($body['image_base64'] ?? '');
if ($apiKey === '' || $imageDataUrl === '' || !function_exists('curl_init')) {
    echo json_encode([
        'ok' => true,
        'mode' => 'local_only',
        'ai_used' => false,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Separar cabecera data:image/...;base64,
$mimeType = 'image/jpeg';
$base64Clean = $imageDataUrl;
if (preg_match('/^data:(image\/[a-zA-Z0-9+.-]+);base64,(.+)$/', $imageDataUrl, $m)) {
    $mimeType = $m[1];
    $base64Clean = $m[2];
}

$prompt = 'Analiza esta foto de la etiqueta de una caja de teléfono celular (smartphone). '
    . 'Extrae con máxima exactitud los datos impresos y devuelve ÚNICAMENTE un objeto JSON válido con estas claves exactas: '
    . '{"marca":"","modelo":"","ram":"","almacenamiento":"","color":"","imei1":"","imei2":""}. '
    . 'Reglas: '
    . '1) marca: Ej. "Samsung", "Xiaomi", "Apple", "Honor", "Motorola", "Infinix", "Tecno", "Realme". (Si dice Redmi o POCO, usa "Xiaomi" en marca y conserva "Redmi ..." o "POCO ..." en modelo). '
    . '2) modelo: Nombre comercial limpio sin repetir la marca (ej. "Galaxy A55 5G", "Redmi Note 13 Pro", "iPhone 15"). '
    . '3) ram: Formato corto en mayúsculas como "4GB", "6GB", "8GB", "12GB". (Si es un iPhone y no imprime RAM, infiere su RAM oficial exacta, ej. iPhone 13 -> "4GB", iPhone 15 -> "6GB", iPhone 16 -> "8GB"). '
    . '4) almacenamiento: Formato corto en mayúsculas como "64GB", "128GB", "256GB", "512GB", "1TB". '
    . '5) color: Color impreso en la etiqueta (ej. "Negro", "Midnight Black", "Awesome Navy", "Azul"). '
    . '6) imei1 e imei2: Solo dígitos de 15 números exactos si aparecen en la etiqueta; si no aparecen, cadena vacía "".';

$payload = json_encode([
    'contents' => [[
        'parts' => [
            ['text' => $prompt],
            ['inline_data' => ['mime_type' => $mimeType, 'data' => $base64Clean]],
        ],
    ]],
    'generationConfig' => [
        'temperature' => 0.1,
        'responseMimeType' => 'application/json',
    ],
]);

$aiExtracted = null;
foreach (['gemini-2.5-flash', 'gemini-2.0-flash'] as $geminiModel) {
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $geminiModel . ':generateContent?key=' . rawurlencode($apiKey);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 18,
    ]);
    $resp = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $resp) {
        $json = json_decode($resp, true);
        $txt = $json['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if ($txt !== '') {
            $txt = trim(preg_replace('/^```json\s*|\s*```$/i', '', trim($txt)));
            $parsed = json_decode($txt, true);
            if (is_array($parsed)) {
                $aiExtracted = [
                    'marca' => trim((string)($parsed['marca'] ?? '')),
                    'modelo' => trim((string)($parsed['modelo'] ?? '')),
                    'ram' => strtoupper(preg_replace('/\s+/', '', (string)($parsed['ram'] ?? ''))),
                    'almacenamiento' => strtoupper(preg_replace('/\s+/', '', (string)($parsed['almacenamiento'] ?? ''))),
                    'color' => trim((string)($parsed['color'] ?? '')),
                    'imei1' => cleanImei($parsed['imei1'] ?? ''),
                    'imei2' => cleanImei($parsed['imei2'] ?? ''),
                ];
                break;
            }
        }
    }
}

if (!$aiExtracted) {
    echo json_encode([
        'ok' => true,
        'mode' => 'local_fallback',
        'ai_used' => false,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'ok' => true,
    'mode' => 'gemini_vision',
    'ai_used' => true,
    'extracted' => $aiExtracted,
    'match' => matchCatalogAndImeis($pdo, $aiExtracted),
], JSON_UNESCAPED_UNICODE);
