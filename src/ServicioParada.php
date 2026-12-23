<?php
namespace App;

use App\Dominio\Cuenta;
use App\Dominio\Estado;
use App\Dominio\Intervalo;
use App\Dominio\Parada;
use App\Dominio\Rol;
use App\Excepciones\Conflicto;
use App\Excepciones\Invalido;
use App\Excepciones\NoEncontrado;
use App\Excepciones\Prohibido;
use DateTimeImmutable;

final class ServicioParada
{
    public function __construct(private Repositorio $repo, private Reloj $reloj)
    {
    }

    /** La sede de la cuenta se contrasta con la sede real del expediente guardada en MySQL. */
    public function validarAlcance(Cuenta $cuenta, ?Parada $parada, Rol ...$roles): Parada
    {
        if ($parada === null) {
            throw new NoEncontrado('El expediente no existe.');
        }
        if ($parada->sedeId !== $cuenta->sedeId || ($roles && !in_array($cuenta->rol, $roles, true))) {
            throw new Prohibido('No tienes permiso sobre este expediente.');
        }

        return $parada;
    }

    private function validarDecisor(Cuenta $cuenta, ?Parada $parada): Parada
    {
        $parada = $this->validarAlcance($cuenta, $parada, Rol::Planificador);
        if ($parada->autorId === $cuenta->id) {
            throw new Prohibido('No puedes decidir sobre una solicitud propia.');
        }

        return $parada;
    }

    private function validarEquipo(Cuenta $cuenta, int $equipoId): void
    {
        $equipo = $this->repo->equipo($equipoId);
        if ($equipo === null || (int) $equipo['sede_id'] !== $cuenta->sedeId) {
            throw new Prohibido('El equipo no pertenece a tu sede.');
        }
    }

    /**
     * RF02. Crea una solicitud ($paradaId = 0) o reenvía una devuelta.
     * @return string clave del comprobante
     */
    public function enviar(Cuenta $cuenta, int $paradaId, int $version, string $clave, array $entrada): string
    {
        $this->validarClave($clave);
        if ($cuenta->rol !== Rol::Tecnico) {
            throw new Prohibido('Solo el técnico prepara solicitudes.');
        }

        if ($paradaId > 0) {
            $equipoId = $this->validarAutor($cuenta, $this->repo->parada($paradaId))->equipoId;
        } else {
            $equipoId = (int) $this->texto($entrada, 'equipo_id');
            $this->validarEquipo($cuenta, $equipoId);
        }

        $datos = $this->validarCampos($entrada);
        $huella = $this->huella('enviar', $paradaId, [$version, $equipoId, $datos]);

        return $this->repo->transaccion(function () use ($cuenta, $paradaId, $version, $clave, $equipoId, $datos, $huella) {
            $this->repo->bloquearEquipo($equipoId);
            $cuenta = $this->releerCuenta($cuenta);
            $parada = null;
            if ($paradaId > 0) {
                $parada = $this->validarAutor($cuenta, $this->repo->bloquear($paradaId));
            } else {
                $this->validarEquipo($cuenta, $equipoId);
            }

            if ($this->esReintento($clave, $huella, $cuenta)) {
                return $clave;
            }

            $fecha = $this->reloj->ahora();
            if ($parada === null) {
                $nueva = 1;
                $id = $this->repo->crearParada($equipoId, $cuenta->sedeId, $cuenta->id, $datos, $fecha);
            } else {
                if ($parada->version !== $version) {
                    throw new Conflicto('Estás trabajando sobre una versión antigua.');
                }
                if ($parada->estado !== Estado::Devuelta) {
                    throw new Conflicto('Solo se puede reenviar una solicitud devuelta.');
                }
                $nueva = $parada->version + 1;
                $id = $parada->id;
                $this->repo->actualizarParada($id, $nueva, $datos);
            }

            $resultado = $this->repo->guardarVersion($id, $nueva, $cuenta->id, $datos, $fecha);
            $this->repo->registrarHistorial($id, $nueva, $cuenta->id, 'enviar', $datos['motivo'], $fecha);
            $this->repo->registrarConfirmacion($clave, $huella, $cuenta->id, 'enviar', $id, $nueva, $resultado, $fecha);

            return $clave;
        });
    }

