<?php
namespace App\Dominio;

use DateTimeImmutable;

final class Parada
{
    public function __construct(
        public readonly int $id,
        public readonly int $equipoId,
        public readonly int $sedeId,
        public readonly int $autorId,
        public readonly int $version,
        public readonly Estado $estado,
        public readonly string $tipo,
        public readonly Intervalo $intervalo,
        public readonly string $motivo,
    ) {
    }

    public static function desdeFila(array $f): self
    {
        return new self(
            (int) $f['id'],
            (int) $f['equipo_id'],
            (int) $f['sede_id'],
            (int) $f['autor_id'],
            (int) $f['version'],
            Estado::from($f['estado']),
            $f['tipo'],
            new Intervalo(new DateTimeImmutable($f['inicio']), new DateTimeImmutable($f['fin'])),
            $f['motivo'],
        );
    }
}
