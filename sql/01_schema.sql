CREATE DATABASE IF NOT EXISTS archivo_digital
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE archivo_digital;

DROP TABLE IF EXISTS recurso_coleccion;
DROP TABLE IF EXISTS recurso_autor;
DROP TABLE IF EXISTS recursos;
DROP TABLE IF EXISTS colecciones;
DROP TABLE IF EXISTS autores;

CREATE TABLE autores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre_completo VARCHAR(150) NOT NULL,
  nacionalidad VARCHAR(80) NULL
) ENGINE=InnoDB;

CREATE TABLE colecciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE recursos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo_unico VARCHAR(40) NOT NULL UNIQUE,
  titulo VARCHAR(200) NOT NULL,
  tipo_recurso ENUM('libro', 'fotografia', 'video', 'audio', 'documento') NOT NULL,
  fecha_publicacion DATE NULL,
  metadatos JSON NOT NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_recursos_tipo (tipo_recurso)
) ENGINE=InnoDB;

CREATE TABLE recurso_autor (
  recurso_id INT NOT NULL,
  autor_id INT NOT NULL,
  rol_autor VARCHAR(50) NOT NULL DEFAULT 'autor',
  PRIMARY KEY (recurso_id, autor_id, rol_autor),
  INDEX idx_ra_autor (autor_id),
  CONSTRAINT fk_ra_recurso FOREIGN KEY (recurso_id) REFERENCES recursos(id) ON DELETE CASCADE,
  CONSTRAINT fk_ra_autor FOREIGN KEY (autor_id) REFERENCES autores(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE recurso_coleccion (
  recurso_id INT NOT NULL,
  coleccion_id INT NOT NULL,
  PRIMARY KEY (recurso_id, coleccion_id),
  INDEX idx_rc_coleccion (coleccion_id, recurso_id),
  CONSTRAINT fk_rc_recurso FOREIGN KEY (recurso_id) REFERENCES recursos(id) ON DELETE CASCADE,
  CONSTRAINT fk_rc_coleccion FOREIGN KEY (coleccion_id) REFERENCES colecciones(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
