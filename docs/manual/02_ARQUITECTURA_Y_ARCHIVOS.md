# 2. Arquitectura, Carpetas y Archivos

## 2.1 Visión General de la Arquitectura

El proyecto sigue una **arquitectura modular en capas** sin dependencias externas (PHP 8.1+ puro con PDO y DOMDocument):

```text
+---------------------------------------------------------------+
|                  CAPA DE PRESENTACIÓN (public/)               |
|   index.php (UI catálogo, filtros, alta JSON)                 |
|   exportar.php (Endpoint HTTP de exportación JSON / XML)      |
+-------------------------------+-------------------------------+
                                |
                                v
+---------------------------------------------------------------+
|                CAPA DE SERVICIOS Y DOMINIO (src/)             |
|   bootstrap.php        -> Carga de clases y helper XSS e()    |
|   JsonValidator.php    -> Validación contra JSON Schema       |
|   CatalogoQueryService -> Consultas SQL + JSON_EXTRACT        |
|   CatalogoExporter.php -> Serialización JSON y XML            |
+-------------------------------+-------------------------------+
                                |
                                v
+---------------------------------------------------------------+
|              CAPA DE PERSISTENCIA Y CONFIG (src/, config/)    |
|   Database.php         -> Conexión PDO y carga de .env        |
|   RecursoRepository    -> Inserción transaccional (N:M)       |
+-------------------------------+-------------------------------+
                                |
                                v
+---------------------------------------------------------------+
|            ESQUEMAS, DATOS Y PRUEBAS (schemas/, sql/, data/)  |
|   recurso.schema.json  -> Contrato JSON Schema                |
|   01_schema.sql / 02_seed.sql -> DDL y datos iniciales        |
|   tests/run_tests.php  -> Suite de pruebas CLI                |
+---------------------------------------------------------------+
```

---

## 2.2 Propósito de Cada Carpeta

| Carpeta | Propósito |
| :--- | :--- |
| `config/` | Contiene la plantilla de configuración de base de datos (`database.example.php`) y el archivo local ignorado por Git (`database.php`). |
| `data/` | Casos de prueba en formato JSON organizados en `validos/`, `invalidos/` y `limites/` (incluye pruebas de múltiples colecciones y XSS). |
| `docs/` | Documentación del proyecto: diseño inicial (`diseno_inicial/`), backlog (`03_backlog/`), bitácoras (`BITACORA_IA.md`, `EVIDENCIAS.md`) y este manual (`manual/`). |
| `public/` | Punto de entrada web (DocumentRoot). Contiene las vistas/endpoints PHP y la hoja de estilos CSS. |
| `schemas/` | Definición formal del contrato de datos semiestructurados (`recurso.schema.json`). |
| `sql/` | Scripts SQL para crear la estructura de tablas (`01_schema.sql`) y poblar datos iniciales (`02_seed.sql`). |
| `src/` | Núcleo de la aplicación en PHP: conexión, validación, repositorio, consultas y exportación. |
| `tests/` | Suite de pruebas automatizadas ejecutables desde la línea de comandos (`run_tests.php`). |

---

## 2.3 Propósito y Lógica General de Cada Archivo

