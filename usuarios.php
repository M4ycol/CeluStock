<?php
require_once __DIR__ . '/includes/layout.php';

$user = requireJefe();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar_usuario') {
        $id = (int)($_POST['id'] ?? 0);
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $username = trim((string)($_POST['usuario'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $rol = ($_POST['rol'] ?? 'vendedor') === 'jefe' ? 'jefe' : 'vendedor';
        $comTipo = in_array($_POST['comision_tipo'] ?? '', ['ninguna', 'fijo', 'porcentaje'], true) ? $_POST['comision_tipo'] : 'ninguna';
        $comValor = max(0, (float)($_POST['comision_valor'] ?? 0));

        if ($nombre === '' || $username === '') {
            setFlash('danger', 'Completa el nombre y el usuario.');
            header('Location: usuarios.php');
            exit;
        }

        // Verificar duplicado de username
        $chk = $pdo->prepare('SELECT id FROM usuarios WHERE usuario = ? AND id != ? LIMIT 1');
        $chk->execute([$username, $id]);
        if ($chk->fetch()) {
            setFlash('danger', "El nombre de usuario '$username' ya está en uso.");
            header('Location: usuarios.php');
            exit;
        }

        if ($id > 0) {
            if ($id === (int)$user['id'] && $rol !== 'jefe') {
                setFlash('warning', 'No puedes quitarte el rol de Jefe a tu propia cuenta activa.');
                header('Location: usuarios.php');
                exit;
            }
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE usuarios SET nombre = ?, usuario = ?, password = ?, rol = ?, comision_tipo = ?, comision_valor = ? WHERE id = ?')
                    ->execute([$nombre, $username, $hash, $rol, $comTipo, $comValor, $id]);
            } else {
                $pdo->prepare('UPDATE usuarios SET nombre = ?, usuario = ?, rol = ?, comision_tipo = ?, comision_valor = ? WHERE id = ?')
                    ->execute([$nombre, $username, $rol, $comTipo, $comValor, $id]);
            }
            setFlash('success', "Datos de '$nombre' actualizados.");
        } else {
            if (strlen($password) < 4) {
                setFlash('danger', 'Define una contraseña de al menos 4 caracteres para el nuevo trabajador.');
                header('Location: usuarios.php');
                exit;
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare('INSERT INTO usuarios (nombre, usuario, password, rol, comision_tipo, comision_valor, activo) VALUES (?, ?, ?, ?, ?, ?, 1)')
                ->execute([$nombre, $username, $hash, $rol, $comTipo, $comValor]);
            setFlash('success', "Cuenta creada para '$nombre' (@$username).");
        }
        header('Location: usuarios.php');
        exit;
    }

    if ($accion === 'toggle_usuario') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$user['id']) {
            setFlash('warning', 'No puedes desactivar tu propia cuenta.');
        } else {
            $pdo->prepare('UPDATE usuarios SET activo = IF(activo = 1, 0, 1) WHERE id = ?')->execute([$id]);
            setFlash('info', 'Acceso del usuario actualizado.');
        }
        header('Location: usuarios.php');
        exit;
    }

    if ($accion === 'guardar_tienda') {
        $nombreTienda = trim((string)($_POST['nombre_tienda'] ?? 'CeluStock')) ?: 'CeluStock';
        $telefono = trim((string)($_POST['telefono'] ?? ''));
        $direccion = trim((string)($_POST['direccion'] ?? ''));
        $moneda = trim((string)($_POST['moneda'] ?? 'Bs.')) ?: 'Bs.';
        $codigoPais = preg_replace('/\D+/', '', (string)($_POST['codigo_pais'] ?? '591')) ?: '591';
        $textoGarantia = trim((string)($_POST['texto_garantia'] ?? ''));
        $geminiKey = trim((string)($_POST['gemini_api_key'] ?? ''));

        getConfig(); // asegura columna gemini_api_key
        $pdo->prepare('UPDATE configuracion SET nombre_tienda = ?, telefono = ?, direccion = ?, moneda = ?, codigo_pais = ?, texto_garantia = ?, gemini_api_key = ? WHERE id = 1')
            ->execute([$nombreTienda, $telefono ?: null, $direccion ?: null, $moneda, $codigoPais, $textoGarantia, $geminiKey !== '' ? $geminiKey : null]);
        getConfig(true);
        setFlash('success', 'Configuración de la tienda actualizada.');
        header('Location: usuarios.php');
        exit;
    }
}

