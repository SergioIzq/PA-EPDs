<?php
/*
 * EPD 8 - Ejercicio 2
 * Generación de ficheros de reservas simuladas para las sedes del gimnasio.
 */
date_default_timezone_set('Europe/Madrid');

define('MIN_ARCHIVOS', 1);
define('MAX_ARCHIVOS', 7);
define('MIN_RESERVAS', 10);
define('MAX_RESERVAS', 40);
define('SEDES', ['GYM', 'FIT', 'SPA']);
define('CARPETA', 'reservas_generadas');
define('APERTURA', '07:00');
define('CIERRE', '22:00');

/* ---------- Funciones de ayuda del guion ---------- */

function generarIDSocio() {
    $numero = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    return "SOC" . $numero;
}

/* Adaptada: cada sede tiene sus actividades (GYM pesas, FIT grupo, SPA piscina) */
function generarActividad($sede) {
    $actividades = [
        'GYM' => ['CrossFit', 'Funcional', 'TRX'],
        'FIT' => ['Spinning', 'Yoga', 'Pilates', 'Zumba', 'Aeróbicos',
                  'BodyCombat', 'GAP', 'Stretching'],
        'SPA' => ['Aqua Fitness']
    ];
    $lista = $actividades[$sede];
    return $lista[array_rand($lista)];
}

function generarFechaReserva() {
    // Fechas futuras: entre mañana y dentro de 30 días
    $dias = rand(1, 30);
    $timestamp = time() + ($dias * 24 * 60 * 60);
    return date('d/m/Y', $timestamp);
}

function generarHorarioGimnasio() {
    $horarios = [
        '07:00', '08:00', '09:00', '10:00', '11:00', '12:00',
        '16:00', '17:00', '18:00', '19:00', '20:00', '21:00'
    ];
    return $horarios[array_rand($horarios)];
}

function obtenerDuracionActividad($actividad) {
    $duraciones = [
        'Spinning' => 45, 'Yoga' => 60, 'Pilates' => 50,
        'Zumba' => 45, 'CrossFit' => 60, 'Aeróbicos' => 45,
        'Aqua Fitness' => 45, 'BodyCombat' => 45, 'TRX' => 30,
        'Funcional' => 45, 'GAP' => 30, 'Stretching' => 30
    ];
    return $duraciones[$actividad] ?? 45;
}

function generarSala($actividad) {
    $salas = [
        'Spinning' => 'Sala Cycling',
        'Yoga' => 'Sala Zen',
        'Pilates' => 'Sala Pilates',
        'Aqua Fitness' => 'Piscina',
        'CrossFit' => 'Box CrossFit'
    ];
    return $salas[$actividad] ?? 'Sala Polivalente';
}

function generarInstructor() {
    $instructores = [
        'Ana López', 'Miguel Torres', 'Carmen Ruiz', 'David García',
        'Laura Martín', 'Javier Moreno', 'Elena Sánchez', 'Carlos Vega',
        'María González', 'Pablo Jiménez'
    ];
    return $instructores[array_rand($instructores)];
}

/* ---------- Funciones propias ---------- */

/* Comprueba que la clase empieza y termina dentro del horario del gimnasio */
function dentroDeHorario($hora, $duracion) {
    list($h, $m) = explode(':', $hora);
    $inicio = $h * 60 + $m;
    $fin = $inicio + $duracion;
    list($ha, $ma) = explode(':', APERTURA);
    list($hc, $mc) = explode(':', CIERRE);
    return $inicio >= ($ha * 60 + $ma) && $fin <= ($hc * 60 + $mc);
}

/* Genera las líneas de un fichero sin conflictos (mismo socio, misma fecha y hora) */
function generarReservas($numReservas, $sede) {
    $lineas = [];
    $ocupado = [];   // claves "socio|fecha|hora" ya usadas
    while (count($lineas) < $numReservas) {
        $socio = generarIDSocio();
        $actividad = generarActividad($sede);
        $fecha = generarFechaReserva();
        $hora = generarHorarioGimnasio();
        $duracion = obtenerDuracionActividad($actividad);

        $clave = "$socio|$fecha|$hora";
        if (isset($ocupado[$clave]) || !dentroDeHorario($hora, $duracion)) {
            continue;   // conflicto o fuera de horario: se genera otra
        }
        $ocupado[$clave] = true;

        $lineas[] = implode('#', [
            $socio, $actividad, $fecha, $hora, $duracion,
            generarSala($actividad), generarInstructor()
        ]);
    }
    return $lineas;
}

/* Escribe el contenido con bloqueo exclusivo durante el mínimo tiempo posible */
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

