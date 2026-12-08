<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$errorConexion = null;
$mensajeExito = null;
$erroresValidacion = [];
$payloadTexto = '';
$recursos = [];
$autores = [];
$colecciones = [];

// Lista blanca de ejemplos precargables desde data/
$ejemplosDisponibles = [
    'validos/libro_valido.json' => 'Válido: Libro (LIB-2026-101)',
    'validos/fotografia_valida.json' => 'Válido: Fotografía (FOT-2026-102)',
    'validos/video_valido.json' => 'Válido: Video (VID-2026-103)',
    'validos/audio_valido.json' => 'Válido: Audio (AUD-2026-104)',
    'validos/documento_valido.json' => 'Válido: Documento (DOC-2026-105)',
    'invalidos/falta_campo_obligatorio.json' => 'Inválido: Falta ISBN',
    'invalidos/tipo_dato_invalido.json' => 'Inválido: Tipo de dato erróneo',
    'invalidos/json_malformado.json' => 'Inválido: JSON malformado',
    'limites/recurso_multiples_colecciones.json' => 'Límite: 3 colecciones (LIM-2026-201)',
    'limites/opcionales_y_xss.json' => 'Límite: Opcional nulo + XSS (LIM-2026-202)',
];

$autorId = (int) ($_GET['autor_id'] ?? 0);
$coleccionId = (int) ($_GET['coleccion_id'] ?? 0);
$tipo = trim((string) ($_GET['tipo'] ?? ''));
$etiqueta = trim((string) ($_GET['etiqueta'] ?? ''));
$metadatoClave = trim((string) ($_GET['metadato_clave'] ?? ''));
$metadatoValor = trim((string) ($_GET['metadato_valor'] ?? ''));

$guardadoId = (int) ($_GET['guardado'] ?? 0);
if ($guardadoId > 0) {
    $mensajeExito = "Recurso guardado correctamente con ID #{$guardadoId}.";
}

$ejemploElegido = (string) ($_GET['cargar_ejemplo'] ?? '');
if ($ejemploElegido !== '' && array_key_exists($ejemploElegido, $ejemplosDisponibles)) {
    $rutaEjemplo = __DIR__ . '/../data/' . $ejemploElegido;
    if (is_file($rutaEjemplo)) {
        $payloadTexto = (string) file_get_contents($rutaEjemplo);
    }
}

$pdo = null;
try {
    $pdo = Database::getConnection();
} catch (Throwable $ex) {
    $errorConexion = 'Error de configuración o conexión con la base de datos. Verifique sus variables de entorno (.env) y que MySQL esté activo.';
}

if ($pdo !== null) {
    try {
        $query = new CatalogoQueryService($pdo);
        $validator = new JsonValidator();
        $repo = new RecursoRepository($pdo);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $payloadTexto = (string) ($_POST['payload_json'] ?? '');
            $resultado = $validator->validateJsonString($payloadTexto);

            if (!$resultado['valido']) {
                $erroresValidacion = $resultado['errores'];
            } else {
                try {
                    $nuevoId = $repo->guardar($resultado['datos']);
                    header('Location: index.php?guardado=' . $nuevoId);
                    exit;
                } catch (RuntimeException $ex) {
                    $erroresValidacion[] = $ex->getMessage();
                }
            }
        }

        $autores = $query->listarAutores();
        $colecciones = $query->listarColecciones();

        try {
            $recursos = $query->buscarConFiltros([
                'autor_id' => $autorId,
                'coleccion_id' => $coleccionId,
                'tipo' => $tipo,
                'etiqueta' => $etiqueta,
                'metadato_clave' => $metadatoClave,
                'metadato_valor' => $metadatoValor,
            ]);
        } catch (InvalidArgumentException $ex) {
            $erroresValidacion[] = $ex->getMessage();
            $recursos = $query->listarTodos();
        }
    } catch (Throwable $ex) {
        $erroresValidacion[] = 'Ocurrió un error interno al procesar la solicitud.';
    }
}

$filtrosExport = array_filter([
    'autor_id' => $autorId > 0 ? $autorId : null,
    'coleccion_id' => $coleccionId > 0 ? $coleccionId : null,
    'tipo' => $tipo !== '' ? $tipo : null,
    'etiqueta' => $etiqueta !== '' ? $etiqueta : null,
    'metadato_clave' => $metadatoClave !== '' ? $metadatoClave : null,
    'metadato_valor' => $metadatoValor !== '' ? $metadatoValor : null,
], static fn(mixed $v): bool => $v !== null);

