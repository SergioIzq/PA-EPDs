<?php
require_once 'comun.php';

// Las operaciones pendientes se guardan en $_SESSION['carrito'], como los productos de una compra,
// y no llegan a la base de datos hasta que se confirman. Cada operación es un array con:
//   accion => 'crear', 'editar' o 'eliminar'
//   id     => id del hábito (0 si es nuevo)
//   datos  => valores del hábito

$yo = exigirLogin();
exigirRol($yo, [ROL_COACH, ROL_ADMIN]);

if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

$esAdmin = $yo['id_rol'] == ROL_ADMIN;
$esPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$accion = campo($_GET, 'accion');
$id = (int) campo($_GET, 'id');
$datos = [];
$errores = [];

// Opciones de los desplegables
$tipos = obtenerTipos();
$clientes = usuariosPorRol(ROL_CLIENTE);
$coaches = usuariosPorRol(ROL_COACH);

// Un hábito solo puede tener una operación pendiente: la nueva sustituye a la anterior
function anadirOperacion($accion, $id, $datos)
{
    foreach ($_SESSION['carrito'] as $posicion => $op) {
        if ($id != 0 && $op['id'] == $id) {
            unset($_SESSION['carrito'][$posicion]);
        }
    }
    $_SESSION['carrito'][] = ['accion' => $accion, 'id' => $id, 'datos' => $datos];
}

// Comprueba si otra operación pendiente ya da al cliente un hábito de ese tipo
function estaPendiente($idCliente, $idTipo, $idHabito)
{
    foreach ($_SESSION['carrito'] as $op) {
        $esElMismo = $idHabito != 0 && $op['id'] == $idHabito;
        if (!$esElMismo && $op['accion'] !== 'eliminar'
            && $op['datos']['id_cliente'] == $idCliente && $op['datos']['id_tipo'] == $idTipo) {
            return true;
        }
    }
    return false;
}

// Devuelve un array campo => mensaje de error (vacío si todo es correcto)
function validarHabito($datos, $id)
{
    $errores = [];

    $error = validarTexto($datos['descripcion'], 200);
    if ($error !== '') {
        $errores['descripcion'] = $error;
    }
    if (!isset(obtenerTipos()[$datos['id_tipo']])) {
        $errores['id_tipo'] = 'Seleccione un tipo.';
    }
    if (!isset(usuariosPorRol(ROL_CLIENTE)[$datos['id_cliente']])) {
        $errores['id_cliente'] = 'Seleccione un cliente.';
    }
    if (!isset(usuariosPorRol(ROL_COACH)[$datos['id_coach']])) {
        $errores['id_coach'] = 'Seleccione un coach.';
    }
    if (!isset(PERIODICIDADES[$datos['periodicidad']])) {
        $errores['periodicidad'] = 'Seleccione una periodicidad.';
    }
    if (!filter_var($datos['frecuencia'], FILTER_VALIDATE_INT) || $datos['frecuencia'] < 1) {
        $errores['frecuencia'] = 'Debe ser un número entero mayor que 0.';
    }
    // Al volver a escribir la fecha debe quedar igual; así se rechazan fechas como 2026-02-31
    $fecha = DateTime::createFromFormat('Y-m-d', $datos['fecha_comienzo']);
    if (!$fecha || $fecha->format('Y-m-d') !== $datos['fecha_comienzo']) {
        $errores['fecha_comienzo'] = 'La fecha no es válida.';
    }
    // Un cliente no puede tener dos hábitos del mismo tipo, ni guardados ni pendientes
    if (!isset($errores['id_tipo']) && !isset($errores['id_cliente'])) {
        if (existeHabito($datos['id_cliente'], $datos['id_tipo'], $id)
            || estaPendiente($datos['id_cliente'], $datos['id_tipo'], $id)) {
            $errores['id_tipo'] = 'El cliente ya tiene un hábito de este tipo.';
        }
    }
    return $errores;
}

// ---------- Cargar el hábito que se quiere editar o eliminar ----------

if ($accion === 'crear') {
    $id = 0;
}
if ($accion === 'editar' || $accion === 'eliminar') {
    $datos = obtenerHabito($id);
    if (!puedeGestionarHabito($yo, $datos)) {
        redirigir('habitos.php', 'El hábito no existe o no tiene permiso para gestionarlo.', 'error');
    }
}

// ---------- Añadir una baja ----------

if ($esPost && $accion === 'eliminar') {
    anadirOperacion('eliminar', $id, $datos);
    redirigir('gestion.php', 'Baja añadida a las operaciones pendientes.');
}

