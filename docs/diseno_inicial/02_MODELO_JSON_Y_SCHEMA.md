# Modelo JSON y JSON Schema (Simplificado)

**Fecha de actualización:** 07/12/2026

---

## 1. Estructura del Documento JSON

Cada recurso multimedia se representa como un objeto JSON dividido en tres bloques claros:

1. **Propiedades estables (en la raíz):** Van directo a columnas relacionales en `recursos` (`codigo_unico`, `titulo`, `tipo_recurso`, `fecha_publicacion`).
2. **Referencias relacionales (en la raíz):** `autores` (arreglo de objetos `{autor_id, rol_autor}`) y `colecciones_ids` (arreglo de enteros únicos) que se guardan en las tablas puente N:M.
3. **Objeto `metadatos` (incrustado):** Guarda el arreglo obligatorio `etiquetas` y **2 atributos obligatorios + 1 opcional** propios de cada `tipo_recurso`. Todo este bloque se almacena íntegro en la columna `recursos.metadatos`.

### Mapa de metadatos variables por tipo de recurso

| `tipo_recurso` | Campos obligatorios en `metadatos` | Campo opcional en `metadatos` |
| :--- | :--- | :--- |
| `libro` | `isbn`, `paginas`, `etiquetas` | `editorial` |
| `fotografia` | `resolucion_px`, `formato_archivo`, `etiquetas` | `camara` |
| `video` | `duracion_seg`, `resolucion`, `etiquetas` | `codec` |
| `audio` | `duracion_seg`, `formato_archivo`, `etiquetas` | `bitrate_kbps` |
| `documento` | `formato_archivo`, `paginas`, `etiquetas` | `organismo_emisor` |

> **Convenciones importantes:**
> - **Fechas:** Se representan como `string` en formato **ISO 8601 (`YYYY-MM-DD`)**, ya que JSON no tiene tipo fecha nativo. `fecha_publicacion` es opcional y puede omitirse o enviarse como `null`.
> - **Etiquetas:** Se escriben en minúsculas y sin espacios (guion medio si son compuestas, ej. `historia-oral`).
> - **Separación de códigos:** Los ejemplos de prueba para inserción (`data/validos/`) usan códigos `*-2026-101` a `*-2026-105` y los límites `LIM-2026-201` y `LIM-2026-202` para no colisionar con los 5 recursos precargados por `02_seed.sql` (`*-2026-001` a `*-2026-005`).

---

## 2. Ejemplos JSON Válidos (5 Tipos de Recurso)

### 2.1 Libro (`data/validos/libro_valido.json`)

```json
{
  "codigo_unico": "LIB-2026-101",
  "titulo": "Arquitectura Moderna en el Sur de Venezuela",
  "tipo_recurso": "libro",
  "fecha_publicacion": "2024-09-12",
  "autores": [
    { "autor_id": 1, "rol_autor": "autor" },
    { "autor_id": 2, "rol_autor": "editor" }
  ],
  "colecciones_ids": [1, 3],
  "metadatos": {
    "isbn": "978-980-12-9901-1",
    "paginas": 284,
    "editorial": "Fondo Editorial UNEG",
    "etiquetas": ["guayana", "arquitectura", "patrimonio"]
  }
}
```

### 2.2 Fotografía (`data/validos/fotografia_valida.json`)

```json
{
  "codigo_unico": "FOT-2026-102",
  "titulo": "Salto Cachamay en Temporada de Lluvias",
  "tipo_recurso": "fotografia",
  "fecha_publicacion": "2025-07-04",
  "autores": [
    { "autor_id": 3, "rol_autor": "fotografo" }
  ],
  "colecciones_ids": [1, 2],
  "metadatos": {
    "resolucion_px": "6000x4000",
    "formato_archivo": "RAW",
    "camara": "Sony A7 IV",
    "etiquetas": ["naturaleza", "caroni", "fotografia"]
  }
}
```

### 2.3 Video (`data/validos/video_valido.json`)

```json
{
  "codigo_unico": "VID-2026-103",
  "titulo": "Recorrido Documental por la Represa de Macagua",
  "tipo_recurso": "video",
  "fecha_publicacion": "2025-10-18",
  "autores": [
    { "autor_id": 2, "rol_autor": "director" }
  ],
  "colecciones_ids": [2, 3],
  "metadatos": {
    "duracion_seg": 1920,
    "resolucion": "1920x1080",
    "codec": "H.264",
    "etiquetas": ["documental", "ingenieria", "caroni"]
  }
}
```

