-- P01, P05-P08: correctiva 09:10-10:00
INSERT INTO paradas (id, equipo_id, sede_id, autor_id, version, estado, tipo, inicio, fin, motivo, creado_en) VALUES
 (10,1,1,1,1,'en_revision','correctiva','2026-12-22 09:10','2026-12-22 10:00','Falla de sello','2026-12-22 07:00');
INSERT INTO parada_versiones (id, parada_id, version, tipo, inicio, fin, motivo, autor_id, creado_en) VALUES
 (10,10,1,'correctiva','2026-12-22 09:10','2026-12-22 10:00','Falla de sello',1,'2026-12-22 07:00');
INSERT INTO version_tareas (version_id, linea, descripcion) VALUES (10,1,'Cambiar resistencia y teflón de sellado');
INSERT INTO version_documentos (version_id, referencia) VALUES (10,'Reporte de falla RF-2026-014');
INSERT INTO historial (parada_id, version, cuenta_id, accion, motivo, fecha) VALUES (10,1,1,'enviar','Falla de sello','2026-12-22 07:00');
