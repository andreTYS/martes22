<?php
/**
 * Pruebas P01-P08 por HTTP contra MySQL. Genera evidencias.md.
 *
 * Requisitos: haber ejecutado sql/00_usuarios.sql y composer install.
 * Uso:  MYSQL="mysql -uroot -pTU_CLAVE" php pruebas/ejecutar.php
 * Solo usa la base mantenimiento_pruebas.
 */
$raiz = dirname(__DIR__);
const BASE = 'mantenimiento_pruebas';
$mysql = getenv('MYSQL') ?: 'mysql -uroot';
$puerto = (int) (getenv('PUERTO') ?: 8765);
$url = "http://127.0.0.1:$puerto";

/* ---------- Servidor de prueba ---------- */
$config = require "$raiz/config/ejemplo.php";
$config['dsn'] = 'mysql:host=localhost;dbname=' . BASE . ';charset=utf8mb4';
$config['reloj'] = '2026-12-22 07:30:00';
$archivo = tempnam(sys_get_temp_dir(), 'cfg') . '.php';
file_put_contents($archivo, '<?php return ' . var_export($config, true) . ';');

$servidor = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:$puerto", '-t', "$raiz/public", "$raiz/public/index.php"],
    [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
    $tubos,
    $raiz,
    getenv() + ['APP_CONFIG' => $archivo, 'PHP_CLI_SERVER_WORKERS' => '4'],
);
register_shutdown_function(function () use ($servidor, $archivo) {
    proc_terminate($servidor);
    @unlink($archivo);
});
usleep(700000);

/* ---------- Utilidades ---------- */
function restaurar(string $escenario): void
{
    global $raiz, $mysql;
    exec('MYSQL=' . escapeshellarg($mysql) . " bash $raiz/sql/restaurar.sh $escenario " . BASE . ' 2>&1', $salida, $codigo);
    $codigo === 0 || exit("No se pudo restaurar:\n" . implode("\n", $salida) . "\n");
}

function admin(string $sql): void
{
    global $mysql;
    exec("$mysql " . BASE . ' -e ' . escapeshellarg($sql) . ' 2>&1', $salida, $codigo);
    $codigo === 0 || exit(implode("\n", $salida) . "\n");
}

function sql(string $consulta): string
{
    global $config;
    $l = $config['lector'];
    $db = new mysqli($l['host'], $l['usuario'], $l['password'], BASE);
    $db->set_charset('utf8mb4');
    $filas = array_map(fn ($f) => implode(' ', $f), $db->query($consulta)->fetch_all());

    return implode('; ', $filas);
}

function peticion(array &$cliente, string $ruta, ?array $post = null): CurlHandle
{
    global $url;
    $c = curl_init($url . $ruta);
    curl_setopt_array($c, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIE => $cliente['cookie'] ?? '',
        CURLOPT_TIMEOUT => 30,
    ]);
    if ($post !== null) {
        curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($post + ['csrf' => $cliente['csrf'] ?? '']));
    }

    return $c;
}

function leer(array &$cliente, CurlHandle $c, string $crudo): array
{
    $corte = curl_getinfo($c, CURLINFO_HEADER_SIZE);
    $cabeceras = substr($crudo, 0, $corte);
    $cuerpo = substr($crudo, $corte);
    if (preg_match('/^Set-Cookie: (PHPSESSID=[^;]+)/mi', $cabeceras, $m)) {
        $cliente['cookie'] = $m[1];
    }
    if (preg_match('/name="csrf" value="([a-f0-9]+)"/', $cuerpo, $m)) {
        $cliente['csrf'] = $m[1];
    }
    preg_match('/^Location: (\S+)/mi', $cabeceras, $l);

    return ['codigo' => curl_getinfo($c, CURLINFO_RESPONSE_CODE), 'cuerpo' => $cuerpo, 'destino' => $l[1] ?? ''];
}

function http(array &$cliente, string $ruta, ?array $post = null): array
{
    $c = peticion($cliente, $ruta, $post);

    return leer($cliente, $c, (string) curl_exec($c));
}

function entrar(string $usuario): array
{
    $cliente = [];
    http($cliente, '/login');
    http($cliente, '/login', ['usuario' => $usuario, 'password' => 'Taller2026'])['codigo'] === 303 || exit("Login falló: $usuario\n");
    http($cliente, '/'); // toma el token CSRF de la sesión nueva

    return $cliente;
}

function confirmacion(string $clave, int $parada = 10, int $version = 1, string $observacion = ''): array
{
    return ['parada_id' => $parada, 'version' => $version, 'clave' => $clave, 'observacion' => $observacion];
}

