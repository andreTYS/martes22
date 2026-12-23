<?php
// Copia este archivo a config/config.php y ajusta los datos de conexión.
return [
    'dsn'      => 'mysql:host=localhost;dbname=mantenimiento;charset=utf8mb4',
    'usuario'  => 'app_mant',
    'password' => 'app_mant_demo',

    // Cuenta de solo lectura para pruebas/verificar.php (MySQLi).
    'lector'   => ['host' => 'localhost', 'usuario' => 'lector_mant', 'password' => 'lector_demo', 'base' => 'mantenimiento'],

    'zona'     => 'America/Lima',
    // Reloj fijo para las pruebas, por ejemplo '2026-12-22 07:30:00'. null = hora real.
    'reloj'    => null,
];
