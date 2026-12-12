<?php
require_once __DIR__ . '/auth.php';

function renderHeader(string $pageTitle, string $activeNav = 'inicio'): void {
    $user = requireLogin();
    $cfg = getConfig();
    $jefe = isJefe($user);
    $lowStock = countLowStockModels();
    $flash = pullFlash();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#253238">
    <title><?= e($pageTitle) ?> — <?= e($cfg['nombre_tienda'] ?: 'CeluStock') ?></title>
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/svg+xml" href="assets/img/logo-modern.svg">
    <link rel="alternate icon" type="image/png" href="assets/img/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <script>
        try {
            const savedTheme = localStorage.getItem('celustock-theme');
            document.documentElement.dataset.theme = savedTheme === 'dark' ? 'dark' : 'light';
        } catch (error) {
            document.documentElement.dataset.theme = 'light';
        }
    </script>
    <link href="assets/css/app.css?v=<?= (int)(@filemtime(__DIR__ . '/../assets/css/app.css') ?: 1) ?>" rel="stylesheet">
</head>
<body>

<div class="cs-mobile-top no-print">
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="cs-mobile-menu" aria-label="Abrir menú" onclick="toggleMobileSidebar(true)">
            <i class="fas fa-bars"></i>
        </button>
        <a href="index.php" class="d-flex align-items-center gap-2 text-white text-decoration-none">
            <img src="assets/img/logo-modern.svg" alt="CeluStock" style="width:34px;height:34px;border-radius:9px;">
            <strong style="font-size:1.08rem;"><?= e($cfg['nombre_tienda'] ?: 'CeluStock') ?></strong>
        </a>
    </div>
    <div class="cs-mobile-actions">
        <button type="button" class="cs-theme-toggle cs-theme-toggle-icon" data-theme-toggle aria-label="Cambiar a modo oscuro" title="Cambiar tema" onclick="toggleAppTheme()">
            <i class="fas fa-moon" aria-hidden="true"></i>
        </button>
        <span class="cs-role-pill <?= $jefe ? 'cs-role-jefe' : 'cs-role-vendedor' ?>">
            <?= $jefe ? 'Jefe' : 'Vendedor' ?>
        </span>
    </div>
</div>

<div class="cs-backdrop no-print" id="csBackdrop" onclick="toggleMobileSidebar(false)"></div>

<aside class="cs-sidebar no-print" id="csSidebar">
    <a href="index.php" class="cs-brand">
        <img src="assets/img/logo-modern.svg" alt="CeluStock Logo">
        <div>
            <div class="cs-brand-title">Celu<span>Stock</span></div>
            <div class="cs-brand-sub"><?= e($cfg['nombre_tienda'] ?: 'Control de Celulares') ?></div>
        </div>
    </a>

    <nav class="cs-nav">
        <div class="cs-nav-label">Operación</div>
        <a href="index.php" class="cs-nav-link <?= $activeNav === 'inicio' ? 'active' : '' ?>">
            <i class="fas fa-chart-pie"></i>
            <span>Resumen</span>
        </a>
        <a href="vender.php" class="cs-nav-link <?= $activeNav === 'vender' ? 'active' : 'cs-nav-cta' ?>">
            <i class="fas fa-bolt"></i>
            <span>Registrar Venta</span>
        </a>
        <a href="catalogo.php" class="cs-nav-link <?= $activeNav === 'catalogo' ? 'active' : '' ?>">
            <i class="fas fa-mobile-screen-button"></i>
            <span>Precios y Stock</span>
            <?php if ($lowStock > 0): ?>
                <span class="cs-badge-count" title="Modelos con stock bajo o agotado"><?= $lowStock ?></span>
            <?php endif; ?>
        </a>
        <a href="accesorios.php" class="cs-nav-link <?= $activeNav === 'accesorios' ? 'active' : '' ?>">
            <i class="fas fa-headphones-simple"></i>
            <span>Accesorios</span>
        </a>

        <div class="cs-nav-label">Control y Postventa</div>
        <a href="garantia.php" class="cs-nav-link <?= $activeNav === 'garantia' ? 'active' : '' ?>">
            <i class="fas fa-shield-halved"></i>
            <span>Verificar Garantía</span>
        </a>
        <a href="ventas.php" class="cs-nav-link <?= $activeNav === 'ventas' ? 'active' : '' ?>">
            <i class="fas fa-cash-register"></i>
            <span><?= $jefe ? 'Ventas y Cierre Caja' : 'Mis Ventas y Caja' ?></span>
        </a>

        <?php if ($jefe): ?>
            <div class="cs-nav-label">Administración</div>
            <a href="usuarios.php" class="cs-nav-link <?= $activeNav === 'usuarios' ? 'active' : '' ?>">
                <i class="fas fa-users-gear"></i>
                <span>Equipo y Tienda</span>
            </a>
        <?php endif; ?>
    </nav>

    <div class="cs-sidebar-footer">
        <button type="button" class="cs-theme-toggle w-100 mb-3" data-theme-toggle aria-label="Cambiar a modo oscuro" title="Cambiar tema" onclick="toggleAppTheme()">
            <i class="fas fa-moon" aria-hidden="true"></i>
            <span data-theme-label>Modo oscuro</span>
        </button>
        <div class="cs-user-box">
            <div class="text-truncate">
                <div class="cs-user-name text-truncate"><?= e($user['nombre']) ?></div>
                <small style="color:rgba(248,250,252,0.55);font-size:0.73rem;">@<?= e($user['usuario']) ?></small>
            </div>
            <span class="cs-role-pill <?= $jefe ? 'cs-role-jefe' : 'cs-role-vendedor' ?>">
                <?= $jefe ? 'Jefe' : 'Vendedor' ?>
            </span>
        </div>
        <a href="logout.php" class="cs-logout-btn">
            <i class="fas fa-right-from-bracket"></i>
            <span>Cerrar Sesión</span>
        </a>
    </div>
</aside>

<main class="cs-main">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm border-0 rounded-4 mb-3 no-print" role="alert">
            <i class="fas fa-circle-info me-1"></i> <?= e($flash['text']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>
<?php
}

function renderFooter(string $activeNav = 'inicio'): void {
?>
</main>

<nav class="cs-bottom-nav no-print">
    <a href="index.php" class="cs-bottom-item <?= $activeNav === 'inicio' ? 'active' : '' ?>">
        <i class="fas fa-chart-pie"></i>
        <span>Inicio</span>
    </a>
    <a href="catalogo.php" class="cs-bottom-item <?= $activeNav === 'catalogo' ? 'active' : '' ?>">
        <i class="fas fa-mobile-screen-button"></i>
        <span>Stock</span>
    </a>
    <a href="vender.php" class="cs-bottom-item cs-bottom-sell">
        <i class="fas fa-bolt"></i>
        <span>Vender</span>
    </a>
    <a href="garantia.php" class="cs-bottom-item <?= $activeNav === 'garantia' ? 'active' : '' ?>">
        <i class="fas fa-shield-halved"></i>
        <span>Garantía</span>
    </a>
    <a href="ventas.php" class="cs-bottom-item <?= $activeNav === 'ventas' ? 'active' : '' ?>">
        <i class="fas fa-cash-register"></i>
        <span>Caja</span>
    </a>
</nav>

<!-- Modal Global de Escáner de IMEI con Cámara -->
<div class="modal fade no-print" id="imeiScannerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-barcode text-primary me-2"></i>Escanear IMEI con Cámara
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="imeiScannerReader" class="scanner-box mb-2"></div>
                <p id="imeiScannerStatus" class="small text-muted text-center mb-0">
                    Iniciando cámara...
                </p>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script src="assets/js/app.js?v=<?= (int)(@filemtime(__DIR__ . '/../assets/js/app.js') ?: 1) ?>"></script>
</body>
</html>
<?php
}