### 2.4 Audio (`data/validos/audio_valido.json`)

```json
{
  "codigo_unico": "AUD-2026-104",
  "titulo": "Testimonio Oral sobre el Crecimiento Industrial de Guayana",
  "tipo_recurso": "audio",
  "fecha_publicacion": "2024-02-22",
  "autores": [
    { "autor_id": 1, "rol_autor": "entrevistador" }
  ],
  "colecciones_ids": [1],
  "metadatos": {
    "duracion_seg": 1540,
    "formato_archivo": "FLAC",
    "bitrate_kbps": 960,
    "etiquetas": ["historia-oral", "patrimonio", "guayana"]
  }
}
```

### 2.5 Documento (`data/validos/documento_valido.json`)

```json
{
  "codigo_unico": "DOC-2026-105",
  "titulo": "Reglamento de Digitalización del Archivo Institucional",
  "tipo_recurso": "documento",
  "fecha_publicacion": "2023-05-11",
  "autores": [
    { "autor_id": 4, "rol_autor": "autor" }
  ],
  "colecciones_ids": [3],
  "metadatos": {
    "formato_archivo": "PDF/A",
    "paginas": 18,
    "organismo_emisor": "Consejo Universitario",
    "etiquetas": ["normativa", "archivo-historico"]
  }
}
```

---

## 3. Esquema de Validación (`schemas/recurso.schema.json`)

