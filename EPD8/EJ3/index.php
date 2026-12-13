<?php
require_once __DIR__ . '/funciones.php';
date_default_timezone_set('Europe/Madrid');
// inicio la sesión para poder comprobar los datos entre los dos envíos
session_start();
$niveles = ['Principiante', 'Intermedio', 'Avanzado', 'Rehabilitación'];
$unidades = ['repeticiones' => 'repeticiones', 'tiempo' => 'minutos', 'peso' => 'kg', 'series' => 'series'];
$errores = [];
$grupos = [];
$valores = [];
$guardada = false;
$entrenador = trim((string) filter_input(INPUT_POST, 'entrenador'));
$nivel = trim((string) filter_input(INPUT_POST, 'nivel'));
$envio = filter_input(INPUT_POST, 'envio');

if (isset($_POST['envio'])) {
    if (!preg_match("/^[\p{L}][\p{L} .'-]{0,119}$/uD", $entrenador)) {
        $errores[] = 'Indica un nombre de entrenador válido (hasta 120 caracteres).';
    }
    if (!in_array($nivel, $niveles, true)) {
        $errores[] = 'Selecciona un nivel válido.';
    }
    // en el primer formulario compruebo el archivo antes de guardarlo
    if ($envio === 'Crear formulario') {
        $archivo = $_FILES['config'] ?? [];
        if (($archivo['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
            $errores[] = 'Selecciona un archivo y comprueba su tamaño.';
        } elseif (strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION)) !== 'json') {
            $errores[] = 'La extensión debe ser .json.';
        } elseif (!in_array(mime_content_type($archivo['tmp_name']), ['application/json', 'text/plain', 'application/x-empty'], true)) {
            $errores[] = 'El fichero debe contener texto JSON.';
        } else {
            $grupos = leerConfiguracion($archivo['tmp_name'], $errores);
            if (!$errores) {
                // añado una parte aleatoria al identificador por si se suben dos archivos a la vez
                // con random_bytes genero bytes al azar y con bin2hex los convierto en texto hexadecimal
                $id = time() . '_' . bin2hex(random_bytes(12));
                if (!crearCarpeta('configuraciones') ||
                        !@move_uploaded_file($archivo['tmp_name'], "configuraciones/$id.json")) {
                    $errores[] = 'No se pudo guardar la configuración.';
                    $grupos = [];
                } else {
                    $_SESSION['config'][$id] = [$entrenador, $nivel];
                }
            }
        }
        // guardo los datos y libero el bloqueo de la sesión cuando ya no la necesito
        session_write_close();
    } elseif ($envio === 'Guardar rutina') {
        // compruebo que los campos ocultos coincidan con los datos que guardé en la sesión
        $id = (string) filter_input(INPUT_POST, 'id');
        if (!preg_match('/^[0-9]{10}_[a-f0-9]{24}$/D', $id) || ($_SESSION['config'][$id] ?? null) !== [$entrenador, $nivel]) {
            $errores[] = 'Los datos han cambiado o la sesión ha caducado. Vuelve a subir el JSON.';
        }
        // libero la sesión antes de leer el fichero para no bloquear otras peticiones
        session_write_close();
        if (!$errores) {
            // vuelvo a leer el JSON para comprobar los límites de cada ejercicio
            $grupos = leerConfiguracion("configuraciones/$id.json", $errores);
            $entrada = filter_input(INPUT_POST, 'ej', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY);
            $numeros = [];
            foreach ($grupos as $ejercicios) {
                foreach ($ejercicios as $i => $ej) {
                    // guardo el valor introducido para volver a mostrarlo si hay algún error
                    $valores[$i] = is_string($entrada[$i] ?? null) ? trim($entrada[$i]) : '';
                    $numeros[$i] = validarValor($valores[$i], $ej, $unidades[$ej['tipo_campo']], $errores);
                }
            }
            // genero el fichero de la rutina cuando todos los ejercicios son válidos
            if (!$errores) {
                $texto = crearRutina($entrenador, $nivel, $grupos, $numeros, $unidades);
                // uso iconv para que un nombre como Andrés aparezca como Andres en el fichero
                $nombre = preg_replace('/[^a-zA-Z]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $entrenador));
                // añado un código aleatorio en hexadecimal por si se guardan dos rutinas en el mismo segundo
                $ruta = 'rutinas/rutina_' . $nombre . '_' . time() . '_' . bin2hex(random_bytes(6)) . '.txt';
                if (crearCarpeta('rutinas') && guardarRutina($ruta, $texto)) {
                    $guardada = true;
                } else {
                    $errores[] = 'No se pudo guardar la rutina.';
                }
            }
        }
    } else {
        $errores[] = 'Envío incorrecto. Comprueba el tamaño del archivo.';
    }
}
?>
<!doctype html>
<html lang="es">
    <head><meta charset="utf-8"><title>Rutinas personalizadas</title></head>
    <body>
        <h1>Rutinas personalizadas</h1>
        <?php
        if ($errores) {
            echo '<h2>Errores encontrados</h2><ul>';
            foreach ($errores as $error) {
                echo '<li>' . html($error) . '</li>';
            }
            echo '</ul>';
        }

        // según el paso en el que esté, muestro la rutina o el formulario que corresponde
        if ($guardada) {
            echo '<p><a href="' . html($ruta) . '" download>Descargar ' . html(basename($ruta)) . '</a></p>';
            echo '<pre>' . html($texto) . '</pre>';
        } elseif ($grupos) {
            formRutina($id, $entrenador, $nivel, $grupos, $valores, $unidades);
        } else {
            formEntradaDatos($entrenador, $nivel, $niveles);
        }
        if ($grupos) {
            echo '<p><a href="index.php">Empezar de nuevo</a></p>';
        }
        ?>
    </body>
</html>
