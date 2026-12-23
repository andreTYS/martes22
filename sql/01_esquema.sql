-- Restaura la estructura desde cero (borra los datos).
DROP TABLE IF EXISTS historial, confirmaciones, afectaciones, movimientos_control,
  version_documentos, version_tareas, parada_versiones, paradas,
  ordenes_trabajo, equipos, cuentas, sedes;

CREATE TABLE sedes (
  id INT PRIMARY KEY,
  nombre VARCHAR(40) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE cuentas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(40) NOT NULL UNIQUE,
  clave_hash VARCHAR(255) NOT NULL,
  nombre VARCHAR(80) NOT NULL,
  rol ENUM('tecnico','planificador','auditoria') NOT NULL,
  sede_id INT NOT NULL,
  FOREIGN KEY (sede_id) REFERENCES sedes(id)
) ENGINE=InnoDB;

CREATE TABLE equipos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(20) NOT NULL,
  nombre VARCHAR(80) NOT NULL,
  sede_id INT NOT NULL,
  UNIQUE KEY uq_equipo_codigo (sede_id, codigo),
  UNIQUE KEY uq_equipo_sede (id, sede_id),
  FOREIGN KEY (sede_id) REFERENCES sedes(id)
) ENGINE=InnoDB;

CREATE TABLE ordenes_trabajo (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(20) NOT NULL UNIQUE,
  equipo_id INT NOT NULL,
  inicio DATETIME NOT NULL,
  fin DATETIME NOT NULL,
  estado ENUM('programada','por_reprogramar') NOT NULL DEFAULT 'programada',
  CHECK (fin > inicio),
  KEY ix_orden_equipo (equipo_id, inicio),
  FOREIGN KEY (equipo_id) REFERENCES equipos(id)
) ENGINE=InnoDB;

CREATE TABLE paradas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  equipo_id INT NOT NULL,
  sede_id INT NOT NULL,
  autor_id INT NOT NULL,
  version INT NOT NULL DEFAULT 1,
  estado ENUM('en_revision','devuelta','programada') NOT NULL DEFAULT 'en_revision',
  tipo ENUM('preventiva','correctiva') NOT NULL,
  inicio DATETIME NOT NULL,
  fin DATETIME NOT NULL,
  motivo VARCHAR(255) NOT NULL DEFAULT '',
  creado_en DATETIME NOT NULL,
  CONSTRAINT ck_parada_un_dia CHECK (DATE(inicio) = DATE(fin)),
  CONSTRAINT ck_parada_duracion CHECK (TIMESTAMPDIFF(SECOND, inicio, fin) BETWEEN 900 AND 10800),
  KEY ix_parada_equipo (equipo_id, estado, inicio),
  -- La sede de la parada siempre es la sede real del equipo.
  FOREIGN KEY (equipo_id, sede_id) REFERENCES equipos(id, sede_id),
  FOREIGN KEY (autor_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;

CREATE TABLE parada_versiones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parada_id INT NOT NULL,
  version INT NOT NULL,
  tipo ENUM('preventiva','correctiva') NOT NULL,
  inicio DATETIME NOT NULL,
  fin DATETIME NOT NULL,
  motivo VARCHAR(255) NOT NULL DEFAULT '',
  autor_id INT NOT NULL,
  creado_en DATETIME NOT NULL,
  UNIQUE KEY uq_version (parada_id, version),
  FOREIGN KEY (parada_id) REFERENCES paradas(id),
  FOREIGN KEY (autor_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;

CREATE TABLE version_tareas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  version_id INT NOT NULL,
  linea INT NOT NULL,
  descripcion VARCHAR(200) NOT NULL,
  UNIQUE KEY uq_tarea (version_id, linea),
  FOREIGN KEY (version_id) REFERENCES parada_versiones(id)
) ENGINE=InnoDB;

CREATE TABLE version_documentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  version_id INT NOT NULL,
  referencia VARCHAR(120) NOT NULL,
  FOREIGN KEY (version_id) REFERENCES parada_versiones(id)
) ENGINE=InnoDB;

CREATE TABLE movimientos_control (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parada_id INT NOT NULL,
  equipo_id INT NOT NULL,
  minutos_reservados INT NOT NULL,
  minutos_perdidos INT NOT NULL,
  observacion VARCHAR(255) NOT NULL DEFAULT '',
  cuenta_id INT NOT NULL,
  fecha DATETIME NOT NULL,
  -- Una parada solo puede reservar la máquina una vez.
  UNIQUE KEY uq_movimiento_parada (parada_id),
  FOREIGN KEY (parada_id) REFERENCES paradas(id),
  FOREIGN KEY (equipo_id) REFERENCES equipos(id),
  FOREIGN KEY (cuenta_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;

CREATE TABLE afectaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parada_id INT NOT NULL,
  orden_id INT NOT NULL,
  minutos INT NOT NULL,
  UNIQUE KEY uq_afectacion (parada_id, orden_id),
  CHECK (minutos > 0),
  FOREIGN KEY (parada_id) REFERENCES paradas(id),
  FOREIGN KEY (orden_id) REFERENCES ordenes_trabajo(id)
) ENGINE=InnoDB;

CREATE TABLE confirmaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  clave CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  huella CHAR(64) CHARACTER SET ascii NOT NULL,
  cuenta_id INT NOT NULL,
  accion ENUM('enviar','programar','devolver') NOT NULL,
  parada_id INT NOT NULL,
  version INT NOT NULL,
  resultado_id INT NOT NULL,
  fecha DATETIME NOT NULL,
  -- Evita procesar dos veces el mismo envío.
  UNIQUE KEY uq_confirmacion_clave (clave),
  -- Evita confirmar dos veces la misma versión, aunque las claves sean distintas.
  UNIQUE KEY uq_confirmacion_version (parada_id, accion, version),
  FOREIGN KEY (cuenta_id) REFERENCES cuentas(id),
  FOREIGN KEY (parada_id) REFERENCES paradas(id)
) ENGINE=InnoDB;

CREATE TABLE historial (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parada_id INT NOT NULL,
  version INT NOT NULL,
  cuenta_id INT NOT NULL,
  accion VARCHAR(30) NOT NULL,
  motivo VARCHAR(255) NOT NULL DEFAULT '',
  fecha DATETIME NOT NULL,
  KEY ix_historial (parada_id, id),
  FOREIGN KEY (parada_id) REFERENCES paradas(id),
  FOREIGN KEY (cuenta_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;
