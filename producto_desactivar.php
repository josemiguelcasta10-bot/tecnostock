<?php
require_once __DIR__ . '/auth.php';
exigir_sesion();
require_once __DIR__ . '/conexion.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $stmt = $pdo->prepare("UPDATE producto SET estado = 0 WHERE id_producto = :id");
    $stmt->execute([':id' => $id]);
}

header('Location: index.php');
exit;