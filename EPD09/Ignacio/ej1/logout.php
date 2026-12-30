<?php
require_once 'comun.php';

$_SESSION = [];
session_destroy();
setcookie(session_name(), '', time() - 3600, '/');
setcookie('usuario', '', time() - 3600);
redirigir('login.php');
