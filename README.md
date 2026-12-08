# Archivo Digital y Catálogo Multimedia — Equipo 5

Prototipo de integración de datos semiestructurados (**PHP 8.1+ · MySQL / MariaDB · JSON / JSON Schema · XML**) desarrollado para la asignatura **Base de Datos II (Semestre 2026-II — UNEG)**.

---

## Propósito del Sistema

Administrar un catálogo institucional con cinco tipos de recursos heterogéneos (**libros, fotografías, videos, audios y documentos**) relacionados con **autores, colecciones y etiquetas**, aplicando un **modelo híbrido**:
- **Tablas relacionales normalizadas** para entidades compartidas y datos estables (`recursos`, `autores`, `colecciones`, `recurso_autor`, `recurso_coleccion`).
- **Columna nativa `JSON`** (`recursos.metadatos`) para atributos técnicos variables por tipo de recurso y etiquetas, validados previamente contra **JSON Schema**.

> **Decisión arquitectónica clave (Reto Equipo 5):** Cuando un recurso pertenece a varias colecciones, **se mantienen referencias relacionales N:M y no se duplican sus metadatos**, garantizando una fuente única de verdad y evitando anomalías de actualización.

---

## Estado Actual del Repositorio

- **Fase actual:** `v0.1-diseno-inicial` (Diseño técnico y contratos simplificados listos para iniciar programación — *Evidencia 1*).
- **Cómo colaborar:** Lee [CONTRIBUTING.md](CONTRIBUTING.md) antes de crear tu rama o abrir un Pull Request.

---

## Manual de Uso y Guía Técnica

Para entender la lógica de negocio, la arquitectura, el propósito de cada carpeta/archivo y la instalación paso a paso, consulta el **[Manual de Uso](docs/manual/README.md)**:

1. [Lógica de Negocio del Programa](docs/manual/01_LOGICA_DE_NEGOCIO.md)
2. [Arquitectura, Carpetas y Archivos](docs/manual/02_ARQUITECTURA_Y_ARCHIVOS.md)
3. [Instalación y Configuración Local](docs/manual/03_INSTALACION_Y_CONFIGURACION.md)

---

## Documentación Técnica (*Docs-as-Code*)

Los contratos congelados sobre los que trabaja todo el equipo viven en `docs/diseno_inicial/`:

1. [Arquitectura y Modelo de Datos Híbrido](docs/diseno_inicial/01_ARQUITECTURA_Y_MODELO_DATOS.md) — Diagramas de arquitectura, secuencia, modelo ER, decisión *embedding vs. referencing* y estructura plana de carpetas.
2. [Modelo JSON y JSON Schema](docs/diseno_inicial/02_MODELO_JSON_Y_SCHEMA.md) — Ejemplos JSON simplificados por tipo de recurso y reglas de `recurso.schema.json`.
3. [Contratos PHP y Esquema SQL](docs/diseno_inicial/03_CONTRATOS_PHP_Y_SQL.md) — Carga en `src/bootstrap.php`, firmas de las 5 clases PHP, formato XML objetivo, DDL SQL y datos semilla.

---

## Configuración Local Rápida (Cuando inicien los módulos PHP/SQL)

1. Clonar el repositorio:
   ```bash
   git clone https://github.com/JosGRM21/archivo-digital-multimedia.git
   cd archivo-digital-multimedia
   ```
2. Copiar `config/database.example.php` a `config/database.php` y ajustar credenciales locales de MySQL/MariaDB.
3. Importar `sql/01_schema.sql` y `sql/02_seed.sql`.
4. Ejecutar pruebas CLI: `php tests/run_tests.php`.
5. Levantar demo local: `php -S localhost:8000 -t public`.
