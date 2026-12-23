<section>
    <h1>Expedientes de parada</h1>
    <div class="tabla">
    <table>
        <tr><th>N.º</th><th>Equipo</th><th>Tipo</th><th>Inicio</th><th>Fin</th><th>Estado</th><th>Versión</th></tr>
        <?php foreach ($paradas as $p): ?>
        <tr>
            <td><a href="/parada?id=<?= (int) $p['id'] ?>">Ver <?= (int) $p['id'] ?></a></td>
            <td><?= $e($p['equipo']) ?></td>
            <td><?= $e($p['tipo']) ?></td>
            <td><?= $e(substr($p['inicio'], 0, 16)) ?></td>
            <td><?= $e(substr($p['fin'], 11, 5)) ?></td>
            <td><span class="estado"><?= $e(str_replace('_', ' ', $p['estado'])) ?></span></td>
            <td><?= (int) $p['version'] ?></td>
        </tr>
        <?php endforeach ?>
    </table>
    </div>
</section>