    /** RF03. Programa la parada. @return string clave del comprobante */
    public function confirmar(Cuenta $cuenta, int $paradaId, int $version, string $clave, string $observacion): string
    {
        $this->validarClave($clave);
        $equipoId = $this->validarDecisor($cuenta, $this->repo->parada($paradaId))->equipoId;
        $observacion = $this->acotar($observacion, 255, 'observación');
        $huella = $this->huella('programar', $paradaId, [$version, $observacion]);

        return $this->repo->transaccion(function () use ($cuenta, $paradaId, $version, $clave, $equipoId, $observacion, $huella) {
            // Orden de bloqueo fijo: equipo, parada, órdenes.
            $this->repo->bloquearEquipo($equipoId);
            $parada = $this->repo->bloquear($paradaId);
            $cuenta = $this->releerCuenta($cuenta);
            $parada = $this->validarDecisor($cuenta, $parada);

            if ($this->esReintento($clave, $huella, $cuenta)) {
                return $clave;
            }
            $this->exigirRevision($parada, $version);

            $afectaciones = $this->resolverRama($parada);
            $fecha = $this->reloj->ahora();
            $nueva = $parada->version + 1;
            $movimiento = $this->repo->guardar([
                'paradaId' => $parada->id,
                'equipoId' => $parada->equipoId,
                'reservados' => $parada->intervalo->minutos(),
                'afectaciones' => $afectaciones,
                'observacion' => $observacion,
                'cuentaId' => $cuenta->id,
                'version' => $nueva,
                'fecha' => $fecha,
            ]);
            $this->repo->registrarHistorial($parada->id, $nueva, $cuenta->id, 'programar', $observacion, $fecha);
            $this->repo->registrarConfirmacion($clave, $huella, $cuenta->id, 'programar', $parada->id, $nueva, $movimiento, $fecha);

            return $clave;
        });
    }

    /** RF04. Devuelve para corrección. @return string clave del comprobante */
    public function devolver(Cuenta $cuenta, int $paradaId, int $version, string $clave, string $motivo): string
    {
        $this->validarClave($clave);
        $equipoId = $this->validarDecisor($cuenta, $this->repo->parada($paradaId))->equipoId;
        $motivo = $this->acotar($motivo, 255, 'motivo');
        if ($motivo === '') {
            throw new Invalido('Indica el motivo de la devolución.');
        }
        $huella = $this->huella('devolver', $paradaId, [$version, $motivo]);

        return $this->repo->transaccion(function () use ($cuenta, $paradaId, $version, $clave, $equipoId, $motivo, $huella) {
            $this->repo->bloquearEquipo($equipoId);
            $parada = $this->repo->bloquear($paradaId);
            $cuenta = $this->releerCuenta($cuenta);
            $parada = $this->validarDecisor($cuenta, $parada);

            if ($this->esReintento($clave, $huella, $cuenta)) {
                return $clave;
            }
            $this->exigirRevision($parada, $version);

            $fecha = $this->reloj->ahora();
            $this->repo->marcarDevuelta($parada->id);
            $resultado = $this->repo->registrarHistorial($parada->id, $parada->version, $cuenta->id, 'devolver', $motivo, $fecha);
            $this->repo->registrarConfirmacion($clave, $huella, $cuenta->id, 'devolver', $parada->id, $parada->version, $resultado, $fecha);

            return $clave;
        });
    }

    /**
     * Aplica las reglas con los datos vigentes.
     * Rama A (agenda libre) devuelve []. Rama B devuelve [ordenId => minutos].
     */
    private function resolverRama(Parada $parada): array
    {
        if ($error = $parada->intervalo->errorDeDuracion()) {
            throw new Conflicto($error);
        }
        if ($this->repo->hayCruceConParada($parada->equipoId, $parada->intervalo, $parada->id)) {
            throw new Conflicto('Se cruza con otra parada vigente del equipo.');
        }

        $ordenes = $this->repo->bloquearOrdenesCruzadas($parada->equipoId, $parada->intervalo);
        if ($ordenes === []) {
            return [];
        }
        if ($parada->tipo !== 'correctiva') {
            $codigos = implode(', ', array_column($ordenes, 'codigo'));
            throw new Conflicto("Una parada preventiva no puede cruzar producción (órdenes: $codigos).");
        }
        if (trim($parada->motivo) === '') {
            throw new Conflicto('Una parada correctiva que cruza producción necesita motivo.');
        }

        $afectaciones = [];
        foreach ($ordenes as $orden) {
            $afectaciones[$orden['id']] = $parada->intervalo->minutosDeCruce($orden['intervalo']);
        }

        return $afectaciones;
    }

