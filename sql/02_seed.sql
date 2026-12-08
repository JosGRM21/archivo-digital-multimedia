USE archivo_digital;

INSERT INTO autores (id, nombre_completo, nacionalidad) VALUES
  (1, 'Dra. Elena Morales', 'Venezolana'),
  (2, 'Ing. Carlos Mendoza', 'Venezolano'),
  (3, 'Lic. Sofía Herrera', 'Colombiana'),
  (4, 'Archivo Histórico UNEG', 'Institucional');

INSERT INTO colecciones (id, nombre) VALUES
  (1, 'Patrimonio Histórico de Guayana'),
  (2, 'Naturaleza y Energía del Caroní'),
  (3, 'Publicaciones Académicas UNEG');

INSERT INTO recursos (id, codigo_unico, titulo, tipo_recurso, fecha_publicacion, metadatos) VALUES
  (
    1,
    'LIB-2026-001',
    'Historia Arquitectónica de Ciudad Guayana',
    'libro',
    '2024-06-15',
    '{"isbn": "978-980-12-3456-7", "paginas": 312, "editorial": "Fondo Editorial UNEG", "etiquetas": ["guayana", "patrimonio", "arquitectura"]}'
  ),
  (
    2,
    'FOT-2026-002',
    'Panorámica del Parque La Llovizna',
    'fotografia',
    '2025-03-20',
    '{"resolucion_px": "5472x3648", "formato_archivo": "JPEG", "camara": "Canon EOS R6", "etiquetas": ["naturaleza", "caroni", "patrimonio"]}'
  ),
  (
    3,
    'VID-2026-003',
    'Documental sobre la Central Hidroeléctrica Guri',
    'video',
    '2025-08-10',
    '{"duracion_seg": 2400, "resolucion": "1920x1080", "codec": "H.264", "etiquetas": ["energia", "caroni", "documental"]}'
  ),
  (
    4,
    'AUD-2026-004',
    'Entrevista sobre los Orígenes de Puerto Ordaz',
    'audio',
    '2023-11-05',
    '{"duracion_seg": 1320, "formato_archivo": "MP3", "bitrate_kbps": 192, "etiquetas": ["historia-oral", "guayana"]}'
  ),
  (
    5,
    'DOC-2026-005',
    'Catálogo de Normas para Preservación Digital',
    'documento',
    '2024-01-18',
    '{"formato_archivo": "PDF", "paginas": 42, "organismo_emisor": "Dirección de Cultura UNEG", "etiquetas": ["normativa", "archivo-historico"]}'
  );

INSERT INTO recurso_autor (recurso_id, autor_id, rol_autor) VALUES
  (1, 1, 'autor'),
  (2, 3, 'fotografo'),
  (3, 2, 'director'),
  (4, 1, 'entrevistador'),
  (5, 4, 'autor');

-- Al menos 3 recursos pertenecen a 2 colecciones simultáneamente (referencia N:M sin duplicar metadatos)
INSERT INTO recurso_coleccion (recurso_id, coleccion_id) VALUES
  (1, 1),
  (1, 3),
  (2, 1),
  (2, 2),
  (3, 2),
  (3, 3),
  (4, 1),
  (5, 3);