// ---------- Añadir un alta o una modificación ----------

if ($esPost && ($accion === 'crear' || $accion === 'editar')) {
    foreach (['id_tipo', 'descripcion', 'periodicidad', 'frecuencia', 'fecha_comienzo', 'id_cliente'] as $nombre) {
        $datos[$nombre] = campo($_POST, $nombre);
    }
    // El administrador elige el coach; un coach solo gestiona sus propios hábitos
    $datos['id_coach'] = $esAdmin ? campo($_POST, 'id_coach') : $yo['id_usuario'];

    $errores = validarHabito($datos, $id);
    if (!$errores) {
        anadirOperacion($accion, $id, $datos);
        redirigir('gestion.php', 'Operación añadida a las pendientes.');
    }
}

// ---------- Descartar una operación pendiente ----------

if ($esPost && $accion === 'quitar') {
    unset($_SESSION['carrito'][campo($_POST, 'posicion')]);
    redirigir('gestion.php', 'Operación descartada.');
}

// ---------- Confirmar todas las operaciones ----------

if ($esPost && $accion === 'confirmar') {
    if (!aplicarOperaciones($yo, $_SESSION['carrito'])) {
        redirigir('gestion.php', 'No se ha aplicado ningún cambio: alguna operación ya no es válida. Revíselas.', 'error');
    }
    $_SESSION['carrito'] = [];
    redirigir('habitos.php', 'Operaciones realizadas correctamente.');
}

$carrito = $_SESSION['carrito'];

cabecera('Gestión de hábitos');
?>
<nav class="menu">
    <a class="boton" href="habitos.php">Listar</a>
    <a class="boton" href="gestion.php?accion=crear">Crear</a>
    <a class="boton" href="gestion.php">Operaciones pendientes (<?= count($carrito) ?>)</a>
</nav>

<?php if ($accion === 'eliminar'): ?>
    <form method="post">
        <p>¿Seguro que desea eliminar el hábito "<?= e($datos['descripcion']) ?>" de <?= e($clientes[$datos['id_cliente']] ?? '') ?>?</p>
        <button class="peligro">Sí, eliminar</button>
        <a href="habitos.php">Cancelar</a>
    </form>

<?php elseif ($accion === 'crear' || $accion === 'editar'): ?>
    <h2><?= $accion === 'crear' ? 'Crear hábito' : 'Actualizar hábito' ?></h2>
    <form method="post" novalidate>
        <?php
        campoSelect('id_cliente', 'Cliente', $clientes, $datos, $errores);
        if ($esAdmin) {
            campoSelect('id_coach', 'Coach', $coaches, $datos, $errores);
        }
        campoSelect('id_tipo', 'Tipo', $tipos, $datos, $errores);
        campoTexto('descripcion', 'Descripción', $datos, $errores);
        campoSelect('periodicidad', 'Periodicidad', PERIODICIDADES, $datos, $errores);
        campoTexto('frecuencia', 'Frecuencia (veces por periodo)', $datos, $errores, 'number');
        campoTexto('fecha_comienzo', 'Fecha de comienzo', $datos, $errores, 'date');
        ?>
        <button>Añadir a pendientes</button>
        <a href="habitos.php">Cancelar</a>
    </form>

<?php elseif (!$carrito): ?>
    <p>No hay operaciones pendientes. Puede crear un hábito, o actualizarlo y eliminarlo desde el listado.</p>

<?php else: ?>
    <h2>Operaciones pendientes</h2>
    <div class="tabla">
    <table>
        <tr><th>Operación</th><th>Id</th><th>Cliente</th><th>Tipo</th><th>Descripción</th><th>Opciones</th></tr>
        <?php foreach ($carrito as $posicion => $op): ?>
            <tr>
                <td><?= ucfirst($op['accion']) ?></td>
                <td><?= $op['id'] ?: '-' ?></td>
                <td><?= e($clientes[$op['datos']['id_cliente']] ?? '-') ?></td>
                <td><?= e($tipos[$op['datos']['id_tipo']] ?? '-') ?></td>
                <td><?= e($op['datos']['descripcion']) ?></td>
                <td>
                    <form method="post" action="gestion.php?accion=quitar" class="en-linea">
                        <button name="posicion" value="<?= $posicion ?>">Descartar</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
    <form method="post" action="gestion.php?accion=confirmar" class="en-linea">
        <button>Confirmar operaciones</button>
    </form>
<?php endif;
pie();
