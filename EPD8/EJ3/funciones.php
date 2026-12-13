<?php

function html($texto) {
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function crearCarpeta($ruta) {
    return is_dir($ruta) || @mkdir($ruta, 0755) || is_dir($ruta);
}

function leerConfiguracion($ruta, &$errores) {
    $archivo = @fopen($ruta, 'r');
    if (!$archivo || !flock($archivo, LOCK_SH)) {
        if ($archivo) {
            fclose($archivo);
        }
        $errores[] = 'No se pudo abrir la configuración.';
        return [];
    }
    // leo el contenido y quito el bloqueo antes de comprobar los ejercicios
    $texto = stream_get_contents($archivo);
    flock($archivo, LOCK_UN);
    fclose($archivo);

    // compruebo que el JSON se pueda leer y que contenga una lista de ejercicios
    $datos = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', $texto));
    if (json_last_error() !== JSON_ERROR_NONE) {
        $errores[] = 'JSON incorrecto: ' . json_last_error_msg();
        return [];
    }
    if (empty($datos->ejercicios) || !is_array($datos->ejercicios)) {
        $errores[] = 'El JSON debe contener una lista no vacía llamada ejercicios.';
        return [];
    }

    $obligatorios = ['nombre', 'categoria', 'tipo_campo', 'min_valor', 'max_valor', 'descripcion'];
    $grupos = [];
    foreach ($datos->ejercicios as $i => $ej) {
        $prefijo = 'Ejercicio ' . ($i + 1) . ': ';
        if (!is_object($ej)) {
            $errores[] = $prefijo . 'se esperaba un objeto.';
            continue;
        }
        // paso cada ejercicio a un array para comparar sus claves con los campos obligatorios
        $ej = (array) $ej;
        // con array_diff obtengo los campos obligatorios que faltan en este ejercicio
        $faltan = array_diff($obligatorios, array_keys($ej));
        if ($faltan) {
            $errores[] = $prefijo . 'faltan campos obligatorios (' . implode(', ', $faltan) . ').';
        }
        foreach (['nombre', 'categoria', 'descripcion'] as $campo) {
            if (array_key_exists($campo, $ej)) {
                if (!is_string($ej[$campo]) || !preg_match('/\S/u', $ej[$campo])) {
                    $errores[] = $prefijo . "$campo debe ser texto no vacío.";
                } else {
                    $ej[$campo] = trim(preg_replace('/\s+/u', ' ', $ej[$campo]));
                }
            }
        }
        $tipo = $ej['tipo_campo'] ?? null;
        if (array_key_exists('tipo_campo', $ej) && !in_array($tipo, ['peso', 'tiempo', 'repeticiones', 'series'], true)) {
            $errores[] = $prefijo . 'tipo de campo incorrecto. Usa repeticiones, tiempo, peso o series.';
        }
        foreach (['min_valor', 'max_valor'] as $campo) {
            if (!array_key_exists($campo, $ej)) {
                continue;
            }
            $n = $ej[$campo];
            // con is_finite descarto valores que PHP representa como infinitos
            if ((!is_int($n) && !is_float($n)) || !is_finite($n)) {
                $errores[] = $prefijo . "$campo debe ser un número.";
            } elseif ($tipo !== 'peso' && !is_int($n)) {
                $errores[] = $prefijo . "$campo debe ser entero.";
            }
        }
        if (!$faltan && is_numeric($ej['min_valor']) && is_numeric($ej['max_valor']) && $ej['min_valor'] > $ej['max_valor']) {
            $errores[] = $prefijo . 'el mínimo supera al máximo.';
        }
        // mantengo el índice original por si hay dos ejercicios con el mismo nombre
        if (!$errores) {
            $grupos[$ej['categoria']][$i] = $ej;
        }
    }
    return $errores ? [] : $grupos;
}

function validarValor($valor, $ej, $unidad, &$errores) {
    $peso = $ej['tipo_campo'] === 'peso';
    $opciones = ['options' => ['min_range' => $ej['min_valor'], 'max_range' => $ej['max_valor']]];
    // para el peso admito decimales y para el resto uso números enteros
    if ($peso) {
        $limpio = filter_var($valor, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        $numero = filter_var($limpio, FILTER_VALIDATE_FLOAT, $opciones);
    } else {
        $limpio = filter_var($valor, FILTER_SANITIZE_NUMBER_INT);
        $numero = filter_var($limpio, FILTER_VALIDATE_INT, $opciones);
    }
    // comparo el valor original con el filtrado para que no se acepte 2a5 como 25
    if ($valor === '') {
        $motivo = 'campo obligatorio vacío';
    } elseif ($valor !== $limpio || !is_numeric($valor)) {
        $motivo = 'formato numérico incorrecto';
    } elseif ($valor < $ej['min_valor']) {
        $motivo = "$valor es menor que el mínimo";
    } elseif ($valor > $ej['max_valor']) {
        $motivo = "$valor excede el máximo";
    } elseif ($numero === false) {
        $motivo = 'número no válido';
    } elseif ($peso && abs(($numero - $ej['min_valor']) * 2 - round(($numero - $ej['min_valor']) * 2)) > 0.000001) {
        $motivo = 'usa incrementos de 0,5 kg desde el mínimo';
    } else {
        return $numero;
    }
    $errores[] = "{$ej['nombre']}: $motivo. Debe estar entre {$ej['min_valor']} y {$ej['max_valor']} $unidad.";
    return null;
}

// agrupo la salida por categorías y voy sumando los minutos de la rutina
function crearRutina($entrenador, $nivel, $grupos, $numeros, $unidades) {
    $texto = "RUTINA PERSONALIZADA - NIVEL: $nivel\nEntrenador: $entrenador\n";
    $texto .= 'Fecha de creación: ' . date('d/m/Y H:i') . "\n\n### EJERCICIOS POR CATEGORÍA ###\n";
    $minutos = 0;
    foreach ($grupos as $categoria => $ejercicios) {
        $titulo = strtoupper(strtr($categoria, ['á' => 'Á', 'é' => 'É', 'í' => 'Í', 'ó' => 'Ó', 'ú' => 'Ú', 'ñ' => 'Ñ', 'ü' => 'Ü']));
        $texto .= "\n$titulo:\n";
        foreach ($ejercicios as $i => $ej) {
            $tipo = $ej['tipo_campo'];
            $texto .= "- {$ej['nombre']}: $numeros[$i] $unidades[$tipo]\n";
            $minutos += $tipo === 'tiempo' ? $numeros[$i] : 5;
        }
    }
    $texto .= "\n### RESUMEN ###\nTotal de ejercicios: " . count($numeros);
    return $texto . "\nTiempo estimado: $minutos minutos\nDificultad: $nivel\n";
}

function guardarRutina($ruta, $texto) {
    // creo un fichero nuevo para no borrar una rutina anterior
    $f = @fopen($ruta, 'x');
    if (!$f) {
        return false;
    }
    $correcto = false;
    if (flock($f, LOCK_EX)) {
        $escritos = fwrite($f, $texto);
        $correcto = $escritos === strlen($texto) && fflush($f);
        flock($f, LOCK_UN);
    }
    fclose($f);
    if (!$correcto) {
        unlink($ruta);
    }
    return $correcto;
}

function formEntradaDatos($entrenador, $nivel, $niveles) {
    ?>
    <form method="post" enctype="multipart/form-data">
        <p><label>Entrenador
                <input type="text" name="entrenador" value="<?php echo html($entrenador); ?>" required>
            </label></p>
        <p><label>Nivel
                <select name="nivel">
                    <?php
                    foreach ($niveles as $opcion) {
                        $seleccionado = '';
                        if ($nivel == $opcion) {
                            $seleccionado = ' selected';
                        }
                        echo '<option' . $seleccionado . '>' . html($opcion) . '</option>';
                    }
                    ?>
                </select>
            </label></p>
        <p><label>Configuración
                <input type="file" name="config" accept=".json" required>
            </label></p>
        <input type="submit" name="envio" value="Crear formulario">
        <input type="reset" name="rest" value="Restaurar">
    </form>
    <?php
}

// en los ejercicios de peso permito subir o bajar de medio kilo en medio kilo
function generarCampoEjercicio($i, $ej, $valor, $unidad) {
    $paso = 1;
    if ($ej['tipo_campo'] == 'peso') {
        $paso = 0.5;
    }
    ?>
    <p><label><?php echo html($ej['nombre']); ?>
            <input type="number" name="ej[<?php echo $i; ?>]" required
                   step="<?php echo $paso; ?>" min="<?php echo html($ej['min_valor']); ?>"
                   max="<?php echo html($ej['max_valor']); ?>"
                   placeholder="<?php echo html($ej['descripcion']); ?>" value="<?php echo html($valor); ?>">
            <?php echo html($unidad); ?> (<?php echo html($ej['min_valor']); ?>–<?php echo html($ej['max_valor']); ?>)
        </label></p>
    <?php
}

// paso los datos del primer formulario en campos ocultos para recuperarlos al guardar
function formRutina($id, $entrenador, $nivel, $grupos, $valores, $unidades) {
    ?>
    <p>Entrenador: <?php echo html($entrenador); ?> · Nivel: <?php echo html($nivel); ?></p>
    <form method="post" novalidate>
        <input type="hidden" name="id" value="<?php echo html($id); ?>">
        <input type="hidden" name="entrenador" value="<?php echo html($entrenador); ?>">
        <input type="hidden" name="nivel" value="<?php echo html($nivel); ?>">
        <?php
        foreach ($grupos as $categoria => $ejercicios) {
            echo '<fieldset><legend>' . html($categoria) . '</legend>';
            foreach ($ejercicios as $i => $ej) {
                $valor = isset($valores[$i]) ? $valores[$i] : '';
                generarCampoEjercicio($i, $ej, $valor, $unidades[$ej['tipo_campo']]);
            }
            echo '</fieldset>';
        }
        ?>
        <p><input type="submit" name="envio" value="Guardar rutina"></p>
    </form>
    <?php
}
