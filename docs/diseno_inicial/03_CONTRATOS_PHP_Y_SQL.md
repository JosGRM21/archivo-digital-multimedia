# Contratos PHP, Formato XML y Esquema SQL

**Fecha:** 05/12/2026

> **Regla de oro para integrar sin choques:** Ningún integrante debería cambiar nombres de clases, métodos, tipos de parámetros ni claves de los arreglos de retorno definidos aquí sin abrir antes un Issue y avisar al resto del equipo.

---

## 1. Autoloader y Configuración Local

### 1.1 `src/bootstrap.php` (Namespaces PSR-4 sin Composer)
Todo punto de entrada (`public/index.php`, `public/api.php`, `tests/run_tests.php`) comienza con una única línea:
```php
<?php
require_once __DIR__ . '/../src/bootstrap.php';
```

El archivo `src/bootstrap.php` registra el autoloader para el prefijo `App\` mapeado a `src/`:
- `App\Config\Database` → `src/Config/Database.php`
- `App\Validation\JsonValidator` → `src/Validation/JsonValidator.php`
- `App\Repository\RecursoRepository` → `src/Repository/RecursoRepository.php`
- `App\Repository\CatalogoQueryService` → `src/Repository/CatalogoQueryService.php`
- `App\Transform\CatalogoExporter` → `src/Transform/CatalogoExporter.php`
- `App\Support\HtmlHelper` → `src/Support/HtmlHelper.php`

### 1.2 `config/database.example.php` (y `config/database.php` local)
Debe retornar exactamente este arreglo asociativo:
```php
<?php
return [
    'host' => '127.0.0.1',
    'port' => 3306,
    'dbname' => 'archivo_digital',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
];
```

---

## 2. Contratos Exactos de Clases PHP

### 2.1 `App\Config\Database` (`src/Config/Database.php`)
- `public static function getConnection(?array $config = null): PDO`
  - Si `$config` es `null`, carga `config/database.php`. Si no existe, lanza `RuntimeException('Falta config/database.php. Copie config/database.example.php y ajuste sus credenciales locales.')`.
  - Configura obligatoriamente:
    - `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`
    - `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`
    - `PDO::ATTR_EMULATE_PREPARES => false`
  - Usa DSN `mysql:host=...;port=...;dbname=...;charset=utf8mb4`.

### 2.2 `App\Validation\JsonValidator` (`src/Validation/JsonValidator.php`)
- `public function __construct(?string $schemaPath = null)`  
  Por defecto carga `__DIR__ . '/../../schemas/recurso.schema.json'`.
- `public function validateJsonString(string $rawJson): array`  
  Decodifica usando `json_decode($rawJson, true, 512, JSON_THROW_ON_ERROR)` y delega en `validateArray()`.
  - **Retorno garantizado:**
    ```php
    [
        'valido'  => bool,       // true si cumple todas las reglas
        'datos'   => ?array,     // array decodificado si valido === true, si no null
        'errores' => string[],   // [] si valido === true; lista de mensajes claros si false
    ]
    ```
- `public function validateArray(array $data): array`  
  Mismo formato de retorno que `validateJsonString()`.

### 2.3 `App\Repository\RecursoRepository` (`src/Repository/RecursoRepository.php`)
- `public function __construct(PDO $pdo)`
- `public function guardar(array $recursoValidado): int`
  - Abre transacción (`beginTransaction()`).
  - Inserta en `recursos` (codificando `metadatos` con `json_encode(..., JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)`).
  - Inserta vínculos en `recurso_autor` y `recurso_coleccion` con sentencias preparadas.
  - Confirma (`commit()`) y retorna el `id` entero recién creado.
  - Si falla (ej. `codigo_unico` duplicado o `autor_id`/`coleccion_id` inexistente — SQLSTATE `23000`), ejecuta `rollBack()` y lanza `RuntimeException` con mensaje claro en español (sin exponer trazas SQL internas).
- `public function existeCodigo(string $codigoUnico): bool`
- `public function eliminarPorCodigo(string $codigoUnico): bool` *(útil para que `tests/run_tests.php` limpie registros de prueba sin alterar los datos semilla)*.

### 2.4 `App\Repository\CatalogoQueryService` (`src/Repository/CatalogoQueryService.php`)
- `public function __construct(PDO $pdo)`
- **Formato estándar de cada recurso devuelto por los listados:**
  ```php
  [
      'id'                => int,
      'codigo_unico'      => string,
      'titulo'            => string,
      'tipo_recurso'      => string,
      'fecha_publicacion' => ?string,   // 'YYYY-MM-DD' o null
      'idioma'            => string,
      'estado'            => string,
      'metadatos'         => array,     // YA decodificado como arreglo PHP (nunca string crudo)
  ]
  ```
- **Métodos obligatorios:**
  1. `public function listarTodos(): array` — Todos los recursos ordenados por `id ASC`.
  2. `public function listarAutores(): array` — `[['id' => int, 'nombre_completo' => string, 'nacionalidad' => ?string], ...]`.
  3. `public function listarColecciones(): array` — `[['id' => int, 'slug' => string, 'nombre' => string, 'descripcion' => ?string], ...]`.
  4. `public function buscarPorAutor(int $autorId): array` — Incluye campo extra `'rol_autor' => string`.
  5. `public function buscarPorColeccion(int $coleccionId): array` — Incluye campo extra `'coleccion' => string`.
  6. `public function buscarPorTipo(string $tipoRecurso): array`
  7. `public function buscarPorEtiqueta(string $etiqueta): array` — Usa `JSON_CONTAINS(r.metadatos, :etiqueta_json, '$.etiquetas')`, donde `:etiqueta_json = json_encode($etiqueta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)`.
  8. `public function buscarPorMetadato(string $tipoRecurso, string $claveJson, string $valor): array` — Valida `$claveJson` contra una **lista blanca constante** (`isbn`, `editorial`, `paginas`, `formato_archivo`, `resolucion_px`, `camara`, `ubicacion`, `codec`, `resolucion`, `duracion_seg`, `bitrate_kbps`, `organismo_emisor`). Si no está permitida, lanza `InvalidArgumentException`.
  9. `public function obtenerDetalleCompleto(int $recursoId): ?array` — Retorna el arreglo estándar del recurso **más** `'autores' => [['id', 'nombre_completo', 'rol_autor'], ...]` y `'colecciones' => [['id', 'slug', 'nombre'], ...]`. Devuelve `null` si no existe.
  10. `public function listarDetallesCompletos(?array $ids = null): array` — Reconstruye el detalle completo de todos los recursos (o de una lista de IDs filtrados), ideal para alimentar `CatalogoExporter`.

### 2.5 `App\Transform\CatalogoExporter` (`src/Transform/CatalogoExporter.php`)
- `public function aJson(array $recursos): string`  
  Retorna cadena JSON estandarizada:
  ```json
  {
    "total": 2,
    "generado_en": "2026-12-07T10:30:00-04:00",
    "recursos": [ ... ]
  }
  ```
  Usa `json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)`.
- `public function aXml(array $recursos): string`  
  Genera XML UTF-8 bien formado mediante `DOMDocument` (`formatOutput = true`) usando `createTextNode()` para todo valor textual y **garantizando siempre contenedores plurales** (`<autores>`, `<colecciones>`, `<etiquetas>`) aunque contengan un único elemento:
  ```xml
  <?xml version="1.0" encoding="UTF-8"?>
  <catalogo total="1" generado_en="2026-12-07T10:30:00-04:00">
    <recurso id="1" codigo="LIB-2026-001" tipo="libro" estado="activo">
      <titulo>Historia Arquitectónica de Ciudad Guayana</titulo>
      <fecha_publicacion>2024-06-15</fecha_publicacion>
      <idioma>es</idioma>
      <autores>
        <autor id="1" rol="autor">Dra. Elena Morales</autor>
      </autores>
      <colecciones>
        <coleccion id="1" slug="patrimonio-guayana">Patrimonio Histórico de Guayana</coleccion>
        <coleccion id="3" slug="publicaciones-uneg">Publicaciones Académicas UNEG</coleccion>
      </colecciones>
      <metadatos>
        <isbn>978-980-12-3456-7</isbn>
        <paginas>312</paginas>
        <editorial>Fondo Editorial UNEG</editorial>
        <etiquetas>
          <etiqueta>guayana</etiqueta>
          <etiqueta>patrimonio</etiqueta>
        </etiquetas>
      </metadatos>
    </recurso>
  </catalogo>
  ```

### 2.6 `App\Support\HtmlHelper` (`src/Support/HtmlHelper.php`)
- `public static function e(mixed $valor): string` — Convierte `null` a `''` y aplica `htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
- `public static function valorOpcional(array $datos, string $clave, string $defecto = 'No especificado'): string` — Usa operador `??` y escapa el resultado con `self::e()`.

