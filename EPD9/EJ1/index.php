<?php
require_once 'comun.php';
proteger();
cabecera('Hola, ' . $actual['nombre']);
$cliente = $actual['rol'] == 'cliente';
?>
<p class="perfil">Perfil de <?php echo html($actual['rol']); ?></p>
<section class="tarjetas" aria-label="Secciones">
    <a href="usuarios.php">
        <h2>Usuarios</h2>
        <?php echo $cliente ? 'Consulta y actualiza tus datos.' : 'Consulta los perfiles y gestiona las cuentas.'; ?>
    </a>
    <a href="habitos.php">
        <h2>Hábitos</h2>
        <?php echo $cliente ? 'Consulta tu rutina y la frecuencia de cada actividad.' : 'Revisa las rutinas y asigna nuevos hábitos.'; ?>
    </a>
    <?php if (!$cliente) { ?>
        <a href="gestion.php">
            <h2>Gestión</h2>
            Revisa y confirma los cambios pendientes.
        </a>
    <?php } ?>
</section>
<?php pie(); ?>
