# Arquitectura y Modelo de Datos Híbrido (Simplificado)

**Fecha de actualización:** 07/12/2026  
**Equipo 5 — Base de Datos II (UNEG)**

---

## 1. Qué vamos a construir y qué problema resuelve

Necesitamos administrar un archivo digital y catálogo multimedia con cinco tipos de recursos heterogéneos: **libros**, **fotografías**, **videos**, **audios** y **documentos**. Cada recurso se vincula con uno o más **autores**, puede pertenecer a una o varias **colecciones** y cuenta con **etiquetas** y metadatos técnicos propios de su formato.

### ¿Por qué no usar un modelo tradicional puro?
- **Una sola tabla gigante** con columnas para todos los formatos terminaría llena de campos `NULL` por fila y obligaría a ejecutar `ALTER TABLE` cada vez que aparezca un nuevo tipo de recurso.
- **Un modelo EAV (Entidad-Atributo-Valor)** volvería las consultas pesadas y difíciles de leer por tantos `JOIN`, además de perder validación nativa de tipos.
- **Duplicar el recurso dentro de cada colección** causaría inconsistencias si un mismo recurso aparece en varias colecciones y luego hay que actualizarle un dato.

### Alcance del prototipo
Construiremos un prototipo ejecutable de forma local en **PHP 8.1+ nativo (sin Composer ni frameworks externos)** y **MySQL 8.0+ / MariaDB 10.4+** con estructura plana y directa que cubra:
1. **Persistencia híbrida:** tablas relacionales normalizadas junto con una columna `JSON` (`recursos.metadatos`).
2. **Validación estricta contra JSON Schema Draft 2020-12:** `JsonValidator` lee dinámicamente `schemas/recurso.schema.json` antes de tocar la base de datos.
3. **Manejo defensivo en PHP:** `JSON_THROW_ON_ERROR`, operador `??` y control de excepciones.
4. **Escritura transaccional con PDO:** sentencias preparadas (`ATTR_EMULATE_PREPARES => false`) con `beginTransaction()`, `commit()` y `rollBack()`.
5. **Consultas relacionales y semiestructuradas:** por autor, colección, tipo de recurso, etiqueta (`JSON_CONTAINS`) y atributos específicos dentro del JSON (`JSON_UNQUOTE(JSON_EXTRACT(...))`).
6. **Exportación estandarizada a JSON y conversión JSON → XML:** mediante `DOMDocument`, garantizando nodos de texto seguros (`createTextNode()`) y contenedores plurales (`<autores>`, `<colecciones>`, `<etiquetas>`) incluso con un solo elemento.
7. **Interfaz web única (`public/index.php`) + exportador (`public/exportar.php`) + pruebas CLI (`tests/run_tests.php`)**, con protección contra SQLi, XSS y XXE.

---

## 2. Arquitectura del Sistema y Flujo de Trabajo

Usaremos una **arquitectura ligera y plana** en `src/` sin sobrecarga de namespaces ni autoloading complejo: `src/bootstrap.php` carga los 5 módulos con `require_once` explícitos y define la función global `e()` de escape HTML.

### Diagrama de arquitectura

```mermaid
flowchart LR
    subgraph Entrada["Capa de Presentacion y Pruebas"]
        UI["public/index.php (Interfaz Web y CSS inline)"]
        EXP_HTTP["public/exportar.php (Descarga / Vista JSON o XML)"]
        CLI["tests/run_tests.php (Suite QC CLI)"]
    end

    subgraph Nucleo["Capa de Logica PHP (src/)"]
        BOOT["src/bootstrap.php (require_once + e())"]
        VAL["src/JsonValidator.php"]
        REPO["src/RecursoRepository.php"]
        QRY["src/CatalogoQueryService.php"]
        EXP["src/CatalogoExporter.php"]
        DBCFG["src/Database.php"]
    end

    subgraph Contratos["Contratos y Configuracion"]
        SCH["schemas/recurso.schema.json"]
        ENV["config/database.php (local, no versionado)"]
    end

    subgraph Persistencia["Motor de Base de Datos"]
        MYSQL[("MySQL / MariaDB: archivo_digital")]
    end

    UI --> BOOT
    EXP_HTTP --> BOOT
    CLI --> BOOT

    BOOT --> VAL
    BOOT --> REPO
    BOOT --> QRY
    BOOT --> EXP
    BOOT --> DBCFG

    VAL --> SCH
    REPO --> DBCFG
    QRY --> DBCFG
    DBCFG --> ENV
    DBCFG --> MYSQL
```