$qsFiltros = $filtrosExport !== [] ? '&' . http_build_query($filtrosExport) : '';
$tiposRecurso = ['libro', 'fotografia', 'video', 'audio', 'documento'];
$clavesMetadatos = ['isbn', 'paginas', 'editorial', 'resolucion_px', 'formato_archivo', 'camara', 'duracion_seg', 'resolucion', 'codec', 'bitrate_kbps', 'organismo_emisor'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archivo Digital y Catálogo Multimedia — Equipo 5</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <h1>Archivo Digital y Catálogo Multimedia (Equipo 5)</h1>
    <p>Modelo híbrido MySQL (Tablas N:M + columna <code>JSON</code>) · Validación JSON Schema · Exportación XML</p>

    <?php if ($errorConexion !== null): ?>
        <div class="err"><?= e($errorConexion) ?></div>
    <?php else: ?>

        <?php if ($mensajeExito !== null): ?>
            <div class="ok"><?= e($mensajeExito) ?></div>
        <?php endif; ?>

        <?php if ($erroresValidacion !== []): ?>
            <div class="err">
                <strong>Se encontraron errores:</strong>
                <ul>
                    <?php foreach ($erroresValidacion as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <section class="card">
            <h2>1. Consultar Catálogo</h2>
            <form method="get" class="grid">
                <div>
                    <label for="autor_id">Autor</label>
                    <select id="autor_id" name="autor_id">
                        <option value="">-- Todos --</option>
                        <?php foreach ($autores as $a): ?>
                            <option value="<?= e($a['id']) ?>" <?= $autorId === $a['id'] ? 'selected' : '' ?>>
                                <?= e($a['nombre_completo']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="coleccion_id">Colección</label>
                    <select id="coleccion_id" name="coleccion_id">
                        <option value="">-- Todas --</option>
                        <?php foreach ($colecciones as $c): ?>
                            <option value="<?= e($c['id']) ?>" <?= $coleccionId === $c['id'] ? 'selected' : '' ?>>
                                <?= e($c['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="tipo">Tipo de recurso</label>
                    <select id="tipo" name="tipo">
                        <option value="">-- Todos --</option>
                        <?php foreach ($tiposRecurso as $t): ?>
                            <option value="<?= e($t) ?>" <?= $tipo === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="etiqueta">Etiqueta JSON</label>
                    <input id="etiqueta" name="etiqueta" type="text" placeholder="Ej: patrimonio" value="<?= e($etiqueta) ?>">
                </div>
                <div>
                    <label for="metadato_clave">Atributo JSON</label>
                    <select id="metadato_clave" name="metadato_clave">
                        <option value="">-- Clave --</option>
                        <?php foreach ($clavesMetadatos as $clave): ?>
                            <option value="<?= e($clave) ?>" <?= $metadatoClave === $clave ? 'selected' : '' ?>><?= e($clave) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="metadato_valor">Valor del atributo JSON</label>
                    <input id="metadato_valor" name="metadato_valor" type="text" placeholder="Ej: Fondo Editorial UNEG" value="<?= e($metadatoValor) ?>">
                </div>
                <div>
                    <button class="btn" type="submit">Filtrar</button>
                    <a class="btn btn-sec" href="index.php">Limpiar</a>
                </div>
            </form>
        </section>

        <section class="card">
            <h2>2. Resultados (<?= count($recursos) ?>)</h2>
            <p>
                Exportar vista actual:
                <a class="btn" href="exportar.php?formato=json<?= e($qsFiltros) ?>" target="_blank">Ver JSON</a>
                <a class="btn" href="exportar.php?formato=xml<?= e($qsFiltros) ?>" target="_blank">Ver XML</a>
                <a class="btn btn-sec" href="exportar.php?formato=json&descargar=1<?= e($qsFiltros) ?>">Descargar JSON</a>
                <a class="btn btn-sec" href="exportar.php?formato=xml&descargar=1<?= e($qsFiltros) ?>">Descargar XML</a>
            </p>
            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Título</th>
                        <th>Tipo</th>
                        <th>Fecha</th>
                        <th>Autores</th>
                        <th>Colecciones</th>
                        <th>Metadatos JSON y Etiquetas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recursos === []): ?>
                        <tr><td colspan="7">No se encontraron recursos para el filtro seleccionado.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recursos as $r): ?>
                            <tr>
                                <td><strong><?= e($r['codigo_unico']) ?></strong></td>
                                <td><?= e($r['titulo']) ?></td>
                                <td><?= e($r['tipo_recurso']) ?></td>
                                <td><?= e($r['fecha_publicacion'] ?? 'No especificada') ?></td>
                                <td>
                                    <?php foreach ($r['autores'] as $au): ?>
                                        <div><?= e($au['nombre_completo']) ?> (<?= e($au['rol_autor']) ?>)</div>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <?php foreach ($r['colecciones'] as $col): ?>
                                        <span class="badge"><?= e($col['nombre']) ?></span>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <?php foreach ($r['metadatos'] as $k => $v): ?>
                                        <?php if ($k === 'etiquetas' && is_array($v)): ?>
                                            <div><strong>etiquetas:</strong> <?= e(implode(', ', $v)) ?></div>
                                        <?php else: ?>
                                            <?php
                                            $textoMeta = is_bool($v)
                                                ? ($v ? 'true' : 'false')
                                                : (is_array($v) ? implode(', ', $v) : $v);
                                            ?>
                                            <div><strong><?= e($k) ?>:</strong> <?= e($textoMeta) ?></div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <section class="card">
            <h2>3. Validar y Registrar Recurso (JSON)</h2>
            <form method="get" style="margin-bottom: 12px;">
                <label for="cargar_ejemplo">Precargar ejemplo de prueba (<code>data/</code>):</label>
                <div style="display:flex; gap:8px;">
                    <select id="cargar_ejemplo" name="cargar_ejemplo">
                        <option value="">-- Seleccione un archivo de prueba --</option>
                        <?php foreach ($ejemplosDisponibles as $ruta => $tituloEj): ?>
                            <option value="<?= e($ruta) ?>" <?= $ejemploElegido === $ruta ? 'selected' : '' ?>>
                                <?= e($tituloEj) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-sec" type="submit">Cargar</button>
                </div>
            </form>

            <form method="post">
                <label for="payload_json">Documento JSON del recurso:</label>
                <textarea id="payload_json" name="payload_json" required><?= e($payloadTexto) ?></textarea>
                <div style="margin-top: 10px;">
                    <button class="btn" type="submit">Validar con JSON Schema y Guardar</button>
                </div>
            </form>
        </section>

    <?php endif; ?>
</body>
</html>
