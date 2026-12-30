<?php
require_once 'comun.php';

$yo = exigirLogin();
$esAdmin = $yo['id_rol'] == ROL_ADMIN;
$puedeCrear = $yo['id_rol'] != ROL_CLIENTE;
$accion = campo($_GET, 'accion');
$id = (int) campo($_GET, 'id');
$datos = [];
$errores = [];

// Comprobar los permisos de la acción pedida
if ($accion === 'crear') {
    exigirRol($yo, [ROL_COACH, ROL_ADMIN]);
    $id = 0;
} elseif ($accion === 'editar' || $accion === 'eliminar') {
    if ($accion === 'eliminar') {
        exigirRol($yo, [ROL_ADMIN]);
        if ($id == $yo['id_usuario']) {
            redirigir('usuarios.php', 'No puede eliminar su propio usuario.', 'error');
        }
    }
    $datos = obtenerUsuario($id);
    if (!puedeGestionarUsuario($yo, $datos)) {
        redirigir('usuarios.php', 'El usuario no existe o no tiene permiso para gestionarlo.', 'error');
    }
}

// El rol solo lo elige el administrador, y los administradores solo se dan de alta en la base de datos
$eligeRol = $esAdmin && ($datos['id_rol'] ?? 0) != ROL_ADMIN;
$roles = [ROL_CLIENTE => 'Cliente', ROL_COACH => 'Coach'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'eliminar') {
    if (!eliminarUsuario($id)) {
        redirigir('usuarios.php', 'No se puede eliminar: el usuario tiene hábitos asociados.', 'error');
    }
    registrarLog($yo, 'ha borrado', 'usuario', $id);
    redirigir('usuarios.php', 'Usuario eliminado.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($accion === 'crear' || $accion === 'editar')) {
    foreach (['nombre', 'apellidos', 'correo_e', 'contrasenya'] as $nombre) {
        $datos[$nombre] = campo($_POST, $nombre);
    }
    if ($eligeRol) {
        $datos['id_rol'] = campo($_POST, 'id_rol');
    } elseif ($accion === 'crear') {
        $datos['id_rol'] = ROL_CLIENTE; // los coaches solo crean clientes
    }
    $errores = validarUsuario($datos, $id);
    if ($eligeRol && !isset($roles[$datos['id_rol']])) {
        $errores['id_rol'] = 'Seleccione un rol.';
    }
    if (!$errores && $accion === 'crear') {
        registrarLog($yo, 'ha creado', 'usuario', crearUsuario($datos));
        redirigir('usuarios.php', $esAdmin ? 'Usuario creado.'
            : 'Cliente creado. Aparecerá en su listado cuando le asigne un hábito.');
    }
    if (!$errores) {
        actualizarUsuario($id, $datos);
        registrarLog($yo, 'ha actualizado', 'usuario', $id);
        redirigir('usuarios.php', 'Usuario actualizado.');
    }
}

cabecera('Usuarios');
?>
<nav class="menu">
    <a class="boton" href="usuarios.php">Listar</a>
    <?php if ($puedeCrear): ?>
        <a class="boton" href="usuarios.php?accion=crear">Crear</a>
    <?php endif; ?>
</nav>

<?php if ($accion === 'eliminar'): ?>
    <form method="post">
        <p>¿Seguro que desea eliminar a <?= e($datos['nombre'] . ' ' . $datos['apellidos']) ?>?</p>
        <button class="peligro">Sí, eliminar</button>
        <a href="usuarios.php">Cancelar</a>
    </form>

<?php elseif ($accion === 'crear' || $accion === 'editar'): ?>
    <h2><?= $accion === 'crear' ? 'Crear usuario' : 'Actualizar usuario' ?></h2>
    <form method="post" novalidate>
        <?php
        campoTexto('nombre', 'Nombre', $datos, $errores);
        campoTexto('apellidos', 'Apellidos', $datos, $errores);
        campoTexto('correo_e', 'Correo electrónico', $datos, $errores, 'email');
        campoTexto('contrasenya', $id ? 'Contraseña (en blanco para no cambiarla)' : 'Contraseña', $datos, $errores, 'password');
        if ($eligeRol) {
            campoSelect('id_rol', 'Rol', $roles, $datos, $errores);
        }
        ?>
        <button>Guardar</button>
        <a href="usuarios.php">Cancelar</a>
    </form>

<?php else:
    $buscar = campo($_GET, 'buscar');
    $listado = listarUsuarios($yo, $buscar, (int) campo($_GET, 'pagina'));
    buscador($buscar);
    ?>
    <div class="tabla">
    <table>
        <tr><th>Id</th><th>Nombre</th><th>Apellidos</th><th>Correo</th><th>Rol</th><th>Opciones</th></tr>
        <?php foreach ($listado['filas'] as $u):
            registrarLog($yo, 'ha leído', 'usuario', $u['id_usuario']); ?>
            <tr>
                <td><?= $u['id_usuario'] ?></td>
                <td><?= e($u['nombre']) ?></td>
                <td><?= e($u['apellidos']) ?></td>
                <td><?= e($u['correo_e']) ?></td>
                <td><?= e($u['rol'] ?? 'Sin asignar') ?></td>
                <td>
                    <a href="usuarios.php?accion=editar&amp;id=<?= $u['id_usuario'] ?>">Actualizar</a>
                    <?php if ($esAdmin && $u['id_usuario'] != $yo['id_usuario']): ?>
                        <a href="usuarios.php?accion=eliminar&amp;id=<?= $u['id_usuario'] ?>">Eliminar</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
    <?php
    pieTabla($listado, $buscar);
endif;
pie();
