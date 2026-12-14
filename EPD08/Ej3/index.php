<?php
/*
 * EPD 8 - Ejercicio 3
 * Rutinas personalizadas a partir de un fichero JSON de configuración.
 *   Paso 1: subir JSON + nombre del entrenador + tipo de rutina.
 *   Paso 2: validar el JSON, guardarlo y generar el formulario dinámico.
 *   Paso 3: validar los valores y guardar la rutina en un .txt.
 */
date_default_timezone_set('Europe/Madrid');

define('CARPETA_CONFIG', 'configuraciones');
define('CARPETA_RUTINAS', 'rutinas');
define('TIPOS_RUTINA', ['Principiante', 'Intermedio', 'Avanzado', 'Rehabilitación']);
define('TIPOS_CAMPO', ['repeticiones', 'tiempo', 'peso', 'series']);
define('CLAVES', ['nombre', 'categoria', 'tipo_campo', 'min_valor', 'max_valor', 'descripcion']);

/* ---------- Funciones de ayuda del guion (con valor para prerrellenar) ---------- */

function generarCampoEjercicio($ejercicio, $valor = '') {
    $nombre = htmlspecialchars($ejercicio['nombre']);
    $valor = htmlspecialchars($valor);
    $comun = "name=\"ej[$nombre]\" value=\"$valor\" "
        . "min=\"{$ejercicio['min_valor']}\" max=\"{$ejercicio['max_valor']}\" ";
    $desc = htmlspecialchars($ejercicio['descripcion']);
    switch ($ejercicio['tipo_campo']) {
        case 'repeticiones':
            return "<input type='number' $comun placeholder=\"$desc\">";
        case 'tiempo':
            return "<input type='number' $comun placeholder=\"$desc (min)\">";
        case 'peso':
            return "<input type='number' step='0.5' $comun placeholder=\"$desc (kg)\">";
        case 'series':
            return "<input type='number' $comun placeholder=\"$desc\">";
    }
    return '';
}

