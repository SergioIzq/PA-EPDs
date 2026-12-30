<?php
require_once 'comun.php';

$yo = exigirLogin();
$puedeGestionar = $yo['id_rol'] != ROL_CLIENTE;
$buscar = campo($_GET, 'buscar');
$listado = listarHabitos($yo, $buscar, (int) campo($_GET, 'pagina'));

cabecera('Hábitos');
?>
<nav class="menu">
    <a class="boton" href="habitos.php">Listar</a>
    <?php if ($puedeGestionar): ?>
        <a class="boton" href="gestion.php?accion=crear">Crear</a>
        <a class="boton" href="gestion.php">Operaciones pendientes (<?= count($_SESSION['carrito'] ?? []) ?>)</a>
    <?php endif; ?>
</nav>
<?php buscador($buscar); ?>
<div class="tabla">
<table>
    <tr>
        <th>Id</th><th>Tipo</th><th>Descripción</th><th>Periodicidad</th><th>Frecuencia</th>
        <th>Comienzo</th><th>Cliente</th><th>Coach</th>
        <?php if ($puedeGestionar): ?><th>Opciones</th><?php endif; ?>
    </tr>
    <?php foreach ($listado['filas'] as $h):
        registrarLog($yo, 'ha leído', 'habito', $h['id_habito']); ?>
        <tr>
            <td><?= $h['id_habito'] ?></td>
            <td><?= e($h['tipo']) ?></td>
            <td><?= e($h['descripcion']) ?></td>
            <td><?= PERIODICIDADES[$h['periodicidad']] ?></td>
            <td><?= $h['frecuencia'] ?></td>
            <td><?= date('d/m/Y', strtotime($h['fecha_comienzo'])) ?></td>
            <td><?= e($h['cliente']) ?></td>
            <td><?= e($h['coach']) ?></td>
            <?php if ($puedeGestionar): ?>
                <td>
                    <a href="gestion.php?accion=editar&amp;id=<?= $h['id_habito'] ?>">Actualizar</a>
                    <a href="gestion.php?accion=eliminar&amp;id=<?= $h['id_habito'] ?>">Eliminar</a>
                </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php
pieTabla($listado, $buscar);
pie();
