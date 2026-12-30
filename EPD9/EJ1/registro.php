<?php
require_once 'comun.php';
if ($actual) {
    ir('index.php');
}
$datos = datosUsuario();
$errores = [];
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $errores = validarUsuario($datos, 0);
    if (!$errores) {
        // dejo el rol sin asignar hasta que el administrador revise el alta
        $mensaje = guardarUsuario(null, 0, $datos, null);
        if (!$mensaje) {
            ir('login.php', 'Cuenta creada. Podrás entrar cuando el administrador te asigne un rol.');
        }
        $errores['correo_e'] = $mensaje;
    }
}
cabecera('Crear cuenta');
?>
<form class="panel" method="post" novalidate>
    <?php token();
    camposUsuario($datos, $errores);
    ?>
    <button>Registrarme</button>
    <a href="login.php">Ya tengo cuenta</a>
</form>
<?php pie(); ?>
