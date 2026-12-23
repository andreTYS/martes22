<?php
namespace App\Reporte;

final class ReporteCSV extends Reporte
{
    public function renderizar(array $filas): string
    {
        $t = $this->totales($filas);
        $salida = fopen('php://temp', 'w+');
        fputcsv($salida, ['equipo', 'nombre', 'paradas', 'ordenes_afectadas', 'minutos'], ',', '"', '');
        foreach ($filas as $f) {
            fputcsv($salida, [
                $this->celda($f['equipo']), $this->celda($f['nombre']),
                $f['paradas'], $f['ordenes_afectadas'], $f['minutos'],
            ], ',', '"', '');
        }
        fputcsv($salida, ['TOTAL', '', $t['paradas'], $t['ordenes_afectadas'], $t['minutos']], ',', '"', '');
        rewind($salida);

        return stream_get_contents($salida);
    }

    /** Evita que una hoja de cálculo interprete el texto como fórmula. */
    private function celda(string $valor): string
    {
        return preg_match('/^[=+\-@\t\r]/', $valor) ? "'" . $valor : $valor;
    }
}
