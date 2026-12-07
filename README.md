# TecnoStock — Sistema de Inventario Web

Aplicación web desarrollada en **PHP 8 (PDO)**, **MySQL**, **HTML5**, **Bootstrap 5** y **JavaScript** para centralizar el catálogo de productos y controlar las entradas y salidas de inventario de **TecnoStock**, reemplazando el control manual en planillas.

## Funcionalidades implementadas

- **Autenticación de usuario:** Inicio y cierre de sesión con `password_verify()` y control de sesión en rutas protegidas.
- **Gestión de productos (CRUD y desactivación lógica):**
  - Registro de productos con código único, nombre, categoría, descripción, precio, stock actual y stock mínimo.
  - Consulta y búsqueda por nombre, código o categoría.
  - Edición de datos y stock de productos.
  - Desactivación (`estado = 0`) sin eliminación física para preservar trazabilidad de movimientos.
- **Control de movimientos de inventario:**
  - Registro de `ENTRADA` y `SALIDA` de existencias con actualización automática de `stock_actual`.
  - Transacciones PDO (`beginTransaction`, `commit`, `rollBack`) y bloqueo de fila (`FOR UPDATE`).
  - Validación en cliente (JavaScript) y servidor (PHP y restricciones SQL) para impedir cantidades negativas o salidas superiores al stock disponible.
- **Alerta de stock bajo:** Indicador visual y aviso cuando `stock_actual < stock_minimo` en productos activos.

## Estructura del proyecto

- `database.sql` — Creación de `tecnostock_db`, tablas (`usuario`, `categoria`, `producto`, `movimiento`), llaves primarias/foráneas, restricciones `CHECK` y datos iniciales.
- `conexion.php` — Conexión a MySQL mediante PDO con consultas preparadas y manejo seguro de errores.
- `auth.php` — Inicio y verificación de sesión activa.
- `login.php` y `logout.php` — Acceso y cierre de sesión.
- `index.php` — Listado de inventario, buscador/filtro por categoría y alerta de stock bajo.
- `producto_form.php` — Formulario de alta y edición de productos.
- `producto_desactivar.php` — Desactivación lógica de productos.
- `movimiento_form.php` — Registro de entradas/salidas y consulta de últimos movimientos.

## Instalación y ejecución local (XAMPP)

1. Inicia **Apache** y **MySQL** desde el panel de control de XAMPP.
2. Abre **phpMyAdmin** (`http://localhost/phpmyadmin`), ve a la pestaña **Importar**, selecciona `database.sql` y ejecuta para crear `tecnostock_db`.
3. Copia la carpeta del proyecto dentro de `htdocs/tecnostock`.
4. Accede en el navegador a `http://localhost/tecnostock/login.php`.

### Credenciales de acceso iniciales

- **Correo:** `admin@tecnostock.cl`
- **Contraseña:** `password`

## Pruebas realizadas

- **Inicio de sesión:** Acceso válido con credenciales correctas y rechazo ante datos inválidos o acceso directo sin sesión.
- **CRUD y búsqueda:** Creación de producto (ej. `ACC-001` Cable USB-C 2m), filtrado por texto/categoría y edición de valores.
- **Entradas y salidas:** Registro de `ENTRADA` sumando unidades al stock y actualizando el estado de stock bajo; bloqueo de `SALIDA` que supere el stock actual sin dejar valores negativos.
- **Desactivación:** Cambio de estado del producto a inactivo manteniendo el historial de movimientos.
