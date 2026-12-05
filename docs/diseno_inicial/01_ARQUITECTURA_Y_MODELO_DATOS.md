# Arquitectura y Modelo de Datos Híbrido

**Fecha:** 05/12/2026

---

## 1. Qué vamos a construir y qué problema resuelve

Necesitamos administrar un archivo digital y catálogo multimedia con cinco tipos de recursos bastante distintos entre sí: **libros**, **fotografías**, **videos**, **audios** y **documentos**. Cada recurso se vincula con uno o más **autores**, puede pertenecer a una o varias **colecciones** y cuenta con **etiquetas** y metadatos técnicos propios de su formato.

### ¿Por qué no usar un modelo tradicional puro?
- **Una sola tabla gigante** con columnas para todos los formatos terminaría llena de campos `NULL` por fila y nos obligaría a hacer `ALTER TABLE` cada vez que aparezca un nuevo tipo de recurso.
- **Un modelo EAV (Entidad-Atributo-Valor)** volvería las consultas pesadas y difíciles de leer por tantos `JOIN`, además de perder validación nativa de tipos.
- **Duplicar el recurso dentro de cada colección** causaría inconsistencias si un mismo recurso aparece en varias colecciones y luego hay que actualizarle un dato.

### Alcance del prototipo
Vamos a construir un prototipo ejecutable de forma local en **PHP 8.1+ nativo (sin Composer ni frameworks externos)** y **MySQL 8.0+ / MariaDB 10.4+** que cubra:
1. Persistencia híbrida: tablas relacionales normalizadas junto con una columna `JSON`.
2. Validación estricta contra **JSON Schema Draft 2020-12**, leída dinámicamente por PHP antes de guardar nada en la base de datos.
3. Manejo defensivo en PHP (`JSON_THROW_ON_ERROR`, operador `??` y excepciones controladas).
4. Escritura transaccional con **PDO** y sentencias preparadas.
5. Consultas por autor, colección, tipo de recurso, etiqueta (sobre arreglo JSON) y atributos específicos dentro del JSON.
6. Exportación estandarizada a **JSON** y conversión controlada **JSON → XML** con `DOMDocument`, manteniendo los contenedores de colecciones incluso cuando hay un solo elemento.
7. Una interfaz web sencilla (protegida contra XSS), un endpoint con negociación de formato (`?formato=json|xml` o cabecera `Accept`) y una batería de pruebas por consola (`tests/run_tests.php`).

---

## 2. Arquitectura del Sistema y Flujo de Trabajo

