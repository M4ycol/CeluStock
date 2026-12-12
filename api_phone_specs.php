<?php
/**
 * CeluStock - API para recuperar automáticamente Imagen, Ficha Técnica y Colores Oficiales de un modelo.
 */
require_once __DIR__ . '/includes/auth.php';
header('Content-Type: application/json; charset=UTF-8');

$user = currentUser();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'No autenticado']);
    exit;
}

ensureSpecsAndColorsSchema();
$pdo = db();
$cfg = getConfig();

$marca = trim((string)($_GET['marca'] ?? $_POST['marca'] ?? ''));
$modelo = trim((string)($_GET['modelo'] ?? $_POST['modelo'] ?? ''));
$colorHint = trim((string)($_GET['color'] ?? $_POST['color'] ?? ''));

if ($modelo === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Indica el nombre del modelo.']);
    exit;
}

// 1. Buscar primero en nuestra base técnica integrada
$foundLocal = findPhoneSpecsInCatalog($marca, $modelo);
if ($foundLocal) {
    if ($marca === '') {
        $marca = $foundLocal['marca'];
    }
    $built = buildDefaultSpecsForModel($marca, $modelo, $colorHint);
    echo json_encode([
        'ok' => true,
        'source' => 'catalog_db',
        'marca' => $marca,
        'modelo' => $modelo,
        'imagen' => $built['imagen'],
        'ficha' => $built['ficha'],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. Si no está en la base local y hay API Key de Gemini, generar ficha técnica oficial + colores HEX con IA
$apiKey = trim((string)($cfg['gemini_api_key'] ?? '')) ?: trim((string)(getenv('GEMINI_API_KEY') ?: ''));
if ($apiKey !== '' && function_exists('curl_init')) {
    $prompt = "Proporciona la ficha técnica oficial y colores de fábrica del smartphone \"$marca $modelo\" en español. "
        . "Devuelve ÚNICAMENTE un JSON válido con esta estructura exacta: "
        . '{"marca":"","modelo":"","pantalla":"","procesador":"","camara_principal":"","camara_frontal":"","bateria":"","carga":"","red":"","extras":"","resumen_venta":"","colores_oficiales":[{"nombre":"","hex":"#000000"}]}. '
        . "Incluye entre 3 y 5 colores oficiales reales de ese modelo con su código hexadecimal aproximado y un resumen_venta de 2 líneas útil para un vendedor de tienda.";

    $payload = json_encode([
        'contents' => [['parts' => [['text' => $prompt]]]],
        'generationConfig' => ['temperature' => 0.1, 'responseMimeType' => 'application/json'],
    ]);

    foreach (['gemini-2.5-flash', 'gemini-2.0-flash'] as $gm) {
        $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . $gm . ':generateContent?key=' . rawurlencode($apiKey));
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 14,
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 200 && $resp) {
            $j = json_decode($resp, true);
            $txt = trim(preg_replace('/^```json\s*|\s*```$/i', '', trim($j['candidates'][0]['content']['parts'][0]['text'] ?? '')));
            $parsed = json_decode($txt, true);
            if (is_array($parsed) && !empty($parsed['pantalla'])) {
                $marcaOut = trim((string)($parsed['marca'] ?? $marca)) ?: 'Smartphone';
                $colores = [];
                foreach (($parsed['colores_oficiales'] ?? []) as $co) {
                    if (!empty($co['nombre'])) {
                        $hex = (!empty($co['hex']) && preg_match('/^#[0-9A-Fa-f]{6}$/', $co['hex'])) ? $co['hex'] : guessColorHex($co['nombre']);
                        $colores[] = ['nombre' => trim($co['nombre']), 'hex' => $hex];
                    }
                }
                if (empty($colores)) {
                    $colores = [['nombre' => 'Negro', 'hex' => '#181A1F'], ['nombre' => 'Azul', 'hex' => '#2563EB']];
                }
                $ficha = [
                    'pantalla' => (string)($parsed['pantalla'] ?? ''),
                    'procesador' => (string)($parsed['procesador'] ?? ''),
                    'camara_principal' => (string)($parsed['camara_principal'] ?? ''),
                    'camara_frontal' => (string)($parsed['camara_frontal'] ?? ''),
                    'bateria' => (string)($parsed['bateria'] ?? ''),
                    'carga' => (string)($parsed['carga'] ?? ''),
                    'red' => (string)($parsed['red'] ?? ''),
                    'extras' => (string)($parsed['extras'] ?? ''),
                    'resumen_venta' => (string)($parsed['resumen_venta'] ?? ''),
                    'colores_oficiales' => $colores,
                ];
                $imagen = ensureLocalPhoneImage($marcaOut, $modelo, ['colores_oficiales' => $colores], $colorHint);
                echo json_encode([
                    'ok' => true,
                    'source' => 'gemini_ai',
                    'marca' => $marcaOut,
                    'modelo' => $modelo,
                    'imagen' => $imagen,
                    'ficha' => $ficha,
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    }
}

// 3. Fallback universal (busca foto en Wikipedia o genera render SVG de estudio + ficha base)
$built = buildDefaultSpecsForModel($marca ?: 'Smartphone', $modelo, $colorHint);
echo json_encode([
    'ok' => true,
    'source' => 'fallback',
    'marca' => $marca,
    'modelo' => $modelo,
    'imagen' => $built['imagen'],
    'ficha' => $built['ficha'],
], JSON_UNESCAPED_UNICODE);
