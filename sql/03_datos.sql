-- Datos de partida. Contraseña de todas las cuentas: Taller2026
INSERT INTO sedes (id, nombre) VALUES (1,'Centro'), (2,'Sur');

INSERT INTO cuentas (id, usuario, clave_hash, nombre, rol, sede_id) VALUES
 (1,'tec_centro',  '$2y$10$LRN6ueTs3f2/duLPREBPyuDnbeVy3A3ZzjQuhwd.47ljIvvaM1jZ.','Técnico Centro','tecnico',1),
 (2,'plan_centro', '$2y$10$LRN6ueTs3f2/duLPREBPyuDnbeVy3A3ZzjQuhwd.47ljIvvaM1jZ.','Planificador Centro','planificador',1),
 (3,'plan_centro2','$2y$10$LRN6ueTs3f2/duLPREBPyuDnbeVy3A3ZzjQuhwd.47ljIvvaM1jZ.','Planificador Centro 2','planificador',1),
 (4,'aud_centro',  '$2y$10$LRN6ueTs3f2/duLPREBPyuDnbeVy3A3ZzjQuhwd.47ljIvvaM1jZ.','Auditoría Centro','auditoria',1),
 (5,'tec_sur',     '$2y$10$LRN6ueTs3f2/duLPREBPyuDnbeVy3A3ZzjQuhwd.47ljIvvaM1jZ.','Técnico Sur','tecnico',2),
 (6,'plan_sur',    '$2y$10$LRN6ueTs3f2/duLPREBPyuDnbeVy3A3ZzjQuhwd.47ljIvvaM1jZ.','Planificador Sur','planificador',2),
 (7,'aud_sur',     '$2y$10$LRN6ueTs3f2/duLPREBPyuDnbeVy3A3ZzjQuhwd.47ljIvvaM1jZ.','Auditoría Sur','auditoria',2);

INSERT INTO equipos (id, codigo, nombre, sede_id) VALUES
 (1,'S1','Selladora S1',1),
 (2,'L1','Llenadora L1',1),
 (3,'S2','Selladora S2',2);

INSERT INTO ordenes_trabajo (id, codigo, equipo_id, inicio, fin) VALUES
 (1,'A',1,'2026-12-22 08:00','2026-12-22 09:30'),
 (2,'B',1,'2026-12-22 09:30','2026-12-22 11:00'),
 (3,'C',2,'2026-12-22 08:00','2026-12-22 11:00');

-- Parada previa ya programada de 12:00 a 13:00.
INSERT INTO paradas (id, equipo_id, sede_id, autor_id, version, estado, tipo, inicio, fin, motivo, creado_en) VALUES
 (1,1,1,1,2,'programada','preventiva','2026-12-22 12:00','2026-12-22 13:00','','2026-12-21 08:00');
INSERT INTO parada_versiones (id, parada_id, version, tipo, inicio, fin, motivo, autor_id, creado_en) VALUES
 (1,1,1,'preventiva','2026-12-22 12:00','2026-12-22 13:00','',1,'2026-12-21 08:00');
INSERT INTO version_tareas (version_id, linea, descripcion) VALUES (1,1,'Lubricación general');
INSERT INTO version_documentos (version_id, referencia) VALUES (1,'Plan preventivo PP-S1');
INSERT INTO movimientos_control (parada_id, equipo_id, minutos_reservados, minutos_perdidos, cuenta_id, fecha) VALUES
 (1,1,60,0,2,'2026-12-21 09:00');
INSERT INTO historial (parada_id, version, cuenta_id, accion, fecha) VALUES
 (1,1,1,'enviar','2026-12-21 08:00'),
 (1,2,2,'programar','2026-12-21 09:00');
