<?php
namespace App\Reporte;

final class ReporteHTML extends Reporte
{
    public function renderizar(array $filas): string
    {
        $totales = $this->totales($filas);
        ob_start();
        require __DIR__ . '/../../vistas/tabla_resumen.php';

        return ob_get_clean();
    }
}
