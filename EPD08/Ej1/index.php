<?php
/*
 * EPD 8 - Ejercicio 1
 * Validación de ficheros de horarios de técnicos de laboratorio.
 */
date_default_timezone_set('Europe/Madrid');

define('MAX_LINEAS', 50);
define('MAX_CARACTERES', 200);
define('MAX_NOMBRE', 120);
define('CARPETA_OK', 'ok');

/* Quita tildes (para comparar días y para crear el nombre del fichero) */
function quitarTildes($texto) {
    $buscar = ['Á', 'É', 'Í', 'Ó', 'Ú', 'á', 'é', 'í', 'ó', 'ú', 'Ñ', 'ñ', 'Ü', 'ü'];
    $cambiar = ['A', 'E', 'I', 'O', 'U', 'a', 'e', 'i', 'o', 'u', 'N', 'n', 'U', 'u'];
    return str_replace($buscar, $cambiar, $texto);
}

/* Lee las líneas de un fichero con bloqueo compartido (lectura) */
function leerLineas($ruta) {
    $lineas = [];
    $f = fopen($ruta, 'r');
    if ($f === false) {
        return false;
    }
    if (flock($f, LOCK_SH)) {               // bloqueo de lectura
        while (($linea = fgets($f)) !== false) {
            $lineas[] = rtrim($linea, "\r\n");
        }
        flock($f, LOCK_UN);                 // se libera en cuanto se termina de leer
    }
    fclose($f);
    return $lineas;
}

/* Comprueba una hora con formato HH:MM (00:00 - 23:59) */
function horaValida($hora) {
    return preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $hora) === 1;
}

/* Valida una línea del fichero. Devuelve un array con los errores encontrados */
function validarLinea($linea) {
    $errores = [];
    $longitud = mb_strlen($linea);

    if (trim($linea) === '') {
        return ['Línea vacía no permitida'];
    }
    if ($longitud > MAX_CARACTERES) {
        return ["Excede " . MAX_CARACTERES . " caracteres (tiene $longitud caracteres)"];
    }

    // Formato DIA#HORA_INICIO#HORA_FIN#TIPO_ACTUACION#LAB (5 campos separados por #)
    if (!preg_match('/^([^#]*)#([^#]*)#([^#]*)#([^#]*)#([^#]*)$/u', $linea, $campos)) {
        $msg = 'Formato incorrecto (se esperan 5 campos separados por #)';
        if (strpos($linea, '-') !== false) {
            $msg = 'Formato incorrecto (usa - en lugar de #)';
        }
        return [$msg];
    }
    $dia = trim($campos[1]);
    $inicio = trim($campos[2]);
    $fin = trim($campos[3]);
    $actuacion = trim($campos[4]);
    $lab = trim($campos[5]);

    // Día: de LUNES a SABADO, con o sin tilde
    $diasValidos = ['LUNES', 'MARTES', 'MIERCOLES', 'JUEVES', 'VIERNES', 'SABADO'];
    $diaNormalizado = mb_strtoupper(quitarTildes($dia));
    if ($diaNormalizado === 'DOMINGO') {
        $errores[] = "\"$dia\" no es un día válido, es festivo";
    } elseif (!in_array($diaNormalizado, $diasValidos)) {
        $errores[] = "\"$dia\" no es un día válido";
    }

    // Horas
    $horasMal = [];
    if (!horaValida($inicio)) {
        $horasMal[] = $inicio;
    }
    if (!horaValida($fin)) {
        $horasMal[] = $fin;
    }
    if (count($horasMal) > 0) {
        $errores[] = 'Hora inválida (' . implode(', ', $horasMal) . ')';
    } elseif ($fin <= $inicio) {   // con formato HH:MM se pueden comparar como texto
        $errores[] = "Hora fin ($fin) anterior a hora inicio ($inicio)";
    }

    // Tipo de actuación
    if ($actuacion === '') {
        $errores[] = 'Tipo de Actuación vacía';
    }

    // Laboratorio
    if ($lab === '') {
        $errores[] = 'Laboratorio vacío';
    } elseif (!preg_match('/^LAB[0-9]{2}$/', $lab)) {
        $errores[] = 'Formato incorrecto para el laboratorio';
    }

    return $errores;
}

$enviado = ($_SERVER['REQUEST_METHOD'] === 'POST');
$erroresCampos = [];
$erroresArchivo = [];
$erroresLineas = [];
$resultado = null;

