<?php
/**
 * Consulta de verificación con MySQLi, de solo lectura.
 * Uso: php pruebas/verificar.php [id_parada] [base]
 */
$raiz = dirname(__DIR__);
$config = require is_file("$raiz/config/config.php") ? "$raiz/config/config.php" : "$raiz/config/ejemplo.php";
$l = $config['lector'];
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli($l['host'], $l['usuario'], $l['password'], $argv[2] ?? $l['base']);
$db->set_charset('utf8mb4');
$db->query('SET SESSION TRANSACTION READ ONLY');
$id = (int) ($argv[1] ?? 10);

$consultas = [
    'Parada' => 'SELECT id, estado, version, tipo, inicio, fin FROM paradas WHERE id = ?',
    'Movimiento de control' => 'SELECT minutos_reservados, minutos_perdidos, cuenta_id, fecha FROM movimientos_control WHERE parada_id = ?',
    'Afectaciones' => 'SELECT o.codigo, o.estado, a.minutos FROM afectaciones a JOIN ordenes_trabajo o ON o.id = a.orden_id WHERE a.parada_id = ? ORDER BY o.codigo',
    'Órdenes del equipo' => 'SELECT o.codigo, o.estado FROM ordenes_trabajo o JOIN paradas p ON p.equipo_id = o.equipo_id WHERE p.id = ? ORDER BY o.codigo',
    'Confirmaciones' => 'SELECT accion, version, cuenta_id, clave FROM confirmaciones WHERE parada_id = ? ORDER BY id',
];
foreach ($consultas as $titulo => $sql) {
    $st = $db->prepare($sql);
    $st->bind_param('i', $id);
    $st->execute();
    echo "== $titulo ==\n";
    foreach ($st->get_result() as $fila) {
        echo '  ' . implode(' | ', $fila) . "\n";
    }
}
