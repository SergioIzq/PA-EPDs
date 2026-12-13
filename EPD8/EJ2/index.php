<?php
date_default_timezone_set('Europe/Madrid');

function html($texto) {
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function comprobarNumero($valor, $nombre, $min, $max, &$errores) {
    if ($valor === false || $valor === null) {
        $errores[] = "$nombre debe ser un entero.";
    } elseif ($valor < $min) {
        $errores[] = "$nombre ($valor): menor que el mínimo de $min.";
    } elseif ($valor > $max) {
        $errores[] = "$nombre ($valor): excede el máximo de $max.";
    }
}

function generarIDSocio() {
    // añado ceros a la izquierda hasta tener seis cifras
    $numero = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    return 'SOC' . $numero;
}

function generarFechaReserva() {
    // empiezo en 1 para que la primera fecha posible sea mañana
    $dias = rand(1, 30);
    return date('d/m/Y', strtotime("+$dias days"));
}

function generarReservas($cantidad, $actividades) {
    $instructores = ['Ana López', 'Miguel Torres', 'Elena Sánchez', 'Carlos Vega', 'María González'];
    $ocupados = [];
    $lineas = [];
    while (count($lineas) < $cantidad) {
        $socio = generarIDSocio();
        $fecha = generarFechaReserva();
        // la última clase puede empezar a las 21:00 porque dura una hora como máximo
        $hora = sprintf('%02d:00', rand(7, 21));
        [$actividad, $duracion, $sala] = $actividades[array_rand($actividades)];
        $profesor = $instructores[array_rand($instructores)];
        // uso la fecha y la hora juntas para distinguir los turnos de cada día
        $turno = "$fecha#$hora";
        // si el socio, la sala o el instructor ya están ocupados, pruebo con otra reserva
        if (isset($ocupados[$turno][$socio]) || isset($ocupados[$turno][$sala]) || isset($ocupados[$turno][$profesor])) {
            continue;
        }
        $ocupados[$turno][$socio] = true;
        $ocupados[$turno][$sala] = true;
        $ocupados[$turno][$profesor] = true;
        $lineas[] = implode('#', [$socio, $actividad, $fecha, $hora, $duracion, $sala, $profesor]);
    }
    return implode(PHP_EOL, $lineas) . PHP_EOL;
}

function guardarReservas($sede, $numero, $texto) {
    // abro en modo x para evitar sobrescribir un fichero que ya exista
    do {
        $ruta = sprintf('reservas_generadas/reservas_%s_%03d_%s.txt', $sede, $numero, date('Ymd_His'));
        $fichero = @fopen($ruta, 'x');
        $numero++;
    } while (!$fichero && file_exists($ruta) && $numero <= 999);
    if (!$fichero) {
        return false;
    }
    $correcto = false;
    // bloqueo el fichero mientras escribo todas las reservas
    if (flock($fichero, LOCK_EX)) {
        $correcto = fwrite($fichero, $texto) === strlen($texto) && fflush($fichero);
        flock($fichero, LOCK_UN);
    }
    fclose($fichero);
    if (!$correcto) {
        unlink($ruta);
        return false;
    }
    return $ruta;
}

// para cada sede guardo las actividades con su duración y su sala
$catalogo = [
    'GYM' => [['Pesas', 45, 'Sala de musculación'], ['Halterofilia', 60, 'Sala de fuerza'],
        ['Mancuernas', 30, 'Sala de peso libre']],
    'FIT' => [['Spinning', 45, 'Sala Cycling'], ['Yoga', 60, 'Sala Zen'],
        ['GAP', 30, 'Sala Polivalente'], ['Pilates', 50, 'Sala Pilates']],
    'SPA' => [['Aqua Fitness', 45, 'Piscina cubierta'], ['Natación', 60, 'Piscina olímpica'],
        ['Aqua Zumba', 45, 'Piscina pequeña']]
];
$errores = [];
$generados = [];
$archivos = '';
$reservas = '';
$sede = '';
if (isset($_POST['envio'])) {
    // recojo los tres campos del formulario y compruebo los límites de cada uno
    $filtros = array(
        'archivos' => FILTER_VALIDATE_INT,
        'reservas' => FILTER_VALIDATE_INT,
        'sede' => FILTER_UNSAFE_RAW
    );
    $datos = filter_input_array(INPUT_POST, $filtros);
    $archivos = $datos['archivos'];
    $reservas = $datos['reservas'];
    $sede = trim((string) $datos['sede']);
    comprobarNumero($archivos, 'Número de archivos', 1, 7, $errores);
    comprobarNumero($reservas, 'Reservas por archivo', 10, 40, $errores);
    if (!preg_match('/^[A-Za-z]{3}$/D', $sede)) {
        $errores[] = "Sede ($sede): debe tener exactamente tres letras.";
    } elseif (!isset($catalogo[$sede])) {
        $errores[] = "Sede ($sede): elige GYM, FIT o SPA.";
    }
    $dir = 'reservas_generadas';
    if (!$errores && !is_dir($dir) && !@mkdir($dir, 0755) && !is_dir($dir)) {
        $errores[] = 'No se pudo crear la carpeta de reservas.';
    }
    if (!$errores) {
        // genero las reservas de cada fichero con las actividades de la sede elegida
        for ($i = 1; $i <= $archivos; $i++) {
            $contenido = generarReservas($reservas, $catalogo[$sede]);
            $ruta = guardarReservas($sede, $i, $contenido);
            if (!$ruta) {
                $errores[] = "No se pudo escribir el archivo $i.";
                break;
            }
            $generados[] = $ruta;
        }
    }
}
?>
<!doctype html>
<html lang="es">
    <head><meta charset="utf-8"><title>Reservas de gimnasio</title></head>
    <body>
        <h1>Simular reservas</h1>
        <?php
        if ($generados) {
            echo '<h2>Archivos generados</h2>';
            echo '<ul>';
            foreach ($generados as $ruta) {
                echo '<li><a href="' . html($ruta) . '" download>' . html(basename($ruta)) . '</a></li>';
            }
            echo '</ul>';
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
            <form method="post" novalidate>
                <p><label>Número de archivos (1–7) <input name="archivos" type="number" min="1" max="7" value="<?php echo html($archivos); ?>" required></label></p>
                <p><label>Reservas por archivo (10–40) <input name="reservas" type="number" min="10" max="40" value="<?php echo html($reservas); ?>" required></label></p>
                <p><label>Sede (GYM, FIT o SPA) <input name="sede" value="<?php echo html($sede); ?>" required></label></p>
                <input type="submit" name="envio" value="Generar archivos">
                <input type="reset" name="rest" value="Restaurar">
            </form>
            <?php
        } else {
            echo '<p><a href="index.php">Volver al formulario</a></p>';
        }
        ?>
    </body>
</html>