function clave(string $letra): string
{
    return str_repeat($letra, 32);
}

const SQL_ESTADO = "SELECT CONCAT('parada=', estado, ' v', version) FROM paradas WHERE id=10";
const SQL_ORDENES = "SELECT CONCAT(codigo, '=', estado) FROM ordenes_trabajo WHERE equipo_id=1 ORDER BY codigo";
const SQL_AFECT = "SELECT CONCAT(o.codigo, ':', a.minutos) FROM afectaciones a JOIN ordenes_trabajo o ON o.id=a.orden_id ORDER BY o.codigo";
const SQL_CONTEO = "SELECT CONCAT('movimientos=', (SELECT COUNT(*) FROM movimientos_control), ' afectaciones=', (SELECT COUNT(*) FROM afectaciones), ' claves=', (SELECT COUNT(*) FROM confirmaciones))";

$casos = [];
$actual = null;
function caso(string $id, string $titulo, string $cuenta, string $datos, string $pasos): void
{
    global $casos, $actual;
    $casos[$id] = compact('titulo', 'cuenta', 'datos', 'pasos') + ['filas' => [], 'consultas' => []];
    $actual = $id;
}
function esperar(string $que, mixed $esperado, mixed $real): void
{
    global $casos, $actual;
    $casos[$actual]['filas'][] = [$que, (string) $esperado, (string) $real, (string) $esperado === (string) $real];
}
function esperarSql(string $que, string $esperado, string $consulta): void
{
    global $casos, $actual;
    $casos[$actual]['consultas'][] = $consulta;
    esperar($que, $esperado, sql($consulta));
}

/* ---------- P01 ---------- */
restaurar('correctiva_0910');
caso('P01', 'Correctiva que cruza producción', 'plan_centro', 'Expediente 10, correctiva 09:10-10:00', 'Iniciar sesión, abrir /parada?id=10 y pulsar "Programar parada".');
$plan = entrar('plan_centro');
$r = http($plan, '/parada/confirmar', confirmacion(clave('a')));
esperar('HTTP', 303, $r['codigo']);
esperarSql('Reserva y minutos perdidos', '50 50', 'SELECT minutos_reservados, minutos_perdidos FROM movimientos_control WHERE parada_id=10');
esperarSql('Minutos por orden', 'A:20; B:30', SQL_AFECT);
esperarSql('Estado de órdenes', 'A=por_reprogramar; B=por_reprogramar', SQL_ORDENES);
esperarSql('Expediente', 'parada=programada v2', SQL_ESTADO);
esperarSql('No cambia otros equipos', 'programada', 'SELECT estado FROM ordenes_trabajo WHERE equipo_id=2');
$aud = entrar('aud_centro');
$resumenP01 = http($aud, '/resumen?desde=2026-12-22&hasta=2026-12-22')['cuerpo'];
$csvP01 = http($aud, '/resumen.csv?desde=2026-12-22&hasta=2026-12-22')['cuerpo'];
esperar('Total en CSV', 'TOTAL,,2,2,50', trim((string) strrchr(trim($csvP01), "\n")));
esperar('Total en pantalla', 1, preg_match('~TOTAL</th><th>2</th><th>2</th><th>50</th>~', $resumenP01));

/* ---------- P07 (continúa P01) ---------- */
caso('P07', 'Reintento con la misma clave', 'plan_centro', 'Continuación de P01', 'Repetir el mismo POST; luego repetirlo cambiando la observación con la misma clave.');
$antes = sql(SQL_CONTEO);
$r2 = http($plan, '/parada/confirmar', confirmacion(clave('a')));
esperar('Reintento: HTTP', 303, $r2['codigo']);
esperar('Reintento: mismo comprobante', $r['destino'], $r2['destino']);
$r3 = http($plan, '/parada/confirmar', confirmacion(clave('a'), 10, 1, 'contenido cambiado'));
esperar('Clave con otro contenido: HTTP', 409, $r3['codigo']);
esperarSql('Sin otro movimiento', $antes, SQL_CONTEO);

