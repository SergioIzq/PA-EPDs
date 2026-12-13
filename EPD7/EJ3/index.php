<?php
date_default_timezone_set('Europe/Madrid');

function html($texto) {
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function comprobarDatos($datos, $equipos) {
    $errores = array();
    if ($datos['nombre'] === '' || mb_strlen($datos['nombre'], 'UTF-8') > 120) {
        $errores['nombre'] = 'Indica el nombre del informante (hasta 120 caracteres).';
    }
    if (!in_array($datos['tipo'], array('Profesor/a', 'Técnico'), true)) {
        $errores['tipo'] = 'Selecciona el tipo de informante.';
    }
    // compruebo que el prefijo del identificador coincida con el tipo de informante
    $id = $datos['identificador'];
    $profesor = preg_match('/^PRO\d{6}$/', $id);
    $tecnico = preg_match('/^TEC\d{6}$/', $id);
    if (!$profesor && !$tecnico) {
        $errores['identificador'] = 'Escribe PRO o TEC seguido de seis cifras.';
    } elseif (($datos['tipo'] == 'Profesor/a' && !$profesor) || ($datos['tipo'] == 'Técnico' && !$tecnico)) {
        $errores['identificador'] = 'El prefijo debe ser PRO para profesores y TEC para técnicos.';
    }
    if (!preg_match('/^(LAB|AUL)-\d{3}$/', $datos['laboratorio'])) {
        $errores['laboratorio'] = 'Usa LAB o AUL, un guion y tres cifras.';
    }
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $datos['fecha'], $partes) || !checkdate($partes[2], $partes[3], $partes[1])) {
        $errores['fecha'] = 'La fecha de detección no es válida.';
    } else {
        // pongo las dos fechas a las doce de la noche para comparar solo los días
        $fecha = date_create_from_format('!Y-m-d', $datos['fecha']);
        $hoy = date_create_from_format('!Y-m-d', date('Y-m-d'));
        $diferencia = date_diff($fecha, $hoy);
        if ($fecha > $hoy || $diferencia->days > 15) {
            $errores['fecha'] = 'La fecha debe estar entre hace 15 días y hoy, ambos incluidos.';
        }
    }
    if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $datos['hora'])) {
        $errores['hora'] = 'Usa el formato HH:MM, desde 00:00 hasta 23:59.';
    }
    if (!in_array($datos['equipo'], $equipos, true)) {
        $errores['equipo'] = 'Selecciona el equipo afectado.';
    }
    $cantidad = intval($datos['cantidad']);
    if (!preg_match('/^\d+$/', $datos['cantidad']) || $cantidad < 1 || $cantidad > 40) {
        $errores['cantidad'] = 'Debe haber entre 1 y 40 equipos.';
    }
    // el coste es opcional, así que solo lo compruebo si se ha rellenado
    $coste = $datos['coste'];
    if ($coste !== '' && (!is_numeric($coste) || !preg_match('/^\d+(\.\d{1,2})?$/', $coste) || floatval($coste) < 10 || floatval($coste) > 5000)) {
        $errores['coste'] = 'Introduce de 10 a 5000 euros con hasta dos decimales o deja el campo vacío.';
    }
    $dias = $datos['dias'];
    if (!preg_match('/^\d+(\.\d)?$/', $dias) || floatval($dias) < 0.5 || floatval($dias) > 10) {
        $errores['dias'] = 'Indica de 0,5 a 10 días laborables con un decimal como máximo.';
    }
    if ($datos['descripcion'] === '' || mb_strlen($datos['descripcion'], 'UTF-8') > 500) {
        $errores['descripcion'] = 'Escribe una descripción de hasta 500 caracteres.';
    }
    return $errores;
}

// avanzo al día siguiente y si cae en sábado o domingo sigo hasta el lunes
function siguienteJornada($fecha, &$finSemana) {
    $fecha->modify('+1 day');
    $fecha->setTime(9, 0);
    while ($fecha->format('N') > 5) {
        $finSemana = true;
        $fecha->modify('+1 day');
    }
}

function calcularLimite($fecha, $hora, $dias, &$notas) {
    $limite = date_create_from_format('!Y-m-d H:i', "$fecha $hora");
    // si es domingo, al avanzar directamente al lunes también debo avisar del fin de semana
    $finSemana = $limite->format('N') > 5;
    // si ya ha acabado la jornada, empiezo a contar desde la siguiente
    if ($finSemana || $hora >= '17:00') {
        siguienteJornada($limite, $finSemana);
        $notas[] = 'Detección fuera del horario de atención. El plazo comienza el siguiente día laborable a las 09:00.';
    } elseif ($hora < '09:00') {
        $limite->setTime(9, 0);
        $notas[] = 'Detección fuera del horario de atención. El plazo comienza ese mismo día a las 09:00.';
    }

    // paso los días a minutos porque cada jornada tiene 8 horas y puede haber decimales
    $pendientes = round($dias * 8 * 60);
    while ($pendientes > 0) {
        // calculo cuántos minutos quedan hasta las 17:00
        $disponibles = (17 - $limite->format('H')) * 60 - $limite->format('i');
        $consumidos = min($pendientes, $disponibles);
        $limite->modify("+$consumidos minutes");
        $pendientes -= $consumidos;
        // solo paso al día siguiente si todavía queda tiempo por consumir
        if ($pendientes > 0) {
            siguienteJornada($limite, $finSemana);
        }
    }
    if ($finSemana) {
        $notas[] = 'Fin de semana excluido del cálculo.';
    }
    return $limite->format('d/m/Y - H:i');
}

