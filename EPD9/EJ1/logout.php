<?php

require_once 'comun.php';
proteger();
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    ir('index.php', 'Utiliza el botón Salir para cerrar la sesión.');
}
anotar($actual, 'ha cerrado sesión', 'usuario', $actual['id_usuario']);
recordar($actual, time() - 3600);
$_SESSION = [];
setcookie(session_name(), '', time() - 3600, session_get_cookie_params()['path']);
session_destroy();
header('Location: login.php');
exit;
