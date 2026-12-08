<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$formato = strtolower(trim((string) ($_GET['formato'] ?? 'json')));
if (!in_array($formato, ['json', 'xml'], true)) {
    http_response_code(400);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(
        ['error' => 'Formato no soportado. Use ?formato=json o ?formato=xml.'],
        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    );
    exit;
}

try {
    $pdo = Database::getConnection();
    $query = new CatalogoQueryService($pdo);
    $exporter = new CatalogoExporter();

    $recursos = $query->buscarConFiltros([
        'autor_id' => (int) ($_GET['autor_id'] ?? 0),
        'coleccion_id' => (int) ($_GET['coleccion_id'] ?? 0),
        'tipo' => trim((string) ($_GET['tipo'] ?? '')),
        'etiqueta' => trim((string) ($_GET['etiqueta'] ?? '')),
        'metadato_clave' => trim((string) ($_GET['metadato_clave'] ?? '')),
        'metadato_valor' => trim((string) ($_GET['metadato_valor'] ?? '')),
    ]);

    $salida = $formato === 'xml' ? $exporter->aXml($recursos) : $exporter->aJson($recursos);

    header('Content-Type: ' . ($formato === 'xml' ? 'application/xml' : 'application/json') . '; charset=UTF-8');
    if (($_GET['descargar'] ?? '') === '1') {
        header('Content-Disposition: attachment; filename="catalogo_archivo_digital.' . $formato . '"');
    }

    echo $salida;
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['error' => 'No se pudo generar la exportación solicitada.'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}