function validarEjercicio($valor, $ejercicio) {
    // Sanear entrada
    if ($ejercicio['tipo_campo'] == 'peso') {
        $valor = filter_var($valor, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    } else {
        $valor = filter_var($valor, FILTER_SANITIZE_NUMBER_INT);
    }
    // Validar rango
    $opciones = ['options' => [
        'min_range' => $ejercicio['min_valor'],
        'max_range' => $ejercicio['max_valor']
    ]];
    if ($ejercicio['tipo_campo'] == 'peso') {
        return filter_var($valor, FILTER_VALIDATE_FLOAT, $opciones);
    }
    return filter_var($valor, FILTER_VALIDATE_INT, $opciones);
}

/* ---------- Funciones propias ---------- */

function unidad($tipoCampo) {
    $unidades = ['repeticiones' => 'repeticiones', 'tiempo' => 'minutos',
                 'peso' => 'kg', 'series' => 'series'];
    return $unidades[$tipoCampo];
}

function quitarTildes($texto) {
    return str_replace(
        ['Á', 'É', 'Í', 'Ó', 'Ú', 'á', 'é', 'í', 'ó', 'ú', 'Ñ', 'ñ'],
        ['A', 'E', 'I', 'O', 'U', 'a', 'e', 'i', 'o', 'u', 'N', 'n'],
        $texto
    );
}

/* Lectura con bloqueo compartido */
function leerFichero($ruta) {
    $f = fopen($ruta, 'r');
    if ($f === false) {
        return false;
    }
    $contenido = '';
    if (flock($f, LOCK_SH)) {
        $contenido = stream_get_contents($f);
        flock($f, LOCK_UN);
    }
    fclose($f);
    return $contenido;
}

/* Escritura con bloqueo exclusivo (el contenido se prepara antes) */
function escribirFichero($ruta, $contenido) {
    $f = fopen($ruta, 'w');
    if ($f === false) {
        return false;
    }
    $ok = false;
    if (flock($f, LOCK_EX)) {
        $ok = fwrite($f, $contenido) !== false;
        fflush($f);
        flock($f, LOCK_UN);
    }
    fclose($f);
    return $ok;
}

/* Comprueba la estructura del JSON ya decodificado. Devuelve la lista de errores */
function validarConfiguracion($datos) {
    if (!is_array($datos) || !isset($datos['ejercicios']) || !is_array($datos['ejercicios'])) {
        return ['Falta la clave "ejercicios" o no es una lista'];
    }
    if (count($datos['ejercicios']) === 0) {
        return ['La lista de ejercicios está vacía'];
    }
    $errores = [];
    $nombres = [];
    foreach ($datos['ejercicios'] as $i => $ej) {
        $n = $i + 1;
        if (!is_array($ej)) {
            $errores[] = "Ejercicio $n: no tiene un formato válido";
            continue;
        }
        $faltan = array_diff(CLAVES, array_keys($ej));
        if (count($faltan) > 0) {
            $errores[] = "Ejercicio $n: Faltan campos obligatorios (" . implode(', ', $faltan) . ')';
        }
        if (isset($ej['nombre']) && trim((string)$ej['nombre']) === '') {
            $errores[] = "Ejercicio $n: Nombre vacío no permitido";
        } elseif (isset($ej['nombre']) && in_array($ej['nombre'], $nombres)) {
            $errores[] = "Ejercicio $n: Nombre \"{$ej['nombre']}\" repetido";
        } elseif (isset($ej['nombre'])) {
            $nombres[] = $ej['nombre'];
        }
        if (isset($ej['categoria']) && trim((string)$ej['categoria']) === '') {
            $errores[] = "Ejercicio $n: Categoría vacía no permitida";
        }
        if (isset($ej['tipo_campo']) && !in_array($ej['tipo_campo'], TIPOS_CAMPO, true)) {
            $errores[] = "Ejercicio $n: Tipo de campo \"{$ej['tipo_campo']}\" no es válido";
        }
        foreach (['min_valor', 'max_valor'] as $clave) {
            if (isset($ej[$clave]) && !is_int($ej[$clave]) && !is_float($ej[$clave])) {
                $errores[] = "Ejercicio $n: $clave \"{$ej[$clave]}\" debe ser un número";
            }
        }
        if (isset($ej['min_valor'], $ej['max_valor']) && is_numeric($ej['min_valor'])
            && is_numeric($ej['max_valor']) && $ej['min_valor'] > $ej['max_valor']) {
            $errores[] = "Ejercicio $n: min_valor no puede ser mayor que max_valor";
        }
    }
    return $errores;
}

/* Valida el nombre del entrenador y el tipo de rutina (también al venir ocultos) */
function validarDatosGenerales($entrenador, $tipo) {
    $errores = [];
    if ($entrenador === '') {
        $errores[] = 'El nombre del entrenador es obligatorio';
    } elseif (mb_strlen($entrenador) > 100 || !preg_match('/^[\p{L} ]+$/u', $entrenador)) {
        $errores[] = 'El nombre del entrenador solo puede contener letras y espacios';
    }
    if (!in_array($tipo, TIPOS_RUTINA, true)) {
        $errores[] = 'Tipo de rutina no válido';
    }
    return $errores;
}

/* ---------- Control de pasos ---------- */

$paso = filter_input(INPUT_POST, 'paso', FILTER_VALIDATE_INT) ?: 1;
$errores = [];
$erroresJSON = [];
$erroresValores = [];
$mostrarFormulario = 1;   // qué formulario se enseña: 1 (inicial), 2 (dinámico) o 0 (ninguno)
$ejercicios = [];
$valores = [];
$idConfig = '';
$rutinaTexto = '';
$rutinaFichero = '';

$entrenador = trim(filter_input(INPUT_POST, 'entrenador', FILTER_UNSAFE_RAW) ?? '');
$tipo = trim(filter_input(INPUT_POST, 'tipo', FILTER_UNSAFE_RAW) ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $paso === 1) {
    // ===== PASO 1 -> 2: procesar el JSON subido =====
    $errores = validarDatosGenerales($entrenador, $tipo);

    if (!isset($_FILES['config']) || $_FILES['config']['error'] === UPLOAD_ERR_NO_FILE) {
        $errores[] = 'Debe seleccionar un archivo JSON';
    } elseif ($_FILES['config']['error'] !== UPLOAD_ERR_OK) {
        $errores[] = 'Error al subir el archivo (código ' . $_FILES['config']['error'] . ')';
    } else {
        $tmp = $_FILES['config']['tmp_name'];
        $ext = strtolower(pathinfo($_FILES['config']['name'], PATHINFO_EXTENSION));
        $mime = mime_content_type($tmp);
        if ($ext !== 'json') {
            $errores[] = 'El archivo debe tener extensión .json';
        } elseif (!in_array($mime, ['application/json', 'text/plain'])) {
            $errores[] = 'El archivo no tiene formato de texto/JSON';
        } else {
            $datos = json_decode(leerFichero($tmp), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $erroresJSON[] = 'JSON mal formado: ' . json_last_error_msg();
            } else {
                $erroresJSON = validarConfiguracion($datos);
            }
        }
    }

    if (count($errores) === 0 && count($erroresJSON) === 0) {
        if (!file_exists(CARPETA_CONFIG)) {
            mkdir(CARPETA_CONFIG, 0755, true);
        }
        // ID = marca de tiempo + parte aleatoria para evitar colisiones
        $idConfig = 'config_' . time() . '_' . bin2hex(random_bytes(3));
        if (move_uploaded_file($tmp, CARPETA_CONFIG . "/$idConfig.json")) {
            $ejercicios = $datos['ejercicios'];
            $mostrarFormulario = 2;
        } else {
            $errores[] = 'No se ha podido guardar el archivo de configuración';
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $paso === 2) {
    // ===== PASO 3: validar los valores y generar la rutina =====
    $idConfig = trim(filter_input(INPUT_POST, 'id', FILTER_UNSAFE_RAW) ?? '');
    $rutaConfig = CARPETA_CONFIG . "/$idConfig.json";
    $errores = validarDatosGenerales($entrenador, $tipo);

    // Saneado del campo oculto: solo se acepta el formato de ID que genera la aplicación
    if (!preg_match('/^config_[0-9]+_[a-f0-9]{6}$/', $idConfig) || !file_exists($rutaConfig)) {
        $errores[] = 'Identificador de configuración no válido';
    } else {
        $datos = json_decode(leerFichero($rutaConfig), true);
        $ejercicios = $datos['ejercicios'] ?? [];
    }

    if (count($errores) > 0) {
        $mostrarFormulario = 1;
    } else {
        $enviados = $_POST['ej'] ?? [];
        $resultados = [];
        foreach ($ejercicios as $ej) {
            $texto = trim((string)($enviados[$ej['nombre']] ?? ''));
            $valores[$ej['nombre']] = $texto;
            $u = unidad($ej['tipo_campo']);
            $rango = "Debe estar entre {$ej['min_valor']} y {$ej['max_valor']} $u";

            if ($texto === '') {
                $erroresValores[] = [$ej['nombre'] . ': Campo obligatorio no puede estar vacío', $rango];
                continue;
            }
            $valido = validarEjercicio($texto, $ej);
            if ($valido === false) {
                $numero = (float)$texto;
                if (!is_numeric($texto)) {
                    $msg = "\"$texto\" no es un número válido";
                } elseif ($numero > $ej['max_valor']) {
                    $msg = "\"$texto\" excede el máximo permitido ({$ej['max_valor']} $u)";
                } elseif ($numero < $ej['min_valor']) {
                    $msg = "\"$texto\" es menor que el mínimo requerido ({$ej['min_valor']} $u)";
                } else {
                    $msg = "\"$texto\" no es un valor válido";
                }
                $erroresValores[] = [$ej['nombre'] . ': ' . $msg, $rango];
            } else {
                $resultados[] = ['ej' => $ej, 'valor' => $valido];
            }
        }

        if (count($erroresValores) > 0) {
            $mostrarFormulario = 2;   // se repite el formulario prerrellenado
        } else {
            // Agrupar por categoría y calcular el tiempo estimado
            $porCategoria = [];
            $tiempo = 0;
            foreach ($resultados as $r) {
                $cat = mb_strtoupper($r['ej']['categoria']);
                $porCategoria[$cat][] = "- {$r['ej']['nombre']}: {$r['valor']} " . unidad($r['ej']['tipo_campo']);
                $tiempo += ($r['ej']['tipo_campo'] === 'tiempo') ? $r['valor'] : 5;
            }

            $rutinaTexto = "RUTINA PERSONALIZADA - NIVEL: $tipo\n"
                . "Entrenador: $entrenador\n"
                . 'Fecha de creación: ' . date('d/m/Y H:i') . "\n\n"
                . "### EJERCICIOS POR CATEGORÍA ###\n";
            foreach ($porCategoria as $cat => $lineas) {
                $rutinaTexto .= "$cat: " . implode("\n" . str_repeat(' ', mb_strlen($cat) + 2), $lineas) . "\n";
            }
            $rutinaTexto .= "\n### RESUMEN ###\n"
                . 'Total de ejercicios: ' . count($resultados) . "\n"
                . "Tiempo estimado: $tiempo minutos\n"
                . "Dificultad: $tipo\n";

            if (!file_exists(CARPETA_RUTINAS)) {
                mkdir(CARPETA_RUTINAS, 0755, true);
            }
            $nombreLimpio = preg_replace('/[^A-Za-z]/', '', quitarTildes($entrenador));
            $rutinaFichero = 'rutina_' . $nombreLimpio . '_' . time() . '.txt';
            if (escribirFichero(CARPETA_RUTINAS . "/$rutinaFichero", $rutinaTexto)) {
                $mostrarFormulario = 0;
            } else {
                $errores[] = 'No se ha podido guardar la rutina';
                $mostrarFormulario = 2;
            }
        }
    }
}

/* Agrupa los ejercicios por categoría para pintar el formulario dinámico */
$grupos = [];
foreach ($ejercicios as $ej) {
    $grupos[$ej['categoria']][] = $ej;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>EPD8 - Ej3: Rutinas personalizadas</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 20px auto; }
        label { display: block; margin-top: 8px; }
        fieldset { margin-top: 12px; }
        .error { color: #b00020; }
        .ok { color: green; }
        pre { background: #f4f4f4; padding: 10px; }
    </style>
</head>
<body>
<h1>Rutinas personalizadas</h1>

<?php if (count($errores) > 0): ?>
    <div class="error">
        <?php foreach ($errores as $e): ?>
            <p><?= htmlspecialchars($e) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (count($erroresJSON) > 0): ?>
    <div class="error">
        <h2>Error en el archivo de configuración JSON</h2>
        <p>Validación de contenido:</p>
        <?php foreach ($erroresJSON as $e): ?>
            <p>- <?= htmlspecialchars($e) ?></p>
        <?php endforeach; ?>
        <p>Tipos de campo válidos: <?= implode(', ', TIPOS_CAMPO) ?></p>
    </div>
<?php endif; ?>

<?php if ($mostrarFormulario === 1): ?>
    <!-- PASO 1: formulario inicial -->
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="paso" value="1">
        <label for="config">Archivo JSON de ejercicios:</label>
        <input type="file" id="config" name="config" accept=".json">

        <label for="entrenador">Nombre del entrenador:</label>
        <input type="text" id="entrenador" name="entrenador"
               value="<?= htmlspecialchars($entrenador) ?>">

        <label for="tipo">Tipo de rutina:</label>
        <select id="tipo" name="tipo">
            <?php foreach (TIPOS_RUTINA as $t): ?>
                <option value="<?= $t ?>" <?= $t === $tipo ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>
        <p><input type="submit" value="Cargar configuración"></p>
    </form>

<?php elseif ($mostrarFormulario === 2): ?>
    <!-- PASO 2: formulario dinámico -->
    <?php if (count($erroresValores) > 0): ?>
        <div class="error">
            <h2>Errores en los valores introducidos:</h2>
            <?php foreach ($erroresValores as $e): ?>
                <p><?= htmlspecialchars($e[0]) ?><br><?= htmlspecialchars($e[1]) ?></p>
            <?php endforeach; ?>
            <p>Los campos se han prerrellenado con los valores introducidos.</p>
        </div>
    <?php endif; ?>

    <p>Entrenador: <?= htmlspecialchars($entrenador) ?> · Rutina: <?= htmlspecialchars($tipo) ?></p>
    <form method="post">
        <input type="hidden" name="paso" value="2">
        <input type="hidden" name="id" value="<?= htmlspecialchars($idConfig) ?>">
        <input type="hidden" name="entrenador" value="<?= htmlspecialchars($entrenador) ?>">
        <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipo) ?>">

        <?php foreach ($grupos as $categoria => $lista): ?>
            <fieldset>
                <legend><?= htmlspecialchars($categoria) ?></legend>
                <?php foreach ($lista as $ej): ?>
                    <label><?= htmlspecialchars($ej['nombre']) ?>
                        (<?= $ej['min_valor'] ?>-<?= $ej['max_valor'] ?> <?= unidad($ej['tipo_campo']) ?>):
                    </label>
                    <?= generarCampoEjercicio($ej, $valores[$ej['nombre']] ?? '') ?>
                <?php endforeach; ?>
            </fieldset>
        <?php endforeach; ?>
        <p><input type="submit" value="Generar rutina"></p>
    </form>

<?php else: ?>
    <!-- PASO 3: resultado -->
    <div class="ok">
        <h2>Rutina generada</h2>
        <p>Salida generada: <?= htmlspecialchars($rutinaFichero) ?></p>
    </div>
    <pre><?= htmlspecialchars($rutinaTexto) ?></pre>
    <p><a href="index.php">Crear otra rutina</a></p>
<?php endif; ?>
</body>
</html>
