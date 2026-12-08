<?php
declare(strict_types=1);

class CatalogoQueryService
{
    private const CLAVES_PERMITIDAS = [
        'isbn',
        'paginas',
        'editorial',
        'resolucion_px',
        'formato_archivo',
        'camara',
        'duracion_seg',
        'resolucion',
        'codec',
        'bitrate_kbps',
        'organismo_emisor',
    ];

    public function __construct(private PDO $pdo)
    {
    }

    public function listarTodos(): array
    {
        return $this->ejecutarConsultaRecursos(
            'SELECT id, codigo_unico, titulo, tipo_recurso, fecha_publicacion, metadatos
             FROM recursos
             ORDER BY id ASC'
        );
    }

    public function listarAutores(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, nombre_completo, nacionalidad FROM autores ORDER BY nombre_completo ASC'
        );
        $filas = $stmt->fetchAll();

        return array_map(static fn(array $row): array => [
            'id' => (int) $row['id'],
            'nombre_completo' => (string) $row['nombre_completo'],
            'nacionalidad' => $row['nacionalidad'],
        ], $filas);
    }

    public function listarColecciones(): array
    {
        $stmt = $this->pdo->query('SELECT id, nombre FROM colecciones ORDER BY nombre ASC');
        $filas = $stmt->fetchAll();

        return array_map(static fn(array $row): array => [
            'id' => (int) $row['id'],
            'nombre' => (string) $row['nombre'],
        ], $filas);
    }

    public function buscarPorAutor(int $autorId): array
    {
        return $this->ejecutarConsultaRecursos(
            'SELECT DISTINCT r.id, r.codigo_unico, r.titulo, r.tipo_recurso, r.fecha_publicacion, r.metadatos
             FROM recursos r
             INNER JOIN recurso_autor ra ON ra.recurso_id = r.id
             WHERE ra.autor_id = :autor_id
             ORDER BY r.id ASC',
            [':autor_id' => $autorId]
        );
    }

    public function buscarPorColeccion(int $coleccionId): array
    {
        return $this->ejecutarConsultaRecursos(
            'SELECT DISTINCT r.id, r.codigo_unico, r.titulo, r.tipo_recurso, r.fecha_publicacion, r.metadatos
             FROM recursos r
             INNER JOIN recurso_coleccion rc ON rc.recurso_id = r.id
             WHERE rc.coleccion_id = :coleccion_id
             ORDER BY r.id ASC',
            [':coleccion_id' => $coleccionId]
        );
    }

    public function buscarPorTipo(string $tipoRecurso): array
    {
        return $this->ejecutarConsultaRecursos(
            'SELECT id, codigo_unico, titulo, tipo_recurso, fecha_publicacion, metadatos
             FROM recursos
             WHERE tipo_recurso = :tipo
             ORDER BY id ASC',
            [':tipo' => $tipoRecurso]
        );
    }

    public function buscarPorEtiqueta(string $etiqueta): array
    {
        $etiquetaLimpia = trim($etiqueta);
        $etiquetaNormalizada = function_exists('mb_strtolower')
            ? mb_strtolower($etiquetaLimpia, 'UTF-8')
            : strtolower($etiquetaLimpia);
        $etiquetaJson = json_encode($etiquetaNormalizada, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return $this->ejecutarConsultaRecursos(
            "SELECT id, codigo_unico, titulo, tipo_recurso, fecha_publicacion, metadatos
             FROM recursos
             WHERE JSON_CONTAINS(metadatos, :etiqueta_json, '$.etiquetas')
             ORDER BY id ASC",
            [':etiqueta_json' => $etiquetaJson]
        );
    }

    public function buscarPorMetadato(string $tipoRecurso, string $claveJson, string $valor): array
    {
        if (!in_array($claveJson, self::CLAVES_PERMITIDAS, true)) {
            throw new InvalidArgumentException('Clave de metadato no permitida.');
        }

        $sql = sprintf(
            "SELECT id, codigo_unico, titulo, tipo_recurso, fecha_publicacion, metadatos
             FROM recursos
             WHERE tipo_recurso = :tipo
               AND JSON_UNQUOTE(JSON_EXTRACT(metadatos, '$.%s')) = :valor
             ORDER BY id ASC",
            $claveJson
        );

        return $this->ejecutarConsultaRecursos($sql, [
            ':tipo' => $tipoRecurso,
            ':valor' => $valor,
        ]);
    }

    public function buscarConFiltros(array $filtros): array
    {
        $joins = [];
        $where = [];
        $params = [];

        $autorId = (int) ($filtros['autor_id'] ?? 0);
        if ($autorId > 0) {
            $joins[] = 'INNER JOIN recurso_autor ra ON ra.recurso_id = r.id';
            $where[] = 'ra.autor_id = :autor_id';
            $params[':autor_id'] = $autorId;
        }

        $coleccionId = (int) ($filtros['coleccion_id'] ?? 0);
        if ($coleccionId > 0) {
            $joins[] = 'INNER JOIN recurso_coleccion rc ON rc.recurso_id = r.id';
            $where[] = 'rc.coleccion_id = :coleccion_id';
            $params[':coleccion_id'] = $coleccionId;
        }

        $tipo = trim((string) ($filtros['tipo'] ?? ''));
        if ($tipo !== '') {
            $where[] = 'r.tipo_recurso = :tipo';
            $params[':tipo'] = $tipo;
        }

        $etiqueta = trim((string) ($filtros['etiqueta'] ?? ''));
        if ($etiqueta !== '') {
            $etiquetaNorm = function_exists('mb_strtolower')
                ? mb_strtolower($etiqueta, 'UTF-8')
                : strtolower($etiqueta);
            $where[] = "JSON_CONTAINS(r.metadatos, :etiqueta_json, '$.etiquetas')";
            $params[':etiqueta_json'] = json_encode($etiquetaNorm, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }

        $clave = trim((string) ($filtros['metadato_clave'] ?? ''));
        $valor = trim((string) ($filtros['metadato_valor'] ?? ''));
        if ($clave !== '' || $valor !== '') {
            if ($clave === '' || $valor === '') {
                throw new InvalidArgumentException('Para filtrar por atributo JSON debe indicar clave y valor.');
            }
            if (!in_array($clave, self::CLAVES_PERMITIDAS, true)) {
                throw new InvalidArgumentException('Clave de metadato no permitida.');
            }
            $where[] = sprintf("JSON_UNQUOTE(JSON_EXTRACT(r.metadatos, '$.%s')) = :meta_valor", $clave);
            $params[':meta_valor'] = $valor;
        }

        $sql = 'SELECT DISTINCT r.id, r.codigo_unico, r.titulo, r.tipo_recurso, r.fecha_publicacion, r.metadatos
                FROM recursos r';
        if ($joins !== []) {
            $sql .= ' ' . implode(' ', $joins);
        }
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY r.id ASC';

        return $this->ejecutarConsultaRecursos($sql, $params);
    }

    private function ejecutarConsultaRecursos(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $this->enriquecerRecursos($stmt->fetchAll());
    }

    private function enriquecerRecursos(array $filas): array
    {
        if ($filas === []) {
            return [];
        }

        $ids = array_map(static fn(array $r): int => (int) $r['id'], $filas);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $stmtAutores = $this->pdo->prepare(
            "SELECT ra.recurso_id, a.id, a.nombre_completo, ra.rol_autor
             FROM recurso_autor ra
             INNER JOIN autores a ON a.id = ra.autor_id
             WHERE ra.recurso_id IN ({$placeholders})
             ORDER BY a.id ASC"
        );
        $stmtAutores->execute($ids);

        $autoresPorRecurso = [];
        foreach ($stmtAutores->fetchAll() as $row) {
            $autoresPorRecurso[(int) $row['recurso_id']][] = [
                'id' => (int) $row['id'],
                'nombre_completo' => (string) $row['nombre_completo'],
                'rol_autor' => (string) $row['rol_autor'],
            ];
        }

        $stmtColecciones = $this->pdo->prepare(
            "SELECT rc.recurso_id, c.id, c.nombre
             FROM recurso_coleccion rc
             INNER JOIN colecciones c ON c.id = rc.coleccion_id
             WHERE rc.recurso_id IN ({$placeholders})
             ORDER BY c.id ASC"
        );
        $stmtColecciones->execute($ids);

        $coleccionesPorRecurso = [];
        foreach ($stmtColecciones->fetchAll() as $row) {
            $coleccionesPorRecurso[(int) $row['recurso_id']][] = [
                'id' => (int) $row['id'],
                'nombre' => (string) $row['nombre'],
            ];
        }

        return array_map(static function (array $row) use ($autoresPorRecurso, $coleccionesPorRecurso): array {
            $id = (int) $row['id'];
            return [
                'id' => $id,
                'codigo_unico' => (string) $row['codigo_unico'],
                'titulo' => (string) $row['titulo'],
                'tipo_recurso' => (string) $row['tipo_recurso'],
                'fecha_publicacion' => $row['fecha_publicacion'],
                'metadatos' => json_decode((string) $row['metadatos'], true, 512, JSON_THROW_ON_ERROR),
                'autores' => $autoresPorRecurso[$id] ?? [],
                'colecciones' => $coleccionesPorRecurso[$id] ?? [],
            ];
        }, $filas);
    }
}
