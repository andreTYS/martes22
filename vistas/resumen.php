<section>
    <h1>Órdenes afectadas y minutos por equipo</h1>
    <form method="get" action="/resumen">
        <label>Desde <input type="date" name="desde" value="<?= $e($desde) ?>"></label>
        <label>Hasta <input type="date" name="hasta" value="<?= $e($hasta) ?>"></label>
        <button>Filtrar</button>
    </form>
    <p><a href="/resumen.csv?desde=<?= $e($desde) ?>&amp;hasta=<?= $e($hasta) ?>">Exportar CSV</a></p>
    <?= $tabla ?>
</section>
