<?php
require_once 'comun.php';
if ($actual) {
    ir('index.php');
}
$datos = ['correo_e' => dato('correo_usuario', $_COOKIE)];
$errores = [];
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $datos['correo_e'] = dato('correo_e');
    $clave = dato('clave');
    if (!filter_var($datos['correo_e'], FILTER_VALIDATE_EMAIL)) {
        $errores['correo_e'] = 'Introduce un correo válido.';
    }
    if ($clave === '') {
        $errores['clave'] = 'Introduce tu contraseña.';
    }
    if (!$errores) {
        $usuario = identificar($datos['correo_e'], $clave);
        if ($usuario && !rolPermitido($usuario)) {
            ir('login.php', 'Tu cuenta necesita un rol de acceso. Consulta con el administrador.');
        }
        if ($usuario) {
            // cambio el identificador de sesión al iniciar sesión
            session_regenerate_id(true);
            $_SESSION = ['id' => $usuario['id_usuario']];
            recordar($usuario, time() + 86400);
            anotar($usuario, 'ha accedido al sistema', 'usuario', $usuario['id_usuario']);
            ir('index.php');
        }
        $errores['clave'] = 'El correo o la contraseña son incorrectos.';
    }
}
$nombre = dato('nombre_usuario', $_COOKIE);
cabecera($nombre === '' ? 'Iniciar sesión' : 'Hola, ' . $nombre);
?>
<form method="post" class="panel" novalidate>
    <?php
    token();
    campo('correo_e', 'Correo electrónico', $datos, $errores, 'email');
    campo('clave', 'Contraseña', $datos, $errores, 'password');
    ?>
    <button>Entrar</button>
    <a href="registro.php">Crear cuenta</a>
</form>
<?php pie(); ?>
