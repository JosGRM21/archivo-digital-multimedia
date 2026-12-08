# 1. Lógica de Negocio del Programa

## 1.1 ¿Qué resuelve el sistema?

**Archivo Digital y Catálogo Multimedia** es un prototipo de gestión documental diseñado para administrar un catálogo institucional con **cinco tipos de recursos heterogéneos**:

1. `libro`
2. `fotografia`
3. `video`
4. `audio`
5. `documento`

Cada recurso se relaciona con **autores** (con un rol específico, por ejemplo `autor`, `fotografo`, `director`, `compositor`) y con **colecciones temáticas** (por ejemplo, *Patrimonio Histórico*, *Colección Audiovisual*, *Biblioteca Digital*), además de contar con **etiquetas** y **atributos técnicos propios de su tipo**.

---

## 1.2 El Modelo Híbrido (Relacional + Semiestructurado)

El sistema combina lo mejor de dos mundos en MySQL/MariaDB:

- **Tablas relacionales normalizadas** para las entidades compartidas y datos estables:
  - `recursos`: `id`, `codigo_unico`, `titulo`, `tipo_recurso`, `fecha_publicacion`, `metadatos`.
  - `autores`: `id`, `nombre_completo`, `nacionalidad`.
  - `colecciones`: `id`, `nombre`.
  - `recurso_autor`: relación N:M entre recursos y autores, incluyendo `rol_autor`.
  - `recurso_coleccion`: relación N:M entre recursos y colecciones.
- **Columna nativa `JSON`** (`recursos.metadatos`) para almacenar los atributos técnicos variables según el `tipo_recurso` y el arreglo `etiquetas`:
  - **Libro:** `isbn`, `paginas`, `editorial`
  - **Fotografía:** `resolucion_px`, `formato_archivo`, `camara` (opcional)
  - **Video:** `duracion_seg`, `resolucion`, `codec`
  - **Audio:** `duracion_seg`, `formato_archivo`, `bitrate_kbps`
  - **Documento:** `paginas`, `formato_archivo`, `organismo_emisor`
  - **Común a todos:** `etiquetas` (arreglo de strings)

### Regla arquitectónica clave (Reto Equipo 5)
Cuando un recurso pertenece a **varias colecciones**, **no se duplican sus metadatos ni el registro del recurso**. En su lugar, se inserta una única fila en `recursos` y múltiples referencias en `recurso_coleccion`. Esto garantiza una **fuente única de verdad** y evita anomalías de actualización.

---

## 1.3 Flujo de Negocio Completo

1. **Ingesta de Recurso (JSON):**
   El usuario envía un documento JSON desde la interfaz web (`public/index.php`) o carga uno de los ejemplos de `data/`.
2. **Validación Estructural (`JsonValidator`):**
   Antes de tocar la base de datos, el JSON se decodifica y se valida contra `schemas/recurso.schema.json`:
   - Verifica que la raíz sea un objeto `{}` y que `metadatos` sea un objeto `{}` y `autores` sea un arreglo `[]`.
   - Valida campos obligatorios, tipos de datos, formatos (como `fecha_publicacion` en `YYYY-MM-DD`) y reglas condicionales según `tipo_recurso`.
   - Si hay errores, se rechaza la operación y se muestran mensajes claros al usuario.
3. **Persistencia Transaccional (`RecursoRepository`):**
   Si el JSON es válido, se abre una transacción PDO (`beginTransaction`):
   - Se inserta el registro en `recursos` (guardando `metadatos` como JSON).
   - Se insertan las relaciones en `recurso_autor`.
   - Se insertan las relaciones en `recurso_coleccion`.
   - Si ocurre cualquier error (por ejemplo, `codigo_unico` duplicado o `autor_id`/`coleccion_id` inexistente), se ejecuta `rollBack()` para mantener la integridad.
4. **Consulta Híbrida (`CatalogoQueryService`):**
   Permite listar todo el catálogo o filtrar combinando criterios relacionales y semiestructurados:
   - Filtros relacionales: `autor_id`, `coleccion_id`, `tipo`.
   - Filtros sobre JSON: `etiqueta` (`JSON_CONTAINS`) y `metadato_clave` + `metadato_valor` (`JSON_UNQUOTE(JSON_EXTRACT(...))`), protegiendo las claves con una lista blanca (`CLAVES_PERMITIDAS`) para evitar inyección SQL.
5. **Exportación (`CatalogoExporter`):**
   Cualquier resultado filtrado puede exportarse desde `public/exportar.php` en:
   - **JSON** (`?formato=json`)
   - **XML** (`?formato=xml`), incluyendo siempre los contenedores plurales `<autores>` y `<colecciones>` y los metadatos dinámicos.