function mostrarResumen($datos) {
    $notas = array();
    $limite = calcularLimite($datos['fecha'], $datos['hora'], floatval($datos['dias']), $notas);
    $coste = 'Sin estimar';
    if ($datos['coste'] !== '') {
        $coste = number_format(floatval($datos['coste']), 2, ',', '.') . ' €';
    }
    $cantidad = intval($datos['cantidad']);
    $unidades = $cantidad == 1 ? 'equipo' : 'equipos';
    echo '<h2>Resumen de la incidencia</h2>';
    echo '<p>Informante: ' . html($datos['tipo']) . ' ' . html($datos['nombre']);
    echo ' (' . html($datos['identificador']) . ')</p>';
    echo '<p>Laboratorio: ' . html($datos['laboratorio']) . '</p>';
    echo '<p>Detección: ' . date('d/m/Y', strtotime($datos['fecha'])) . ' a las ' . html($datos['hora']) . '</p>';
    echo '<p>Equipo afectado: ' . html($datos['equipo']) . " ($cantidad $unidades)</p>";
    echo '<p>Coste estimado de reparación: ' . $coste . '</p>';
    echo '<p>Plazo en días laborables: ' . html($datos['dias']) . '</p>';
    echo '<p>Fecha límite de resolución: <strong>' . $limite . '</strong></p>';
    foreach ($notas as $nota) {
        echo '<p><em>' . $nota . '</em></p>';
    }
    echo '<p>Descripción: ' . nl2br(html(mb_convert_case($datos['descripcion'], MB_CASE_UPPER, 'UTF-8'))) . '</p>';
}

$equipos = array('Ordenador profesor', 'Ordenador alumno', 'Red', 'Proyector',
    'Pantalla', 'Iluminación', 'Climatización', 'Otros');
$campos = array(
    'nombre' => 'Nombre completo',
    'tipo' => 'Tipo de informante',
    'identificador' => 'Identificador (PRO123456 o TEC123456)',
    'laboratorio' => 'Laboratorio (LAB-001 o AUL-001)',
    'fecha' => 'Fecha de detección',
    'hora' => 'Hora de detección (HH:MM)',
    'equipo' => 'Equipo afectado',
    'cantidad' => 'Número de equipos',
    'coste' => 'Coste estimado en euros (opcional)',
    'dias' => 'Días laborables para la resolución',
    'descripcion' => 'Descripción de la incidencia'
);
$datos = array();
$errores = array();
// quito los espacios de los extremos antes de comprobar los campos
foreach ($campos as $campo => $etiqueta) {
    $datos[$campo] = trim((string) filter_input(INPUT_POST, $campo));
}
if (isset($_POST['envio'])) {
    $errores = comprobarDatos($datos, $equipos);
}
?>
<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title>Incidencias de laboratorio</title>
        <style>
            .campo-invalido {
                border: 2px solid #ae1823;
                background: #fff1f1;
            }
            .error {
                display: block;
                color: #a21320;
            }
            form div {
                margin: 1em 0;
            }
        </style>
    </head>
    <body>
        <h1>Incidencias de laboratorio</h1>
        <?php
        if (!isset($_POST['envio']) || $errores) {
            ?>
            <form method="post" novalidate>
                <?php
                // recorro los campos para recuperar sus valores y marcar los que tengan errores
                foreach ($campos as $campo => $etiqueta) {
                    $valor = html($datos[$campo]);
                    $clase = isset($errores[$campo]) ? ' class="campo-invalido"' : '';
                    echo '<div>';
                    if ($campo == 'tipo') {
                        echo "<fieldset$clase><legend>$etiqueta</legend>";
                        foreach (array('Profesor/a', 'Técnico') as $tipo) {
                            $marca = $datos[$campo] == $tipo ? ' checked' : '';
                            echo '<label><input type="radio" name="tipo" value="' . $tipo . '"' . $marca . '> ' . $tipo . '</label> ';
                        }
                        echo '</fieldset>';
                    } else {
                        echo '<label for="' . $campo . '">' . $etiqueta . '</label> ';
                        $atributos = 'id="' . $campo . '" name="' . $campo . '"' . $clase;
                        if ($campo == 'equipo') {
                            echo "<select $atributos><option value=\"\">Sin valor</option>";
                            foreach ($equipos as $equipo) {
                                $marca = $datos[$campo] == $equipo ? ' selected' : '';
                                echo "<option$marca>$equipo</option>";
                            }
                            echo '</select>';
                        } elseif ($campo == 'descripcion') {
                            echo "<br><textarea $atributos rows=\"6\" cols=\"60\">$valor</textarea>";
                        } else {
                            $tipo = 'type="text"';
                            switch ($campo) {
                                case 'fecha':
                                    $tipo = 'type="date"';
                                    break;
                                case 'cantidad':
                                    $tipo = 'type="number" min="1" max="40"';
                                    break;
                                case 'coste':
                                    $tipo = 'type="number" min="10" max="5000" step="0.01"';
                                    break;
                                case 'dias':
                                    $tipo = 'type="number" min="0.5" max="10" step="0.1"';
                                    break;
                            }
                            echo "<input $tipo $atributos value=\"$valor\">";
                        }
                    }
                    if (isset($errores[$campo])) {
                        echo '<span class="error">' . html($errores[$campo]) . '</span>';
                    }
                    echo '</div>';
                }
                ?>
                <input type="submit" name="envio" value="Enviar incidencia">
            </form>
            <?php
        } else {
            mostrarResumen($datos);
            echo '<p><a href="index.php">Nueva incidencia</a></p>';
        }
        ?>
    </body>
</html>
