<?php
require_once __DIR__ . '/includes/layout.php';

$user = requireLogin();
$jefe = isJefe($user);
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireJefe();
    verifyCsrf();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar') {
        $id = (int)($_POST['id'] ?? 0);
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $compra = max(0, (float)($_POST['precio_compra'] ?? 0));
        $venta = max(0, (float)($_POST['precio_venta'] ?? 0));
        $stock = max(0, (int)($_POST['stock'] ?? 0));

        if ($nombre === '' || $venta <= 0) {
            setFlash('danger', 'Indica el nombre del accesorio y su precio de venta.');
            header('Location: accesorios.php');
            exit;
        }

        if ($id > 0) {
            $pdo->prepare('UPDATE accesorios SET nombre = ?, precio_compra = ?, precio_venta = ?, stock = ? WHERE id = ?')
                ->execute([$nombre, $compra, $venta, $stock, $id]);
            setFlash('success', "Accesorio '$nombre' actualizado.");
        } else {
            $pdo->prepare('INSERT INTO accesorios (nombre, precio_compra, precio_venta, stock) VALUES (?, ?, ?, ?)')
                ->execute([$nombre, $compra, $venta, $stock]);
            setFlash('success', "Accesorio '$nombre' agregado.");
        }
        header('Location: accesorios.php');
        exit;
    }

    if ($accion === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE accesorios SET activo = IF(activo = 1, 0, 1) WHERE id = ?')->execute([$id]);
        setFlash('info', 'Estado del accesorio actualizado.');
        header('Location: accesorios.php');
        exit;
    }
}

$sql = $jefe
    ? 'SELECT * FROM accesorios ORDER BY activo DESC, nombre ASC'
    : 'SELECT * FROM accesorios WHERE activo = 1 ORDER BY nombre ASC';
$accesorios = $pdo->query($sql)->fetchAll();

renderHeader('Accesorios y Combos', 'accesorios');
?>

<div class="cs-page-header">
    <div>
        <h1 class="cs-page-title"><i class="fas fa-headphones-simple text-primary me-2"></i>Accesorios y Combos</h1>
        <p class="cs-page-sub">Fundas, vidrios templados, cargadores y extras que se pueden sumar al comprobante de venta.</p>
    </div>
    <?php if ($jefe): ?>
        <button type="button" class="btn btn-gradient px-3 py-2" onclick="openAccesorioModal()">
            <i class="fas fa-plus me-1"></i> Nuevo Accesorio
        </button>
    <?php endif; ?>
</div>

<div class="cs-card">
    <?php if (empty($accesorios)): ?>
        <div class="text-center py-4 text-muted">No hay accesorios registrados.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase text-muted">
                        <th>Accesorio</th>
                        <?php if ($jefe): ?><th>Costo</th><?php endif; ?>
                        <th>Precio Venta</th>
                        <th>Stock</th>
                        <?php if ($jefe): ?><th class="text-end">Acciones</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($accesorios as $a): ?>
                        <tr class="<?= !(int)$a['activo'] ? 'opacity-50' : '' ?>">
                            <td class="fw-bold"><?= e($a['nombre']) ?></td>
                            <?php if ($jefe): ?><td class="text-muted"><?= money($a['precio_compra']) ?></td><?php endif; ?>
                            <td class="fw-bold text-primary"><?= money($a['precio_venta']) ?></td>
                            <td>
                                <span class="badge <?= (int)$a['stock'] > 3 ? 'badge-soft-emerald' : ((int)$a['stock'] > 0 ? 'badge-soft-amber' : 'badge-soft-rose') ?> rounded-pill px-3">
                                    <?= (int)$a['stock'] ?> uds.
                                </span>
                            </td>
                            <?php if ($jefe): ?>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-light border rounded-3"
                                            onclick='openAccesorioModal(<?= json_encode($a, JSON_UNESCAPED_UNICODE) ?>)'>
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <form method="POST" class="d-inline">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="accion" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-light border rounded-3">
                                            <i class="fas <?= (int)$a['activo'] ? 'fa-eye-slash text-muted' : 'fa-eye text-success' ?>"></i>
                                        </button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($jefe): ?>
<div class="modal fade" id="accModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content rounded-4 border-0 shadow">
            <?= csrfField() ?>
            <input type="hidden" name="accion" value="guardar">
            <input type="hidden" name="id" id="acc_id" value="0">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold" id="accTitle">Nuevo Accesorio</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Nombre *</label>
                    <input type="text" name="nombre" id="acc_nombre" class="form-control" placeholder="Ej. Vidrio templado 9D" required>
                </div>
                <div class="row g-2">
                    <div class="col-4">
                        <label class="form-label small fw-bold">Costo</label>
                        <input type="number" step="0.01" min="0" name="precio_compra" id="acc_compra" class="form-control" value="0">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-bold text-primary">Precio Venta *</label>
                        <input type="number" step="0.01" min="0.5" name="precio_venta" id="acc_venta" class="form-control fw-bold" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-bold">Stock</label>
                        <input type="number" min="0" name="stock" id="acc_stock" class="form-control" value="10">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-gradient px-4">Guardar</button>
            </div>
        </form>
    </div>
</div>
<script>
function openAccesorioModal(a = null) {
    document.getElementById('accTitle').textContent = a ? 'Editar Accesorio' : 'Nuevo Accesorio';
    document.getElementById('acc_id').value = a ? a.id : 0;
    document.getElementById('acc_nombre').value = a ? a.nombre : '';
    document.getElementById('acc_compra').value = a ? a.precio_compra : 0;
    document.getElementById('acc_venta').value = a ? a.precio_venta : '';
    document.getElementById('acc_stock').value = a ? a.stock : 10;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('accModal')).show();
}
</script>
<?php endif; ?>

<?php renderFooter('accesorios'); ?>
