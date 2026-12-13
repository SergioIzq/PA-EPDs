<?php

function html($texto) {
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// quito los ceros de la izquierda para que 02 y 2 sean el mismo pasillo o estante
function normalizarNumero($texto) {
    $texto = ltrim($texto, '0');
    return $texto === '' ? '0' : $texto;
}

// sumo cifra a cifra porque una cantidad de la línea puede superar el máximo de un entero
function sumar($a, $b) {
    $i = strlen($a) - 1;
    $j = strlen($b) - 1;
    $llevo = 0;
    $resultado = '';
    while ($i >= 0 || $j >= 0 || $llevo > 0) {
        $suma = $llevo;
        if ($i >= 0) {
            $suma += $a[$i];
            $i--;
        }
        if ($j >= 0) {
            $suma += $b[$j];
            $j--;
        }
        $resultado = ($suma % 10) . $resultado;
        $llevo = $suma >= 10 ? 1 : 0;
    }
    return $resultado;
}

function unidades($cantidad) {
    return $cantidad . ($cantidad == 1 ? ' unidad' : ' unidades');
}

function listarEstantes($estantes) {
    sort($estantes, SORT_NUMERIC);
    if (count($estantes) == 1) {
        return 'estantería ' . $estantes[0];
    }
    // separo el último estante para poner una y antes de su número
    $ultimo = array_pop($estantes);
    return 'estanterías ' . implode(', ', $estantes) . ' y ' . $ultimo;
}

function mostrarInventario($inventario) {
    foreach ($inventario as $producto => $pasillos) {
        echo '<h2>' . html($producto) . '</h2>';
        // empiezo de cero cada vez que cambio de producto
        $total = '0';
        $subtotales = array();
        foreach ($pasillos as $pasillo => $estantes) {
            $subtotal = '0';
            foreach ($estantes as $cantidad) {
                $subtotal = sumar($subtotal, $cantidad);
            }
            $subtotales[$pasillo] = $subtotal;
            $total = sumar($total, $subtotal);
        }
        echo '<p>Total: ' . unidades($total) . '</p><ul>';
        ksort($pasillos, SORT_NUMERIC);
        foreach ($pasillos as $pasillo => $estantes) {
            echo '<li>' . unidades($subtotales[$pasillo]) . ' en el pasillo ' . $pasillo;
            echo ', ' . listarEstantes(array_keys($estantes)) . '.</li>';
        }
        echo '</ul>';
    }
}

$texto = (string) filter_input(INPUT_POST, 'registro');
$errores = array();
$inventario = array();
if (isset($_POST['envio'])) {
    // separo las líneas antes de quitar espacios para que coincidan los números de los errores
    $lineas = preg_split('/\r\n|\r|\n/', $texto);
    foreach ($lineas as $i => $original) {
        $linea = trim($original);
        // si la línea está vacía, paso a la siguiente
        if ($linea === '') {
            continue;
        }
        $motivo = '';
        if (mb_strlen($original, 'UTF-8') > 150) {
            $motivo = 'Supera los 150 caracteres.';
        } elseif (!preg_match('/^[^#]+#\d+#\d+#\d+$/', $linea)) {
            $motivo = 'Usa Producto#Pasillo#Estantería#Cantidad con números enteros sin signo.';
        } else {
            // una vez comprobado el formato, separo los cuatro datos por la almohadilla
            $datos = explode('#', $linea);
            $producto = trim($datos[0]);
            $pasillo = normalizarNumero($datos[1]);
            $estante = normalizarNumero($datos[2]);
            $cantidad = normalizarNumero($datos[3]);
            if ($producto === '') {
                $motivo = 'Indica el nombre del producto.';
            } elseif ($pasillo === '0' || $estante === '0') {
                $motivo = 'El pasillo y la estantería deben ser mayores que cero.';
            }
        }
        // sumo uno al índice porque la primera línea del texto es la 1
        if ($motivo != '') {
            $errores[] = 'Línea ' . ($i + 1) . ": $linea — $motivo";
        } else {
            // si se repite el producto en el mismo pasillo y estante, sumo las cantidades
            if (!isset($inventario[$producto][$pasillo][$estante])) {
                $inventario[$producto][$pasillo][$estante] = '0';
            }
            $anterior = $inventario[$producto][$pasillo][$estante];
            $inventario[$producto][$pasillo][$estante] = sumar($anterior, $cantidad);
        }
    }
    if (!$errores && !$inventario) {
        $errores[] = 'Introduce al menos una línea de inventario.';
    }
}
?>
<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <title>Inventario por pasillos</title>
        <style>
            .campo-invalido {
                border: 2px solid #ae1823;
                background: #fff1f1;
            }
            .error {
                color: #a21320;
            }
        </style>
    </head>
    <body>
        <h1>Inventario por pasillos</h1>
        <?php
        // si hay errores, vuelvo a mostrar el texto para que se pueda corregir
        if (!isset($_POST['envio']) || $errores) {
            if ($errores) {
                echo '<p class="error">Revisa la información introducida.</p><ul class="error">';
                foreach ($errores as $mensaje) {
                    echo '<li>' . html($mensaje) . '</li>';
                }
                echo '</ul>';
            }
            ?>
            <form method="post">
                <label for="registro">Una línea por registro (Producto#Pasillo#Estantería#Cantidad)</label><br>
                <textarea id="registro" name="registro" rows="12" cols="65"<?php
                if ($errores)
                    echo ' class="campo-invalido"';
                ?>><?php echo "\n" . html($texto); ?></textarea>
                <p><input type="submit" name="envio" value="Procesar inventario"></p>
            </form>
            <?php
        } else {
            mostrarInventario($inventario);
            echo '<p><a href="index.php">Procesar otro registro</a></p>';
        }
        ?>
    </body>
</html>