Usaremos una **arquitectura ligera en capas** con carga automática nativa (`src/bootstrap.php` PSR-4 bajo el namespace `App\`). La idea es que cada capa tenga una responsabilidad clara para que podamos avanzar en paralelo y ubicar cualquier archivo o ajuste en segundos.

### Diagrama de arquitectura en capas

```mermaid
flowchart LR
    subgraph Entrada["Capa de Presentacion y Pruebas"]
        UI["public/index.php (Interfaz Web HTML)"]
        API["public/api.php (Negociacion JSON / XML)"]
        CLI["tests/run_tests.php (Suite QC CLI)"]
    end

    subgraph Nucleo["Capa de Logica PHP (src/ — Namespace App)"]
        BOOT["src/bootstrap.php (Autoloader PSR-4)"]
        VAL["Validation/JsonValidator.php"]
        REPO["Repository/RecursoRepository.php"]
        QRY["Repository/CatalogoQueryService.php"]
        EXP["Transform/CatalogoExporter.php"]
        HLP["Support/HtmlHelper.php"]
        DBCFG["Config/Database.php"]
    end

    subgraph Contratos["Contratos y Configuracion"]
        SCH["schemas/recurso.schema.json"]
        ENV["config/database.php (local, no versionado)"]
    end

    subgraph Persistencia["Motor de Base de Datos"]
        MYSQL[("MySQL / MariaDB: archivo_digital")]
    end

    UI --> BOOT
    API --> BOOT
    CLI --> BOOT

    UI --> VAL
    UI --> REPO
    UI --> QRY
    UI --> EXP
    UI --> HLP

    API --> QRY
    API --> EXP

    CLI --> VAL
    CLI --> REPO
    CLI --> QRY
    CLI --> EXP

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
    VAL->>VAL: json_decode(..., JSON_THROW_ON_ERROR)
    alt JSON malformado
        VAL-->>UI: valido=false, errores=["Sintaxis JSON invalida..."]
        UI-->>Usuario: Muestra error controlado sin tocar BD
    else JSON bien formado
        VAL->>SCH: Carga esquema Draft 2020-12
        VAL->>VAL: Evalua requeridos, tipos, rangos, additionalProperties y allOf/if-then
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
                UI-->>Usuario: Confirma registro y muestra vista escapada (XSS-safe)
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
        VARCHAR idioma "Ej: es, en"
        ENUM estado "activo|archivado|borrador"
        JSON metadatos "Atributos tecnicos por tipo + etiquetas"
        TIMESTAMP creado_en
        TIMESTAMP actualizado_en
    }

    AUTORES {
        INT id PK
        VARCHAR nombre_completo "Obligatorio (max 150)"
        VARCHAR nacionalidad "Opcional"
        VARCHAR orcid_o_id UK "Identificador opcional"
        TIMESTAMP creado_en
    }

    COLECCIONES {
        INT id PK
        VARCHAR slug UK "Ej: patrimonio-guayana"
        VARCHAR nombre "Obligatorio (max 150)"
        TEXT descripcion "Opcional"
        TIMESTAMP creado_en
    }

    RECURSO_AUTOR {
        INT recurso_id PK, FK
        INT autor_id PK, FK
        VARCHAR rol_autor PK "autor|editor|fotografo|director|entrevistador"
    }

    RECURSO_COLECCION {
        INT recurso_id PK, FK
        INT coleccion_id PK, FK
        SMALLINT orden_en_coleccion "Opcional"
    }

    RECURSOS ||--o{ RECURSO_AUTOR : "es creado por"
    AUTORES ||--o{ RECURSO_AUTOR : "participa en"
    RECURSOS ||--o{ RECURSO_COLECCION : "pertenece a"
    COLECCIONES ||--o{ RECURSO_COLECCION : "agrupa"
```

---

## 4. Decisión clave: ¿Incrustar (*Embedding*) o Referenciar (*Referencing*)?

Cuando un mismo recurso pertenece a varias colecciones, hay que decidir si conviene duplicar sus metadatos en cada colección o mantener una referencia única. Nuestra decisión es **referenciar y no duplicar**, tal como se resume aquí:

| Dato / Entidad | Estrategia | Justificación técnica |
| :--- | :--- | :--- |
| **Colecciones (`colecciones` + `recurso_coleccion`)** | **Referenciar (Relacional N:M)** | Un recurso pertenece frecuentemente a múltiples colecciones. **Mantenemos referencia y NO duplicamos metadatos.** Si se corrige el título, el ISBN o un dato técnico del recurso, el cambio ocurre en una sola fila (fuente única de verdad) y se refleja de inmediato en todas las colecciones sin anomalías de actualización. |
| **Autores (`autores` + `recurso_autor`)** | **Referenciar (Relacional N:M)** | Un autor participa en múltiples obras con distintos roles (`autor`, `editor`, `director`). Referenciar normaliza su identidad y garantiza búsquedas exactas por autor. |
| **Datos comunes estables (`codigo_unico`, `titulo`, `tipo_recurso`, `fecha_publicacion`, `idioma`, `estado`)** | **Columnas relacionales fijas** | Presentes en el 100% de los recursos; permiten restricciones `UNIQUE`/`ENUM` e índices B-Tree nativos de alta velocidad. |
| **Metadatos técnicos por tipo (`isbn`, `paginas`, `resolucion_px`, `duracion_seg`, `codec`, `bitrate_kbps`, etc.)** | **Incrustar (*Embedding*) en `recursos.metadatos` (`JSON`)** | Son propios y exclusivos de cada recurso, cambian según el `tipo_recurso` y siempre se consultan junto al recurso. Evitan tablas con columnas `NULL` o modelos EAV complejos. |
| **Etiquetas (`metadatos.etiquetas`)** | **Incrustar (*Embedding*) como arreglo JSON** | Permiten clasificar libremente el recurso y demostrar filtrado real sobre arreglos semiestructurados en MySQL mediante `JSON_CONTAINS`. |

### Consecuencias asumidas (*Trade-offs*)
- **Beneficios:** Integridad referencial ACID (`FOREIGN KEY`), cero duplicación de metadatos pesados, menor espacio en disco y consistencia garantizada al modificar un recurso compartido entre colecciones.
- **Costo asumido:** Consultar los recursos de una colección o reconstruir el detalle completo requiere `JOIN` con `recurso_coleccion` y `recurso_autor`, en lugar de una lectura de documento único.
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
│   │   ├── campo_adicional_no_permitido.json
│   │   └── json_malformado.json
│   └── limites/                          # Casos límite con códigos LIM-2026-201 a 203
│       ├── recurso_multiples_colecciones.json
│       ├── sin_campos_opcionales.json
│       └── caracteres_unicode_xss.json
├── docs/
│   ├── 00_referencia_catedra/            # Material de referencia
│   ├── 01_planificacion/                 # Plan de trabajo, justificación y guía Git/GitHub
│   ├── diseno_inicial/                   # Documentos de diseño y contratos iniciales
│   ├── 03_backlog/                       # Especificación detallada de tareas por integrante
│   ├── arquitectura.pdf                  # Documento resumen de arquitectura
│   ├── BITACORA_IA.md                    # Registro de uso de IA
│   └── EVIDENCIAS.md                     # Registro de avances, pruebas y bugs
├── public/
│   ├── index.php                         # Interfaz web ligera para demostración en vivo
│   ├── api.php                           # Endpoint con negociación JSON / XML
│   └── assets/
│       └── styles.css                    # Estilos mínimos limpios
├── schemas/
│   └── recurso.schema.json               # JSON Schema Draft 2020-12 (leído en tiempo de ejecución)
├── sql/
│   ├── 01_schema.sql                     # DDL completo (tablas, PK/FK, columna JSON e índices)
│   └── 02_seed.sql                       # Datos iniciales reproducibles (códigos *-001 a *-005)
├── src/
│   ├── bootstrap.php                     # Autoloader PSR-4 nativo (App\ -> src/)
│   ├── Config/
│   │   └── Database.php                  # Fábrica PDO (utf8mb4, excepciones, sin emulación)
│   ├── Validation/
│   │   └── JsonValidator.php             # Decodificación defensiva + motor sobre recurso.schema.json
│   ├── Repository/
│   │   ├── RecursoRepository.php         # Escritura transaccional PDO y limpieza para pruebas
│   │   └── CatalogoQueryService.php      # Listados y consultas (autor, colección, tipo, etiqueta, JSON)
│   ├── Transform/
│   │   └── CatalogoExporter.php          # Exportación JSON estandarizada y conversión JSON -> XML
│   └── Support/
│       └── HtmlHelper.php                # Escape XSS (htmlspecialchars) y lectura segura de opcionales
└── tests/
    └── run_tests.php                     # Batería CLI reproducible (Esperado vs. Obtenido)
```

---

## 6. Decisiones de Seguridad y Portabilidad

1. **Cero dependencias externas (sin Composer):** El proyecto corre en cualquier instalación estándar de PHP 8.1+ (XAMPP, Laragon o PHP CLI) sin depender de red ni arrastrar carpetas `vendor/` pesadas.
2. **Validación dinámica contra `recurso.schema.json`:** `JsonValidator` lee el archivo JSON Schema en tiempo de ejecución; si más adelante hace falta añadir una propiedad o campo requerido en el esquema, la regla entra en vigor al instante sin tocar PHP.
3. **Anti-SQLi total:** Sentencias preparadas PDO (`ATTR_EMULATE_PREPARES => false`) en todas las consultas y **lista blanca de claves JSON** en `buscarPorMetadato()` para impedir inyección en rutas `JSON_EXTRACT`.
4. **Anti-XSS:** Toda salida renderizada en `public/index.php` pasa por `HtmlHelper::e()`.
5. **Anti-XXE y XML bien formado:** `CatalogoExporter::aXml()` construye nodos con `DOMDocument` y `createTextNode()` (escapado seguro automático); si se procesa XML externo, nunca se habilita `LIBXML_NOENT`.
6. **Portabilidad MySQL 8.0 / MariaDB 10.4+:** Todas las consultas JSON usan `JSON_CONTAINS` (recibiendo el valor codificado con `json_encode(..., JSON_UNESCAPED_UNICODE)`) y `JSON_UNQUOTE(JSON_EXTRACT(...))`, evitando el operador `->>` exclusivo de MySQL 8 para garantizar ejecución limpia en XAMPP/MariaDB.
7. **Separación de códigos entre semilla y pruebas:** `02_seed.sql` usa códigos `*-2026-001` a `*-2026-005`, mientras los archivos en `data/validos/` y `data/limites/` usan `*-2026-101` a `LIM-2026-203`, evitando colisiones de clave única al ejecutar pruebas repetidas.
