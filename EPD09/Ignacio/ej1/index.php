<?php
require_once 'comun.php';

$yo = exigirLogin();

cabecera('Menú principal');
?>
<p>Hola, <?= e($yo['nombre'] . ' ' . $yo['apellidos']) ?> (<?= e($yo['rol']) ?>)</p>
<nav class="menu">
    <a class="boton" href="usuarios.php">Usuarios</a>
    <a class="boton" href="habitos.php">Hábitos</a>
    <?php if ($yo['id_rol'] != ROL_CLIENTE): ?>
        <a class="boton" href="gestion.php">Gestión de hábitos</a>
    <?php endif; ?>
</nav>
<?php pie();
