<?php
require_once __DIR__ . '/db.php';

function currentUser(): ?array {
    if (empty($_SESSION['celu_user']['id'])) {
        return null;
    }
    static $fresh = null;
    if ($fresh !== null) {
        return $fresh;
    }
    $stmt = db()->prepare('SELECT id, nombre, usuario, rol, comision_tipo, comision_valor, activo FROM usuarios WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['celu_user']['id']]);
    $u = $stmt->fetch();
    if (!$u || !(int)$u['activo']) {
        unset($_SESSION['celu_user']);
        return null;
    }
    $_SESSION['celu_user'] = $u;
    $fresh = $u;
    return $u;
}

function requireLogin(): array {
    $u = currentUser();
    if (!$u) {
        header('Location: login.php');
        exit;
    }
    return $u;
}

function isJefe(?array $user = null): bool {
    $u = $user ?? currentUser();
    return $u && ($u['rol'] === 'jefe');
}

function requireJefe(): array {
    $u = requireLogin();
    if ($u['rol'] !== 'jefe') {
        setFlash('warning', 'Solo el jefe de tienda tiene acceso a esa sección.');
        header('Location: index.php');
        exit;
    }
    return $u;
}
