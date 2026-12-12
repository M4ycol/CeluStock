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
    <meta name="theme-color" content="#111827">
    <title>Iniciar Sesión — <?= e($cfg['nombre_tienda'] ?: 'CeluStock') ?></title>
    <link rel="icon" type="image/svg+xml" href="assets/img/logo-modern.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            margin: 0;
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background: radial-gradient(circle at 15% 20%, rgba(99, 102, 241, 0.28), transparent 45%),
                        radial-gradient(circle at 85% 80%, rgba(20, 184, 166, 0.22), transparent 45%),
                        linear-gradient(145deg, #0F172A 0%, #1E1B4B 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #F8FAFC;
        }
        .login-box {
            width: 100%;
            max-width: 420px;
            background: rgba(23, 32, 51, 0.88);
            backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 24px;
            padding: 36px 32px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
        }
        .brand-logo {
            width: 84px;
            height: 84px;
            border-radius: 22px;
            box-shadow: 0 12px 28px rgba(6, 182, 212, 0.28);
        }
        .brand-word {
            font-size: 1.85rem;
            font-weight: 800;
            letter-spacing: -0.5px;
        }
        .brand-word span {
            background: linear-gradient(90deg, #A5B4FC, #5EEAD4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .form-control {
            background: rgba(15, 23, 42, 0.78);
            border: 1.5px solid rgba(255, 255, 255, 0.14);
            color: #FFFFFF;
            border-radius: 12px;
            padding: 12px 14px;
        }
        .form-control:focus {
            background: rgba(15, 23, 42, 0.96);
            border-color: #A5B4FC;
            color: #FFFFFF;
            box-shadow: 0 0 0 3px rgba(129, 140, 248, 0.22);
        }
        .form-control::placeholder {
            color: rgba(248, 250, 252, 0.4);
        }
        .btn-login {
            background: linear-gradient(135deg, #4F46E5 0%, #14B8A6 100%);
            border: none;
            color: #FFFFFF;
            font-weight: 800;
            padding: 13px;
            border-radius: 13px;
            width: 100%;
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.28);
        }
        .btn-login:hover {
            opacity: 0.95;
            color: #FFFFFF;
        }
        .demo-chip {
            cursor: pointer;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 11px;
            padding: 8px 10px;
            font-size: 0.76rem;
            transition: all 0.2s;
        }
        .demo-chip:hover {
            background: rgba(165, 180, 252, 0.16);
            border-color: #A5B4FC;
        }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="text-center mb-4">
            <img src="assets/img/logo-modern.svg" alt="CeluStock" class="brand-logo mb-3">
            <div class="brand-word">Celu<span>Stock</span></div>
            <p class="small mb-0" style="color:rgba(248,250,252,0.65);">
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
                <label class="form-label small fw-bold" style="color:rgba(248,250,252,0.8);">
                    <i class="fas fa-user me-1 text-info"></i> Usuario
                </label>
                <input type="text" name="usuario" id="inpUser" class="form-control" placeholder="Ej. admin o vendedor" required autofocus value="<?= e($_POST['usuario'] ?? '') ?>">
            </div>
            <div class="mb-4">
                <label class="form-label small fw-bold" style="color:rgba(248,250,252,0.8);">
                    <i class="fas fa-lock me-1 text-info"></i> Contraseña
                </label>
                <input type="password" name="password" id="inpPass" class="form-control" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-login">
                <i class="fas fa-right-to-bracket me-1"></i> Ingresar al Sistema
            </button>
        </form>

        <div class="mt-4 pt-3" style="border-top:1px solid rgba(255,255,255,0.1);">
            <div class="small text-center mb-2" style="color:rgba(248,250,252,0.55);font-size:0.73rem;">
                Acceso rápido de demostración:
            </div>
            <div class="row g-2">
                <div class="col-6">
                    <div class="demo-chip text-center" onclick="fillDemo('admin','admin123')">
                        <div class="fw-bold text-info">👑 Jefe</div>
                        <div class="opacity-75">admin / admin123</div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="demo-chip text-center" onclick="fillDemo('vendedor','vendedor123')">
                        <div class="fw-bold" style="color:#34D399;">🛒 Trabajador</div>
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
</body>
</html>
