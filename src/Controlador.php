<?php
namespace App;

use App\Dominio\Cuenta;
use App\Dominio\Estado;
use App\Dominio\Rol;
use App\Excepciones\Invalido;
use App\Excepciones\NoEncontrado;
use App\Excepciones\Prohibido;
use App\Reporte\ReporteCSV;
use App\Reporte\ReporteHTML;
use DateTimeImmutable;

final class Controlador
{
    /** Ruta => [método HTTP permitido => acción] */
    private const RUTAS = [
        '/' => ['GET' => 'lista'],
        '/login' => ['GET' => 'formularioLogin', 'POST' => 'login'],
        '/salir' => ['POST' => 'salir'],
        '/parada' => ['GET' => 'ver'],
        '/parada/nueva' => ['GET' => 'nueva'],
        '/parada/enviar' => ['POST' => 'enviar'],
        '/parada/confirmar' => ['POST' => 'confirmar'],
        '/parada/devolver' => ['POST' => 'devolver'],
        '/resultado' => ['GET' => 'verResultado'],
        '/resumen' => ['GET' => 'resumen'],
        '/resumen.csv' => ['GET' => 'csv'],
    ];

    private ?Cuenta $cuenta = null;

    public function __construct(
        private RepositorioPDO $repo,
        private ServicioParada $servicio,
        private Reloj $reloj,
    ) {
    }

    public function atender(string $metodo, string $ruta): void
    {
        if (!isset(self::RUTAS[$ruta])) {
            throw new NoEncontrado('Página no encontrada.');
        }
        $accion = self::RUTAS[$ruta][$metodo] ?? null;
        if ($accion === null) {
            http_response_code(405);
            header('Allow: ' . implode(', ', array_keys(self::RUTAS[$ruta])));
            return;
        }
        if ($metodo === 'POST' && !hash_equals($_SESSION['csrf'], $this->post('csrf'))) {
            throw new Prohibido('El formulario caducó. Vuelve a cargar la página.');
        }
        if (isset($_SESSION['cuenta_id'])) {
            $this->cuenta = $this->repo->cuenta((int) $_SESSION['cuenta_id']);
        }
        if ($ruta !== '/login' && $this->cuenta === null) {
            $this->redirigir('/login');
            return;
        }
        $this->$accion();
    }

    private function formularioLogin(string $error = ''): void
    {
        $this->vista('login', ['error' => $error]);
    }

    private function login(): void
    {
        $fila = $this->repo->cuentaPorUsuario($this->post('usuario'));
        if (!$fila || !password_verify($this->post('password'), $fila['clave_hash'])) {
            http_response_code(401);
            $this->formularioLogin('Usuario o contraseña incorrectos.');
            return;
        }
        session_regenerate_id(true);
        $_SESSION = ['cuenta_id' => (int) $fila['id'], 'csrf' => bin2hex(random_bytes(32))];
        $this->redirigir('/');
    }

    private function salir(): void
    {
        $_SESSION = [];
        session_destroy();
        $this->redirigir('/login');
    }

    private function lista(): void
    {
        $this->vista('lista', ['paradas' => $this->repo->listarParadas($this->cuenta->sedeId)]);
    }

    /** RF01 */
    private function ver(): void
    {
        $parada = $this->servicio->validarAlcance($this->cuenta, $this->repo->parada((int) $this->get('id')));
        $esPlanificador = $this->cuenta->rol === Rol::Planificador && $parada->autorId !== $this->cuenta->id;
        $this->vista('expediente', $this->repo->expediente($parada->id) + [
            'puedeDecidir' => $esPlanificador && $parada->estado === Estado::EnRevision,
            'puedeCorregir' => $this->cuenta->rol === Rol::Tecnico && $parada->autorId === $this->cuenta->id
                && $parada->estado === Estado::Devuelta,
        ]);
    }

    private function nueva(): void
    {
        if ($this->cuenta->rol !== Rol::Tecnico) {
            throw new Prohibido('Solo el técnico prepara solicitudes.');
        }
        $this->vista('formulario', [
            'equipos' => $this->repo->equiposDeSede($this->cuenta->sedeId),
            'hoy' => $this->reloj->hoy(),
        ]);
    }

