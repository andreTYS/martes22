<section>
    <h1>Nueva solicitud de parada</h1>
    <?php
    $actual = ['parada_id' => 0, 'version' => 0, 'tipo' => 'preventiva', 'fecha' => $hoy, 'hora_inicio' => '', 'hora_fin' => '', 'motivo' => '', 'tareas' => '', 'documento' => ''];
    require __DIR__ . '/campos.php';
    ?>
</section>
