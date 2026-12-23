<?php
namespace App\Dominio;

use DateTimeImmutable;

/** Intervalo semiabierto [inicio, fin): el fin de uno puede coincidir con el inicio de otro. */
final class Intervalo
{
    public function __construct(
        public readonly DateTimeImmutable $inicio,
        public readonly DateTimeImmutable $fin,
    ) {
    }

    public function minutos(): int
    {
        return intdiv($this->fin->getTimestamp() - $this->inicio->getTimestamp(), 60);
    }

    /** Usa el inicio más tardío y el fin más temprano. */
    public function minutosDeCruce(self $otro): int
    {
        $inicio = max($this->inicio->getTimestamp(), $otro->inicio->getTimestamp());
        $fin = min($this->fin->getTimestamp(), $otro->fin->getTimestamp());

        return max(0, intdiv($fin - $inicio, 60));
    }

    public function errorDeDuracion(): ?string
    {
        if ($this->inicio->format('Y-m-d') !== $this->fin->format('Y-m-d')) {
            return 'La parada debe empezar y terminar el mismo día.';
        }
        $segundos = $this->fin->getTimestamp() - $this->inicio->getTimestamp();
        if ($segundos < 15 * 60 || $segundos > 180 * 60) {
            return 'La parada debe durar entre 15 y 180 minutos.';
        }

        return null;
    }
}