### Flujo de ingesta, validación y persistencia transaccional

```mermaid
sequenceDiagram
    actor Usuario as Usuario / Suite QC
    participant UI as public/index.php
    participant VAL as JsonValidator
    participant SCH as recurso.schema.json
    participant REPO as RecursoRepository
    participant DB as MySQL (PDO)

    Usuario->>UI: Envia payload JSON de recurso
    UI->>VAL: validateJsonString(rawJson)
    VAL->>VAL: json_decode(..., false, 512, JSON_THROW_ON_ERROR)
    alt JSON malformado o raiz no es objeto
        VAL-->>UI: valido=false, errores=["JSON malformado..."]
        UI-->>Usuario: Muestra error controlado sin tocar BD
    else JSON bien formado
        VAL->>SCH: Carga esquema Draft 2020-12
        VAL->>VAL: Valida raiz, autores, colecciones_ids y metadatos segun tipo_recurso
        alt Incumple JSON Schema
            VAL-->>UI: valido=false, errores=[lista detallada por campo]
            UI-->>Usuario: Rechaza documento explicando cada regla incumplida
        else Documento valido
            VAL-->>UI: valido=true, datos=array
            UI->>REPO: guardar(datos)
            REPO->>DB: BEGIN TRANSACTION
            REPO->>DB: INSERT INTO recursos (Prepared Statement PDO)
            REPO->>DB: INSERT INTO recurso_autor (N:M)
            REPO->>DB: INSERT INTO recurso_coleccion (N:M)
            alt Error de integridad (codigo duplicado o FK inexistente)
                REPO->>DB: ROLLBACK
                REPO-->>UI: RuntimeException con mensaje seguro
                UI-->>Usuario: Muestra alerta controlada
            else Todo correcto
                REPO->>DB: COMMIT
                REPO-->>UI: id del nuevo recurso
                UI-->>Usuario: Confirma registro y muestra vista escapada con e()
            end
        end
    end
```

---

## 3. Modelo de Datos Híbrido (Relacional + JSON)

### Diagrama Entidad-Relación (ER Híbrido)

```mermaid
erDiagram
    RECURSOS {
        INT id PK
        VARCHAR codigo_unico UK "Ej: LIB-2026-001"
        VARCHAR titulo "Obligatorio (max 200)"
        ENUM tipo_recurso "libro|fotografia|video|audio|documento"
        DATE fecha_publicacion "ISO 8601 o NULL"
        JSON metadatos "Atributos tecnicos por tipo + etiquetas"
        TIMESTAMP creado_en
    }

    AUTORES {
        INT id PK
        VARCHAR nombre_completo "Obligatorio (max 150)"
        VARCHAR nacionalidad "Opcional"
    }

    COLECCIONES {
        INT id PK
        VARCHAR nombre UK "Obligatorio (max 150)"
    }

    RECURSO_AUTOR {
        INT recurso_id PK, FK
        INT autor_id PK, FK
        VARCHAR rol_autor PK "autor|editor|fotografo|director|entrevistador"
    }

    RECURSO_COLECCION {
        INT recurso_id PK, FK
        INT coleccion_id PK, FK
    }

    RECURSOS ||--o{ RECURSO_AUTOR : "es creado por"
    AUTORES ||--o{ RECURSO_AUTOR : "participa en"
    RECURSOS ||--o{ RECURSO_COLECCION : "pertenece a"
    COLECCIONES ||--o{ RECURSO_COLECCION : "agrupa"
```

---

## 4. Decisión clave: ¿Incrustar (*Embedding*) o Referenciar (*Referencing*)?

