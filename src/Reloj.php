<?php
namespace App;

use DateTimeImmutable;

/** Permite fijar la hora en las pruebas. */
final class Reloj
{
    public function __construct(private ?string $fijo = null)
    {
    }

    public function ahora(): string
    {
        return (new DateTimeImmutable($this->fijo ?? 'now'))->format('Y-m-d H:i:s');
    }

    public function hoy(): string
    {
        return substr($this->ahora(), 0, 10);
    }
}
