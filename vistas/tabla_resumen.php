<?php $e = fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
<div class="tabla">
<table>
    <tr><th>Equipo</th><th>Nombre</th><th>Paradas</th><th>Órdenes afectadas</th><th>Minutos</th></tr>
    <?php foreach ($filas as $f): ?>
    <tr><td><?= $e($f['equipo']) ?></td><td><?= $e($f['nombre']) ?></td><td><?= (int) $f['paradas'] ?></td><td><?= (int) $f['ordenes_afectadas'] ?></td><td><?= (int) $f['minutos'] ?></td></tr>
    <?php endforeach ?>
    <tr><th colspan="2">TOTAL</th><th><?= $totales['paradas'] ?></th><th><?= $totales['ordenes_afectadas'] ?></th><th><?= $totales['minutos'] ?></th></tr>
</table>
</div>
