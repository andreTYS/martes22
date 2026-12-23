<?php
namespace App;

use App\Dominio\Cuenta;
use App\Dominio\Intervalo;
use App\Dominio\Parada;
use DateTimeImmutable;
use PDO;
use PDOException;
use PDOStatement;
use Throwable;

final class RepositorioPDO implements Repositorio
{
    private const FECHA = 'Y-m-d H:i:s';

    public function __construct(private PDO $conexion)
    {
    }

    public static function conectar(array $config): PDO
    {
        return new PDO($config['dsn'], $config['usuario'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    private function consulta(string $sql, array $parametros = []): PDOStatement
    {
        $st = $this->conexion->prepare($sql);
        $st->execute($parametros);

        return $st;
    }

    private function fila(string $sql, array $parametros = []): ?array
    {
        return $this->consulta($sql, $parametros)->fetch() ?: null;
    }

    private function filas(string $sql, array $parametros = []): array
    {
        return $this->consulta($sql, $parametros)->fetchAll();
    }

    /**
     * Una transacción por operación. Se repite una sola vez ante un interbloqueo
     * o si otra conexión registró primero la misma clave.
     */
    public function transaccion(callable $operacion): mixed
    {
        for ($intento = 1; ; $intento++) {
            $this->conexion->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $this->conexion->beginTransaction();
            try {
                $resultado = $operacion();
                $this->conexion->commit();

                return $resultado;
            } catch (Throwable $e) {
                if ($this->conexion->inTransaction()) {
                    $this->conexion->rollBack();
                }
                $codigo = $e instanceof PDOException ? ($e->errorInfo[1] ?? 0) : 0;
                if ($intento === 1 && ($codigo === 1062 || $codigo === 1213)) {
                    continue;
                }
                throw $e;
            }
        }
    }

    public function cuenta(int $id): ?Cuenta
    {
        $f = $this->fila('SELECT id, nombre, rol, sede_id FROM cuentas WHERE id = ?', [$id]);

        return $f ? Cuenta::desdeFila($f) : null;
    }

    public function cuentaPorUsuario(string $usuario): ?array
    {
        return $this->fila('SELECT id, clave_hash FROM cuentas WHERE usuario = ?', [$usuario]);
    }

    public function parada(int $id): ?Parada
    {
        $f = $this->fila('SELECT * FROM paradas WHERE id = ?', [$id]);

        return $f ? Parada::desdeFila($f) : null;
    }

    public function equipo(int $id): ?array
    {
        return $this->fila('SELECT * FROM equipos WHERE id = ?', [$id]);
    }

    public function bloquearEquipo(int $equipoId): void
    {
        // Fila compartida: serializa todas las operaciones sobre la misma máquina.
        $this->fila('SELECT id FROM equipos WHERE id = ? FOR UPDATE', [$equipoId]);
    }

    public function bloquear(int $paradaId): ?Parada
    {
        $f = $this->fila('SELECT * FROM paradas WHERE id = ? FOR UPDATE', [$paradaId]);

        return $f ? Parada::desdeFila($f) : null;
    }

    public function buscarClave(string $clave): ?array
    {
        return $this->fila('SELECT * FROM confirmaciones WHERE clave = ?', [$clave]);
    }

    public function hayCruceConParada(int $equipoId, Intervalo $intervalo, int $exceptoId): bool
    {
        return (bool) $this->fila(
            "SELECT id FROM paradas
              WHERE equipo_id = ? AND estado = 'programada' AND id <> ? AND inicio < ? AND fin > ?
              LIMIT 1 FOR UPDATE",
            [$equipoId, $exceptoId, $intervalo->fin->format(self::FECHA), $intervalo->inicio->format(self::FECHA)],
        );
    }

    public function bloquearOrdenesCruzadas(int $equipoId, Intervalo $intervalo): array
    {
        $filas = $this->filas(
            'SELECT id, codigo, inicio, fin FROM ordenes_trabajo
              WHERE equipo_id = ? AND inicio < ? AND fin > ?
              ORDER BY inicio FOR UPDATE',
            [$equipoId, $intervalo->fin->format(self::FECHA), $intervalo->inicio->format(self::FECHA)],
        );

        return array_map(fn (array $f) => [
            'id' => (int) $f['id'],
            'codigo' => $f['codigo'],
            'intervalo' => new Intervalo(new DateTimeImmutable($f['inicio']), new DateTimeImmutable($f['fin'])),
        ], $filas);
    }

    public function crearParada(int $equipoId, int $sedeId, int $autorId, array $datos, string $fecha): int
    {
        $this->consulta(
            "INSERT INTO paradas (equipo_id, sede_id, autor_id, version, estado, tipo, inicio, fin, motivo, creado_en)
             VALUES (?, ?, ?, 1, 'en_revision', ?, ?, ?, ?, ?)",
            [$equipoId, $sedeId, $autorId, $datos['tipo'], $datos['inicio'], $datos['fin'], $datos['motivo'], $fecha],
        );

        return (int) $this->conexion->lastInsertId();
    }

    public function actualizarParada(int $id, int $version, array $datos): void
    {
        $this->consulta(
            "UPDATE paradas SET version = ?, estado = 'en_revision', tipo = ?, inicio = ?, fin = ?, motivo = ? WHERE id = ?",
            [$version, $datos['tipo'], $datos['inicio'], $datos['fin'], $datos['motivo'], $id],
        );
    }

    public function guardarVersion(int $paradaId, int $version, int $autorId, array $datos, string $fecha): int
    {
        $this->consulta(
            'INSERT INTO parada_versiones (parada_id, version, tipo, inicio, fin, motivo, autor_id, creado_en)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$paradaId, $version, $datos['tipo'], $datos['inicio'], $datos['fin'], $datos['motivo'], $autorId, $fecha],
        );
        $id = (int) $this->conexion->lastInsertId();
        foreach ($datos['tareas'] as $i => $tarea) {
            $this->consulta('INSERT INTO version_tareas (version_id, linea, descripcion) VALUES (?, ?, ?)', [$id, $i + 1, $tarea]);
        }
        $this->consulta('INSERT INTO version_documentos (version_id, referencia) VALUES (?, ?)', [$id, $datos['documento']]);

        return $id;
    }

    public function guardar(array $r): int
    {
        $this->consulta(
            'INSERT INTO movimientos_control (parada_id, equipo_id, minutos_reservados, minutos_perdidos, observacion, cuenta_id, fecha)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$r['paradaId'], $r['equipoId'], $r['reservados'], array_sum($r['afectaciones']), $r['observacion'], $r['cuentaId'], $r['fecha']],
        );
        $movimiento = (int) $this->conexion->lastInsertId();
        foreach ($r['afectaciones'] as $ordenId => $minutos) {
            $this->consulta('INSERT INTO afectaciones (parada_id, orden_id, minutos) VALUES (?, ?, ?)', [$r['paradaId'], $ordenId, $minutos]);
            $this->consulta("UPDATE ordenes_trabajo SET estado = 'por_reprogramar' WHERE id = ?", [$ordenId]);
        }
        $this->consulta("UPDATE paradas SET estado = 'programada', version = ? WHERE id = ?", [$r['version'], $r['paradaId']]);

        return $movimiento;
    }

    public function marcarDevuelta(int $paradaId): void
    {
        $this->consulta("UPDATE paradas SET estado = 'devuelta' WHERE id = ?", [$paradaId]);
    }

    public function registrarHistorial(int $paradaId, int $version, int $cuentaId, string $accion, string $motivo, string $fecha): int
    {
        $this->consulta(
            'INSERT INTO historial (parada_id, version, cuenta_id, accion, motivo, fecha) VALUES (?, ?, ?, ?, ?, ?)',
            [$paradaId, $version, $cuentaId, $accion, $motivo, $fecha],
        );

        return (int) $this->conexion->lastInsertId();
    }

    public function registrarConfirmacion(string $clave, string $huella, int $cuentaId, string $accion, int $paradaId, int $version, int $resultadoId, string $fecha): void
    {
        $this->consulta(
            'INSERT INTO confirmaciones (clave, huella, cuenta_id, accion, parada_id, version, resultado_id, fecha)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$clave, $huella, $cuentaId, $accion, $paradaId, $version, $resultadoId, $fecha],
        );
    }

    /* ---------- Consultas de pantalla: siempre filtradas por sede ---------- */

    public function sede(int $id): string
    {
        return (string) $this->consulta('SELECT nombre FROM sedes WHERE id = ?', [$id])->fetchColumn();
    }

    public function listarParadas(int $sedeId): array
    {
        return $this->filas(
            'SELECT p.*, e.codigo AS equipo FROM paradas p JOIN equipos e ON e.id = p.equipo_id
              WHERE p.sede_id = ? ORDER BY p.inicio, p.id',
            [$sedeId],
        );
    }

    public function equiposDeSede(int $sedeId): array
    {
        return $this->filas('SELECT * FROM equipos WHERE sede_id = ? ORDER BY codigo', [$sedeId]);
    }

    /** Datos de origen, versiones, afectaciones e historial de un expediente ya autorizado. */
    public function expediente(int $paradaId): array
    {
        $cabecera = $this->fila(
            'SELECT p.*, e.codigo AS equipo, e.nombre AS equipo_nombre, s.nombre AS sede, c.nombre AS autor
               FROM paradas p
               JOIN equipos e ON e.id = p.equipo_id
               JOIN sedes s ON s.id = p.sede_id
               JOIN cuentas c ON c.id = p.autor_id
              WHERE p.id = ?',
            [$paradaId],
        );
        $versiones = $this->filas('SELECT * FROM parada_versiones WHERE parada_id = ? ORDER BY version DESC', [$paradaId]);
        foreach ($versiones as &$v) {
            $v['tareas'] = array_column($this->filas('SELECT descripcion FROM version_tareas WHERE version_id = ? ORDER BY linea', [$v['id']]), 'descripcion');
            $v['documentos'] = array_column($this->filas('SELECT referencia FROM version_documentos WHERE version_id = ? ORDER BY id', [$v['id']]), 'referencia');
        }
        unset($v);

        return [
            'cabecera' => $cabecera,
            'versiones' => $versiones,
            'ordenes' => $this->filas(
                'SELECT * FROM ordenes_trabajo WHERE equipo_id = ? AND DATE(inicio) = DATE(?) ORDER BY inicio',
                [$cabecera['equipo_id'], $cabecera['inicio']],
            ),
            'afectaciones' => $this->filas(
                'SELECT o.codigo, a.minutos FROM afectaciones a JOIN ordenes_trabajo o ON o.id = a.orden_id
                  WHERE a.parada_id = ? ORDER BY o.inicio',
                [$paradaId],
            ),
            'movimiento' => $this->fila('SELECT * FROM movimientos_control WHERE parada_id = ?', [$paradaId]),
            'historial' => $this->filas(
                'SELECT h.*, c.nombre AS cuenta FROM historial h JOIN cuentas c ON c.id = h.cuenta_id
                  WHERE h.parada_id = ? ORDER BY h.id',
                [$paradaId],
            ),
        ];
    }

    public function resumen(int $sedeId, string $desde, string $hasta): array
    {
        $st = $this->consulta('CALL sp_resumen(?, ?, ?)', [$sedeId, $desde, $hasta]);
        $filas = $st->fetchAll();
        $st->closeCursor();

        return $filas;
    }
}