/* ---------- P05 (continúa P01) ---------- */
caso('P05', 'Acceso desde la otra sede', 'plan_sur y aud_sur', 'Expediente 10 de Centro', 'Abrir el detalle, hacer POST directo con su propio token CSRF y pedir el CSV.');
$sur = entrar('plan_sur');
$audSur = entrar('aud_sur');
$antes = sql(SQL_CONTEO);
esperar('GET /parada?id=10', 403, http($sur, '/parada?id=10')['codigo']);
esperar('POST directo de confirmar', 403, http($sur, '/parada/confirmar', confirmacion(clave('b')))['codigo']);
esperar('POST directo de devolver', 403, http($sur, '/parada/devolver', confirmacion(clave('b')) + ['motivo' => 'x'])['codigo']);
esperar('Comprobante de Centro', 403, http($sur, '/resultado?clave=' . clave('a'))['codigo']);
esperar('CSV pidiendo sede=1', 403, http($audSur, '/resumen.csv?sede=1&desde=2026-12-22')['codigo']);
$csvSur = http($audSur, '/resumen.csv?desde=2026-12-22&hasta=2026-12-22')['cuerpo'];
esperar('CSV propio sin registros de Centro', 0, preg_match('/S1|L1/', $csvSur));
$htmlSur = http($audSur, '/resumen?desde=2026-12-22')['cuerpo'];
esperar('Resumen propio sin registros de Centro', 0, preg_match('/Selladora S1/', $htmlSur));
esperarSql('Sin cambios', $antes, SQL_CONTEO);

/* ---------- P02, P03, P04 ---------- */
restaurar('preventiva_1100');
caso('P02', 'Preventiva en agenda libre', 'plan_centro', 'Preventiva 11:00-12:00 (toca B y la parada previa)', 'Programar el expediente 10.');
$plan = entrar('plan_centro');
esperar('HTTP', 303, http($plan, '/parada/confirmar', confirmacion(clave('a')))['codigo']);
esperarSql('Reserva sin pérdida', '60 0', 'SELECT minutos_reservados, minutos_perdidos FROM movimientos_control WHERE parada_id=10');
esperarSql('Órdenes intactas', 'A=programada; B=programada', SQL_ORDENES);
esperarSql('Expediente', 'parada=programada v2', SQL_ESTADO);

foreach ([
    ['P03', 'preventiva_0910', 'Preventiva que cruza producción', 'Preventiva 09:10-10:00'],
    ['P04', 'correctiva_1130', 'Cruce con otra parada vigente', 'Correctiva 11:30-12:01'],
] as [$id, $escenario, $titulo, $datos]) {
    restaurar($escenario);
    caso($id, $titulo, 'plan_centro', $datos, 'Programar el expediente 10.');
    $plan = entrar('plan_centro');
    esperar('HTTP', 409, http($plan, '/parada/confirmar', confirmacion(clave('a')))['codigo']);
    esperarSql('Expediente sin cambios', 'parada=en_revision v1', SQL_ESTADO);
    esperarSql('Órdenes intactas', 'A=programada; B=programada', SQL_ORDENES);
    esperarSql('Sin reserva ni clave', 'movimientos=1 afectaciones=0 claves=0', SQL_CONTEO);
}

/* ---------- P06 ---------- */
restaurar('correctiva_0910');
caso('P06', 'Falla parcial y rollback', 'plan_centro', 'Disparador que falla al insertar la primera afectación (después del movimiento de control)', 'Crear el disparador, programar, revisar la base, borrar el disparador y reenviar la misma clave.');
admin("CREATE TRIGGER falla_prueba BEFORE INSERT ON afectaciones FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'fallo forzado'");
$plan = entrar('plan_centro');
esperar('HTTP con fallo', 500, http($plan, '/parada/confirmar', confirmacion(clave('a')))['codigo']);
esperarSql('Sin movimiento, afectación ni clave', 'movimientos=1 afectaciones=0 claves=0', SQL_CONTEO);
esperarSql('Expediente sin cambios', 'parada=en_revision v1', SQL_ESTADO);
esperarSql('Órdenes intactas', 'A=programada; B=programada', SQL_ORDENES);
admin('DROP TRIGGER falla_prueba');
esperar('Reenvío sin fallo: HTTP', 303, http($plan, '/parada/confirmar', confirmacion(clave('a')))['codigo']);
esperarSql('Ahora sí se guarda', 'movimientos=2 afectaciones=2 claves=1', SQL_CONTEO);