if ($enviado) {
    // ---------- Saneado y validación de los campos ----------
    $emailTexto = trim(filter_input(INPUT_POST, 'email', FILTER_UNSAFE_RAW) ?? '');
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    if ($email === false || $email === null) {
        $erroresCampos[] = 'Email: "' . htmlspecialchars($emailTexto) . '" no es un email válido';
    }

    $tecnico = trim(filter_input(INPUT_POST, 'tecnico', FILTER_UNSAFE_RAW) ?? '');
    if ($tecnico === '') {
        $erroresCampos[] = 'Nombre: es obligatorio';
    } elseif (mb_strlen($tecnico) > MAX_NOMBRE) {
        $erroresCampos[] = 'Nombre: no puede superar ' . MAX_NOMBRE . ' caracteres';
    } elseif (!preg_match('/^[\p{L} ]+$/u', $tecnico)) {
        $erroresCampos[] = 'Nombre: "' . htmlspecialchars($tecnico) . '" solo puede contener letras y espacios';
    }

    // ---------- Validación del fichero ----------
    if (!isset($_FILES['fichero']) || $_FILES['fichero']['error'] === UPLOAD_ERR_NO_FILE) {
        $erroresArchivo[] = 'Debe seleccionar un fichero';
    } elseif ($_FILES['fichero']['error'] !== UPLOAD_ERR_OK) {
        $erroresArchivo[] = 'Error al subir el fichero (código ' . $_FILES['fichero']['error'] . ')';
    } else {
        $nombreOriginal = $_FILES['fichero']['name'];
        $tmp = $_FILES['fichero']['tmp_name'];

        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
        if ($extension !== 'txt') {
            $erroresArchivo[] = 'El fichero subido no tiene la extensión esperada (.txt)';
        }
        if (mime_content_type($tmp) !== 'text/plain') {
            $erroresArchivo[] = 'El fichero subido no presenta el formato esperado (texto plano)';
        }

        if (count($erroresArchivo) === 0) {
            $lineas = leerLineas($tmp);
            if ($lineas === false) {
                $erroresArchivo[] = 'No se ha podido leer el fichero';
            } else {
                if (count($lineas) > MAX_LINEAS) {
                    $erroresArchivo[] = 'El fichero tiene ' . count($lineas) . ' líneas (máximo ' . MAX_LINEAS . ')';
                }
                foreach ($lineas as $i => $linea) {
                    $errores = validarLinea($linea);
                    if (count($errores) > 0) {
                        $erroresLineas[] = [
                            'numero' => $i + 1,
                            'linea' => $linea,
                            'errores' => $errores
                        ];
                    }
                }
            }
        }
    }

    // ---------- Si todo es correcto, se mueve el fichero a "ok" ----------
    $todoCorrecto = count($erroresCampos) === 0 && count($erroresArchivo) === 0
        && count($erroresLineas) === 0;
    if ($todoCorrecto) {
        if (!file_exists(CARPETA_OK)) {
            mkdir(CARPETA_OK, 0755, true);
        }
        $nombreLimpio = preg_replace('/[^A-Za-z]/', '', quitarTildes($tecnico));
        $destino = CARPETA_OK . '/horarios_' . $nombreLimpio . '_' . time() . '.txt';
        if (move_uploaded_file($tmp, $destino)) {
            $resultado = [
                'tecnico' => $tecnico,
                'horarios' => count($lineas),
                'email' => $email,
                'ruta' => $destino
            ];
        } else {
            $erroresArchivo[] = 'No se ha podido guardar el fichero';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>EPD8 - Ej1: Validación de horarios</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 20px auto; }
        label { display: block; margin-top: 10px; }
        .ok { color: green; }
        .error { color: #b00020; }
    </style>
</head>
<body>
<h1>Validación de ficheros de horarios</h1>

<?php if ($resultado !== null): ?>
    <div class="ok">
        <h2>Archivo procesado correctamente</h2>
        <p>Técnico: <?= htmlspecialchars($resultado['tecnico']) ?></p>
        <p>Horarios procesados: <?= $resultado['horarios'] ?></p>
        <p>Enviado por: <?= htmlspecialchars($resultado['email']) ?></p>
        <p>Guardado en: <?= htmlspecialchars($resultado['ruta']) ?></p>
        <p><strong>El fichero es APTO.</strong></p>
    </div>
<?php elseif ($enviado): ?>
    <div class="error">
        <h2>Errores encontrados:</h2>
        <?php foreach ($erroresCampos as $e): ?>
            <p><?= $e ?></p>
        <?php endforeach; ?>
        <?php if (count($erroresArchivo) > 0 || count($erroresLineas) > 0): ?>
            <p>Archivo:</p>
            <ul>
                <?php foreach ($erroresArchivo as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
                <?php foreach ($erroresLineas as $l): ?>
                    <li>Línea <?= $l['numero'] ?>:
                        <?php if (trim($l['linea']) !== '' && mb_strlen($l['linea']) <= MAX_CARACTERES): ?>
                            "<?= htmlspecialchars($l['linea']) ?>" -
                        <?php endif; ?>
                        <?= htmlspecialchars(implode('. ', $l['errores'])) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
    <label for="email">Email del coordinador:</label>
    <input type="text" id="email" name="email"
           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

    <label for="tecnico">Nombre del técnico:</label>
    <input type="text" id="tecnico" name="tecnico" maxlength="120"
           value="<?= htmlspecialchars($_POST['tecnico'] ?? '') ?>">

    <label for="fichero">Fichero de horarios (.txt):</label>
    <input type="file" id="fichero" name="fichero" accept=".txt">

    <p><input type="submit" value="Procesar"></p>
</form>
</body>
</html>
