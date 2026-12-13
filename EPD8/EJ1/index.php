<?php

function html($texto) {
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function leerHorario($ruta, &$errores) {
    $filas = [];
    $f = @fopen($ruta, 'r');
    if (!$f) {
        $errores[] = 'No se pudo abrir el archivo.';
        return $filas;
    }
    // bloqueo el fichero solo mientras leo las líneas
    if (flock($f, LOCK_SH)) {
        while (($linea = fgets($f)) !== false) {
            // si ya tengo 50 líneas y leo otra, el fichero supera el límite
            if (count($filas) == 50) {
                $errores[] = 'Se permiten como máximo 50 líneas.';
                break;
            }
            $filas[] = rtrim($linea, "\r\n");
        }
        flock($f, LOCK_UN);
    } else {
        $errores[] = 'No se pudo bloquear el horario para leerlo.';
    }
    fclose($f);
    if (isset($filas[0])) {
        // quito la marca que añaden algunos editores al inicio del fichero para que no falle el primer día
        $filas[0] = preg_replace('/^\xEF\xBB\xBF/', '', $filas[0]);
    } elseif (!$errores) {
        $errores[] = 'No se pudo leer el horario.';
    }
    return $filas;
}

function validarLinea($fila) {
    $fallos = [];
    if (!preg_match('//u', $fila)) {
        return ['Texto no válido. Usa UTF-8.'];
    }
    if (trim($fila) === '') {
        return ['Línea vacía no permitida.'];
    }
    // uso iconv_strlen para que cada letra con tilde cuente como un solo carácter
    $longitud = iconv_strlen($fila, 'UTF-8');
    if ($longitud > 200) {
        $fallos[] = "Supera los 200 caracteres ($longitud).";
    }
    // compruebo que haya cinco campos separados por almohadillas
    if (!preg_match('/^([^#]*)#([^#]*)#([^#]*)#([^#]*)#([^#]*)$/D', $fila, $datos)) {
        $fallos[] = 'Se esperan cinco campos separados por #.';
        return $fallos;
    }
    $dia = $datos[1];
    $inicio = $datos[2];
    $fin = $datos[3];
    $actividad = $datos[4];
    $lab = $datos[5];
    if (!preg_match('/^(LUNES|MARTES|MI[EÉ]RCOLES|JUEVES|VIERNES|S[AÁ]BADO)$/iuD', $dia)) {
        $fallos[] = "Día incorrecto ($dia). Solo de lunes a sábado.";
    }
    $hora = '/^([01][0-9]|2[0-3]):[0-5][0-9]$/D';
    $inicioValido = preg_match($hora, $inicio);
    $finValido = preg_match($hora, $fin);
    if (!$inicioValido) {
        $fallos[] = "Hora inicial incorrecta ($inicio).";
    }
    if (!$finValido) {
        $fallos[] = "Hora final incorrecta ($fin).";
    }
    // como las horas tienen el formato HH:MM, puedo compararlas directamente
    if ($inicioValido && $finValido && $fin <= $inicio) {
        $fallos[] = "El fin ($fin) debe ser posterior al inicio ($inicio).";
    }
    if (!preg_match('/\S/u', $actividad)) {
        $fallos[] = 'Actuación vacía.';
    }
    if (!preg_match('/^LAB[0-9]{2}$/D', $lab)) {
        $fallos[] = trim($lab) === '' ? 'Laboratorio vacío.' : "Laboratorio incorrecto ($lab). Usa LAB y dos cifras.";
    }
    return $fallos;
}

$errores = [];
$tecnico = trim((string) filter_input(INPUT_POST, 'tecnico'));
$email = (string) filter_input(INPUT_POST, 'email');
$guardado = '';
if (isset($_POST['envio'])) {
    if (!filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL)) {
        $errores[] = "Correo no válido ($email).";
    }
    if (!preg_match('/^[\p{L} ]{1,120}$/uD', $tecnico)) {
        $errores[] = "Nombre obligatorio ($tecnico). Solo letras y espacios, máximo 120 caracteres.";
    }
    $archivo = $_FILES['archivo'] ?? [];
    if (($archivo['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
        $errores[] = 'No se recibió el archivo. Comprueba la selección y el tamaño.';
    } else {
        $tmp = $archivo['tmp_name'];
        // compruebo la extensión y también el tipo de contenido del fichero
        if (strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION)) !== 'txt') {
            $errores[] = 'La extensión debe ser .txt.';
        }
        if (!$archivo['size']) {
            $errores[] = 'El archivo está vacío.';
        } elseif (mime_content_type($tmp) !== 'text/plain') {
            $errores[] = 'El archivo debe ser texto plano.';
        } else {
            $filas = leerHorario($tmp, $errores);
            // guardo cada error con el número de la línea en la que aparece
            foreach ($filas as $i => $fila) {
                foreach (validarLinea($fila) as $fallo) {
                    $errores[] = 'Línea ' . ($i + 1) . ": $fallo";
                }
            }
        }
        // solo muevo el horario a la carpeta ok si todos los datos son correctos
        if (!$errores) {
            // con iconv paso las letras con tilde a su equivalente sin tilde para el nombre del archivo
            $nombre = preg_replace('/[^a-zA-Z]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $tecnico));
            // genero bytes al azar con random_bytes y los paso a hexadecimal con bin2hex para distinguir los horarios
            $ruta = 'ok/horarios_' . $nombre . '_' . time() . '_' . bin2hex(random_bytes(6)) . '.txt';
            if (!is_dir('ok') && !@mkdir('ok', 0755) && !is_dir('ok')) {
                $errores[] = 'No se pudo crear la carpeta ok.';
            } elseif (!@move_uploaded_file($tmp, $ruta)) {
                $errores[] = 'No se pudo guardar el archivo.';
            } else {
                $guardado = $ruta;
            }
        }
    }
}
?>
<!doctype html>
<html lang="es">
    <head><meta charset="utf-8"><title>Horarios de laboratorio</title></head>
    <body>
        <h1>Validar horarios de laboratorio</h1>
        <?php
        if ($guardado) {
            echo '<h2>Archivo procesado correctamente</h2>';
            echo '<p>Técnico: ' . html($tecnico) . '<br>';
            echo 'Horarios procesados: ' . count($filas) . '<br>';
            echo 'Enviado por: ' . html($email) . '<br>';
            echo 'Guardado en: ' . html($guardado) . '</p>';
        }
        if (!isset($_POST['envio']) || $errores) {
            if ($errores) {
                echo '<h2>Errores encontrados</h2>';
                echo '<ul>';
                foreach ($errores as $error) {
                    echo '<li>' . html($error) . '</li>';
                }
                echo '</ul>';
            }
            ?>
            <form method="post" enctype="multipart/form-data" novalidate>
                <p><label>Email del coordinador <input type="email" name="email" value="<?php echo html($email); ?>" required></label></p>
                <p><label>Nombre del técnico <input name="tecnico" value="<?php echo html($tecnico); ?>" required></label></p>
                <p><label>Horario (.txt) <input type="file" name="archivo" accept=".txt" required></label></p>
                <input type="submit" name="envio" value="Validar horario">
                <input type="reset" name="rest" value="Restaurar">
            </form>
            <?php
        } else {
            echo '<p><a href="index.php">Volver al formulario</a></p>';
        }
        ?>
    </body>
</html>
