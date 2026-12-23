-- RF05: resumen por sede y fechas. Lo usan la pantalla y el CSV.
DROP PROCEDURE IF EXISTS sp_resumen;
DELIMITER //
CREATE PROCEDURE sp_resumen(IN p_sede INT, IN p_desde DATE, IN p_hasta DATE)
  SQL SECURITY INVOKER
  READS SQL DATA
BEGIN
  SELECT e.codigo AS equipo,
         e.nombre,
         COUNT(DISTINCT p.id) AS paradas,
         COUNT(DISTINCT a.orden_id) AS ordenes_afectadas,
         COALESCE(SUM(a.minutos), 0) AS minutos
    FROM paradas p
    JOIN equipos e ON e.id = p.equipo_id
    LEFT JOIN afectaciones a ON a.parada_id = p.id
   WHERE p.sede_id = p_sede
     AND p.estado = 'programada'
     AND p.inicio >= p_desde
     AND p.inicio < p_hasta + INTERVAL 1 DAY
   GROUP BY e.id, e.codigo, e.nombre
   ORDER BY e.codigo;
END//
DELIMITER ;
