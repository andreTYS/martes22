<?php $p = $cabecera; ?>
<section>
    <h1>Parada <?= (int) $p['id'] ?> · <?= $e($p['equipo_nombre']) ?></h1>
    <p><span class="estado"><?= $e(str_replace('_', ' ', $p['estado'])) ?></span> · versión <?= (int) $p['version'] ?></p>
    <p><strong>Sede:</strong> <?= $e($p['sede']) ?> · <strong>Autor:</strong> <?= $e($p['autor']) ?></p>
    <p><strong>Parada <?= $e($p['tipo']) ?>:</strong> <?= $e(substr($p['inicio'], 0, 16)) ?> a <?= $e(substr($p['fin'], 11, 5)) ?></p>
    <p><strong>Motivo:</strong> <?= $e($p['motivo'] ?: '—') ?></p>
    <?php if ($movimiento): ?>
    <p><strong>Máquina reservada:</strong> <?= (int) $movimiento['minutos_reservados'] ?> min ·
       <strong>Producción perdida:</strong> <?= (int) $movimiento['minutos_perdidos'] ?> min</p>
    <?php endif ?>
</section>

<section>
    <h2>Datos de origen: órdenes del equipo ese día</h2>
    <table>
        <tr><th>Orden</th><th>Inicio</th><th>Fin</th><th>Estado</th></tr>
        <?php foreach ($ordenes as $o): ?>
        <tr><td><?= $e($o['codigo']) ?></td><td><?= $e(substr($o['inicio'], 11, 5)) ?></td><td><?= $e(substr($o['fin'], 11, 5)) ?></td><td><?= $e(str_replace('_', ' ', $o['estado'])) ?></td></tr>
        <?php endforeach ?>
    </table>
    <?php if ($afectaciones): ?>
    <h2>Afectaciones</h2>
    <ul><?php foreach ($afectaciones as $a): ?><li>Orden <?= $e($a['codigo']) ?>: <?= (int) $a['minutos'] ?> minutos</li><?php endforeach ?></ul>
    <?php endif ?>
</section>

<section>
    <h2>Versiones y documentos</h2>
    <?php foreach ($versiones as $v): ?>
    <h3>Versión <?= (int) $v['version'] ?></h3>
    <p><?= $e($v['tipo']) ?>, <?= $e(substr($v['inicio'], 0, 16)) ?> a <?= $e(substr($v['fin'], 11, 5)) ?>. <?= $e($v['motivo']) ?></p>
    <ul><?php foreach ($v['tareas'] as $t): ?><li><?= $e($t) ?></li><?php endforeach ?></ul>
    <p>Documentos: <?= $e(implode(', ', $v['documentos'])) ?></p>
    <?php endforeach ?>
</section>

<section>
    <h2>Historial</h2>
    <table>
        <tr><th>Fecha</th><th>Cuenta</th><th>Acción</th><th>Versión</th><th>Motivo u observación</th></tr>
        <?php foreach ($historial as $h): ?>
        <tr><td><?= $e($h['fecha']) ?></td><td><?= $e($h['cuenta']) ?></td><td><?= $e($h['accion']) ?></td><td><?= (int) $h['version'] ?></td><td><?= $e($h['motivo']) ?></td></tr>
        <?php endforeach ?>
    </table>
</section>

<?php if ($puedeDecidir): ?>
<section>
    <h2>Programar parada</h2>
    <form method="post" action="/parada/confirmar">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="clave" value="<?= $nuevaClave() ?>">
        <input type="hidden" name="parada_id" value="<?= (int) $p['id'] ?>">
        <input type="hidden" name="version" value="<?= (int) $p['version'] ?>">
        <label>Observación (opcional) <input name="observacion" maxlength="255"></label>
        <button>Programar parada</button>
    </form>
</section>
<section>
    <h2>Devolver para corrección</h2>
    <form method="post" action="/parada/devolver">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="clave" value="<?= $nuevaClave() ?>">
        <input type="hidden" name="parada_id" value="<?= (int) $p['id'] ?>">
        <input type="hidden" name="version" value="<?= (int) $p['version'] ?>">
        <label>Motivo <input name="motivo" maxlength="255" required></label>
        <button>Devolver</button>
    </form>
</section>
<?php endif ?>

<?php if ($puedeCorregir): $v = $versiones[0]; ?>
<section>
    <h2>Corregir y reenviar</h2>
    <?php
    $actual = [
        'parada_id' => $p['id'], 'version' => $p['version'], 'tipo' => $p['tipo'],
        'fecha' => substr($p['inicio'], 0, 10), 'hora_inicio' => substr($p['inicio'], 11, 5), 'hora_fin' => substr($p['fin'], 11, 5),
        'motivo' => $p['motivo'], 'tareas' => implode("\n", $v['tareas']), 'documento' => $v['documentos'][0] ?? '',
    ];
    require __DIR__ . '/campos.php';
    ?>
</section>
<?php endif ?>
