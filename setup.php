<?php
/**
 * CeluStock - Instalador.
 * Crea la base de datos, las tablas y los datos de demostración.
 * Uso: abrir http://localhost/CeluStock/setup.php  (solo funciona mientras no haya usuarios)
 *      o por consola: php setup.php
 */
require_once __DIR__ . '/config.php';
date_default_timezone_set(APP_TIMEZONE);

$isCli = PHP_SAPI === 'cli';
$out = function ($msg) use ($isCli) {
    echo $isCli ? $msg . PHP_EOL : '<p>' . htmlspecialchars($msg) . '</p>';
};

try {
    $dbTarget = DB_CREATE_DATABASE ? '' : 'dbname=' . DB_NAME . ';';
    $pdo = new PDO('mysql:host=' . DB_HOST . ';' . $dbTarget . 'charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $sql = file_get_contents(__DIR__ . '/database/celustock.sql');
    $statements = array_values(array_filter(array_map('trim', preg_split('/;\s*\n/', $sql))));
    if (DB_CREATE_DATABASE) {
        $sql = str_replace('`celustock`', '`' . DB_NAME . '`', $sql);
        $statements = array_values(array_filter(array_map('trim', preg_split('/;\s*\n/', $sql))));
    } else {
        // InfinityFree databases must be created in its control panel. Skip
        // CREATE DATABASE and USE; this connection already targets that DB.
        $statements = array_slice($statements, 2);
    }

    foreach ($statements as $stmt) {
        $clean = trim(preg_replace('/^--.*$/m', '', $stmt));
        if ($clean !== '') {
            $pdo->exec($clean);
        }
    }
    if (DB_CREATE_DATABASE) {
        $pdo->exec('USE `' . DB_NAME . '`');
    }
    $out('Tablas verificadas/creadas en la base "' . DB_NAME . '".');

    $hayUsuarios = (int)$pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    if ($hayUsuarios > 0) {
        $out('El sistema ya estaba instalado. No se modificaron datos.');
        exit;
    }

    $pdo->beginTransaction();

    $pdo->prepare("INSERT INTO configuracion (id, nombre_tienda, telefono, direccion, moneda, codigo_pais, texto_garantia)
                   VALUES (1, 'CeluStock', '70000000', 'Av. Principal #123', 'Bs.', '591', ?)")
        ->execute(['La garantía cubre fallas de fábrica. No cubre golpes, humedad, pantalla rota ni equipos manipulados por terceros. Presentar este comprobante y el equipo con su caja.']);

    $u = $pdo->prepare('INSERT INTO usuarios (nombre, usuario, password, rol, comision_tipo, comision_valor) VALUES (?, ?, ?, ?, ?, ?)');
    $u->execute(['Jefe de Tienda', 'admin', password_hash('admin123', PASSWORD_DEFAULT), 'jefe', 'ninguna', 0]);
    $u->execute(['Vendedor Demo', 'vendedor', password_hash('vendedor123', PASSWORD_DEFAULT), 'vendedor', 'fijo', 20]);

    $m = $pdo->prepare('INSERT INTO modelos (marca, modelo, ram, almacenamiento, color, condicion, precio_compra, precio_venta, precio_minimo, stock_libre, stock_minimo, garantia_dias)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $demo = [
        ['Samsung', 'Galaxy A15', '4GB', '128GB', 'Negro', 'nuevo', 980, 1290, 1220, 4, 2, 90],
        ['Samsung', 'Galaxy A55', '8GB', '256GB', 'Azul', 'nuevo', 2600, 3190, 3050, 2, 2, 180],
        ['Xiaomi', 'Redmi Note 13', '8GB', '256GB', 'Negro', 'nuevo', 1350, 1690, 1600, 5, 2, 90],
        ['Xiaomi', 'Redmi 13C', '4GB', '128GB', 'Verde', 'nuevo', 750, 990, 930, 1, 2, 90],
        ['Apple', 'iPhone 13', '4GB', '128GB', 'Blanco', 'seminuevo', 2900, 3550, 3400, 1, 1, 30],
        ['Motorola', 'Moto G54', '8GB', '256GB', 'Azul', 'nuevo', 1100, 1450, 1380, 3, 2, 90],
    ];
    foreach ($demo as $row) {
        $m->execute($row);
    }

    // IMEIs registrados de demostración (válidos según algoritmo de Luhn)
    $luhn = function ($base14) {
        $sum = 0;
        for ($i = 0; $i < 14; $i++) {
            $d = (int)$base14[$i];
            if ($i % 2 === 1) { $d *= 2; if ($d > 9) { $d -= 9; } }
            $sum += $d;
        }
        return $base14 . ((10 - ($sum % 10)) % 10);
    };
    $im = $pdo->prepare("INSERT INTO imeis (modelo_id, imei1, imei2, estado, origen) VALUES (?, ?, ?, 'disponible', 'registrado')");
    $seq = 35000000000000;
    foreach ([1 => 2, 2 => 1, 3 => 2, 6 => 1] as $modeloId => $cant) {
        for ($k = 0; $k < $cant; $k++) {
            $im->execute([$modeloId, $luhn((string)$seq++), $luhn((string)$seq++)]);
        }
    }

    $a = $pdo->prepare('INSERT INTO accesorios (nombre, precio_compra, precio_venta, stock) VALUES (?, ?, ?, ?)');
    foreach ([['Vidrio templado', 8, 25, 40], ['Funda silicona', 12, 35, 30], ['Cargador rápido 25W', 45, 90, 15], ['Audífonos Bluetooth', 60, 120, 10]] as $row) {
        $a->execute($row);
    }

    $pdo->commit();
    $out('Datos de demostración cargados.');
    $out('Usuario jefe: admin / admin123');
    $out('Usuario vendedor: vendedor / vendedor123');
    $out('IMPORTANTE: cambia estas contraseñas desde el módulo Usuarios.');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    $out('Error en la instalación: ' . $e->getMessage());
}