    private function validarAutor(Cuenta $cuenta, ?Parada $parada): Parada
    {
        $parada = $this->validarAlcance($cuenta, $parada, Rol::Tecnico);
        if ($parada->autorId !== $cuenta->id) {
            throw new Prohibido('Solo el autor puede corregir la solicitud.');
        }

        return $parada;
    }

    private function exigirRevision(Parada $parada, int $version): void
    {
        if ($parada->version !== $version) {
            throw new Conflicto('Estás trabajando sobre una versión antigua.');
        }
        if ($parada->estado !== Estado::EnRevision) {
            throw new Conflicto('El expediente ya no está en revisión.');
        }
    }

    private function releerCuenta(Cuenta $cuenta): Cuenta
    {
        return $this->repo->cuenta($cuenta->id) ?? throw new Prohibido('La cuenta ya no existe.');
    }

    /** El contenido de la clave se comprueba antes que la versión. */
    private function esReintento(string $clave, string $huella, Cuenta $cuenta): bool
    {
        $previa = $this->repo->buscarClave($clave);
        if ($previa === null) {
            return false;
        }
        if ((int) $previa['cuenta_id'] !== $cuenta->id || !hash_equals($previa['huella'], $huella)) {
            throw new Conflicto('La clave de envío ya se usó con otro contenido.');
        }

        return true;
    }

    private function huella(string $accion, int $recurso, array $contenido): string
    {
        return hash('sha256', json_encode([$accion, $recurso, $contenido], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    private function validarClave(string $clave): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $clave)) {
            throw new Invalido('Clave de envío no válida.');
        }
    }

    private function texto(array $entrada, string $campo): string
    {
        $valor = $entrada[$campo] ?? '';

        return is_string($valor) ? trim($valor) : '';
    }

    private function acotar(string $valor, int $maximo, string $campo): string
    {
        $valor = trim($valor);
        if (!mb_check_encoding($valor, 'UTF-8') || mb_strlen($valor) > $maximo) {
            throw new Invalido("El campo $campo admite hasta $maximo caracteres.");
        }

        return $valor;
    }

    private function validarCampos(array $entrada): array
    {
        $tipo = $this->texto($entrada, 'tipo');
        if (!in_array($tipo, ['preventiva', 'correctiva'], true)) {
            throw new Invalido('Elige el tipo de parada.');
        }

        $fecha = $this->texto($entrada, 'fecha');
        $limites = [];
        foreach (['hora_inicio', 'hora_fin'] as $campo) {
            $texto = $fecha . ' ' . $this->texto($entrada, $campo);
            $valor = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $texto);
            if (!$valor || $valor->format('Y-m-d H:i') !== $texto) {
                throw new Invalido('La fecha u hora no es válida.');
            }
            $limites[] = $valor;
        }
        $intervalo = new Intervalo(...$limites);
        if ($error = $intervalo->errorDeDuracion()) {
            throw new Invalido($error);
        }

        $motivo = $this->acotar($this->texto($entrada, 'motivo'), 255, 'motivo');
        if ($tipo === 'correctiva' && $motivo === '') {
            throw new Invalido('Una parada correctiva necesita motivo.');
        }

        $tareas = array_values(array_filter(array_map('trim', explode("\n", $this->texto($entrada, 'tareas')))));
        if ($tareas === [] || count($tareas) > 20) {
            throw new Invalido('Escribe entre 1 y 20 tareas, una por línea.');
        }
        $tareas = array_map(fn (string $t) => $this->acotar($t, 200, 'tarea'), $tareas);

        $documento = $this->acotar($this->texto($entrada, 'documento'), 120, 'documento');
        if ($documento === '') {
            throw new Invalido('Indica el documento de referencia.');
        }

        return [
            'tipo' => $tipo,
            'inicio' => $intervalo->inicio->format('Y-m-d H:i:s'),
            'fin' => $intervalo->fin->format('Y-m-d H:i:s'),
            'motivo' => $motivo,
            'tareas' => $tareas,
            'documento' => $documento,
        ];
    }
}
