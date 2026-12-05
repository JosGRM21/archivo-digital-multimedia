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

- **Fase actual:** `v0.1-diseno-inicial` (Diseño técnico y contratos congelados antes de programar — *Evidencia 1*).
- **Gestión de tareas:** Consulta el tablero en **GitHub Projects** y la pestaña **Issues** para ver las tareas asignadas, prioridades y estado.
- **Cómo colaborar:** Lee [CONTRIBUTING.md](CONTRIBUTING.md) antes de crear tu primera rama o abrir un Pull Request.

---

## Documentación Técnica (*Docs-as-Code*)

Los contratos congelados sobre los que trabaja todo el equipo viven en `docs/diseno_inicial/`:

1. [Arquitectura y Modelo de Datos Híbrido](docs/diseno_inicial/01_ARQUITECTURA_Y_MODELO_DATOS.md) — Diagramas de arquitectura, secuencia, modelo ER, decisión *embedding vs. referencing* y estructura de carpetas.
2. [Modelo JSON y JSON Schema](docs/diseno_inicial/02_MODELO_JSON_Y_SCHEMA.md) — Ejemplos JSON por tipo de recurso y reglas de `recurso.schema.json`.
3. [Contratos PHP y Esquema SQL](docs/diseno_inicial/03_CONTRATOS_PHP_Y_SQL.md) — Autoloader PSR-4 (`App\`), firmas de clases, formato XML objetivo, DDL SQL y consultas.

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