$usuarios = $pdo->query("
    SELECT u.*,
           (SELECT COUNT(*) FROM ventas v WHERE v.vendedor_id = u.id AND v.estado = 'vigente') AS total_ventas
    FROM usuarios u
    ORDER BY u.rol ASC, u.activo DESC, u.nombre ASC
")->fetchAll();

$cfg = getConfig();

renderHeader('Equipo de Trabajo y Tienda', 'usuarios');
?>

<div class="cs-page-header">
    <div>
        <h1 class="cs-page-title"><i class="fas fa-users-gear text-primary me-2"></i>Trabajadores y Configuración</h1>
        <p class="cs-page-sub">Administra las cuentas de tus vendedores, comisiones por venta y datos del comprobante.</p>
    </div>
    <button type="button" class="btn btn-gradient px-3 py-2" onclick="openUserModal()">
        <i class="fas fa-user-plus me-1"></i> Nuevo Trabajador
    </button>
</div>

<div class="row g-4">
    <!-- Tabla de Usuarios -->
    <div class="col-12 col-xl-7">
        <div class="cs-card h-100">
            <h5 class="fw-bold mb-3"><i class="fas fa-id-badge text-primary me-2"></i>Cuentas del Equipo</h5>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-muted">
                            <th>Nombre / Usuario</th>
                            <th>Rol</th>
                            <th>Comisión</th>
                            <th class="text-center">Ventas</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): ?>
                            <tr class="<?= !(int)$u['activo'] ? 'opacity-50' : '' ?>">
                                <td>
                                    <div class="fw-bold"><?= e($u['nombre']) ?></div>
                                    <small class="text-muted">@<?= e($u['usuario']) ?></small>
                                </td>
                                <td>
                                    <span class="badge <?= $u['rol'] === 'jefe' ? 'badge-soft-blue' : 'badge-soft-emerald' ?> rounded-pill text-uppercase">
                                        <?= e($u['rol']) ?>
                                    </span>
                                </td>
                                <td class="small fw-semibold">
                                    <?php if ($u['comision_tipo'] === 'fijo'): ?>
                                        <?= money($u['comision_valor']) ?> / eq.
                                    <?php elseif ($u['comision_tipo'] === 'porcentaje'): ?>
                                        <?= number_format((float)$u['comision_valor'], 1) ?>%
                                    <?php else: ?>
                                        <span class="text-muted">Sin comisión</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center fw-bold"><?= (int)$u['total_ventas'] ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-light border rounded-3"
                                            onclick='openUserModal(<?= json_encode([
                                                "id" => $u["id"],
                                                "nombre" => $u["nombre"],
                                                "usuario" => $u["usuario"],
                                                "rol" => $u["rol"],
                                                "comision_tipo" => $u["comision_tipo"],
                                                "comision_valor" => $u["comision_valor"]
                                            ], JSON_UNESCAPED_UNICODE) ?>)'>
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <?php if ((int)$u['id'] !== (int)$user['id']): ?>
                                        <form method="POST" class="d-inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="accion" value="toggle_usuario">
                                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-light border rounded-3" title="<?= (int)$u['activo'] ? 'Bloquear acceso' : 'Activar acceso' ?>">
                                                <i class="fas <?= (int)$u['activo'] ? 'fa-user-slash text-danger' : 'fa-user-check text-success' ?>"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Configuración de Tienda y Garantía -->
    <div class="col-12 col-xl-5">
        <div class="cs-card">
            <h5 class="fw-bold mb-3"><i class="fas fa-store text-primary me-2"></i>Datos de la Tienda y Garantía</h5>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="accion" value="guardar_tienda">

                <div class="mb-3">
                    <label class="form-label small fw-bold">Nombre Comercial de la Tienda *</label>
                    <input type="text" name="nombre_tienda" class="form-control fw-bold" value="<?= e($cfg['nombre_tienda']) ?>" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Teléfono / Celular</label>
                        <input type="text" name="telefono" class="form-control" value="<?= e($cfg['telefono']) ?>">
                    </div>
                    <div class="col-3">
                        <label class="form-label small fw-bold">Moneda</label>
                        <select name="moneda" class="form-select">
                            <option value="Bs." <?= $cfg['moneda'] === 'Bs.' ? 'selected' : '' ?>>Bs.</option>
                            <option value="$us" <?= $cfg['moneda'] === '$us' ? 'selected' : '' ?>>$us</option>
                        </select>
                    </div>
                    <div class="col-3">
                        <label class="form-label small fw-bold">Cód. País</label>
                        <input type="text" name="codigo_pais" class="form-control" value="<?= e($cfg['codigo_pais']) ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Dirección</label>
                    <input type="text" name="direccion" class="form-control" value="<?= e($cfg['direccion']) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Condiciones impresas en el Certificado de Garantía</label>
                    <textarea name="texto_garantia" rows="3" class="form-control small"><?= e($cfg['texto_garantia']) ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">
                        <i class="fas fa-wand-magic-sparkles text-info me-1"></i>API Key de Google Gemini Vision (Opcional)
                    </label>
                    <input type="password" name="gemini_api_key" class="form-control form-control-sm mono" placeholder="AIza... (dejar vacío para usar solo OCR local gratuito)" value="<?= e($cfg['gemini_api_key'] ?? '') ?>">
                    <small class="text-muted" style="font-size:0.72rem;">
                        Sin esta clave, el escáner de etiquetas usa OCR local + código de barras gratis. Con clave gratuita de Google AI Studio activa además lectura IA ultra precisa.
                    </small>
                </div>
                <button type="submit" class="btn btn-primary fw-bold w-100 rounded-3">
                    <i class="fas fa-save me-1"></i> Guardar Datos de Tienda
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Modal Crear / Editar Usuario -->
<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content rounded-4 border-0 shadow">
            <?= csrfField() ?>
            <input type="hidden" name="accion" value="guardar_usuario">
            <input type="hidden" name="id" id="usr_id" value="0">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold" id="usrModalTitle">Nuevo Trabajador</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Nombre Completo *</label>
                    <input type="text" name="nombre" id="usr_nombre" class="form-control" placeholder="Ej. Carlos Mamani" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Usuario de acceso *</label>
                        <input type="text" name="usuario" id="usr_usuario" class="form-control" placeholder="Ej. carlos" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Rol *</label>
                        <select name="rol" id="usr_rol" class="form-select">
                            <option value="vendedor">🛒 Vendedor / Trabajador</option>
                            <option value="jefe">👑 Jefe / Administrador</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold" id="lblUsrPass">Contraseña *</label>
                    <input type="password" name="password" id="usr_pass" class="form-control" placeholder="Mínimo 4 caracteres">
                </div>
                <div class="row g-2">
                    <div class="col-7">
                        <label class="form-label small fw-bold">Comisión por Celular Vendido</label>
                        <select name="comision_tipo" id="usr_com_tipo" class="form-select">
                            <option value="ninguna">Sin comisión</option>
                            <option value="fijo">Monto fijo por equipo</option>
                            <option value="porcentaje">Porcentaje (%) sobre equipo</option>
                        </select>
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-bold">Valor Comisión</label>
                        <input type="number" step="0.01" min="0" name="comision_valor" id="usr_com_val" class="form-control" value="0">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-gradient px-4">Guardar Cuenta</button>
            </div>
        </form>
    </div>
</div>

<script>
function openUserModal(u = null) {
    document.getElementById('usrModalTitle').textContent = u ? 'Editar Cuenta' : 'Nuevo Trabajador';
    document.getElementById('usr_id').value = u ? u.id : 0;
    document.getElementById('usr_nombre').value = u ? u.nombre : '';
    document.getElementById('usr_usuario').value = u ? u.usuario : '';
    document.getElementById('usr_rol').value = u ? u.rol : 'vendedor';
    document.getElementById('usr_com_tipo').value = u ? u.comision_tipo : 'fijo';
    document.getElementById('usr_com_val').value = u ? u.comision_valor : 20;
    document.getElementById('usr_pass').value = '';
    document.getElementById('usr_pass').required = !u;
    document.getElementById('lblUsrPass').textContent = u ? 'Nueva Contraseña (dejar vacío para mantener)' : 'Contraseña *';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('userModal')).show();
}
</script>

<?php renderFooter('usuarios'); ?>
