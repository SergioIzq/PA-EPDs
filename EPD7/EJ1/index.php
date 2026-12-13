<?php
date_default_timezone_set('Europe/Madrid');

// uso esta función para que el navegador muestre los datos como texto
function html($texto) {
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function clase($errores, $campo) {
    if (isset($errores[$campo])) {
        return ' class="campo-invalido"';
    }
    return '';
}

function opciones($lista, $valor) {
    echo '<option value="">Sin valor</option>';
    foreach ($lista as $opcion) {
        // si hay algún error, dejo marcada la opción que había elegido
        $seleccion = ($opcion == $valor) ? ' selected' : '';
        echo '<option' . $seleccion . '>' . html($opcion) . '</option>';
    }
}

function comprobarReserva($r, $actividades, $instructores) {
    // guardo los errores con el nombre del campo para saber cuál marcar en rojo
    $errores = array();
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $r['fecha'], $partes) || !checkdate($partes[2], $partes[3], $partes[1])) {
        $errores['fecha'] = 'Indica una fecha válida.';
    } elseif ($r['fecha'] < date('Y-m-d')) {
        $errores['fecha'] = 'La fecha no puede ser anterior a hoy.';
    }
    if (!in_array($r['actividad'], $actividades, true)) {
        $errores['actividad'] = 'Selecciona una actividad de la lista.';
    }
    if (!in_array($r['instructor'], $instructores, true)) {
        $errores['instructor'] = 'Selecciona un instructor de la lista.';
    }
    if (!preg_match('/^\d+$/', $r['duracion']) || $r['duracion'] < 30 || $r['duracion'] > 180) {
        $errores['duracion'] = 'La duración debe ser de 30 a 180 minutos enteros.';
    }
    if (!preg_match('/^\d+$/', $r['participantes']) || $r['participantes'] < 1 || $r['participantes'] > 25) {
        $errores['participantes'] = 'Indica entre 1 y 25 participantes.';
    }
    if (mb_strlen($r['observaciones'], 'UTF-8') > 300) {
        $errores['observaciones'] = 'Las observaciones superan los 300 caracteres.';
    }
    return $errores;
}

function compararReservas($a, $b) {
    // si coinciden las fechas, ordeno por el nombre del instructor
    if ($a['fecha'] == $b['fecha']) {
        return strcmp($a['instructor'], $b['instructor']);
    }
    return strcmp($a['fecha'], $b['fecha']);
}

function mostrarPlanning($reservas) {
    // uso usort con compararReservas para ordenar por fecha y, si coinciden, por instructor
    usort($reservas, 'compararReservas');
    $porDia = array();
    $minutos = 0;
    $personas = 0;
    $profesores = array();
    $actividades = array();

    // agrupo las reservas por día y dentro de cada día por instructor
    foreach ($reservas as $r) {
        $porDia[$r['fecha']][$r['instructor']][] = $r;
        // uso los nombres como claves para contar cada instructor y cada actividad una sola vez
        $profesores[$r['instructor']] = true;
        $actividades[$r['actividad']] = true;
        $minutos += $r['duracion'];
        $personas += $r['participantes'];
    }
    echo '<table><caption>Fecha del informe: ' . date('d-m-Y') . '</caption>';
    echo '<thead><tr><th>Fecha</th><th>Instructor</th><th>Actividad</th>';
    echo '<th>Duración (min)</th><th>Participantes</th><th>Observaciones</th></tr></thead><tbody>';
    foreach ($porDia as $fecha => $grupos) {
        // cuento cuántas filas ocupa la fecha para poner el rowspan
        $filasDia = 0;
        foreach ($grupos as $grupo) {
            $filasDia += count($grupo);
        }
        $primeraFila = true;
        foreach ($grupos as $instructor => $grupo) {
            foreach ($grupo as $i => $r) {
                echo '<tr>';
                if ($primeraFila) {
                    echo '<td rowspan="' . $filasDia . '">' . date('d/m/Y', strtotime($fecha)) . '</td>';
                    $primeraFila = false;
                }
                // solo escribo el instructor en la primera fila de su grupo
                if ($i == 0) {
                    echo '<td rowspan="' . count($grupo) . '">' . html($instructor) . '</td>';
                }
                echo '<td>' . html($r['actividad']) . '</td>';
                echo '<td>' . $r['duracion'] . '</td><td>' . $r['participantes'] . '</td>';
                echo '<td>' . html(mb_convert_case($r['observaciones'], MB_CASE_TITLE, 'UTF-8')) . '</td></tr>';
            }
        }
    }
    echo '</tbody><tfoot><tr><th colspan="2">TOTALES · Instructores: ' . count($profesores) . '</th>';
    echo '<td>' . count($actividades) . '</td><td>' . $minutos . '</td><td>' . $personas . '</td>';
    echo '<td></td></tr></tfoot></table>';
}

