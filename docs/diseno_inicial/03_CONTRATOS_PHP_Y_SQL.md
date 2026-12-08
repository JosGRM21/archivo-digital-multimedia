# Contratos PHP, Formato XML y Esquema SQL (Simplificados)

**Fecha de actualización:** 07/12/2026

> **Regla de oro para integrar sin choques:** Ningún integrante debe cambiar nombres de clases, métodos, tipos de parámetros ni claves de los arreglos de retorno definidos aquí sin avisar al resto del equipo.

---

## 1. Carga de Archivos y Configuración Local

### 1.1 `src/bootstrap.php` (Carga explícita + función `e()`)
Todo punto de entrada (`public/index.php`, `public/exportar.php`, `tests/run_tests.php`) comienza con una única línea:
```php
<?php
require_once __DIR__ . '/../src/bootstrap.php';
```

El archivo `src/bootstrap.php` carga directamente las 5 clases del proyecto (sin autoloader complejo) y define la función global `e()` para escape HTML anti-XSS:
```php
<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/JsonValidator.php';
require_once __DIR__ . '/RecursoRepository.php';
require_once __DIR__ . '/CatalogoQueryService.php';
require_once __DIR__ . '/CatalogoExporter.php';

function e(mixed $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
```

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

### 2.1 `Database` (`src/Database.php`)
- `public static function getConnection(?array $config = null): PDO`
  - Si `$config` es `null`, carga `config/database.php`. Si no existe, lanza `RuntimeException('Falta config/database.php. Copie config/database.example.php y ajuste sus credenciales locales.')`.
  - Configura obligatoriamente:
    - `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`
    - `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`
    - `PDO::ATTR_EMULATE_PREPARES => false`
  - Usa DSN `mysql:host=...;port=...;dbname=...;charset=utf8mb4`.

### 2.2 `JsonValidator` (`src/JsonValidator.php`)
- `public function __construct(?string $schemaPath = null)`  
  Por defecto carga `__DIR__ . '/../schemas/recurso.schema.json'`.
- `public function validateJsonString(string $rawJson): array`  
  Decodifica primero a objeto (`json_decode($rawJson, false, 512, JSON_THROW_ON_ERROR)`) para comprobar que la raíz y `metadatos` sean objetos JSON `{}` reales (evitando confundir `{}` con `[]`), luego decodifica como arreglo asociativo y delega en `validateArray()`.
  - **Retorno garantizado:**
    ```php
    [
        'valido'  => bool,       // true si cumple todas las reglas
        'datos'   => ?array,     // array decodificado si valido === true, si no null
        'errores' => string[],   // [] si valido === true; lista de mensajes claros si false
    ]
    ```
- `public function validateArray(array $data): array`  
  Valida raíz (`autores`, `colecciones_ids` y propiedades base), `metadatos.etiquetas` y el bloque específico de `allOf` correspondiente a `tipo_recurso`. Retorna el mismo arreglo de 3 claves.

### 2.3 `RecursoRepository` (`src/RecursoRepository.php`)
- `public function __construct(PDO $pdo)`
- `public function guardar(array $recursoValidado): int`
  - Abre transacción (`beginTransaction()`).
  - Inserta en `recursos` (`codigo_unico`, `titulo`, `tipo_recurso`, `fecha_publicacion`, `metadatos`), codificando `metadatos` con `json_encode(..., JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)` y leyendo `fecha_publicacion` con `$recursoValidado['fecha_publicacion'] ?? null`.
  - Inserta vínculos en `recurso_autor` y `recurso_coleccion` con sentencias preparadas.
  - Confirma (`commit()`) y retorna el `id` entero recién creado.
  - Si falla (ej. `codigo_unico` duplicado o `autor_id`/`coleccion_id` inexistente — SQLSTATE `23000`), ejecuta `rollBack()` y lanza `RuntimeException` con mensaje claro en español (sin exponer trazas SQL internas).
- `public function existeCodigo(string $codigoUnico): bool`
- `public function eliminarPorCodigo(string $codigoUnico): bool` *(útil para que `tests/run_tests.php` limpie registros de prueba sin alterar los datos semilla)*.

