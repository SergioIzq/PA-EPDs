<?php
require_once 'comun.php';

$datos = [];
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['nombre', 'apellidos', 'correo_e', 'contrasenya'] as $nombre) {
        $datos[$nombre] = campo($_POST, $nombre);
    }
    $datos['id_rol'] = null; // lo asignará después un administrador
    $errores = validarUsuario($datos);
    if (!$errores) {
        $id = crearUsuario($datos);
        registrarLog(obtenerUsuario($id), 'ha creado', 'usuario', $id);
        redirigir('login.php', 'Registro completado. Podrá entrar cuando un administrador le asigne un rol.');
    }
}

cabecera('Registro', false);
?>
<form method="post" novalidate>
    <?php
    campoTexto('nombre', 'Nombre', $datos, $errores);
    campoTexto('apellidos', 'Apellidos', $datos, $errores);
    campoTexto('correo_e', 'Correo electrónico', $datos, $errores, 'email');
    campoTexto('contrasenya', 'Contraseña', $datos, $errores, 'password');
    ?>
    <button>Registrarse</button>
</form>
<p><a href="login.php">Ya tengo cuenta</a></p>
<?php pie();