$actividades = array('Spinning', 'Yoga', 'Natación', 'Tenis', 'Pilates', 'Aeróbicos');
$instructores = array('Ana López', 'Miguel Torres', 'Carmen Ruiz', 'David García', 'Laura Martín');
$campos = array('fecha', 'actividad', 'instructor', 'duracion', 'participantes', 'observaciones');
// recojo por GET el número de reservas para poder reutilizar la URL
$numero = trim((string) filter_input(INPUT_GET, 'numero'));
$errorNumero = '';
$errores = array();
$reservas = array();

// resto el botón de envío y divido el límite de PHP entre los seis campos de cada reserva
// con intdiv me quedo solo con el número de reservas completas que caben en el formulario
$maximo = intdiv((int) ini_get('max_input_vars') - 1, count($campos));
if (isset($_GET['numero'])) {
    if (!preg_match('/^\d+$/', $numero) || $numero < 1) {
        $errorNumero = 'Indica un número entero positivo de reservas.';
    } elseif ($numero > $maximo) {
        $errorNumero = "Este servidor permite procesar hasta $maximo reservas por envío.";
    }
}

$configurado = isset($_GET['numero']) && $errorNumero == '';
if ($configurado) {
    for ($i = 0; $i < $numero; $i++) {
        foreach ($campos as $campo) {
            $valor = $_POST['reserva'][$i][$campo] ?? '';
            $reservas[$i][$campo] = is_string($valor) ? trim($valor) : '';
        }
        // compruebo los datos cuando se pulsa el botón de generar el planning
        if (isset($_POST['envio'])) {
            $fallos = comprobarReserva($reservas[$i], $actividades, $instructores);
            if ($fallos) {
                $errores[$i] = $fallos;
            }
        }
    }
}
?>
<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title>Reservas deportivas</title>
        <style>
            .campo-invalido {
                border: 2px solid #ae1823;
                background: #fff1f1;
            }
            .error {
                color: #a21320;
            }
            table {
                border-collapse: collapse;
            }
            th, td {
                padding: .5em;
                border: 1px solid #555;
            }
            fieldset {
                margin-bottom: 1em;
            }
        </style>
    </head>
    <body>
        <h1>Reservas deportivas</h1>
        <?php
        if (!$configurado) {
            if ($errorNumero) {
                echo '<p class="error">' . html($errorNumero) . '</p>';
            }
            ?>
            <form method="get" novalidate>
                <label>Número de reservas
                    <input type="number" name="numero" min="1" value="<?php echo html($numero); ?>"
                           <?php if ($errorNumero) echo 'class="campo-invalido"'; ?>>
                </label>
                <input type="submit" value="Continuar">
            </form>
            <?php
        } elseif (!isset($_POST['envio']) || $errores) {
            ?>
            <form method="post" novalidate>
                <?php
                foreach ($reservas as $i => $r) {
                    $e = $errores[$i] ?? array();
                    $nombre = "reserva[$i]";
                    echo '<fieldset><legend>Reserva ' . ($i + 1) . '</legend>';
                    foreach ($e as $mensaje) {
                        echo '<p class="error">' . html($mensaje) . '</p>';
                    }
                    ?>
                    <p><label>Fecha <input type="date" name="<?php echo $nombre; ?>[fecha]"
                                           value="<?php echo html($r['fecha']); ?>"<?php echo clase($e, 'fecha'); ?>></label></p>
                    <p><label>Actividad
                            <select name="<?php echo $nombre; ?>[actividad]"<?php echo clase($e, 'actividad'); ?>>
                                <?php opciones($actividades, $r['actividad']); ?>
                            </select>
                        </label></p>
                    <p><label>Instructor
                            <select name="<?php echo $nombre; ?>[instructor]"<?php echo clase($e, 'instructor'); ?>>
                                <?php opciones($instructores, $r['instructor']); ?>
                            </select>
                        </label></p>
                    <p><label>Duración (30–180 minutos)
                            <input type="number" name="<?php echo $nombre; ?>[duracion]" min="30" max="180"
                                   value="<?php echo html($r['duracion']); ?>"<?php echo clase($e, 'duracion'); ?>>
                        </label></p>
                    <p><label>Observaciones (hasta 300 caracteres)
                            <textarea name="<?php echo $nombre; ?>[observaciones]"<?php echo clase($e, 'observaciones'); ?>><?php echo html($r['observaciones']); ?></textarea>
                        </label></p>
                    <p><label>Participantes (1–25)
                            <input type="number" name="<?php echo $nombre; ?>[participantes]" min="1" max="25"
                                   value="<?php echo html($r['participantes']); ?>"<?php echo clase($e, 'participantes'); ?>>
                        </label></p>
                </fieldset>
                <?php
            }
            ?>
            <input type="submit" name="envio" value="Generar planning">
        </form>
        <?php
    } else {
        mostrarPlanning($reservas);
    }
    if ($configurado) {
        echo '<p><a href="index.php">Volver al inicio</a></p>';
    }
    ?>
</body>
</html>