    private function enviar(): void
    {
        $clave = $this->servicio->enviar(
            $this->cuenta,
            (int) $this->post('parada_id'),
            (int) $this->post('version'),
            $this->post('clave'),
            $_POST,
        );
        $this->redirigir('/resultado?clave=' . $clave);
    }

    private function confirmar(): void
    {
        $clave = $this->servicio->confirmar(
            $this->cuenta,
            (int) $this->post('parada_id'),
            (int) $this->post('version'),
            $this->post('clave'),
            $this->post('observacion'),
        );
        $this->redirigir('/resultado?clave=' . $clave);
    }

    private function devolver(): void
    {
        $clave = $this->servicio->devolver(
            $this->cuenta,
            (int) $this->post('parada_id'),
            (int) $this->post('version'),
            $this->post('clave'),
            $this->post('motivo'),
        );
        $this->redirigir('/resultado?clave=' . $clave);
    }

    /** Comprobante de una operación. Un reintento vuelve a esta misma dirección. */
    private function verResultado(): void
    {
        $confirmacion = $this->repo->buscarClave($this->get('clave'));
        if ($confirmacion === null) {
            throw new NoEncontrado('No existe ese comprobante.');
        }
        $this->servicio->validarAlcance($this->cuenta, $this->repo->parada((int) $confirmacion['parada_id']));
        $this->vista('resultado', ['c' => $confirmacion] + $this->repo->expediente((int) $confirmacion['parada_id']));
    }

    /** RF05: pantalla y CSV comparten este filtro. */
    private function filtros(): array
    {
        if ($this->cuenta->rol !== Rol::Auditoria) {
            throw new Prohibido('El resumen es para Auditoría.');
        }
        // La sede sale de la sesión. Pedir otra sede se rechaza.
        if (isset($_GET['sede']) && $this->get('sede') !== (string) $this->cuenta->sedeId) {
            throw new Prohibido('Solo puedes consultar tu sede.');
        }
        $desde = $this->get('desde') ?: $this->reloj->hoy();
        $hasta = $this->get('hasta') ?: $desde;
        foreach ([$desde, $hasta] as $fecha) {
            $valor = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
            if (!$valor || $valor->format('Y-m-d') !== $fecha) {
                throw new Invalido('Fecha no válida.');
            }
        }
        if ($desde > $hasta) {
            throw new Invalido('La fecha inicial no puede ser posterior a la final.');
        }

        return [$this->cuenta->sedeId, $desde, $hasta];
    }

    private function resumen(): void
    {
        [$sede, $desde, $hasta] = $this->filtros();
        $reporte = new ReporteHTML($this->repo);
        $this->vista('resumen', [
            'desde' => $desde,
            'hasta' => $hasta,
            'tabla' => $reporte->renderizar($reporte->filtrar($sede, $desde, $hasta)),
        ]);
    }

    private function csv(): void
    {
        [$sede, $desde, $hasta] = $this->filtros();
        $reporte = new ReporteCSV($this->repo);
        $contenido = $reporte->renderizar($reporte->filtrar($sede, $desde, $hasta));
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"resumen_{$desde}_{$hasta}.csv\"");
        echo $contenido;
    }

    public function vista(string $nombre, array $datos = []): void
    {
        $cuenta = $this->cuenta;
        $sedeNombre = $cuenta ? $this->repo->sede($cuenta->sedeId) : '';
        $csrf = $_SESSION['csrf'] ?? '';
        $e = fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        // Una clave nueva por cada formulario mostrado.
        $nuevaClave = fn (): string => bin2hex(random_bytes(16));
        extract($datos, EXTR_SKIP);
        ob_start();
        require __DIR__ . "/../vistas/$nombre.php";
        $contenido = ob_get_clean();
        require __DIR__ . '/../vistas/plantilla.php';
    }

    private function post(string $campo): string
    {
        return is_string($_POST[$campo] ?? null) ? $_POST[$campo] : '';
    }

    private function get(string $campo): string
    {
        return is_string($_GET[$campo] ?? null) ? $_GET[$campo] : '';
    }

    private function redirigir(string $destino): void
    {
        header('Location: ' . $destino, true, 303);
    }
}
