<?php
require_once __DIR__ . '/auth.php';
exigir_sesion();
require_once __DIR__ . '/conexion.php';

$idProductoPre = isset($_GET['id_producto']) ? (int)$_GET['id_producto'] : 0;
$errores = [];
$mensajeExito = '';

// Cargar productos activos para seleccionar
$stmtProd = $pdo->query(
    "SELECT id_producto, codigo, nombre, stock_actual, stock_minimo
     FROM producto
     WHERE estado = 1
     ORDER BY nombre ASC"
);
$productosActivos = $stmtProd->fetchAll();

$idProductoSel = $idProductoPre > 0 ? $idProductoPre : ($productosActivos[0]['id_producto'] ?? 0);
$tipoSel = 'ENTRADA';
$cantidadSel = '1';
$observacionSel = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idProductoSel  = (int)($_POST['id_producto'] ?? 0);
    $tipoSel        = strtoupper(trim($_POST['tipo'] ?? ''));
    $cantidadRaw    = trim($_POST['cantidad'] ?? '0');
    $observacionSel = trim($_POST['observacion'] ?? '');
    $idUsuario      = (int)$_SESSION['usuario_id'];

    if ($idProductoSel <= 0) {
        $errores[] = 'Debes seleccionar un producto activo.';
    }

    if (!in_array($tipoSel, ['ENTRADA', 'SALIDA'], true)) {
        $errores[] = 'El tipo de movimiento debe ser ENTRADA o SALIDA.';
    }

    if (filter_var($cantidadRaw, FILTER_VALIDATE_INT) === false || (int)$cantidadRaw <= 0) {
        $errores[] = 'La cantidad debe ser un número entero mayor a 0.';
    }

    if (empty($errores)) {
        $cantidad = (int)$cantidadRaw;
        $obsGuardar = ($observacionSel === '') ? null : $observacionSel;

        try {
            $pdo->beginTransaction();

            $stmtLock = $pdo->prepare(
                "SELECT id_producto, nombre, stock_actual, estado
                 FROM producto
                 WHERE id_producto = :id_producto
                 FOR UPDATE"
            );
            $stmtLock->execute([':id_producto' => $idProductoSel]);
            $prodActual = $stmtLock->fetch();

            if (!$prodActual || (int)$prodActual['estado'] !== 1) {
                throw new RuntimeException('El producto seleccionado no existe o está inactivo.');
            }

            $stockActual = (int)$prodActual['stock_actual'];

            if ($tipoSel === 'SALIDA' && $cantidad > $stockActual) {
                throw new RuntimeException(
                    "Stock insuficiente para {$prodActual['nombre']}. Stock actual: {$stockActual}, salida solicitada: {$cantidad}."
                );
            }

            $nuevoStock = ($tipoSel === 'ENTRADA')
                ? ($stockActual + $cantidad)
                : ($stockActual - $cantidad);

            $stmtUpd = $pdo->prepare(
                "UPDATE producto
                 SET stock_actual = :nuevo_stock
                 WHERE id_producto = :id_producto"
            );
            $stmtUpd->execute([
                ':nuevo_stock' => $nuevoStock,
                ':id_producto' => $idProductoSel,
            ]);

            $stmtMov = $pdo->prepare(
                "INSERT INTO movimiento (tipo, cantidad, observacion, id_producto, id_usuario)
                 VALUES (:tipo, :cantidad, :observacion, :id_producto, :id_usuario)"
            );
            $stmtMov->execute([
                ':tipo'        => $tipoSel,
                ':cantidad'    => $cantidad,
                ':observacion' => $obsGuardar,
                ':id_producto' => $idProductoSel,
                ':id_usuario'  => $idUsuario,
            ]);

            $pdo->commit();

            $mensajeExito = "Movimiento {$tipoSel} registrado ({$cantidad} und.). Nuevo stock de {$prodActual['nombre']}: {$nuevoStock}.";
            $cantidadSel = '1';
            $observacionSel = '';

            // Refrescar lista de productos activos con su stock actualizado
            $stmtProd = $pdo->query(
                "SELECT id_producto, codigo, nombre, stock_actual, stock_minimo
                 FROM producto
                 WHERE estado = 1
                 ORDER BY nombre ASC"
            );
            $productosActivos = $stmtProd->fetchAll();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errores[] = $e->getMessage();
        }
    }
}

