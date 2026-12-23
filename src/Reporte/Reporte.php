<?php
namespace App\Reporte;

use App\RepositorioPDO;

/** Una sola consulta y un solo cálculo de totales para las dos salidas. */
abstract class Reporte
{
    public function __construct(private RepositorioPDO $repo)
    {
    }

    public function filtrar(int $sedeId, string $desde, string $hasta): array
    {
        return $this->repo->resumen($sedeId, $desde, $hasta);
    }

    public function totales(array $filas): array
    {
        return [
            'paradas' => (int) array_sum(array_column($filas, 'paradas')),
            'ordenes_afectadas' => (int) array_sum(array_column($filas, 'ordenes_afectadas')),
            'minutos' => (int) array_sum(array_column($filas, 'minutos')),
        ];
    }

    abstract public function renderizar(array $filas): string;
}