---

## 3. Esquema SQL Inicial y Datos Semilla

### 3.1 `sql/01_schema.sql`

```sql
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
  nacionalidad VARCHAR(80) NULL,
  orcid_o_id VARCHAR(60) NULL UNIQUE,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE colecciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(100) NOT NULL UNIQUE,
  nombre VARCHAR(150) NOT NULL,
  descripcion TEXT NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE recursos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo_unico VARCHAR(40) NOT NULL UNIQUE,
  titulo VARCHAR(200) NOT NULL,
  tipo_recurso ENUM('libro', 'fotografia', 'video', 'audio', 'documento') NOT NULL,
  fecha_publicacion DATE NULL,
  idioma VARCHAR(10) NOT NULL DEFAULT 'es',
  estado ENUM('activo', 'archivado', 'borrador') NOT NULL DEFAULT 'activo',
  metadatos JSON NOT NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_recursos_tipo_estado (tipo_recurso, estado),
  INDEX idx_recursos_fecha (fecha_publicacion)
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
  orden_en_coleccion SMALLINT UNSIGNED NULL,
  PRIMARY KEY (recurso_id, coleccion_id),
  INDEX idx_rc_coleccion (coleccion_id, recurso_id),
  CONSTRAINT fk_rc_recurso FOREIGN KEY (recurso_id) REFERENCES recursos(id) ON DELETE CASCADE,
  CONSTRAINT fk_rc_coleccion FOREIGN KEY (coleccion_id) REFERENCES colecciones(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
```

### 3.2 Datos semilla esperados en `sql/02_seed.sql`
Para que las pruebas y fixtures de todos coincidan sin problemas, `02_seed.sql` debe insertar:
- **4 autores con IDs fijos (1 a 4):**
  1. `Dra. Elena Morales` (Venezolana)
  2. `Ing. Carlos Mendoza` (Venezolano)
  3. `Lic. Sofía Herrera` (Colombiana)
  4. `Archivo Histórico UNEG` (Institucional)
- **3 colecciones con IDs fijos (1 a 3):**
  1. `patrimonio-guayana` — *Patrimonio Histórico de Guayana*
  2. `naturaleza-y-energia` — *Naturaleza y Energía del Caroní*
  3. `publicaciones-uneg` — *Publicaciones Académicas UNEG*
- **5 recursos base (`LIB-2026-001`, `FOT-2026-002`, `VID-2026-003`, `AUD-2026-004`, `DOC-2026-005`):**
  - Al menos **3 recursos** pertenecen a **2 colecciones simultáneamente** (demostrando referenciación sin duplicación).
  - La etiqueta `"patrimonio"` aparece en al menos **2 recursos** (para verificar `buscarPorEtiqueta('patrimonio')`).
