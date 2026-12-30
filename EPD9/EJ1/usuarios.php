<?php
require_once 'comun.php';
proteger();

$admin = $actual['rol'] == 'administrador';
$accion = dato('accion', $_GET) ?: 'listar';
$id = intval(dato('id', $_GET));
$errores = [];
$mensaje = '';
$datos = [];
$roles = [1 => 'Cliente', 2 => 'Coach'];

if ($accion == 'crear') {
    proteger(['coach', 'administrador']);
    $id = 0;
    $datos = ['id_rol' => 1];
} elseif (in_array($accion, ['actualizar', 'eliminar'], true)) {
    $fila = usuarioPorId($id);
    // compruebo los permisos aunque alguien cambie el identificador de la URL
    if (!puedeVerUsuario($actual, $fila)) {
        ir('usuarios.php', 'No tienes permiso para consultar esta cuenta.');
    }
    if ($accion == 'eliminar') {
        proteger(['administrador']);
        if ($actual['id_usuario'] == $id) {
            ir('usuarios.php', 'No puedes eliminar tu propia sesión activa.');
        }
    }
    $datos = $fila;
    anotar($actual, 'ha leído', 'usuario', $id);
} elseif ($accion != 'listar') {
    ir('usuarios.php', 'Acción no disponible.');
}

// el administrador puede elegir entre cliente y coach, pero nunca crear otro administrador
$eligeRol = $admin && (!$id || ($id != $actual['id_usuario'] && $fila['id_rol'] != 3));

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $accion != 'listar') {
    if ($accion == 'eliminar') {
        if (dato('confirmar') !== 'si') {
            $mensaje = 'Marca la casilla para confirmar la eliminación.';
        } elseif (tieneAsignaciones($id)) {
            $mensaje = 'Antes de borrar la cuenta, elimina o reasigna sus hábitos.';
        } else {
            $mensaje = guardarUsuario($actual, $id, $fila, $fila['id_rol'], true);
            if (!$mensaje) {
                ir('usuarios.php', 'Cuenta eliminada.');
            }
        }
    } else {
        $datos = datosUsuario();
        $errores = validarUsuario($datos, $id);
        $rol = $id ? $fila['id_rol'] : 1;

        if ($eligeRol) {
            if (!isset($roles[$datos['id_rol']])) {
                $errores['id_rol'] = 'Selecciona cliente o coach.';
            } else {
                $rol = intval($datos['id_rol']);
                if ($id && $rol != $fila['id_rol'] && tieneAsignaciones($id)) {
                    $errores['id_rol'] = 'Revisa las asignaciones antes de cambiar el rol.';
                }
            }
        }
        if (!$errores) {
            $mensaje = guardarUsuario($actual, $id, $datos, $rol);
            if (!$mensaje) {
                if (!$id && $actual['rol'] == 'coach') {
                    ir('usuarios.php', 'Cliente creado. Ya puedes asignarle hábitos.');
                }
                ir('usuarios.php', $id ? 'Datos actualizados.' : 'Usuario creado.');
            }
            $errores['correo_e'] = $mensaje;
        }
    }
}

cabecera('Usuarios');
?>
<nav aria-label="Opciones de usuarios">
    <a href="usuarios.php">Listar</a>
    <?php if ($actual['rol'] != 'cliente') { ?>
        <a class="boton" href="?accion=crear">Crear usuario</a>
    <?php } ?>
</nav>
<?php
if ($accion == 'listar') {
    $buscar = dato('q', $_GET);
    if ($admin) {
        echo '<p><a href="?q=pendiente">Ver registros pendientes de asignar</a></p>';
    }
    busqueda($buscar, 'Buscar por nombre, correo o rol');
    [$filas, $pagina, $total] = listado($actual, 'usuario', $buscar, intval(dato('pagina', $_GET)));
    ?>
    <div class="tabla" tabindex="0" role="region" aria-label="Listado de usuarios">
        <table>
            <thead><tr><th>Nombre y apellidos</th><th>Correo electrónico</th><th>Rol</th><th>Acciones</th></tr></thead>
            <tbody>
                <?php
                foreach ($filas as $u) {
                    $uid = $u['id_usuario'];
                    echo '<tr><td>' . html($u['nombre'] . ' ' . $u['apellidos']) . '</td>';
                    echo '<td>' . html($u['correo_e']) . '</td><td>' . html($u['rol']) . '</td><td>';
                    echo '<a href="?accion=actualizar&amp;id=' . $uid . '">Actualizar</a> ';
                    if ($admin && $uid != $actual['id_usuario']) {
                        echo '<a class="peligro" href="?accion=eliminar&amp;id=' . $uid . '">Eliminar</a>';
                    }
                    echo '</td></tr>';
                }
                if (!$filas) {
                    echo '<tr><td colspan="4">No hay usuarios que coincidan con la búsqueda.</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
    <?php
    paginacion($pagina, $total, $buscar);
} elseif ($accion == 'eliminar') {
    ?>
    <form method="post" class="panel">
        <?php
        token();
        errorGeneral($mensaje);
        ?>
        <h2>Eliminar cuenta</h2>
        <p><?php echo html($fila['nombre'] . ' ' . $fila['apellidos'] . ' · ' . $fila['correo_e']); ?></p>
        <p><label><input type="checkbox" name="confirmar" value="si" required> Confirmo que quiero borrar esta cuenta.</label></p>
        <button class="borrar">Eliminar definitivamente</button>
        <a href="usuarios.php">Cancelar</a>
    </form>
    <?php
} else {
    ?>
    <form class="panel" method="post" novalidate>
        <h2><?php echo $id ? 'Actualizar usuario' : 'Crear usuario'; ?></h2>
        <?php
        token();
        camposUsuario($datos, $errores, $id > 0);
        if ($eligeRol) {
            campo('id_rol', 'Rol', $datos, $errores, 'select', $roles);
        }
        ?>
        <button>Guardar usuario</button>
        <a href="usuarios.php">Cancelar</a>
    </form>
    <?php
}
pie();
