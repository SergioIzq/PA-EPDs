<?php
require_once 'comun.php';
proteger(['administrador', 'coach']);

$accion = dato('accion', $_GET) ?: 'listar';
$id = intval(dato('id', $_GET));
$admin = $actual['rol'] == 'administrador';
$tipos = tiposHabito();
$clientes = opcionesPersonas($actual, 1);
$coaches = $admin ? opcionesPersonas($actual, 2) : [$actual['id_usuario'] => $actual['nombre'] . ' ' . $actual['apellidos']];
$errores = [];
$mensaje = '';
$antes = null;
$datos = [];
if (!isset($_SESSION['pendientes'])) {
    $_SESSION['pendientes'] = [];
}
$pendientes = $_SESSION['pendientes'];

if (in_array($accion, ['actualizar', 'eliminar'], true)) {
    $antes = obtenerHabito($actual, $id);
    if (!$antes) {
        ir('habitos.php', 'No puedes acceder a ese hábito.');
    }
    foreach ($pendientes as $op) {
        if ($op['id'] == $id) {
            ir('gestion.php', 'Ya hay una operación sobre ese hábito. Retírala antes de cambiarla.');
        }
    }
    anotar($actual, 'ha leído', 'habito', $id);
    $datos = $antes;
} elseif ($accion == 'crear') {
    $id = 0;
} elseif ($accion != 'listar') {
    ir('gestion.php', 'Acción no disponible.');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($accion == 'listar') {
        if (isset($_POST['quitar'])) {
            unset($_SESSION['pendientes'][dato('quitar')]);
            ir('gestion.php', 'Operación retirada.');
        }
        if (isset($_POST['confirmar']) && $pendientes) {
            if (in_array('eliminar', array_column($pendientes, 'accion')) && dato('acepto') !== 'si') {
                $mensaje = 'Confirma las bajas antes de aplicar los cambios.';
            } else {
                $mensaje = confirmarCambios($actual, $pendientes);
                if (!$mensaje) {
                    $_SESSION['pendientes'] = [];
                    ir('habitos.php', 'Cambios guardados correctamente.');
                }
            }
        }
    } else {
        if ($accion == 'eliminar') {
            if (dato('baja') !== 'si') {
                $errores['baja'] = 'Confirma que quieres añadir esta baja.';
            }
        } else {
            foreach (['id_tipo', 'id_cliente', 'id_coach', 'descripcion', 'periodicidad', 'frecuencia', 'fecha_comienzo'] as $campo) {
                $datos[$campo] = dato($campo);
            }
            if (!$admin) {
                // el coach que asigna un hábito siempre es el de la sesión
                $datos['id_coach'] = $actual['id_usuario'];
            }
            if (!isset($clientes[$datos['id_cliente']])) {
                $errores['id_cliente'] = 'Selecciona uno de tus clientes.';
            }
            if (!isset($coaches[$datos['id_coach']])) {
                $errores['id_coach'] = 'Selecciona un coach válido.';
            }
            if (!isset($tipos[$datos['id_tipo']])) {
                $errores['id_tipo'] = 'Selecciona un tipo de hábito.';
            }
            if (!isset($periodos[$datos['periodicidad']])) {
                $errores['periodicidad'] = 'Selecciona la periodicidad.';
            }
            if ($datos['descripcion'] === '' || mb_strlen($datos['descripcion'], 'UTF-8') > 200) {
                $errores['descripcion'] = 'Escribe una descripción de hasta 200 caracteres.';
            }
            if (!preg_match('/^[0-9]+$/', $datos['frecuencia']) || $datos['frecuencia'] < 1 || $datos['frecuencia'] > 2147483647) {
                $errores['frecuencia'] = 'La frecuencia debe ser un entero positivo válido.';
            }
            if (!preg_match('/^([1-9]\d{3})-(\d{2})-(\d{2})$/', $datos['fecha_comienzo'], $fecha) || !checkdate($fecha[2], $fecha[3], $fecha[1])) {
                $errores['fecha_comienzo'] = 'Indica una fecha válida.';
            }
            if (!$errores) {
                // reviso los tipos ya guardados y los que aún están pendientes
                $repetido = tipoRepetido($datos['id_cliente'], $datos['id_tipo'], $id);
                foreach ($pendientes as $op) {
                    if ($repetido && $op['id'] == $repetido['id_habito']) {
                        $repetido = null;
                    }
                    if ($op['accion'] != 'eliminar' && $op['datos']['id_cliente'] == $datos['id_cliente'] && $op['datos']['id_tipo'] == $datos['id_tipo']) {
                        $errores['id_tipo'] = 'Ya hay un cambio pendiente de este tipo para el cliente.';
                    }
                }
                if ($repetido) {
                    $errores['id_tipo'] = 'El cliente ya tiene este tipo de hábito.';
                }
            }
        }
        if (!$errores) {
            // hasta que se confirme el carrito, solo guardo el cambio en la sesión
            $_SESSION['pendientes'][] = ['accion' => $accion, 'id' => $id, 'datos' => $datos, 'antes' => $antes];
            ir('gestion.php', 'Operación añadida. Falta confirmar los cambios.');
        }
    }
}