/* ---------- P08 ---------- */
restaurar('correctiva_0910');
caso('P08', 'Concurrencia sobre la versión 1', 'plan_centro y plan_centro2', 'Claves distintas, peticiones simultáneas', 'Una conexión aparte bloquea la fila del equipo, se lanzan ambos POST, se comprueba que esperan y se libera.');
$uno = entrar('plan_centro');
$dos = entrar('plan_centro2');
$candado = new mysqli('localhost', $config['usuario'], $config['password'], BASE);
$candado->begin_transaction();
$candado->query('SELECT id FROM equipos WHERE id = 1 FOR UPDATE')->fetch_all();
$multi = curl_multi_init();
$c1 = peticion($uno, '/parada/confirmar', confirmacion(clave('c')));
$c2 = peticion($dos, '/parada/confirmar', confirmacion(clave('d')));
curl_multi_add_handle($multi, $c1);
curl_multi_add_handle($multi, $c2);
$inicio = microtime(true);
do {
    curl_multi_exec($multi, $activos);
    curl_multi_select($multi, 0.1);
} while (microtime(true) - $inicio < 1.5);
esperar('Peticiones esperando el bloqueo', 2, $activos);
$candado->commit();
do {
    curl_multi_exec($multi, $activos);
    curl_multi_select($multi, 0.1);
} while ($activos);
$codigos = [curl_getinfo($c1, CURLINFO_RESPONSE_CODE), curl_getinfo($c2, CURLINFO_RESPONSE_CODE)];
sort($codigos);
esperar('Códigos de ambas sesiones', '303 409', implode(' ', $codigos));
esperarSql('Solo avanza a versión 2', 'parada=programada v2', SQL_ESTADO);
esperarSql('Un solo movimiento nuevo', 'movimientos=2 afectaciones=2 claves=1', SQL_CONTEO);
$aud = entrar('aud_centro');
esperar('CSV igual que en P01', $csvP01, http($aud, '/resumen.csv?desde=2026-12-22&hasta=2026-12-22')['cuerpo']);
$tabla = fn (string $h) => preg_match('~<table>.*</table>~s', $h, $m) ? $m[0] : '';
esperar('Resumen igual que en P01', $tabla($resumenP01), $tabla(http($aud, '/resumen?desde=2026-12-22&hasta=2026-12-22')['cuerpo']));

/* ---------- Variación ---------- */
restaurar('variacion_0930');
caso('VAR', 'Variación individual: correctiva 09:30-09:45', 'plan_centro', 'Predicción: A conserva "programada" (min(09:30,09:45) - max(08:00,09:30) = 0 min); B pierde 15', 'Programar el expediente 10.');
$plan = entrar('plan_centro');
esperar('HTTP', 303, http($plan, '/parada/confirmar', confirmacion(clave('a')))['codigo']);
esperarSql('Solo B afectada', 'B:15', SQL_AFECT);
esperarSql('A conserva su estado', 'A=programada; B=por_reprogramar', SQL_ORDENES);
esperarSql('Cálculo directo en MySQL', 'A 0; B 15', "SELECT codigo, GREATEST(0, TIMESTAMPDIFF(MINUTE, GREATEST(inicio,'2026-12-22 09:30'), LEAST(fin,'2026-12-22 09:45'))) FROM ordenes_trabajo WHERE equipo_id=1 ORDER BY codigo");

/* ---------- Controles adicionales ---------- */
restaurar('correctiva_0910');
caso('X01', 'El planificador no decide sobre solicitudes propias', 'plan_centro', 'Expediente 10 reasignado a plan_centro como autor', 'Intentar programarlo.');
admin('UPDATE paradas SET autor_id = 2 WHERE id = 10');
$plan = entrar('plan_centro');
esperar('HTTP', 403, http($plan, '/parada/confirmar', confirmacion(clave('a')))['codigo']);
esperarSql('Sin cambios', 'movimientos=1 afectaciones=0 claves=0', SQL_CONTEO);

restaurar('correctiva_0910');
caso('X02', 'Devolver, reenviar y pestaña antigua', 'plan_centro y tec_centro', 'Expediente 10 versión 1', 'Devolver sin motivo, devolver con motivo, reenviar dos veces con la misma clave y confirmar desde la pestaña antigua.');
$plan = entrar('plan_centro');
$tec = entrar('tec_centro');
esperar('Devolver sin motivo', 422, http($plan, '/parada/devolver', ['parada_id' => 10, 'version' => 1, 'clave' => clave('1'), 'motivo' => ' '])['codigo']);
esperar('Devolver con motivo', 303, http($plan, '/parada/devolver', ['parada_id' => 10, 'version' => 1, 'clave' => clave('2'), 'motivo' => 'Precisar tareas'])['codigo']);
$envio = ['parada_id' => 10, 'version' => 1, 'clave' => clave('3'), 'tipo' => 'correctiva', 'fecha' => '2026-12-22', 'hora_inicio' => '09:10', 'hora_fin' => '10:00', 'motivo' => 'Falla de sello', 'tareas' => "Desmontar mordaza\nCambiar teflón", 'documento' => 'RF-2026-014'];
esperar('Reenvío', 303, http($tec, '/parada/enviar', $envio)['codigo']);
esperar('Reintento del reenvío', 303, http($tec, '/parada/enviar', $envio)['codigo']);
esperar('Envío nuevo sobre versión antigua', 409, http($tec, '/parada/enviar', ['clave' => clave('4')] + $envio)['codigo']);
esperar('Confirmar desde pestaña antigua', 409, http($plan, '/parada/confirmar', confirmacion(clave('5'), 10, 1))['codigo']);
esperarSql('Se conservan las dos versiones', '1; 2', 'SELECT version FROM parada_versiones WHERE parada_id=10 ORDER BY version');
esperarSql('Expediente', 'parada=en_revision v2', SQL_ESTADO);

