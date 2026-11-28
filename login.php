<?php
session_start();
require_once __DIR__ . '/conexion.php';

if (!empty($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $clave  = $_POST['clave'] ?? '';

    if ($correo === '' || $clave === '') {
        $error = 'Debes ingresar tu correo y contraseña.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id_usuario, nombre, correo, clave, estado
             FROM usuario
             WHERE correo = :correo
             LIMIT 1'
        );
        $stmt->execute([':correo' => $correo]);
        $usuario = $stmt->fetch();

        if (!$usuario || (int)$usuario['estado'] !== 1) {
            $error = 'Usuario no encontrado o inactivo.';
        } else {
            // Acepta hash password_hash() o texto directo si el usuario lo cargó así en pruebas
            $claveValida = password_verify($clave, $usuario['clave']) || hash_equals($usuario['clave'], $clave);

            if ($claveValida) {
                $_SESSION['usuario_id']     = (int)$usuario['id_usuario'];
                $_SESSION['usuario_nombre'] = $usuario['nombre'];
                $_SESSION['usuario_correo'] = $usuario['correo'];
                header('Location: index.php');
                exit;
            } else {
                $error = 'Correo o contraseña incorrectos.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TecnoStock - Iniciar sesión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-1 text-center">TecnoStock</h1>
                    <p class="text-muted small text-center mb-4">Sistema de inventario</p>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger py-2" role="alert">
                            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <form id="formLogin" method="POST" action="login.php" novalidate>
                        <div class="mb-3">
                            <label for="correo" class="form-label">Correo electrónico</label>
                            <input type="email" class="form-control" id="correo" name="correo"
                                   value="<?= htmlspecialchars($_POST['correo'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="clave" class="form-label">Contraseña</label>
                            <input type="password" class="form-control" id="clave" name="clave" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Ingresar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('formLogin').addEventListener('submit', function (e) {
    const correo = document.getElementById('correo').value.trim();
    const clave = document.getElementById('clave').value;
    if (!correo || !clave) {
        e.preventDefault();
        alert('Por favor completa el correo y la contraseña.');
    }
});
</script>
</body>
</html>
