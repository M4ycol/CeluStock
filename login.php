<?php
require_once __DIR__ . '/includes/auth.php';

if (currentUser()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim((string)($_POST['usuario'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($usuario === '' || $password === '') {
        $error = 'Ingresa tu usuario y contraseña.';
    } else {
        $stmt = db()->prepare('SELECT * FROM usuarios WHERE usuario = ? LIMIT 1');
        $stmt->execute([$usuario]);
        $row = $stmt->fetch();

        if ($row && (int)$row['activo'] === 1 && password_verify($password, $row['password'])) {
            session_regenerate_id(true);
            unset($row['password']);
            $_SESSION['celu_user'] = $row;
            header('Location: index.php');
            exit;
        }
        $error = ($row && !(int)$row['activo'])
            ? 'Tu cuenta está desactivada. Consulta con el jefe.'
            : 'Usuario o contraseña incorrectos.';
    }
}

$cfg = getConfig();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#253238">
    <title>Iniciar Sesión — <?= e($cfg['nombre_tienda'] ?: 'CeluStock') ?></title>
    <link rel="icon" type="image/svg+xml" href="assets/img/logo-modern.svg">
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
    <link href="assets/css/app.css?v=<?= (int)(@filemtime(__DIR__ . '/assets/css/app.css') ?: 1) ?>" rel="stylesheet">
    <style>
        body.login-page {
            min-height: 100vh;
            margin: 0;
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background: var(--login-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 72px 20px 28px;
            color: var(--text-main);
        }
        .login-box {
            width: 100%;
            max-width: 440px;
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: 22px;
            padding: 34px 32px;
            box-shadow: var(--shadow-md);
        }
        .brand-logo {
            width: 84px;
            height: 84px;
            border-radius: 22px;
            box-shadow: 0 10px 24px rgba(48, 70, 76, 0.16);
        }
        .brand-word {
            font-size: 1.85rem;
            font-weight: 800;
            letter-spacing: -0.5px;
        }
        .brand-word span {
            color: var(--primary);
        }
        .login-page .form-control {
            min-height: 48px;
            background: var(--bg-elevated);
            border: 1px solid var(--border);
            color: var(--text-main);
            border-radius: 12px;
            padding: 12px 14px;
        }
        .login-page .form-control:focus {
            background: var(--bg-surface);
            border-color: var(--primary);
            color: var(--text-main);
            box-shadow: 0 0 0 3px rgba(82, 107, 115, 0.14);
        }
        .login-page .form-control::placeholder {
            color: var(--text-muted);
        }
        .btn-login {
            min-height: 48px;
            background: linear-gradient(135deg, #526B73, #5E746C);
            border: none;
            color: #FFFFFF;
            font-weight: 700;
            padding: 13px;
            border-radius: 13px;
            width: 100%;
            box-shadow: 0 7px 18px rgba(48, 70, 76, 0.18);
        }
        .btn-login:hover {
            opacity: 0.95;
            color: #FFFFFF;
        }
        .demo-chip {
            cursor: pointer;
            background: var(--bg-elevated);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 10px;
            font-size: 0.76rem;
            transition: all 0.2s;
            color: var(--text-main);
        }
        .demo-chip:hover {
            background: var(--bg-surface);
            border-color: var(--primary);
        }
        .login-theme-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 2;
            min-height: 42px;
            padding: 9px 13px;
            border: 1px solid var(--border);
            border-radius: 999px;
            color: var(--text-main);
            background: var(--bg-surface);
            box-shadow: var(--shadow-sm);
            font-size: 0.84rem;
            font-weight: 650;
        }
        .login-theme-toggle:hover {
            border-color: var(--primary);
            color: var(--primary-dark);
        }
        @media (max-width: 480px) {
            body.login-page { padding: 68px 14px 20px; }
            .login-box { padding: 28px 22px; border-radius: 18px; }
            .login-theme-toggle { top: 14px; right: 14px; }
        }
    </style>
</head>
<body class="login-page">
    <button type="button" class="login-theme-toggle" data-theme-toggle aria-label="Cambiar a modo oscuro" title="Cambiar tema" onclick="toggleAppTheme()">
        <i class="fas fa-moon me-1" aria-hidden="true"></i><span data-theme-label>Modo oscuro</span>
    </button>
    <div class="login-box">
        <div class="text-center mb-4">
            <img src="assets/img/logo-modern.svg" alt="CeluStock" class="brand-logo mb-3">
            <div class="brand-word">Celu<span>Stock</span></div>
            <p class="small text-muted mb-0">
                Precios, Stock con IMEI y Ventas de Celulares
            </p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2 px-3 rounded-3 small fw-semibold border-0">
                <i class="fas fa-triangle-exclamation me-1"></i> <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" autocomplete="on">
            <div class="mb-3">
                <label class="form-label small fw-bold">
                    <i class="fas fa-user me-1 text-info"></i> Usuario
                </label>
                <input type="text" name="usuario" id="inpUser" class="form-control" placeholder="Ej. admin o vendedor" required autofocus value="<?= e($_POST['usuario'] ?? '') ?>">
            </div>
            <div class="mb-4">
                <label class="form-label small fw-bold">
                    <i class="fas fa-lock me-1 text-info"></i> Contraseña
                </label>
                <input type="password" name="password" id="inpPass" class="form-control" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-login">
                <i class="fas fa-right-to-bracket me-1"></i> Ingresar al Sistema
            </button>
        </form>

        <div class="mt-4 pt-3 border-top">
            <div class="small text-center text-muted mb-2" style="font-size:0.73rem;">
                Acceso rápido de demostración:
            </div>
            <div class="row g-2">
                <div class="col-6">
                    <div class="demo-chip text-center" onclick="fillDemo('admin','admin123')">
                        <div class="fw-bold text-primary"><i class="fas fa-user-shield me-1" aria-hidden="true"></i>Jefe</div>
                        <div class="opacity-75">admin / admin123</div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="demo-chip text-center" onclick="fillDemo('vendedor','vendedor123')">
                        <div class="fw-bold text-success"><i class="fas fa-user-tag me-1" aria-hidden="true"></i>Trabajador</div>
                        <div class="opacity-75">vendedor / vendedor123</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        function fillDemo(u, p) {
            document.getElementById('inpUser').value = u;
            document.getElementById('inpPass').value = p;
        }
    </script>
    <script src="assets/js/app.js?v=<?= (int)(@filemtime(__DIR__ . '/assets/js/app.js') ?: 1) ?>"></script>
</body>
</html>
