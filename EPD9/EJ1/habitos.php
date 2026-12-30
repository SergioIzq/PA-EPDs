<?php
require_once 'comun.php';
proteger();
$gestor = $actual['rol'] != 'cliente';
$buscar = dato('q', $_GET);
[$filas, $pagina, $total] = listado($actual, 'habito', $buscar, intval(dato('pagina', $_GET)));
cabecera('Hábitos');
?>
<nav aria-label="Opciones de hábitos">
    <a href="habitos.php">Listar</a>
    <?php if ($gestor) { ?>
        <a class="boton" href="gestion.php?accion=crear">Crear hábito</a>
        <a href="gestion.php">Revisar cambios</a>
    <?php } ?>
</nav>
<?php busqueda($buscar, 'Buscar por hábito, descripción, cliente, coach o fecha'); ?>
<div class="tabla" tabindex="0" role="region" aria-label="Listado de hábitos">
    <table>
        <thead><tr>
                <th>Cliente</th><th>Hábito</th><th>Frecuencia</th><th>Comienzo</th><th>Coach</th>
                <?php if ($gestor) echo '<th>Acciones</th>'; ?>
            </tr></thead>
        <tbody>
            <?php
            foreach ($filas as $fila) {
                $id = $fila['id_habito'];
                echo '<tr><td>' . html($fila['cliente']) . '</td>';
                echo '<td><strong>' . html($fila['tipo']) . '</strong><br>' . html($fila['descripcion']) . '</td>';
                echo '<td>' . $fila['frecuencia'] . ' · ' . $periodos[$fila['periodicidad']] . '</td>';
                echo '<td>' . date('d/m/Y', strtotime($fila['fecha_comienzo'])) . '</td>';
                echo '<td>' . html($fila['coach']) . '</td>';
                if ($gestor) {
                    echo '<td><a href="gestion.php?accion=actualizar&amp;id=' . $id . '">Actualizar</a> ';
                    echo '<a class="peligro" href="gestion.php?accion=eliminar&amp;id=' . $id . '">Eliminar</a></td>';
                }
                echo '</tr>';
            }
            if (!$filas) {
                echo '<tr><td colspan="' . ($gestor ? 6 : 5) . '">No hay hábitos para mostrar.</td></tr>';
            }
            ?>
        </tbody>
    </table>
</div>
<?php
paginacion($pagina, $total, $buscar);
pie();