/* Valida un número entero dentro de un rango y devuelve el mensaje de error (o null) */
function validarRango($valorTexto, $min, $max, &$valor) {
    $saneado = filter_var($valorTexto, FILTER_SANITIZE_NUMBER_INT);
    if ($valorTexto === '' || $saneado !== $valorTexto) {
        return 'Debe ser un número entero';
    }
    $valor = (int)$saneado;
    if ($valor > $max) {
        return "Excede el máximo de $max";
    }
    if ($valor < $min) {
        return "Menor que el mínimo de $min";
    }
    return null;
}

/* ---------- Procesamiento del formulario ---------- */

$enviado = ($_SERVER['REQUEST_METHOD'] === 'POST');
$errores = [];
$generados = [];

if ($enviado) {
    $archivosTexto = trim(filter_input(INPUT_POST, 'archivos', FILTER_UNSAFE_RAW) ?? '');
    $reservasTexto = trim(filter_input(INPUT_POST, 'reservas', FILTER_UNSAFE_RAW) ?? '');
    $sedeTexto = trim(filter_input(INPUT_POST, 'sede', FILTER_UNSAFE_RAW) ?? '');

    $numArchivos = 0;
    $error = validarRango($archivosTexto, MIN_ARCHIVOS, MAX_ARCHIVOS, $numArchivos);
    if ($error !== null) {
        $errores[] = "Número de archivos de reservas: $archivosTexto - $error";
    }

    $numReservas = 0;
    $error = validarRango($reservasTexto, MIN_RESERVAS, MAX_RESERVAS, $numReservas);
    if ($error !== null) {
        $errores[] = "Número de reservas por archivo: $reservasTexto - $error";
    }

    $sede = strtoupper($sedeTexto);
    if (mb_strlen($sede) > 3) {
        $errores[] = "Sede del gimnasio: $sedeTexto - Excede 3 caracteres";
    } elseif (!preg_match('/^[A-Z]{3}$/', $sede)) {
        $errores[] = "Sede del gimnasio: $sedeTexto - Debe tener exactamente 3 letras";
    } elseif (!in_array($sede, SEDES)) {
        $errores[] = "Sede del gimnasio: $sedeTexto - Código no válido (" . implode(', ', SEDES) . ')';
    }

    if (count($errores) === 0) {
        if (!file_exists(CARPETA)) {
            mkdir(CARPETA, 0755, true);
        }
        for ($i = 1; $i <= $numArchivos; $i++) {
            // El contenido se prepara antes de abrir el fichero (bloqueo más corto)
            $lineas = generarReservas($numReservas, $sede);
            $contenido = implode(PHP_EOL, $lineas) . PHP_EOL;

            $numero = str_pad($i, 3, '0', STR_PAD_LEFT);
            $nombre = "reservas_{$sede}_{$numero}_" . date('Ymd_His') . '.txt';
            $ruta = CARPETA . '/' . $nombre;

            if (escribirFichero($ruta, $contenido)) {
                $generados[] = ['nombre' => $nombre, 'lineas' => $lineas];
            } else {
                $errores[] = "No se ha podido escribir el fichero $nombre";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>EPD8 - Ej2: Generador de reservas</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 20px auto; }
        label { display: block; margin-top: 10px; }
        .error { color: #b00020; }
        pre { background: #f4f4f4; padding: 10px; overflow-x: auto; }
    </style>
</head>
<body>
<h1>Generador de reservas simuladas</h1>

<form method="post">
    <label for="archivos">Número de archivos de reservas (1-7):</label>
    <input type="number" id="archivos" name="archivos"
           value="<?= htmlspecialchars($_POST['archivos'] ?? '') ?>">

    <label for="reservas">Número de reservas por archivo (10-40):</label>
    <input type="number" id="reservas" name="reservas"
           value="<?= htmlspecialchars($_POST['reservas'] ?? '') ?>">

    <label for="sede">Sede del gimnasio (GYM, FIT o SPA):</label>
    <input type="text" id="sede" name="sede"
           value="<?= htmlspecialchars($_POST['sede'] ?? '') ?>">

    <p><input type="submit" value="Generar"></p>
</form>

<?php if (count($errores) > 0): ?>
    <div class="error">
        <h2>Errores:</h2>
        <?php foreach ($errores as $e): ?>
            <p><?= htmlspecialchars($e) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (count($generados) > 0): ?>
    <h2>Ficheros generados en "<?= CARPETA ?>"</h2>
    <?php foreach ($generados as $g): ?>
        <h3><?= htmlspecialchars($g['nombre']) ?></h3>
        <pre><?= htmlspecialchars(implode("\n", $g['lineas'])) ?></pre>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