Cuando un mismo recurso pertenece a varias colecciones, debemos decidir si conviene duplicar sus metadatos en cada colección o mantener una referencia única. Nuestra decisión es **referenciar y no duplicar**:

| Dato / Entidad | Estrategia | Justificación técnica |
| :--- | :--- | :--- |
| **Colecciones (`colecciones` + `recurso_coleccion`)** | **Referenciar (Relacional N:M)** | Un recurso pertenece frecuentemente a múltiples colecciones. **Mantenemos referencia y NO duplicamos metadatos.** Si se corrige el título, el ISBN o un dato técnico del recurso, el cambio ocurre en una sola fila (fuente única de verdad) y se refleja en todas las colecciones sin anomalías de actualización. |
| **Autores (`autores` + `recurso_autor`)** | **Referenciar (Relacional N:M)** | Un autor participa en múltiples obras con distintos roles (`autor`, `editor`, `director`). Referenciar normaliza su identidad y garantiza búsquedas exactas por autor. |
| **Datos comunes estables (`codigo_unico`, `titulo`, `tipo_recurso`, `fecha_publicacion`)** | **Columnas relacionales fijas** | Presentes en los cinco tipos de recursos; permiten restricciones `UNIQUE`/`ENUM` e índices B-Tree nativos. |
| **Metadatos técnicos por tipo (`isbn`, `paginas`, `resolucion_px`, `duracion_seg`, `formato_archivo`, etc.)** | **Incrustar (*Embedding*) en `recursos.metadatos` (`JSON`)** | Son exclusivos de cada recurso, varían según `tipo_recurso` y siempre se consultan junto al recurso. Evitan tablas llenas de `NULL` o modelos EAV complejos. |
| **Etiquetas (`metadatos.etiquetas`)** | **Incrustar (*Embedding*) como arreglo JSON** | Permiten clasificar libremente el recurso y demostrar filtrado real sobre arreglos semiestructurados en MySQL mediante `JSON_CONTAINS`. |

### Consecuencias asumidas (*Trade-offs*)
- **Beneficios:** Integridad referencial ACID (`FOREIGN KEY`), cero duplicación de metadatos, menor espacio en disco y consistencia garantizada al modificar un recurso compartido entre colecciones.
- **Costo asumido:** Consultar los recursos de una colección o reconstruir el detalle completo requiere `JOIN` con `recurso_coleccion` y `recurso_autor`, en lugar de leer un único documento aislado.
- **Mitigación:** Índices dedicados `idx_rc_coleccion (coleccion_id, recurso_id)` e `idx_ra_autor (autor_id)` para que los `JOIN` operen por búsqueda indexada.

### Alternativas descartadas
1. **Tabla gigante con columnas para todos los formatos:** Genera dispersión masiva de `NULL` y acopla el DDL a cada nuevo tipo multimedia.
2. **Modelo EAV:** Exige consultas SQL complejas con múltiples auto-joins y pierde validación nativa de tipos.
3. **Duplicar metadatos del recurso dentro de cada colección:** Introduce riesgo directo de divergencia silenciosa entre copias cuando un recurso se actualiza.

---

## 5. Arquitectura de Carpetas y Archivos del Proyecto