cabecera('Gestión de hábitos');
?>
<nav aria-label="Opciones de gestión">
    <a href="habitos.php">Listar hábitos</a>
    <a class="boton" href="?accion=crear">Crear hábito</a>
    <a href="gestion.php">Ver pendientes</a>
</nav>
<?php
if ($accion == 'eliminar') {
    ?>
    <form method="post" class="panel">
        <?php token(); ?>
        <h2>Eliminar hábito</h2>
        <p><?php echo html($tipos[$datos['id_tipo']] . ' · ' . $clientes[$datos['id_cliente']]); ?></p>
        <p><?php echo html($datos['descripcion']); ?></p>
        <p><label><input type="checkbox" name="baja" value="si" required> Quiero añadir esta baja a los cambios pendientes.</label></p>
        <?php errorGeneral($errores['baja'] ?? ''); ?>
        <button class="borrar">Añadir baja</button>
        <a href="habitos.php">Cancelar</a>
    </form>
    <?php
} elseif ($accion != 'listar') {
    ?>
    <form method="post" class="panel" novalidate>
        <h2><?php echo $id ? 'Actualizar hábito' : 'Crear hábito'; ?></h2>
        <?php
        token();
        if (!$clientes) {
            echo '<p>Antes de añadir hábitos, crea un cliente desde Usuarios.</p>';
        }
        campo('id_cliente', 'Cliente', $datos, $errores, 'select', $clientes);
        if ($admin) {
            campo('id_coach', 'Coach', $datos, $errores, 'select', $coaches);
        }
        campo('id_tipo', 'Tipo de hábito', $datos, $errores, 'select', $tipos);
        campo('descripcion', 'Descripción', $datos, $errores, 'textarea');
        campo('periodicidad', 'Periodicidad', $datos, $errores, 'select', $periodos);
        campo('frecuencia', 'Veces por periodo', $datos, $errores, 'number');
        campo('fecha_comienzo', 'Fecha de comienzo', $datos, $errores, 'date');
        ?>
        <button>Añadir a pendientes</button>
        <a href="habitos.php">Cancelar</a>
    </form>
    <?php
} else {
    echo '<h2>Cambios pendientes</h2>';
    errorGeneral($mensaje);
    if (!$pendientes) {
        echo '<p>No hay cambios pendientes. Puedes crear un hábito o elegir uno del listado.</p>';
    } else {
        $buscar = dato('q', $_GET);
        busqueda($buscar, 'Buscar entre los cambios pendientes');
        $visibles = [];
        foreach ($pendientes as $indice => $op) {
            $d = $op['datos'];
            $cliente = $clientes[$d['id_cliente']] ?? 'Cliente sin acceso';
            $coach = $coaches[$d['id_coach']] ?? 'Coach sin acceso';
            $tipo = $tipos[$d['id_tipo']] ?? 'Tipo sin asignar';
            $texto = $op['accion'] . " $cliente $coach $tipo " . $d['descripcion'];
            if ($buscar === '' || mb_stripos($texto, $buscar, 0, 'UTF-8') !== false) {
                $visibles[$indice] = [$op['accion'], $cliente, $coach, $tipo, $d];
            }
        }
        $total = max(1, ceil(count($visibles) / 5));
        $pagina = max(1, min(intval(dato('pagina', $_GET)), $total));
        ?>
        <div class="tabla" tabindex="0" role="region" aria-label="Operaciones pendientes">
            <table>
                <thead><tr><th>Acción</th><th>Cliente y coach</th><th>Hábito</th><th>Plan</th><th>Opciones</th></tr></thead>
                <tbody>
                    <?php
                    foreach (array_slice($visibles, ($pagina - 1) * 5, 5, true) as $indice => $fila) {
                        [$operacion, $cliente, $coach, $tipo, $d] = $fila;
                        ?>
                        <tr>
                            <td><?php echo html(ucfirst($operacion)); ?></td>
                            <td><?php echo html($cliente); ?><br><?php echo html($coach); ?></td>
                            <td><?php echo html($tipo); ?><br><?php echo html($d['descripcion']); ?></td>
                            <td><?php echo html($d['frecuencia'] . ' · ' . $periodos[$d['periodicidad']] . ' · ' . $d['fecha_comienzo']); ?></td>
                            <td><form method="post"><?php token(); ?><button name="quitar" value="<?php echo $indice; ?>">Retirar</button></form></td>
                        </tr>
                        <?php
                    }
                    if (!$visibles)
                        echo '<tr><td colspan="5">Sin coincidencias.</td></tr>';
                    ?>
                </tbody>
            </table>
        </div>
        <?php paginacion($pagina, $total, $buscar); ?>
        <form method="post" class="panel">
            <?php token(); ?>
            <p>Se aplicarán todas las operaciones pendientes, incluidas las de otras páginas.</p>
            <?php if (in_array('eliminar', array_column($pendientes, 'accion'))) { ?>
                <p><label><input type="checkbox" name="acepto" value="si" required> Confirmo la eliminación de los hábitos marcados para baja.</label></p>
            <?php } ?>
            <button name="confirmar" value="si">Confirmar todos los cambios (<?php echo count($pendientes); ?>)</button>
        </form>
        <?php
    }
}
pie();
