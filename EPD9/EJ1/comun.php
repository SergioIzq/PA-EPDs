<?php
require_once 'conexion.php';
date_default_timezone_set('Europe/Madrid');
session_start();

$periodos = ['D' => 'Diario', 'S' => 'Semanal', 'Q' => 'Quincenal', 'M' => 'Mensual'];
$actual = isset($_SESSION['id']) ? usuarioPorId($_SESSION['id']) : null;

// solo estos tres perfiles tienen permisos en la matriz del enunciado
function rolPermitido($usuario) {
    return $usuario && in_array($usuario['rol'], ['administrador', 'coach', 'cliente'], true);
}

if (!rolPermitido($actual)) {
    $actual = null;
    unset($_SESSION['id'], $_SESSION['pendientes']);
}

function html($texto) {
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dato($campo, $origen = null) {
    $origen = $origen ?? $_POST;
    return isset($origen[$campo]) && is_string($origen[$campo]) ? trim($origen[$campo]) : '';
}

function ir($pagina, $mensaje = '') {
    $_SESSION['mensaje'] = $mensaje;
    header('Location: ' . $pagina);
    exit;
}

// renuevo la cookie al entrar en una página con la sesión iniciada
function recordar($usuario, $caduca) {
    $opciones = ['expires' => $caduca, 'httponly' => true, 'samesite' => 'Lax',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off'];
    setcookie('nombre_usuario', $usuario['nombre'], $opciones);
    setcookie('correo_usuario', $usuario['correo_e'], $opciones);
}

if ($actual && basename($_SERVER['SCRIPT_NAME']) != 'logout.php') {
    recordar($actual, time() + 86400);
}
if (!isset($_SESSION['token'])) {
    // compruebo que los envíos procedan de un formulario de esta sesión
    $_SESSION['token'] = bin2hex(random_bytes(24));
}
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !hash_equals($_SESSION['token'], dato('token'))) {
    ir($actual ? 'index.php' : 'login.php', 'La sesión del formulario ha caducado. Vuelve a intentarlo.');
}

function token() {
    echo '<input type="hidden" name="token" value="' . html($_SESSION['token']) . '">';
}

function proteger($roles = []) {
    global $actual;
    if (!$actual) {
        ir('login.php', 'Debes identificarte para entrar en esta página.');
    }
    if ($roles && !in_array($actual['rol'], $roles, true)) {
        ir('index.php', 'Tu perfil no tiene permiso para acceder a esta sección.');
    }
}

function cabecera($titulo) {
    global $actual;
    ?>
    <!doctype html>
    <html lang="es">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?php echo html($titulo); ?> · Brote</title>
            <link rel="stylesheet" href="estilos.css">
        </head>
        <body>
            <a class="salto" href="#contenido">Saltar al contenido</a>
            <header><nav aria-label="Menú principal">
                    <strong class="marca">Brote</strong>
                    <a href="index.php">INICIO</a>
                    <?php if ($actual) { ?>
                        <a href="usuarios.php">Usuarios</a>
                        <a href="habitos.php">Hábitos</a>
                        <?php if ($actual['rol'] != 'cliente') { ?>
                            <a href="gestion.php">Pendientes (<?php echo count($_SESSION['pendientes'] ?? []); ?>)</a>
                        <?php } ?>
                        <form method="post" action="logout.php"><?php token(); ?><button>Salir</button></form>
                    <?php } ?>
                </nav></header>
            <main id="contenido">
                <h1><?php echo html($titulo); ?></h1>
                <?php
                if (!empty($_SESSION['mensaje'])) {
                    echo '<p class="aviso" role="status">' . html($_SESSION['mensaje']) . '</p>';
                }
                unset($_SESSION['mensaje']);
            }

            function pie() {
                echo '</main></body></html>';
            }

            function errorGeneral($mensaje) {
                if ($mensaje !== '') {
                    echo '<p role="alert" class="error">' . html($mensaje) . '</p>';
                }
            }

// reutilizo la etiqueta, el valor anterior y el mensaje de error de cada campo
            function campo($nombre, $titulo, $datos, $errores, $tipo = 'text', $opciones = []) {
                $valor = $datos[$nombre] ?? '';
                $atributos = ' name="' . $nombre . '" id="' . $nombre . '"';
                if (isset($errores[$nombre])) {
                    $atributos .= ' class="campo-invalido" aria-invalid="true" aria-describedby="error-' . $nombre . '"';
                }
                echo '<div class="campo"><label for="' . $nombre . '">' . html($titulo) . '</label>';
                if ($tipo == 'select') {
                    echo "<select $atributos><option value=\"\">Selecciona una opción</option>";
                    foreach ($opciones as $id => $texto) {
                        $marca = (string) $valor === (string) $id ? ' selected' : '';
                        echo '<option value="' . html($id) . '"' . $marca . '>' . html($texto) . '</option>';
                    }
                    echo '</select>';
                } elseif ($tipo == 'textarea') {
                    echo "<textarea $atributos rows=\"3\">" . html($valor) . '</textarea>';
                } else {
                    $valor = $tipo == 'password' ? '' : html($valor);
                    echo "<input type=\"$tipo\" $atributos value=\"$valor\">";
                }
                if (isset($errores[$nombre])) {
                    echo '<small class="error" id="error-' . $nombre . '">' . html($errores[$nombre]) . '</small>';
                }
                echo '</div>';
            }

            function datosUsuario() {
                $datos = [];
                foreach (['nombre', 'apellidos', 'correo_e', 'clave', 'id_rol'] as $campo) {
                    $datos[$campo] = dato($campo);
                }
                return $datos;
            }

            function validarUsuario($datos, $id) {
                $errores = [];
                foreach (['nombre' => 100, 'apellidos' => 200] as $campo => $maximo) {
                    if ($datos[$campo] === '' || mb_strlen($datos[$campo], 'UTF-8') > $maximo) {
                        $errores[$campo] = "Campo obligatorio de hasta $maximo caracteres.";
                    }
                }
                $correo = $datos['correo_e'];
                if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 50) {
                    $errores['correo_e'] = 'Escribe un correo válido de hasta 50 caracteres.';
                } elseif (correoOcupado($correo, $id)) {
                    $errores['correo_e'] = 'Este correo ya está registrado.';
                }
                if ((!$id && $datos['clave'] === '') || strlen($datos['clave']) > 72 || strpos($datos['clave'], "\0") !== false) {
                    $errores['clave'] = 'Introduce una contraseña válida de hasta 72 bytes.';
                }
                return $errores;
            }

            function camposUsuario($datos, $errores, $editar = false) {
                campo('nombre', 'Nombre', $datos, $errores);
                campo('apellidos', 'Apellidos', $datos, $errores);
                campo('correo_e', 'Correo electrónico', $datos, $errores, 'email');
                $titulo = $editar ? 'Nueva contraseña (en blanco para conservar la actual)' : 'Contraseña';
                campo('clave', $titulo, $datos, $errores, 'password');
            }

            function busqueda($texto, $etiqueta) {
                echo '<form method="get" class="fila" role="search"><div><label for="q">' . html($etiqueta) . '</label>';
                echo '<input type="search" name="q" id="q" value="' . html($texto) . '"></div><button>Buscar</button></form>';
            }

            function paginacion($pagina, $total, $buscar) {
                echo '<nav aria-label="Paginación">Página ' . $pagina . ' de ' . $total;
                foreach ([-1 => 'Página Anterior', 1 => 'Página Siguiente'] as $paso => $texto) {
                    $destino = $pagina + $paso;
                    echo ' – ';
                    if ($destino >= 1 && $destino <= $total) {
                        echo '<a href="?q=' . urlencode($buscar) . '&amp;pagina=' . $destino . '">' . $texto . '</a>';
                    } else {
                        echo '<span aria-disabled="true">' . $texto . '</span>';
                    }
                }
                echo '</nav>';
            }
            