restaurar('correctiva_0910');
caso('X03', 'Validación de campos y seguridad básica', 'tec_centro', 'Duraciones límite, CSRF y método', 'Enviar solicitudes nuevas variando las horas.');
$tec = entrar('tec_centro');
$base = ['parada_id' => 0, 'version' => 0, 'equipo_id' => 1, 'tipo' => 'preventiva', 'fecha' => '2026-12-23', 'motivo' => '', 'tareas' => 'Revisión', 'documento' => 'PP-S1'];
foreach ([['e', '09:14', 422, '14 min'], ['f', '09:15', 303, '15 min'], ['1', '12:00', 303, '180 min'], ['2', '12:01', 422, '181 min']] as [$k, $fin, $codigo, $nombre]) {
    esperar($nombre, $codigo, http($tec, '/parada/enviar', $base + ['clave' => clave($k), 'hora_inicio' => '09:00', 'hora_fin' => $fin])['codigo']);
}
esperar('Equipo de otra sede', 403, http($tec, '/parada/enviar', ['equipo_id' => 3, 'clave' => clave('3'), 'hora_inicio' => '09:00', 'hora_fin' => '10:00'] + $base)['codigo']);
esperar('POST sin token CSRF', 403, http($tec, '/parada/enviar', ['csrf' => 'falso'] + $base)['codigo']);
esperar('GET sobre una ruta de modificación', 405, http($tec, '/parada/enviar')['codigo']);

/* ---------- Informe ---------- */
$commit = getenv('COMMIT') ?: trim((string) shell_exec('git -C ' . escapeshellarg($raiz) . ' rev-parse --short HEAD 2>/dev/null'));
$md = "# Evidencias de pruebas\n\n**Estudiante:** Yucra Andre\n\nGenerado por `pruebas/ejecutar.php` el " . date('Y-m-d H:i') . " UTC · commit del código probado: `$commit` · MySQL " . sql('SELECT VERSION()') . " · PHP " . PHP_VERSION . ".\n\nReloj fijado en `2026-12-22 07:30`. Contraseña de las cuentas de prueba: `Taller2026`.\n";
$fallos = 0;
ksort($casos);
foreach ($casos as $id => $c) {
    $md .= "\n## $id · {$c['titulo']}\n\n- **Cuenta:** {$c['cuenta']}\n- **Datos:** {$c['datos']}\n- **Pasos:** {$c['pasos']}\n- **Commit:** `$commit`\n\n| Comprobación | Esperado | Real | OK |\n|---|---|---|---|\n";
    foreach ($c['filas'] as [$que, $esp, $real, $ok]) {
        $corto = fn (string $s) => mb_strlen($s) > 60 ? '(contenido idéntico, ' . strlen($s) . ' bytes)' : str_replace(["|", "\n"], ['\|', ' '], $s);
        $md .= "| $que | {$corto($esp)} | {$corto($real)} | " . ($ok ? '✅' : '❌') . " |\n";
        $fallos += $ok ? 0 : 1;
        echo ($ok ? 'OK   ' : 'FALLA') . " $id $que" . ($ok ? '' : " (esperado: $esp, real: $real)") . "\n";
    }
    if ($c['consultas']) {
        $md .= "\n```sql\n" . implode(";\n", array_unique($c['consultas'])) . ";\n```\n";
    }
}
$anexo = "$raiz/pruebas/anexo_evidencias.md";
file_put_contents("$raiz/evidencias.md", $md . (is_file($anexo) ? "\n" . file_get_contents($anexo) : ''));
echo $fallos ? "\n$fallos comprobaciones fallaron.\n" : "\nTodas las comprobaciones pasaron.\n";
exit($fallos ? 1 : 0);
