<?php
/**
 * CeluStock - Configuración de conexión.
 * Puedes sobrescribir estos valores con variables de entorno en el hosting.
 */
define('DB_HOST', getenv('CELU_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('CELU_DB_NAME') ?: 'celustock');
define('DB_USER', getenv('CELU_DB_USER') ?: 'root');
define('DB_PASS', getenv('CELU_DB_PASS') !== false ? getenv('CELU_DB_PASS') : '');
// En hosting compartido, crea la base desde el panel y define esto como false.
define('DB_CREATE_DATABASE', getenv('CELU_DB_CREATE_DATABASE') !== 'false');
define('APP_NAME', 'CeluStock');
define('APP_TIMEZONE', 'America/La_Paz');
