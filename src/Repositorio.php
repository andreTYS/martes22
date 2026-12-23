<?php
namespace App;

use App\Dominio\Cuenta;
use App\Dominio\Intervalo;
use App\Dominio\Parada;

interface Repositorio
{
    public function transaccion(callable $operacion): mixed;

    public function cuenta(int $id): ?Cuenta;
    public function parada(int $id): ?Parada;
    public function equipo(int $id): ?array;

    public function bloquearEquipo(int $equipoId): void;
    public function bloquear(int $paradaId): ?Parada;
    public function buscarClave(string $clave): ?array;

    public function hayCruceConParada(int $equipoId, Intervalo $intervalo, int $exceptoId): bool;
    /** @return list<array{id:int,codigo:string,intervalo:Intervalo}> */
    public function bloquearOrdenesCruzadas(int $equipoId, Intervalo $intervalo): array;

    public function crearParada(int $equipoId, int $sedeId, int $autorId, array $datos, string $fecha): int;
    public function actualizarParada(int $id, int $version, array $datos): void;
    public function guardarVersion(int $paradaId, int $version, int $autorId, array $datos, string $fecha): int;
    /** Reserva la máquina, registra afectaciones y deja la parada programada. Devuelve el id del movimiento. */
    public function guardar(array $resultado): int;
    public function marcarDevuelta(int $paradaId): void;
    public function registrarHistorial(int $paradaId, int $version, int $cuentaId, string $accion, string $motivo, string $fecha): int;
    public function registrarConfirmacion(string $clave, string $huella, int $cuentaId, string $accion, int $paradaId, int $version, int $resultadoId, string $fecha): void;
}
