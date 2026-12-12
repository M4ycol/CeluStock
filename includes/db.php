<?php
require_once __DIR__ . '/../config.php';
date_default_timezone_set(APP_TIMEZONE);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        die('<div style="font-family:system-ui,sans-serif;max-width:560px;margin:48px auto;padding:24px;border-radius:14px;background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;">'
            . '<h3 style="margin-top:0;">Base de datos no disponible</h3>'
            . '<p>' . htmlspecialchars($e->getMessage()) . '</p>'
            . '<p>Si es la primera vez que abres el sistema, ejecuta <a href="setup.php" style="color:#0284C7;font-weight:700;">setup.php</a>.</p>'
            . '</div>');
    }
    return $pdo;
}

require_once __DIR__ . '/phone_specs_db.php';

function ensureSpecsAndColorsSchema(): void {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $pdo = db();

    try {
        if (!$pdo->query("SHOW COLUMNS FROM modelos LIKE 'imagen'")->fetch()) {
            $pdo->exec("ALTER TABLE modelos ADD COLUMN imagen VARCHAR(255) DEFAULT NULL AFTER condicion");
        }
        if (!$pdo->query("SHOW COLUMNS FROM modelos LIKE 'ficha_json'")->fetch()) {
            $pdo->exec("ALTER TABLE modelos ADD COLUMN ficha_json LONGTEXT DEFAULT NULL AFTER garantia_dias");
        }
        if (!$pdo->query("SHOW COLUMNS FROM imeis LIKE 'color'")->fetch()) {
            $pdo->exec("ALTER TABLE imeis ADD COLUMN color VARCHAR(60) DEFAULT NULL AFTER imei2");
        }
        if (!$pdo->query("SHOW COLUMNS FROM ventas LIKE 'color'")->fetch()) {
            $pdo->exec("ALTER TABLE ventas ADD COLUMN color VARCHAR(60) DEFAULT NULL AFTER condicion");
        }

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `modelo_colores` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `modelo_id` INT NOT NULL,
              `nombre` VARCHAR(60) NOT NULL,
              `hex` VARCHAR(12) NOT NULL DEFAULT '#334155',
              `stock_libre` INT NOT NULL DEFAULT 0,
              UNIQUE KEY `uk_modelo_color` (`modelo_id`, `nombre`),
              CONSTRAINT `fk_mc_modelo` FOREIGN KEY (`modelo_id`) REFERENCES `modelos`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Rellenar automáticamente imagen, ficha técnica y stock por colores en modelos que aún no lo tengan
        $pendientes = $pdo->query("
            SELECT m.*
            FROM modelos m
            WHERE m.ficha_json IS NULL OR m.imagen IS NULL
               OR NOT EXISTS (SELECT 1 FROM modelo_colores mc WHERE mc.modelo_id = m.id)
        ")->fetchAll();

        if (!empty($pendientes)) {
            foreach ($pendientes as $m) {
                $mid = (int)$m['id'];
                $colorBase = trim((string)($m['color'] ?? ''));
                $auto = buildDefaultSpecsForModel($m['marca'], $m['modelo'], $colorBase);

                $imgFinal = !empty($m['imagen']) ? $m['imagen'] : $auto['imagen'];
                $fichaFinal = !empty($m['ficha_json']) ? $m['ficha_json'] : json_encode($auto['ficha'], JSON_UNESCAPED_UNICODE);

                $pdo->prepare('UPDATE modelos SET imagen = ?, ficha_json = ? WHERE id = ?')
                    ->execute([$imgFinal, $fichaFinal, $mid]);

                $hasColRows = (int)$pdo->query("SELECT COUNT(*) FROM modelo_colores WHERE modelo_id = $mid")->fetchColumn();
                if ($hasColRows === 0) {
                    $coloresOficiales = $auto['ficha']['colores_oficiales'] ?? [];
                    if (empty($coloresOficiales)) {
                        $nom = $colorBase !== '' ? $colorBase : 'Negro';
                        $coloresOficiales = [['nombre' => $nom, 'hex' => guessColorHex($nom)]];
                    }

                    // Elegir a cuál color oficial pertenece el stock_libre e IMEIs existentes
                    $matchIdx = 0;
                    if ($colorBase !== '') {
                        $cbLow = mb_strtolower($colorBase, 'UTF-8');
                        foreach ($coloresOficiales as $idx => $co) {
                            $coLow = mb_strtolower($co['nombre'], 'UTF-8');
                            if ($coLow === $cbLow || str_contains($coLow, $cbLow) || str_contains($cbLow, $coLow)) {
                                $matchIdx = $idx;
                                break;
                            }
                        }
                    }

                    $insMc = $pdo->prepare('INSERT IGNORE INTO modelo_colores (modelo_id, nombre, hex, stock_libre) VALUES (?, ?, ?, ?)');
                    foreach ($coloresOficiales as $idx => $co) {
                        $stk = ($idx === $matchIdx) ? max(0, (int)$m['stock_libre']) : 0;
                        $insMc->execute([$mid, $co['nombre'], $co['hex'] ?? guessColorHex($co['nombre']), $stk]);
                    }

                    $primaryColorName = $coloresOficiales[$matchIdx]['nombre'];
                    $pdo->prepare('UPDATE imeis SET color = ? WHERE modelo_id = ? AND (color IS NULL OR TRIM(color) = "")')
                        ->execute([$primaryColorName, $mid]);
                    syncModeloStockLibre($pdo, $mid);
                }
            }
        }
    } catch (Throwable $e) {
        // Silencioso en caso de permisos limitados
    }
}

function syncModeloStockLibre(PDO $pdo, int $modeloId): void {
    $st = $pdo->prepare('SELECT COALESCE(SUM(stock_libre), 0) FROM modelo_colores WHERE modelo_id = ?');
    $st->execute([$modeloId]);
    $sum = max(0, (int)$st->fetchColumn());
    $pdo->prepare('UPDATE modelos SET stock_libre = ? WHERE id = ?')->execute([$sum, $modeloId]);
}

function getColorBreakdownForModels(PDO $pdo): array {
    ensureSpecsAndColorsSchema();
    $map = [];

    // 1. Colores registrados del modelo
    $rows = $pdo->query('SELECT id, modelo_id, nombre, hex, stock_libre FROM modelo_colores ORDER BY id ASC')->fetchAll();
    foreach ($rows as $r) {
        $mid = (int)$r['modelo_id'];
        $key = mb_strtolower(trim($r['nombre']), 'UTF-8');
        $map[$mid][$key] = [
            'id' => (int)$r['id'],
            'nombre' => $r['nombre'],
            'hex' => $r['hex'] ?: guessColorHex($r['nombre']),
            'stock_libre' => (int)$r['stock_libre'],
            'imeis_disp' => 0,
            'total' => (int)$r['stock_libre'],
        ];
    }

    // 2. Sumar unidades físicas con IMEI disponible por color
    $imRows = $pdo->query("
        SELECT modelo_id, COALESCE(NULLIF(TRIM(color), ''), 'Estándar') AS color_nom, COUNT(*) AS cnt
        FROM imeis
        WHERE estado = 'disponible'
        GROUP BY modelo_id, color_nom
    ")->fetchAll();

    foreach ($imRows as $ir) {
        $mid = (int)$ir['modelo_id'];
        $cn = $ir['color_nom'];
        $key = mb_strtolower($cn, 'UTF-8');
        if (!isset($map[$mid][$key])) {
            $map[$mid][$key] = [
                'id' => 0,
                'nombre' => $cn,
                'hex' => guessColorHex($cn),
                'stock_libre' => 0,
                'imeis_disp' => 0,
                'total' => 0,
            ];
        }
        $map[$mid][$key]['imeis_disp'] += (int)$ir['cnt'];
        $map[$mid][$key]['total'] = $map[$mid][$key]['stock_libre'] + $map[$mid][$key]['imeis_disp'];
    }

    // Ordenar para que primero aparezcan los que tienen stock > 0 y luego los agotados (0)
    $result = [];
    foreach ($map as $mid => $cols) {
        $list = array_values($cols);
        usort($list, static function ($a, $b) {
            if (($a['total'] > 0) !== ($b['total'] > 0)) {
                return ($b['total'] > 0) <=> ($a['total'] > 0);
            }
            return $b['total'] <=> $a['total'];
        });
        $result[$mid] = $list;
    }
    return $result;
}

function getConfig(bool $refresh = false): array {
    ensureSpecsAndColorsSchema();
    static $cfg = null;
    static $colChecked = false;
    if (!$colChecked) {
        $colChecked = true;
        try {
            $hasCol = db()->query("SHOW COLUMNS FROM configuracion LIKE 'gemini_api_key'")->fetch();
            if (!$hasCol) {
                db()->exec("ALTER TABLE configuracion ADD COLUMN gemini_api_key VARCHAR(180) DEFAULT NULL");
            }
        } catch (Throwable $e) {}
    }
    if ($cfg !== null && !$refresh) {
        return $cfg;
    }
    $stmt = db()->query('SELECT * FROM configuracion WHERE id = 1 LIMIT 1');
    $row = $stmt->fetch();
    $cfg = $row ?: [
        'id' => 1,
        'nombre_tienda' => 'CeluStock',
        'telefono' => '',
        'direccion' => '',
        'moneda' => 'Bs.',
        'codigo_pais' => '591',
        'texto_garantia' => 'Garantía por defectos de fábrica presentando este comprobante.',
        'gemini_api_key' => null,
    ];
    return $cfg;
}

function e(?string $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money($amount, ?string $moneda = null): string {
    $m = $moneda ?? (getConfig()['moneda'] ?? 'Bs.');
    return $m . ' ' . number_format((float)$amount, 2, '.', ',');
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(?string $token = null): void {
    $sent = $token ?? ($_POST['csrf_token'] ?? '');
    if (!is_string($sent) || $sent === '' || !hash_equals(csrfToken(), $sent)) {
        setFlash('danger', 'La sesión del formulario expiró. Intenta nuevamente.');
        $back = $_SERVER['HTTP_REFERER'] ?? 'index.php';
        header('Location: ' . $back);
        exit;
    }
}

function setFlash(string $type, string $message): void {
    $_SESSION['flash_msg'] = ['type' => $type, 'text' => $message];
}

function pullFlash(): ?array {
    if (!empty($_SESSION['flash_msg'])) {
        $f = $_SESSION['flash_msg'];
        unset($_SESSION['flash_msg']);
        return $f;
    }
    return null;
}

function cleanImei(?string $raw): string {
    return preg_replace('/\D+/', '', (string)$raw);
}

function isValidImei15(string $imei): bool {
    return (bool)preg_match('/^\d{15}$/', $imei);
}

function isLuhnImei(string $imei): bool {
    if (!isValidImei15($imei)) {
        return false;
    }
    $sum = 0;
    for ($i = 0; $i < 15; $i++) {
        $d = (int)$imei[$i];
        if ($i % 2 === 1) {
            $d *= 2;
            if ($d > 9) {
                $d -= 9;
            }
        }
        $sum += $d;
    }
    return ($sum % 10) === 0;
}

function countLowStockModels(): int {
    $sql = "SELECT COUNT(*) FROM (
                SELECT m.id, m.stock_minimo,
                       (m.stock_libre + COALESCE(SUM(CASE WHEN i.estado = 'disponible' THEN 1 ELSE 0 END), 0)) AS stock_total
                FROM modelos m
                LEFT JOIN imeis i ON i.modelo_id = m.id
                WHERE m.activo = 1
                GROUP BY m.id, m.stock_minimo, m.stock_libre
                HAVING stock_total <= m.stock_minimo
            ) t";
    return (int)db()->query($sql)->fetchColumn();
}
