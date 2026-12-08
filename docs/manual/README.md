# Manual de Uso y Guía Técnica — Archivo Digital Multimedia

Bienvenido al manual del proyecto **Archivo Digital y Catálogo Multimedia (Equipo 5)**. Esta documentación está pensada para que cualquier persona que visite el repositorio pueda entender **qué hace el sistema**, **cómo está organizado**, **qué hace cada carpeta y archivo** y **cómo instalarlo y ejecutarlo en su máquina local**.

---

## Contenido del Manual

1. **[Lógica de Negocio del Programa](01_LOGICA_DE_NEGOCIO.md)**
   - Propósito del catálogo institucional y los 5 tipos de recursos (`libro`, `fotografia`, `video`, `audio`, `documento`).
   - Modelo híbrido: cuándo se usan tablas relacionales y cuándo se usa la columna `JSON` (`recursos.metadatos`).
   - Flujo completo de negocio: ingesta JSON -> validación contra JSON Schema -> persistencia transaccional -> consulta combinada -> exportación JSON/XML.
   - Regla clave del Equipo 5: múltiples colecciones mediante relación N:M sin duplicar metadatos.

2. **[Arquitectura, Carpetas y Archivos](02_ARQUITECTURA_Y_ARCHIVOS.md)**
   - Arquitectura en capas (Presentación, Servicios/Dominio, Persistencia, Esquemas/Datos).
   - Propósito de cada carpeta del repositorio (`config/`, `data/`, `docs/`, `public/`, `schemas/`, `sql/`, `src/`, `tests/`).
   - Propósito y lógica general de cada archivo fuente, de configuración, de base de datos y de prueba.

3. **[Instalación y Configuración Local](03_INSTALACION_Y_CONFIGURACION.md)**
   - Requisitos previos (PHP 8.1+, MySQL 8.0+ o MariaDB 10.4+, Git).
   - Configuración de credenciales mediante `.env` o `config/database.php`.
   - Creación de la base de datos e importación de `sql/01_schema.sql` y `sql/02_seed.sql`.
   - Ejecución de pruebas automatizadas (`php tests/run_tests.php`) y arranque del servidor web local (`php -S localhost:8000 -t public`).