### 2.4 `CatalogoQueryService` (`src/CatalogoQueryService.php`)
- `public function __construct(PDO $pdo)`
- **Helper interno `enriquecerRecursos(array $filas): array`:**  
  Todos los métodos de consulta de recursos pasan las filas obtenidas por este helper para devolver directamente el formato completo (evitando consultas duplicadas entre tabla web y exportador):
  ```php
  [
      'id'                => int,
      'codigo_unico'      => string,
      'titulo'            => string,
      'tipo_recurso'      => string,
      'fecha_publicacion' => ?string,   // 'YYYY-MM-DD' o null
      'metadatos'         => array,     // decodificado como arreglo PHP con JSON_THROW_ON_ERROR
      'autores'           => [['id' => int, 'nombre_completo' => string, 'rol_autor' => string], ...],
      'colecciones'       => [['id' => int, 'nombre' => string], ...],
  ]
  ```
- **Los 8 métodos exactos:**
  1. `public function listarTodos(): array` — Todos los recursos ordenados por `id ASC`.
  2. `public function listarAutores(): array` — `[['id' => int, 'nombre_completo' => string, 'nacionalidad' => ?string], ...]`.
  3. `public function listarColecciones(): array` — `[['id' => int, 'nombre' => string], ...]`.
  4. `public function buscarPorAutor(int $autorId): array`
  5. `public function buscarPorColeccion(int $coleccionId): array`
  6. `public function buscarPorTipo(string $tipoRecurso): array`
  7. `public function buscarPorEtiqueta(string $etiqueta): array` — Usa `JSON_CONTAINS(r.metadatos, :etiqueta_json, '$.etiquetas')`, donde `:etiqueta_json = json_encode($etiqueta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)`.
  8. `public function buscarPorMetadato(string $tipoRecurso, string $claveJson, string $valor): array` — Valida `$claveJson` contra la **lista blanca constante** (`isbn`, `paginas`, `editorial`, `resolucion_px`, `formato_archivo`, `camara`, `duracion_seg`, `resolucion`, `codec`, `bitrate_kbps`, `organismo_emisor`). Si no está permitida, lanza `InvalidArgumentException`. Usa `JSON_UNQUOTE(JSON_EXTRACT(r.metadatos, '$.' . $claveJson)) = :valor`.

### 2.5 `CatalogoExporter` (`src/CatalogoExporter.php`)
- `public function aJson(array $recursos): string`  
  Retorna cadena JSON estandarizada:
  ```json
  {
    "total": 2,
    "generado_en": "2026-12-07T21:00:00-04:00",
    "recursos": [ ... ]
  }
  ```
  Usa `json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)`.
- `public function aXml(array $recursos): string`  
  Genera XML UTF-8 bien formado mediante `DOMDocument` (`formatOutput = true`) usando `createTextNode()` para todo valor textual y **garantizando siempre contenedores plurales** (`<autores>`, `<colecciones>`, `<etiquetas>`) aunque contengan un único elemento:
  ```xml
  <?xml version="1.0" encoding="UTF-8"?>
  <catalogo total="1" generado_en="2026-12-07T21:00:00-04:00">
    <recurso id="1" codigo="LIB-2026-001" tipo="libro">
      <titulo>Historia Arquitectónica de Ciudad Guayana</titulo>
      <fecha_publicacion>2024-06-15</fecha_publicacion>
      <autores>
        <autor id="1" rol="autor">Dra. Elena Morales</autor>
      </autores>
      <colecciones>
        <coleccion id="1">Patrimonio Histórico de Guayana</coleccion>
        <coleccion id="3">Publicaciones Académicas UNEG</coleccion>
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
```

### 3.2 Datos semilla esperados en `sql/02_seed.sql`
Para que las pruebas y fixtures de todos coincidan sin problemas, `02_seed.sql` debe insertar:
- **4 autores con IDs fijos (1 a 4):**
  1. `Dra. Elena Morales` (Venezolana)
  2. `Ing. Carlos Mendoza` (Venezolano)
  3. `Lic. Sofía Herrera` (Colombiana)
  4. `Archivo Histórico UNEG` (Institucional)
- **3 colecciones con IDs fijos (1 a 3):**
  1. `Patrimonio Histórico de Guayana`
  2. `Naturaleza y Energía del Caroní`
  3. `Publicaciones Académicas UNEG`
- **5 recursos base (`LIB-2026-001`, `FOT-2026-002`, `VID-2026-003`, `AUD-2026-004`, `DOC-2026-005`)** cumpliendo los metadatos simplificados de cada tipo:
  - Al menos **3 recursos** pertenecen a **2 colecciones simultáneamente** (demostrando referenciación sin duplicación).
  - La etiqueta `"patrimonio"` aparece en al menos **2 recursos** (para verificar `buscarPorEtiqueta('patrimonio')`).