```text
archivo_digital_multimedia/
├── .gitignore                            # Excluye config/database.php, logs y temporales
├── README.md                             # Requisitos, instalación, ejecución y demo
├── config/
│   └── database.example.php              # Plantilla de conexión (sin credenciales reales)
├── data/
│   ├── validos/                          # Fixtures con códigos *-101 a *-105 (no chocan con seed)
│   │   ├── libro_valido.json
│   │   ├── fotografia_valida.json
│   │   ├── video_valido.json
│   │   ├── audio_valido.json
│   │   └── documento_valido.json
│   ├── invalidos/                        # Deben ser rechazados por JsonValidator
│   │   ├── falta_campo_obligatorio.json
│   │   ├── tipo_dato_invalido.json
│   │   └── json_malformado.json
│   └── limites/                          # Casos límite con códigos LIM-2026-201 y 202
│       ├── recurso_multiples_colecciones.json
│       └── opcionales_y_xss.json
├── docs/
│   ├── 00_referencia_catedra/            # Material oficial de la asignatura
│   ├── 01_planificacion/                 # Plan de trabajo y guía Git/GitHub
│   ├── diseno_inicial/                   # Diseño técnico y contratos congelados
│   ├── 03_backlog/                       # Especificación de tareas por integrante
│   ├── arquitectura.pdf                  # Documento resumen de arquitectura (máx. 3 págs.)
│   ├── BITACORA_IA.md                    # Registro crítico de uso de IA
│   └── EVIDENCIAS.md                     # Registro de avances, pruebas y bugs
├── public/
│   ├── index.php                         # Interfaz web única (CSS inline, filtros, ingesta)
│   └── exportar.php                      # Exportación directa ?formato=json|xml
├── schemas/
│   └── recurso.schema.json               # JSON Schema Draft 2020-12 (leído en tiempo de ejecución)
├── sql/
│   ├── 01_schema.sql                     # DDL completo (5 tablas, PK/FK, columna JSON e índices)
│   └── 02_seed.sql                       # Datos semilla reproducibles (códigos *-001 a *-005)
├── src/
│   ├── bootstrap.php                     # Carga explícita de clases (require_once) y función e()
│   ├── Database.php                      # Fábrica PDO (utf8mb4, excepciones, sin emulación)
│   ├── JsonValidator.php                 # Decodificación defensiva + validación contra Schema
│   ├── RecursoRepository.php             # Escritura transaccional PDO y limpieza para pruebas
│   ├── CatalogoQueryService.php          # Consultas relacionales/JSON con detalle enriquecido
│   └── CatalogoExporter.php              # Exportación JSON estandarizada y JSON -> XML
└── tests/
    └── run_tests.php                     # Batería CLI reproducible (Esperado vs. Obtenido)
```

---

## 6. Decisiones de Seguridad y Portabilidad

1. **Cero dependencias externas (sin Composer):** El proyecto corre en cualquier instalación estándar de PHP 8.1+ (XAMPP, Laragon o PHP CLI) sin depender de red ni carpetas `vendor/`.
2. **Validación dinámica contra `recurso.schema.json`:** `JsonValidator` lee el archivo JSON Schema en tiempo de ejecución; si hace falta añadir una propiedad o campo requerido en el esquema, la regla entra en vigor sin modificar PHP.
3. **Prevención de la trampa `{}` vs `[]` en PHP:** Al validar JSON crudo en `validateJsonString()`, primero se decodifica a objeto PHP (`json_decode($rawJson, false, 512, JSON_THROW_ON_ERROR)`) para verificar con `is_object()` que tanto la raíz como `metadatos` sean objetos JSON reales `{}` y no arreglos `[]`.
4. **Anti-SQLi total:** Sentencias preparadas PDO (`ATTR_EMULATE_PREPARES => false`) en todas las consultas y **lista blanca de claves JSON** en `buscarPorMetadato()` para impedir inyección en rutas `JSON_EXTRACT`.
5. **Anti-XSS:** Toda salida renderizada en `public/index.php` pasa por `e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`).
6. **Anti-XXE y XML bien formado:** `CatalogoExporter::aXml()` construye nodos con `DOMDocument` y `createTextNode()` (escapado automático); al no ingerir XML externo no hay vector XXE y nunca se habilita `LIBXML_NOENT`.
7. **Portabilidad MySQL 8.0 / MariaDB 10.4+:** Todas las consultas JSON usan `JSON_CONTAINS` y `JSON_UNQUOTE(JSON_EXTRACT(...))`, evitando el operador `->>` exclusivo de MySQL 8 para garantizar ejecución limpia en XAMPP/MariaDB.
8. **Separación de códigos entre semilla y pruebas:** `02_seed.sql` usa códigos `*-2026-001` a `*-2026-005`, mientras los archivos en `data/validos/` y `data/limites/` usan `*-2026-101` a `LIM-2026-202`, evitando colisiones de clave única al ejecutar pruebas repetidas.