Este archivo funciona como la **fuente única de verdad** para `JsonValidator`. Cualquier ajuste o regla nueva se edita directamente aquí:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "https://archivo-digital.local/schemas/recurso.schema.json",
  "title": "Recurso Multimedia del Archivo Digital",
  "type": "object",
  "additionalProperties": false,
  "required": [
    "codigo_unico",
    "titulo",
    "tipo_recurso",
    "autores",
    "colecciones_ids",
    "metadatos"
  ],
  "properties": {
    "codigo_unico": {
      "type": "string",
      "pattern": "^[A-Z]{3}-[0-9]{4}-[0-9]{3,}$"
    },
    "titulo": {
      "type": "string",
      "minLength": 3,
      "maxLength": 200
    },
    "tipo_recurso": {
      "type": "string",
      "enum": ["libro", "fotografia", "video", "audio", "documento"]
    },
    "fecha_publicacion": {
      "type": ["string", "null"],
      "pattern": "^[0-9]{4}-[0-9]{2}-[0-9]{2}$"
    },
    "autores": {
      "type": "array",
      "minItems": 1,
      "items": {
        "type": "object",
        "additionalProperties": false,
        "required": ["autor_id", "rol_autor"],
        "properties": {
          "autor_id": { "type": "integer", "minimum": 1 },
          "rol_autor": { "type": "string", "minLength": 2, "maxLength": 50 }
        }
      }
    },
    "colecciones_ids": {
      "type": "array",
      "minItems": 1,
      "uniqueItems": true,
      "items": { "type": "integer", "minimum": 1 }
    },
    "metadatos": {
      "type": "object",
      "required": ["etiquetas"],
      "properties": {
        "etiquetas": {
          "type": "array",
          "minItems": 1,
          "uniqueItems": true,
          "items": { "type": "string", "minLength": 2, "maxLength": 40 }
        }
      }
    }
  },
  "allOf": [
    {
      "if": { "properties": { "tipo_recurso": { "const": "libro" } } },
      "then": {
        "properties": {
          "metadatos": {
            "additionalProperties": false,
            "required": ["isbn", "paginas", "etiquetas"],
            "properties": {
              "isbn": { "type": "string", "minLength": 10, "maxLength": 20 },
              "paginas": { "type": "integer", "minimum": 1 },
              "editorial": { "type": "string", "minLength": 2, "maxLength": 120 },
              "etiquetas": { "type": "array" }
            }
          }
        }
      }
    },
    {
      "if": { "properties": { "tipo_recurso": { "const": "fotografia" } } },
      "then": {
        "properties": {
          "metadatos": {
            "additionalProperties": false,
            "required": ["resolucion_px", "formato_archivo", "etiquetas"],
            "properties": {
              "resolucion_px": { "type": "string", "pattern": "^[0-9]+x[0-9]+$" },
              "formato_archivo": { "type": "string", "enum": ["RAW", "JPEG", "PNG", "TIFF"] },
              "camara": { "type": "string", "maxLength": 100 },
              "etiquetas": { "type": "array" }
            }
          }
        }
      }
    },
    {
      "if": { "properties": { "tipo_recurso": { "const": "video" } } },
      "then": {
        "properties": {
          "metadatos": {
            "additionalProperties": false,
            "required": ["duracion_seg", "resolucion", "etiquetas"],
            "properties": {
              "duracion_seg": { "type": "integer", "minimum": 1 },
              "resolucion": { "type": "string", "pattern": "^[0-9]+x[0-9]+$" },
              "codec": { "type": "string", "minLength": 2, "maxLength": 30 },
              "etiquetas": { "type": "array" }
            }
          }
        }
      }
    },
    {
      "if": { "properties": { "tipo_recurso": { "const": "audio" } } },
      "then": {
        "properties": {
          "metadatos": {
            "additionalProperties": false,
            "required": ["duracion_seg", "formato_archivo", "etiquetas"],
            "properties": {
              "duracion_seg": { "type": "integer", "minimum": 1 },
              "formato_archivo": { "type": "string", "enum": ["MP3", "WAV", "FLAC", "OGG"] },
              "bitrate_kbps": { "type": "integer", "minimum": 32 },
              "etiquetas": { "type": "array" }
            }
          }
        }
      }
    },
    {
      "if": { "properties": { "tipo_recurso": { "const": "documento" } } },
      "then": {
        "properties": {
          "metadatos": {
            "additionalProperties": false,
            "required": ["formato_archivo", "paginas", "etiquetas"],
            "properties": {
              "formato_archivo": { "type": "string", "enum": ["PDF", "PDF/A", "DOCX", "TXT"] },
              "paginas": { "type": "integer", "minimum": 1 },
              "organismo_emisor": { "type": "string", "maxLength": 150 },
              "etiquetas": { "type": "array" }
            }
          }
        }
      }
    }
  ]
}
```

---

## 4. Estrategia Simple de `JsonValidator.php` (Sin Motor Genérico Complejo)

Para evitar sobreingeniería y prevenir el bug clásico de PHP donde `{}` y `[]` se vuelven indistinguibles al usar `json_decode(..., true)`, `JsonValidator` aplica un flujo lineal en 3 pasos guiado directamente por `schemas/recurso.schema.json`:

1. **Verificación previa de objetos en `validateJsonString(string $rawJson)`:**
   - Decodifica primero a objeto PHP: `$obj = json_decode($rawJson, false, 512, JSON_THROW_ON_ERROR);`.
   - Comprueba `if (!is_object($obj))` (rechaza arreglos `[]` o escalares en la raíz) y `if (property_exists($obj, 'metadatos') && !is_object($obj->metadatos))` (rechaza `"metadatos": []`).
   - Si pasa, convierte a arreglo asociativo con `json_decode($rawJson, true, 512, JSON_THROW_ON_ERROR)` y llama a `validateArray($data)`.
2. **Validación por 3 bloques lineales en `validateArray(array $data)`:**
   - **Paso 1 (Raíz y referencias):** Valida `required`, `additionalProperties: false` y cada propiedad escalar en `$schema['properties']` (`type`, `enum`, `pattern`, `minLength`, `maxLength`), además de los arreglos `autores` (cada elemento objeto con `autor_id` y `rol_autor`) y `colecciones_ids` (`minItems`, `uniqueItems`, enteros ≥ 1).
   - **Paso 2 (`metadatos.etiquetas`):** Valida `etiquetas` contra `$schema['properties']['metadatos']['properties']['etiquetas']` (`required`, `minItems`, `uniqueItems`, `items`).
   - **Paso 3 (`metadatos` según `tipo_recurso`):** Busca en `$schema['allOf']` el bloque cuyo `if['properties']['tipo_recurso']['const']` coincida con `$data['tipo_recurso']`, y aplica `then['properties']['metadatos']` (`required`, `additionalProperties: false`, `type`, `enum`, `pattern`, `minLength`, `maxLength`, `minimum`) sobre `$data['metadatos']`.
   - *(Nota: dentro de `then.properties.metadatos.properties`, `"etiquetas": { "type": "array" }` se declara solo para que `additionalProperties: false` permita la clave `etiquetas`, manteniendo sus reglas detalladas en el bloque raíz del Paso 2).*
