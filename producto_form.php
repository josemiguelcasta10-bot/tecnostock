<?php
require_once __DIR__ . '/auth.php';
exigir_sesion();
require_once __DIR__ . '/conexion.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$esEdicion = $id > 0;
$errores = [];

// Cargar categorías activas
$stmtCat = $pdo->query("SELECT id_categoria, nombre FROM categoria WHERE estado = 1 ORDER BY nombre ASC");
$categorias = $stmtCat->fetchAll();

// Valores por defecto del formulario
$producto = [
    'codigo'       => '',
    'nombre'       => '',
    'descripcion'  => '',
    'precio'       => '0',
    'stock_actual' => '0',
    'stock_minimo' => '0',
    'id_categoria' => $categorias[0]['id_categoria'] ?? 1,
    'estado'       => 1,
];

if ($esEdicion) {
    $stmt = $pdo->prepare("SELECT * FROM producto WHERE id_producto = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $encontrado = $stmt->fetch();

    if (!$encontrado) {
        header('Location: index.php');
        exit;
    }
    $producto = $encontrado;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo       = strtoupper(trim($_POST['codigo'] ?? ''));
    $nombre       = trim($_POST['nombre'] ?? '');
    $descripcion  = trim($_POST['descripcion'] ?? '');
    $precioRaw    = trim($_POST['precio'] ?? '0');
    $stockActRaw  = trim($_POST['stock_actual'] ?? '0');
    $stockMinRaw  = trim($_POST['stock_minimo'] ?? '0');
    $idCategoria  = (int)($_POST['id_categoria'] ?? 0);
    $estado       = isset($_POST['estado']) ? (int)$_POST['estado'] : 1;

    // Validaciones en servidor (PHP)
    if ($codigo === '') {
        $errores[] = 'El código del producto es obligatorio.';
    } elseif (strlen($codigo) > 40) {
        $errores[] = 'El código no puede superar los 40 caracteres.';
    }

    if ($nombre === '') {
        $errores[] = 'El nombre del producto es obligatorio.';
    }

    if (!is_numeric($precioRaw) || (float)$precioRaw < 0) {
        $errores[] = 'El precio debe ser un número mayor o igual a 0.';
    }

    if (filter_var($stockActRaw, FILTER_VALIDATE_INT) === false || (int)$stockActRaw < 0) {
        $errores[] = 'El stock actual debe ser un número entero mayor o igual a 0.';
    }

    if (filter_var($stockMinRaw, FILTER_VALIDATE_INT) === false || (int)$stockMinRaw < 0) {
        $errores[] = 'El stock mínimo debe ser un número entero mayor o igual a 0.';
    }

    if ($idCategoria <= 0) {
        $errores[] = 'Debes seleccionar una categoría válida.';
    }

    // Verificar código único
    if (empty($errores)) {
        if ($esEdicion) {
            $stmtDup = $pdo->prepare("SELECT id_producto FROM producto WHERE codigo = :codigo AND id_producto <> :id LIMIT 1");
            $stmtDup->execute([':codigo' => $codigo, ':id' => $id]);
        } else {
            $stmtDup = $pdo->prepare("SELECT id_producto FROM producto WHERE codigo = :codigo LIMIT 1");
            $stmtDup->execute([':codigo' => $codigo]);
        }

        if ($stmtDup->fetch()) {
            $errores[] = 'Ya existe un producto con ese código. El código debe ser único.';
        }
    }

    // Guardar en base de datos
    if (empty($errores)) {
        $precio = (float)$precioRaw;
        $stockActual = (int)$stockActRaw;
        $stockMinimo = (int)$stockMinRaw;
        $descGuardar = ($descripcion === '') ? null : $descripcion;

        if ($esEdicion) {
            $stmtSave = $pdo->prepare(
                "UPDATE producto
                 SET codigo = :codigo,
                     nombre = :nombre,
                     descripcion = :descripcion,
                     precio = :precio,
                     stock_actual = :stock_actual,
                     stock_minimo = :stock_minimo,
                     id_categoria = :id_categoria,
                     estado = :estado
                 WHERE id_producto = :id"
            );
            $stmtSave->execute([
                ':codigo'       => $codigo,
                ':nombre'       => $nombre,
                ':descripcion'  => $descGuardar,
                ':precio'       => $precio,
                ':stock_actual' => $stockActual,
                ':stock_minimo' => $stockMinimo,
                ':id_categoria' => $idCategoria,
                ':estado'       => ($estado === 0 ? 0 : 1),
                ':id'           => $id,
            ]);
        } else {
            $stmtSave = $pdo->prepare(
                "INSERT INTO producto (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria)
                 VALUES (:codigo, :nombre, :descripcion, :precio, :stock_actual, :stock_minimo, 1, :id_categoria)"
            );
            $stmtSave->execute([
                ':codigo'       => $codigo,
                ':nombre'       => $nombre,
                ':descripcion'  => $descGuardar,
                ':precio'       => $precio,
                ':stock_actual' => $stockActual,
                ':stock_minimo' => $stockMinimo,
                ':id_categoria' => $idCategoria,
            ]);
        }

        header('Location: index.php');
        exit;
    }

    // Mantener lo escrito si hubo error
    $producto['codigo'] = $codigo;
    $producto['nombre'] = $nombre;
    $producto['descripcion'] = $descripcion;
    $producto['precio'] = $precioRaw;
    $producto['stock_actual'] = $stockActRaw;
    $producto['stock_minimo'] = $stockMinRaw;
    $producto['id_categoria'] = $idCategoria;
    $producto['estado'] = $estado;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $esEdicion ? 'Editar producto' : 'Nuevo producto' ?> - TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php">TecnoStock</a>
        <a href="index.php" class="btn btn-sm btn-outline-light">Volver al inventario</a>
    </div>
</nav>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-3"><?= $esEdicion ? 'Editar producto' : 'Registrar nuevo producto' ?></h1>

                    <?php if (!empty($errores)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errores as $err): ?>
                                    <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form id="formProducto" method="POST" action="producto_form.php<?= $esEdicion ? '?id=' . $id : '' ?>" novalidate>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="codigo" class="form-label">Código *</label>
                                <input type="text" class="form-control" id="codigo" name="codigo"
                                       value="<?= htmlspecialchars((string)$producto['codigo'], ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="col-md-8">
                                <label for="nombre" class="form-label">Nombre *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre"
                                       value="<?= htmlspecialchars((string)$producto['nombre'], ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="id_categoria" class="form-label">Categoría *</label>
                                <select class="form-select" id="id_categoria" name="id_categoria" required>
                                    <?php foreach ($categorias as $cat): ?>
                                        <option value="<?= (int)$cat['id_categoria'] ?>"
                                            <?= (int)$producto['id_categoria'] === (int)$cat['id_categoria'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="precio" class="form-label">Precio *</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="precio" name="precio"
                                       value="<?= htmlspecialchars((string)$producto['precio'], ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="stock_actual" class="form-label">Stock actual *</label>
                                <input type="number" step="1" min="0" class="form-control" id="stock_actual" name="stock_actual"
                                       value="<?= htmlspecialchars((string)$producto['stock_actual'], ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="stock_minimo" class="form-label">Stock mínimo *</label>
                                <input type="number" step="1" min="0" class="form-control" id="stock_minimo" name="stock_minimo"
                                       value="<?= htmlspecialchars((string)$producto['stock_minimo'], ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <?php if ($esEdicion): ?>
                                <div class="col-md-6">
                                    <label for="estado" class="form-label">Estado</label>
                                    <select class="form-select" id="estado" name="estado">
                                        <option value="1" <?= (int)$producto['estado'] === 1 ? 'selected' : '' ?>>Activo</option>
                                        <option value="0" <?= (int)$producto['estado'] === 0 ? 'selected' : '' ?>>Inactivo</option>
                                    </select>
                                </div>
                            <?php endif; ?>
                            <div class="col-12">
                                <label for="descripcion" class="form-label">Descripción</label>
                                <textarea class="form-control" id="descripcion" name="descripcion" rows="2"><?= htmlspecialchars((string)($producto['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                        </div>

                        <div class="mt-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Guardar producto</button>
                            <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('formProducto').addEventListener('submit', function (e) {
    const codigo = document.getElementById('codigo').value.trim();
    const nombre = document.getElementById('nombre').value.trim();
    const precio = parseFloat(document.getElementById('precio').value);
    const stockActual = parseInt(document.getElementById('stock_actual').value, 10);
    const stockMinimo = parseInt(document.getElementById('stock_minimo').value, 10);

    if (!codigo || !nombre) {
        e.preventDefault();
        alert('Completa el código y el nombre del producto.');
        return;
    }
    if (isNaN(precio) || precio < 0) {
        e.preventDefault();
        alert('El precio no puede ser negativo.');
        return;
    }
    if (isNaN(stockActual) || stockActual < 0 || isNaN(stockMinimo) || stockMinimo < 0) {
        e.preventDefault();
        alert('El stock actual y el stock mínimo no pueden ser negativos.');
    }
});
</script>
</body>
</html>