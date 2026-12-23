<form method="post" action="/parada/enviar">
    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
    <input type="hidden" name="clave" value="<?= $nuevaClave() ?>">
    <input type="hidden" name="parada_id" value="<?= (int) $actual['parada_id'] ?>">
    <input type="hidden" name="version" value="<?= (int) $actual['version'] ?>">
    <?php if (isset($equipos)): ?>
    <label>Equipo
        <select name="equipo_id" required>
            <?php foreach ($equipos as $eq): ?>
            <option value="<?= (int) $eq['id'] ?>"><?= $e($eq['codigo'] . ' · ' . $eq['nombre']) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <?php endif ?>
    <label>Tipo
        <select name="tipo">
            <?php foreach (['preventiva', 'correctiva'] as $t): ?>
            <option <?= $actual['tipo'] === $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <label>Fecha <input type="date" name="fecha" value="<?= $e($actual['fecha']) ?>" required></label>
    <label>Hora de inicio <input type="time" name="hora_inicio" value="<?= $e($actual['hora_inicio']) ?>" required></label>
    <label>Hora de fin <input type="time" name="hora_fin" value="<?= $e($actual['hora_fin']) ?>" required></label>
    <label>Motivo (obligatorio si es correctiva) <input name="motivo" maxlength="255" value="<?= $e($actual['motivo']) ?>"></label>
    <label>Tareas (una por línea) <textarea name="tareas" rows="4" required><?= $e($actual['tareas']) ?></textarea></label>
    <label>Documento de referencia <input name="documento" maxlength="120" value="<?= $e($actual['documento']) ?>" required></label>
    <button>Enviar a revisión</button>
</form>
