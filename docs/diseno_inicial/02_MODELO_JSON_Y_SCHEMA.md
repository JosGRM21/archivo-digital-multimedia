# Modelo JSON y JSON Schema

**Fecha:** 05/12/2026

---

## 1. Estructura del Documento JSON

Cada recurso multimedia se representa como un objeto JSON dividido en tres bloques claros:

1. **Propiedades estables (en la raíz):** Van directo a columnas relacionales en `recursos` (`codigo_unico`, `titulo`, `tipo_recurso`, `fecha_publicacion`, `idioma`, `estado`).
2. **Referencias relacionales (en la raíz):** `autores` (arreglo de objetos `{autor_id, rol_autor}`) y `colecciones_ids` (arreglo de enteros únicos) que se guardan en las tablas puente N:M.
3. **Objeto `metadatos` (incrustado):** Guarda el arreglo `etiquetas` (en minúsculas para facilitar las búsquedas) y los atributos técnicos propios de cada `tipo_recurso`. Todo este bloque se almacena íntegro en la columna `recursos.metadatos`.

### Mapa de metadatos variables por tipo de recurso

| `tipo_recurso` | Campos obligatorios en `metadatos` | Campos opcionales en `metadatos` |
| :--- | :--- | :--- |
| `libro` | `isbn`, `paginas`, `editorial`, `etiquetas` | `edicion`, `formato_digital`, `resumen` |
| `fotografia` | `resolucion_px`, `formato_archivo`, `etiquetas` | `camara`, `ubicacion`, `fecha_captura` |
| `video` | `duracion_seg`, `resolucion`, `codec`, `etiquetas` | `fps`, `subtitulos`, `formato_archivo` |
| `audio` | `duracion_seg`, `formato_archivo`, `bitrate_kbps`, `etiquetas` | `canales`, `frecuencia_hz`, `transcripcion_disponible` |
| `documento` | `formato_archivo`, `paginas`, `etiquetas` | `tamano_kb`, `organismo_emisor`, `checksum_sha256` |

> **Convenciones importantes:**
> - **Fechas:** Se representan como `string` en formato **ISO 8601 (`YYYY-MM-DD`)**, ya que JSON no tiene tipo fecha nativo. `fecha_publicacion` puede omitirse o enviarse como `null`.
> - **Etiquetas:** Se recomienda escribirlas en minúsculas y sin espacios (guion medio si son compuestas, ej. `historia-oral`).
> - **Separación de códigos:** Los ejemplos de prueba para inserción (`data/validos/`) usan códigos `*-2026-101` a `*-2026-105` y los límites `LIM-2026-201` a `LIM-2026-203` para no colisionar con los 5 recursos precargados por `02_seed.sql` (`*-2026-001` a `*-2026-005`).

---

## 2. Ejemplos JSON Válidos (5 Tipos de Recurso)

### 2.1 Libro (`data/validos/libro_valido.json`)

```json
{
  "codigo_unico": "LIB-2026-101",
  "titulo": "Arquitectura Moderna en el Sur de Venezuela",
  "tipo_recurso": "libro",
  "fecha_publicacion": "2024-09-12",
  "idioma": "es",
  "estado": "activo",
  "autores": [
    { "autor_id": 1, "rol_autor": "autor" },
    { "autor_id": 2, "rol_autor": "editor" }
  ],
  "colecciones_ids": [1, 3],
  "metadatos": {
    "isbn": "978-980-12-9901-1",
    "paginas": 284,
    "editorial": "Fondo Editorial UNEG",
    "edicion": 1,
    "formato_digital": "PDF",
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
  "idioma": "es",
  "estado": "activo",
  "autores": [
    { "autor_id": 3, "rol_autor": "fotografo" }
  ],
  "colecciones_ids": [1, 2],
  "metadatos": {
    "resolucion_px": "6000x4000",
    "formato_archivo": "RAW",
    "camara": "Sony A7 IV",
    "ubicacion": "Puerto Ordaz, Bolívar",
    "fecha_captura": "2025-07-01",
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
  "idioma": "es",
  "estado": "activo",
  "autores": [
    { "autor_id": 2, "rol_autor": "director" }
  ],
  "colecciones_ids": [2, 3],
  "metadatos": {
    "duracion_seg": 1920,
    "resolucion": "1920x1080",
    "codec": "H.264",
    "fps": 30,
    "subtitulos": ["es", "en"],
    "formato_archivo": "MP4",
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
  "idioma": "es",
  "estado": "activo",
  "autores": [
    { "autor_id": 1, "rol_autor": "entrevistador" }
  ],
  "colecciones_ids": [1],
  "metadatos": {
    "duracion_seg": 1540,
    "formato_archivo": "FLAC",
    "bitrate_kbps": 960,
    "canales": "estereo",
    "frecuencia_hz": 44100,
    "transcripcion_disponible": true,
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
  "idioma": "es",
  "estado": "archivado",
  "autores": [
    { "autor_id": 4, "rol_autor": "autor" }
  ],
  "colecciones_ids": [3],
  "metadatos": {
    "formato_archivo": "PDF/A",
    "paginas": 18,
    "tamano_kb": 620,
    "organismo_emisor": "Consejo Universitario",
    "etiquetas": ["normativa", "archivo-historico"]
  }
}
```

