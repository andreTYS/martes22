<section>
    <h1>Comprobante</h1>
    <p><strong>Operación:</strong> <?= $e($c['accion']) ?> · <strong>Versión:</strong> <?= (int) $c['version'] ?></p>
    <p><strong>Registrada:</strong> <?= $e($c['fecha']) ?> · <strong>Resultado n.º</strong> <?= (int) $c['resultado_id'] ?></p>
    <p><strong>Clave de envío:</strong> <code><?= $e($c['clave']) ?></code></p>
    <?php if ($c['accion'] === 'programar'): ?>
        <p>Máquina <?= $e($cabecera['equipo']) ?> reservada <?= (int) $movimiento['minutos_reservados'] ?> minutos.</p>
        <?php if ($afectaciones): ?>
        <p>Órdenes por reprogramar:</p>
        <ul><?php foreach ($afectaciones as $a): ?><li>Orden <?= $e($a['codigo']) ?>: <?= (int) $a['minutos'] ?> minutos</li><?php endforeach ?></ul>
        <?php else: ?>
        <p>Agenda libre: ninguna orden afectada.</p>
        <?php endif ?>
    <?php endif ?>
    <p><a class="boton" href="/parada?id=<?= (int) $c['parada_id'] ?>">Ver expediente</a></p>
</section>
