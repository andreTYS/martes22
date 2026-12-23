<?php
namespace App\Dominio;

final class Cuenta
{
    public function __construct(
        public readonly int $id,
        public readonly string $nombre,
        public readonly Rol $rol,
        public readonly int $sedeId,
    ) {
    }

    public static function desdeFila(array $f): self
    {
        return new self((int) $f['id'], $f['nombre'], Rol::from($f['rol']), (int) $f['sede_id']);
    }
}