---

## 3. Esquema de Validación (`schemas/recurso.schema.json`)

Este archivo funciona como la **fuente única de verdad** para `App\Validation\JsonValidator`. Cualquier ajuste o regla nueva se edita directamente aquí:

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
    "idioma",
    "estado",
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
    "idioma": {
      "type": "string",
      "minLength": 2,
      "maxLength": 10
    },
    "estado": {
      "type": "string",
      "enum": ["activo", "archivado", "borrador"]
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
            "required": ["isbn", "paginas", "editorial", "etiquetas"],
            "properties": {
              "isbn": { "type": "string", "minLength": 10, "maxLength": 20 },
              "paginas": { "type": "integer", "minimum": 1 },
              "editorial": { "type": "string", "minLength": 2, "maxLength": 120 },
              "edicion": { "type": "integer", "minimum": 1 },
              "formato_digital": { "type": "string", "minLength": 2, "maxLength": 30 },
              "resumen": { "type": "string", "maxLength": 1000 },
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
              "formato_archivo": { "type": "string", "enum": ["RAW", "JPEG", "PNG", "TIFF", "WEBP"] },
              "camara": { "type": "string", "maxLength": 100 },
              "ubicacion": { "type": "string", "maxLength": 150 },
              "fecha_captura": { "type": "string", "pattern": "^[0-9]{4}-[0-9]{2}-[0-9]{2}$" },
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
            "required": ["duracion_seg", "resolucion", "codec", "etiquetas"],
            "properties": {
              "duracion_seg": { "type": "integer", "minimum": 1 },
              "resolucion": { "type": "string", "pattern": "^[0-9]+x[0-9]+$" },
              "codec": { "type": "string", "minLength": 2, "maxLength": 30 },
              "fps": { "type": "number", "minimum": 1 },
              "subtitulos": { "type": "array", "items": { "type": "string", "minLength": 2, "maxLength": 10 } },
              "formato_archivo": { "type": "string", "enum": ["MP4", "MKV", "MOV", "WEBM"] },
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
            "required": ["duracion_seg", "formato_archivo", "bitrate_kbps", "etiquetas"],
            "properties": {
              "duracion_seg": { "type": "integer", "minimum": 1 },
              "formato_archivo": { "type": "string", "enum": ["MP3", "WAV", "FLAC", "OGG", "AAC"] },
              "bitrate_kbps": { "type": "integer", "minimum": 32 },
              "canales": { "type": "string", "enum": ["mono", "estereo", "5.1"] },
              "frecuencia_hz": { "type": "integer", "minimum": 8000 },
              "transcripcion_disponible": { "type": "boolean" },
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
              "formato_archivo": { "type": "string", "enum": ["PDF", "PDF/A", "DOCX", "ODT", "TXT"] },
              "paginas": { "type": "integer", "minimum": 1 },
              "tamano_kb": { "type": "integer", "minimum": 1 },
              "organismo_emisor": { "type": "string", "maxLength": 150 },
              "checksum_sha256": { "type": "string", "pattern": "^[a-fA-F0-9]{64}$" },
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

## 4. Reglas que debe soportar `JsonValidator.php`

Para no depender de librerías externas (Composer), `App\Validation\JsonValidator` leerá `schemas/recurso.schema.json` y evaluará de forma recursiva exactamente estas palabras clave de JSON Schema:
1. `type` (cadena única o arreglo como `["string", "null"]`, distinguiendo `object`, `array`, `string`, `integer`, `number`, `boolean`, `null`).
2. `required` (en objetos).
3. `properties` y `additionalProperties: false` (rechaza propiedades no declaradas).
4. `enum` y `const`.
5. `pattern`, `minLength`, `maxLength` (aplicados **solo** si el valor actual es `string`; si es `null` y está permitido, no falla).
6. `minimum` (en `integer` y `number`).
7. `minItems`, `uniqueItems`, `items` (en `array`).
8. `allOf` con bloques `if` / `then` (para aplicar las reglas específicas de `metadatos` según `tipo_recurso`).
