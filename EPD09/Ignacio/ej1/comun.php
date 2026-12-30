<?php
// Constantes y funciones usadas en varias páginas

const ROL_CLIENTE = 1;
const ROL_COACH = 2;
const ROL_ADMIN = 3;
const POR_PAGINA = 5;
const PERIODICIDADES = ['D' => 'Diario', 'S' => 'Semanal', 'Q' => 'Quincenal', 'M' => 'Mensual'];

require_once 'conexion.php';

date_default_timezone_set('Europe/Madrid');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Escapa un texto para mostrarlo en HTML (evita XSS)
function e($texto)
{
    return htmlspecialchars((string) $texto);
}

// Lee un campo de $_POST o $_GET sin espacios al inicio ni al final
function campo($origen, $nombre)
{
    $valor = $origen[$nombre] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

function redirigir($url, $mensaje = '', $tipo = 'exito')
{
    if ($mensaje) {
        $_SESSION['mensaje'] = [$mensaje, $tipo];
    }
    cerrarConexion();
    header("Location: $url");
    exit;
}

// ---------- Control de acceso ----------

// La cookie dura un día y se renueva en cada acceso
function recordarUsuario($correo)
{
    setcookie('usuario', $correo, ['expires' => time() + 86400, 'httponly' => true, 'samesite' => 'Lax']);
}

// Devuelve el usuario identificado o redirige al login
function exigirLogin()
{
    $yo = obtenerUsuario($_SESSION['id_usuario'] ?? 0);
    if (!$yo || !$yo['id_rol']) {
        unset($_SESSION['id_usuario'], $_SESSION['carrito']);
        redirigir('login.php', 'Debe identificarse para acceder a esa página.', 'error');
    }
    recordarUsuario($yo['correo_e']);
    return $yo;
}

function exigirRol($yo, $roles)
{
    if (!in_array($yo['id_rol'], $roles)) {
        redirigir('index.php', 'Su rol no tiene permiso para realizar esa operación.', 'error');
    }
}

// Cada uno gestiona sus datos, el coach también los de sus clientes y el administrador los de todos
function puedeGestionarUsuario($yo, $usuario)
{
    if (!$usuario) {
        return false;
    }
    if ($yo['id_rol'] == ROL_ADMIN || $usuario['id_usuario'] == $yo['id_usuario']) {
        return true;
    }
    return $yo['id_rol'] == ROL_COACH && $usuario['id_rol'] == ROL_CLIENTE
        && esClienteDe($usuario['id_usuario'], $yo['id_usuario']);
}

// El coach gestiona sus hábitos y el administrador los de todos
function puedeGestionarHabito($yo, $habito)
{
    if (!$habito) {
        return false;
    }
    return $yo['id_rol'] == ROL_ADMIN || $habito['id_coach'] == $yo['id_usuario'];
}

// ---------- Validación ----------

function validarTexto($texto, $maximo)
{
    if ($texto === '') {
        return 'Este campo es obligatorio.';
    }
    return mb_strlen($texto) > $maximo ? "No puede superar los $maximo caracteres." : '';
}

// Devuelve un array campo => error. En las altas $id es 0 y la contraseña es obligatoria
function validarUsuario($datos, $id = 0)
{
    $errores = [
        'nombre' => validarTexto($datos['nombre'], 100),
        'apellidos' => validarTexto($datos['apellidos'], 200),
        'correo_e' => validarTexto($datos['correo_e'], 50),
    ];
    if (!$errores['correo_e']) {
        $otro = obtenerUsuarioPorCorreo($datos['correo_e']);
        if (!filter_var($datos['correo_e'], FILTER_VALIDATE_EMAIL)) {
            $errores['correo_e'] = 'El correo no es válido.';
        } elseif ($otro && $otro['id_usuario'] != $id) {
            $errores['correo_e'] = 'Ya existe un usuario con ese correo.';
        }
    }
    $clave = $datos['contrasenya'];
    if ($clave === '' && !$id) {
        $errores['contrasenya'] = 'Este campo es obligatorio.';
    } elseif ($clave !== '' && (strlen($clave) < 8 || strlen($clave) > 72)) {
        $errores['contrasenya'] = 'Debe tener entre 8 y 72 caracteres.';
    }
    return array_filter($errores);
}

// ---------- Presentación ----------

function cabecera($titulo, $conInicio = true)
{
    [$mensaje, $tipo] = $_SESSION['mensaje'] ?? ['', ''];
    unset($_SESSION['mensaje']);
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?></title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
<header>
    <h1><?= e($titulo) ?></h1>
    <?php if ($conInicio): ?>
        <nav><a class="boton" href="index.php">INICIO</a> <a class="boton" href="logout.php">Cerrar sesión</a></nav>
    <?php endif; ?>
</header>
<main>
    <?php if ($mensaje): ?>
        <p class="<?= $tipo ?>" role="alert"><?= e($mensaje) ?></p>
    <?php endif;
}

function pie()
{
    cerrarConexion();
    echo "</main>\n</body>\n</html>";
}

function mostrarError($nombre, $errores)
{
    if (isset($errores[$nombre])) {
        echo "<span class=\"mensaje-campo\" id=\"error-$nombre\">" . e($errores[$nombre]) . '</span>';
    }
}

function atributosError($nombre, $errores)
{
    return isset($errores[$nombre]) ? "class=\"campo-invalido\" aria-invalid=\"true\" aria-describedby=\"error-$nombre\"" : '';
}

function campoTexto($nombre, $etiqueta, $datos, $errores, $tipo = 'text')
{
    // La contraseña nunca se vuelve a mostrar
    $valor = $tipo === 'password' ? '' : ($datos[$nombre] ?? '');
    ?>
    <label for="<?= $nombre ?>"><?= $etiqueta ?></label>
    <input type="<?= $tipo ?>" id="<?= $nombre ?>" name="<?= $nombre ?>" value="<?= e($valor) ?>"
        <?= atributosError($nombre, $errores) ?>>
    <?php
    mostrarError($nombre, $errores);
}

function campoSelect($nombre, $etiqueta, $opciones, $datos, $errores)
{
    ?>
    <label for="<?= $nombre ?>"><?= $etiqueta ?></label>
    <select id="<?= $nombre ?>" name="<?= $nombre ?>" <?= atributosError($nombre, $errores) ?>>
        <option value="">-- Seleccione --</option>
        <?php foreach ($opciones as $valor => $texto): ?>
            <option value="<?= e($valor) ?>" <?= (string) $valor === (string) ($datos[$nombre] ?? '') ? 'selected' : '' ?>><?= e($texto) ?></option>
        <?php endforeach; ?>
    </select>
    <?php
    mostrarError($nombre, $errores);
}

function buscador($buscar)
{
    ?>
    <form method="get" class="buscador">
        <label for="buscar">Buscar</label>
        <input type="search" id="buscar" name="buscar" value="<?= e($buscar) ?>">
        <button>Buscar</button>
    </form>
    <?php
}

function pieTabla($listado, $buscar)
{
    $enlace = '?buscar=' . urlencode($buscar) . '&amp;pagina=';
    $n = $listado['pagina'];
    $m = $listado['paginas'];
    echo "<p class=\"paginacion\">Página $n de $m - ";
    echo $n > 1 ? '<a href="' . $enlace . ($n - 1) . '">Página Anterior</a>' : 'Página Anterior';
    echo ' - ';
    echo $n < $m ? '<a href="' . $enlace . ($n + 1) . '">Página Siguiente</a>' : 'Página Siguiente';
    echo '</p>';
}