// Últimos 15 movimientos registrados
$stmtHist = $pdo->query(
    "SELECT m.id_movimiento, m.fecha_hora, m.tipo, m.cantidad, m.observacion,
            p.codigo, p.nombre AS producto_nombre, u.nombre AS usuario_nombre
     FROM movimiento m
     INNER JOIN producto p ON m.id_producto = p.id_producto
     INNER JOIN usuario u ON m.id_usuario = u.id_usuario
     ORDER BY m.fecha_hora DESC, m.id_movimiento DESC
     LIMIT 15"
);
$movimientos = $stmtHist->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Movimientos de inventario - TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php">TecnoStock</a>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-sm btn-outline-light">Volver al inventario</a>
            <a href="logout.php" class="btn btn-sm btn-outline-danger">Cerrar sesión</a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-3">Registrar movimiento</h1>

                    <?php if ($mensajeExito !== ''): ?>
                        <div class="alert alert-success" role="alert">
                            <?= htmlspecialchars($mensajeExito, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errores)): ?>
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                <?php foreach ($errores as $err): ?>
                                    <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($productosActivos)): ?>
                        <div class="alert alert-warning">
                            No hay productos activos. Crea uno primero desde el inventario.
                        </div>
                    <?php else: ?>
                        <form id="formMovimiento" method="POST" action="movimiento_form.php" novalidate>
                            <div class="mb-3">
                                <label for="id_producto" class="form-label">Producto *</label>
                                <select class="form-select" id="id_producto" name="id_producto" required>
                                    <?php foreach ($productosActivos as $pa): ?>
                                        <option value="<?= (int)$pa['id_producto'] ?>"
                                            data-stock="<?= (int)$pa['stock_actual'] ?>"
                                            <?= (int)$idProductoSel === (int)$pa['id_producto'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($pa['codigo'] . ' - ' . $pa['nombre'] . ' (Stock: ' . $pa['stock_actual'] . ')', ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="tipo" class="form-label">Tipo de movimiento *</label>
                                <select class="form-select" id="tipo" name="tipo" required>
                                    <option value="ENTRADA" <?= $tipoSel === 'ENTRADA' ? 'selected' : '' ?>>ENTRADA (suma stock)</option>
                                    <option value="SALIDA" <?= $tipoSel === 'SALIDA' ? 'selected' : '' ?>>SALIDA (resta stock)</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="cantidad" class="form-label">Cantidad *</label>
                                <input type="number" min="1" step="1" class="form-control" id="cantidad" name="cantidad"
                                       value="<?= htmlspecialchars((string)$cantidadSel, ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="observacion" class="form-label">Observación</label>
                                <input type="text" maxlength="255" class="form-control" id="observacion" name="observacion"
                                       placeholder="Ej: Compra a proveedor, venta en local..."
                                       value="<?= htmlspecialchars((string)$observacionSel, ENT_QUOTES, 'UTF-8') ?>">
                            </div>

                            <button type="submit" class="btn btn-primary w-100">Guardar movimiento</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3">Últimos movimientos</h2>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Fecha</th>
                                    <th>Producto</th>
                                    <th>Tipo</th>
                                    <th class="text-center">Cant.</th>
                                    <th>Observación</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($movimientos)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">Aún no hay movimientos registrados.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($movimientos as $m): ?>
                                    <tr>
                                        <td class="small text-nowrap"><?= htmlspecialchars($m['fecha_hora'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <span class="small fw-semibold"><?= htmlspecialchars($m['producto_nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <div class="text-muted small"><code><?= htmlspecialchars($m['codigo'], ENT_QUOTES, 'UTF-8') ?></code></div>
                                        </td>
                                        <td>
                                            <?php if ($m['tipo'] === 'ENTRADA'): ?>
                                                <span class="badge bg-success">ENTRADA</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">SALIDA</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center fw-bold"><?= (int)$m['cantidad'] ?></td>
                                        <td class="small text-muted"><?= htmlspecialchars($m['observacion'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('formMovimiento')?.addEventListener('submit', function (e) {
    const tipo = document.getElementById('tipo').value;
    const cantidad = parseInt(document.getElementById('cantidad').value, 10);
    const selectProd = document.getElementById('id_producto');
    const stockDisp = parseInt(selectProd.options[selectProd.selectedIndex]?.dataset.stock ?? '0', 10);

    if (isNaN(cantidad) || cantidad <= 0) {
        e.preventDefault();
        alert('Ingresa una cantidad mayor a 0.');
        return;
    }

    if (tipo === 'SALIDA' && cantidad > stockDisp) {
        e.preventDefault();
        alert('No puedes sacar más unidades que el stock actual (' + stockDisp + ').');
    }
});
</script>
</body>
</html>