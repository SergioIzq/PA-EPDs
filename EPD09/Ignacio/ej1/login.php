<?php
require_once 'comun.php';

$datos = ['correo_e' => campo($_COOKIE, 'usuario')];
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['correo_e'] = campo($_POST, 'correo_e');
    $clave = campo($_POST, 'contrasenya');
    if ($datos['correo_e'] === '') {
        $errores['correo_e'] = 'Este campo es obligatorio.';
    }
    if ($clave === '') {
        $errores['contrasenya'] = 'Este campo es obligatorio.';
    }
    if (!$errores) {
        $usuario = obtenerUsuarioPorCorreo($datos['correo_e']);
        if (!$usuario || !password_verify($clave, $usuario['contrasenya'])) {
            $errores['contrasenya'] = 'Correo o contraseña incorrectos.';
        } elseif (!$usuario['id_rol']) {
            $errores['correo_e'] = 'Su cuenta todavía no tiene un rol asignado.';
        } else {
            session_regenerate_id(true);
            unset($_SESSION['carrito']);
            $_SESSION['id_usuario'] = $usuario['id_usuario'];
            recordarUsuario($usuario['correo_e']);
            registrarLog($usuario, 'ha accedido al sistema');
            redirigir('index.php');
        }
    }
}

cabecera('Iniciar sesión', false);
?>
<form method="post" novalidate>
    <?php
    campoTexto('correo_e', 'Correo electrónico', $datos, $errores, 'email');
    campoTexto('contrasenya', 'Contraseña', $datos, $errores, 'password');
    ?>
    <button>Entrar</button>
</form>
<p><a href="registro.php">Registrarse como nuevo usuario</a></p>
<?php pie();