### Raíz del repositorio
- `.env.example`: Plantilla de variables de entorno (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_CHARSET`) para configurar la conexión sin modificar código.
- `README.md`: Portada del repositorio con resumen del proyecto, enlaces a la documentación y guía rápida.
- `CONTRIBUTING.md`: Normas de colaboración, ramas y flujo de Pull Requests del equipo.

### `config/`
- `config/database.example.php`: Plantilla PHP que retorna un arreglo asociativo con las credenciales de MySQL/MariaDB. Se copia a `config/database.php` si se prefiere configuración por archivo en lugar de `.env`.

### `src/` (Lógica principal)
- `src/bootstrap.php`: Carga todas las clases de `src/` mediante `require_once` y define la función global `e(mixed $valor): string` basada en `htmlspecialchars` para prevenir ataques XSS en la interfaz HTML.
- `src/Database.php`: Gestiona la conexión `PDO` a MySQL/MariaDB. Lee primero el archivo `.env` (si existe) y opcionalmente `config/database.php`, configurando `PDO::ERRMODE_EXCEPTION`, `PDO::FETCH_ASSOC` y `PDO::ATTR_EMULATE_PREPARES => false`.
- `src/JsonValidator.php`: Carga `schemas/recurso.schema.json` y expone `validateJsonString(string $rawJson)`. Decodifica el JSON preservando la distinción entre objetos `{}` y arreglos `[]`, valida tipos, campos obligatorios, formatos y reglas específicas por `tipo_recurso`, devolviendo `['valido' => bool, 'datos' => ?array, 'errores' => string[]]`.
- `src/RecursoRepository.php`: Expone `guardar(array $recursoValidado): int`. Ejecuta una transacción PDO para insertar el recurso en `recursos` (codificando `metadatos` a JSON), sus autores en `recurso_autor` y sus colecciones en `recurso_coleccion`. Realiza `rollBack()` ante cualquier fallo o violación de integridad (`23000`).
- `src/CatalogoQueryService.php`: Centraliza las consultas de lectura: `listarTodos()`, `listarAutores()`, `listarColecciones()`, `buscarPorAutor()`, `buscarPorColeccion()`, `buscarPorEtiqueta()` y `buscarConFiltros()`. Combina `JOIN` relacionales con funciones JSON nativas (`JSON_CONTAINS`, `JSON_EXTRACT`) usando una lista blanca (`CLAVES_PERMITIDAS`) para las claves de metadatos.
- `src/CatalogoExporter.php`: Transforma el arreglo de recursos devuelto por `CatalogoQueryService` en **JSON** (`aJson()`) o **XML** (`aXml()` con `DOMDocument`), incluyendo atributos `id`, `codigo`, `tipo`, contenedores `<autores>` y `<colecciones>`, y los metadatos dinámicos.

### `public/` (Interfaz Web y Endpoints)
- `public/index.php`: Controlador frontal y vista HTML del catálogo. Permite:
  - Filtrar recursos por autor, colección, tipo, etiqueta o par clave/valor de metadato.
  - Precargar ejemplos desde `data/` usando una lista blanca.
  - Enviar un JSON para validarlo y guardarlo en la base de datos.
  - Mostrar errores de conexión o validación de forma segura con `e()`.
- `public/exportar.php`: Endpoint HTTP que recibe `?formato=json|xml` y los mismos filtros de búsqueda que `index.php`, devolviendo la exportación con el `Content-Type` adecuado (y `Content-Disposition: attachment` si se pasa `?descargar=1`).
- `public/styles.css`: Hoja de estilos para la interfaz web del catálogo.

### `schemas/` y `sql/`
- `schemas/recurso.schema.json`: Esquema JSON Schema que define la estructura válida de un recurso y sus metadatos por tipo.
- `sql/01_schema.sql`: Script DDL que crea la base de datos/tablas (`recursos`, `autores`, `colecciones`, `recurso_autor`, `recurso_coleccion`) con claves primarias, foráneas y restricciones `UNIQUE`.
- `sql/02_seed.sql`: Datos semilla iniciales (autores, colecciones y recursos de ejemplo) para probar el sistema inmediatamente después de instalarlo.

### `data/` y `tests/`
- `data/validos/*.json`: 5 ejemplos válidos (uno por cada tipo de recurso).
- `data/invalidos/*.json`: Casos con errores intencionales (falta campo obligatorio, tipo de dato inválido, JSON malformado).
- `data/limites/*.json`: Casos límite (recurso en 3 colecciones simultáneas y prueba de campos opcionales nulos + payload XSS).
- `tests/run_tests.php`: Script CLI que verifica el validador JSON, la conexión/persistencia, las consultas y la exportación JSON/XML.
