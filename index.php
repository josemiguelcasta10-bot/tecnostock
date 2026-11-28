<?php
require_once __DIR__ . '/auth.php';
exigir_sesion();

require_once __DIR__ . '/conexion.php';

$buscar = trim($_GET['buscar'] ?? '');
$idCategoria = (int)($_GET['categoria'] ?? 0);

// Cargar categorías activas para el filtro
$stmtCat = $pdo->query("SELECT id_categoria, nombre FROM categoria WHERE estado = 1 ORDER BY nombre ASC");
$categorias = $stmtCat->fetchAll();

// Consulta preparada para listar y buscar productos
$sql = "SELECT p.id_producto, p.codigo, p.nombre, p.descripcion, p.precio,
               p.stock_actual, p.stock_minimo, p.estado, c.nombre AS categoria_nombre
        FROM producto p
        INNER JOIN categoria c ON p.id_categoria = c.id_categoria
        WHERE 1=1";
$params = [];

if ($buscar !== '') {
    $sql .= " AND (p.nombre LIKE :buscar_nombre OR p.codigo LIKE :buscar_codigo OR c.nombre LIKE :buscar_cat)";
    $like = '%' . $buscar . '%';
    $params[':buscar_nombre'] = $like;
    $params[':buscar_codigo'] = $like;
    $params[':buscar_cat']    = $like;
}

if ($idCategoria > 0) {
    $sql .= " AND p.id_categoria = :id_categoria";
    $params[':id_categoria'] = $idCategoria;
}

$sql .= " ORDER BY p.estado DESC, p.nombre ASC";

$stmtProd = $pdo->prepare($sql);
$stmtProd->execute($params);
$productos = $stmtProd->fetchAll();

// Contar productos activos con stock bajo
$bajoStockCount = 0;
foreach ($productos as $prod) {
    if ((int)$prod['estado'] === 1 && (int)$prod['stock_actual'] < (int)$prod['stock_minimo']) {
        $bajoStockCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TecnoStock - Inventario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php">TecnoStock</a>
        <div class="d-flex align-items-center gap-3 text-white small">
            <span><?= htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario', ENT_QUOTES, 'UTF-8') ?></span>
            <a href="producto_form.php" class="btn btn-sm btn-success">+ Nuevo producto</a>
            <a href="movimiento_form.php" class="btn btn-sm btn-warning text-dark">Entrada / Salida</a>
            <a href="logout.php" class="btn btn-sm btn-outline-light">Cerrar sesión</a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 mb-0">Inventario de productos</h1>
            <p class="text-muted small mb-0">Control de catálogo y existencias en tiempo real</p>
        </div>
    </div>

    <?php if ($bajoStockCount > 0): ?>
        <div class="alert alert-danger d-flex align-items-center justify-content-between" role="alert">
            <div>
                <strong>Alerta de stock bajo:</strong> Tienes <?= $bajoStockCount ?> producto(s) activo(s) con stock actual por debajo del stock mínimo.
            </div>
        </div>
    <?php endif; ?>

    <form method="GET" action="index.php" class="row g-2 mb-4">
        <div class="col-md-6">
            <input type="text" name="buscar" class="form-control"
                   placeholder="Buscar por nombre, código o categoría..."
                   value="<?= htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="col-md-4">
            <select name="categoria" class="form-select">
                <option value="0">Todas las categorías</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?= (int)$cat['id_categoria'] ?>" <?= $idCategoria === (int)$cat['id_categoria'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary w-100">Buscar</button>
            <a href="index.php" class="btn btn-outline-secondary">Limpiar</a>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Categoría</th>
                        <th class="text-end">Precio</th>
                        <th class="text-center">Stock actual</th>
                        <th class="text-center">Stock mínimo</th>
                        <th class="text-center">Estado / Alerta</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($productos)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            No hay productos registrados todavía. Haz clic en <strong>+ Nuevo producto</strong> para agregar el primero.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($productos as $p): ?>
                        <?php
                        $esActivo = (int)$p['estado'] === 1;
                        $stockBajo = $esActivo && ((int)$p['stock_actual'] < (int)$p['stock_minimo']);
                        ?>
                        <tr class="<?= $stockBajo ? 'table-warning' : (!$esActivo ? 'table-secondary text-muted' : '') ?>">
                            <td><code><?= htmlspecialchars($p['codigo'], ENT_QUOTES, 'UTF-8') ?></code></td>
                            <td>
                                <strong><?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if (!empty($p['descripcion'])): ?>
                                    <div class="small text-muted"><?= htmlspecialchars($p['descripcion'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($p['categoria_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end">$<?= number_format((float)$p['precio'], 0, ',', '.') ?></td>
                            <td class="text-center fw-bold"><?= (int)$p['stock_actual'] ?></td>
                            <td class="text-center"><?= (int)$p['stock_minimo'] ?></td>
                            <td class="text-center">
                                <?php if (!$esActivo): ?>
                                    <span class="badge bg-secondary">Inactivo</span>
                                <?php elseif ($stockBajo): ?>
                                    <span class="badge bg-danger">Stock bajo</span>
                                <?php else: ?>
                                    <span class="badge bg-success">OK</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="producto_form.php?id=<?= (int)$p['id_producto'] ?>" class="btn btn-sm btn-outline-primary">Editar</a>
                                <a href="movimiento_form.php?id_producto=<?= (int)$p['id_producto'] ?>" class="btn btn-sm btn-outline-dark">Movimiento</a>
                                <?php if ($esActivo): ?>
                                    <a href="producto_desactivar.php?id=<?= (int)$p['id_producto'] ?>"
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('¿Deseas desactivar este producto?');">Desactivar</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>