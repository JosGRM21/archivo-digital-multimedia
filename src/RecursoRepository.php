<?php
declare(strict_types=1);

class RecursoRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function guardar(array $recursoValidado): int
    {
        $fecha = $recursoValidado['fecha_publicacion'] ?? null;
        $metadatosJson = json_encode($recursoValidado['metadatos'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        try {
            $this->pdo->beginTransaction();

            $stmtRecurso = $this->pdo->prepare(
                'INSERT INTO recursos (codigo_unico, titulo, tipo_recurso, fecha_publicacion, metadatos)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmtRecurso->execute([
                $recursoValidado['codigo_unico'],
                $recursoValidado['titulo'],
                $recursoValidado['tipo_recurso'],
                $fecha,
                $metadatosJson,
            ]);

            $recursoId = (int) $this->pdo->lastInsertId();

            $stmtAutor = $this->pdo->prepare(
                'INSERT INTO recurso_autor (recurso_id, autor_id, rol_autor) VALUES (?, ?, ?)'
            );
            foreach ($recursoValidado['autores'] as $autor) {
                $stmtAutor->execute([
                    $recursoId,
                    (int) $autor['autor_id'],
                    (string) $autor['rol_autor'],
                ]);
            }

            $stmtColeccion = $this->pdo->prepare(
                'INSERT INTO recurso_coleccion (recurso_id, coleccion_id) VALUES (?, ?)'
            );
            foreach ($recursoValidado['colecciones_ids'] as $coleccionId) {
                $stmtColeccion->execute([
                    $recursoId,
                    (int) $coleccionId,
                ]);
            }

            $this->pdo->commit();
            return $recursoId;
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ((string) $e->getCode() === '23000') {
                $codigoMysql = (int) ($e->errorInfo[1] ?? 0);
                if ($codigoMysql === 1062) {
                    throw new RuntimeException('El código único ya existe en el catálogo.');
                }
                if ($codigoMysql === 1452) {
                    throw new RuntimeException('Algún autor o colección referenciado no existe en la base de datos.');
                }
                throw new RuntimeException(
                    'El código único ya existe o algún autor/colección referenciado no existe.'
                );
            }

            throw new RuntimeException('No se pudo guardar el recurso en la base de datos.');
        }
    }

    public function existeCodigo(string $codigoUnico): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM recursos WHERE codigo_unico = :codigo LIMIT 1');
        $stmt->execute([':codigo' => $codigoUnico]);
        return (bool) $stmt->fetchColumn();
    }

    public function eliminarPorCodigo(string $codigoUnico): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM recursos WHERE codigo_unico = :codigo');
        $stmt->execute([':codigo' => $codigoUnico]);
        return $stmt->rowCount() > 0;
    }
}
