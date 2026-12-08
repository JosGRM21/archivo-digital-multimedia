<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

function limpiarPruebas(RecursoRepository $repo): void
{
    $codigos = [
        'LIB-2026-101',
        'FOT-2026-102',
        'VID-2026-103',
        'AUD-2026-104',
        'DOC-2026-105',
        'LIM-2026-201',
        'LIM-2026-202',
        'LIM-2026-999',
    ];
    foreach ($codigos as $codigo) {
        $repo->eliminarPorCodigo($codigo);
    }
}

$pdo = Database::getConnection();
$validator = new JsonValidator();
$repo = new RecursoRepository($pdo);
$query = new CatalogoQueryService($pdo);
$exporter = new CatalogoExporter();

$pasados = 0;
$fallidos = 0;

$verificar = static function (string $caso, string $esperado, string $obtenido, bool $ok) use (&$pasados, &$fallidos): void {
    $estado = $ok ? 'PASSED' : 'FAILED';
    if ($ok) {
        $pasados++;
    } else {
        $fallidos++;
    }
    echo sprintf("%-42s | %-28s | %-28s | %s\n", $caso, $esperado, $obtenido, $estado);
};

echo str_repeat('-', 115) . "\n";
echo sprintf("%-42s | %-28s | %-28s | %s\n", 'Caso de Prueba', 'Esperado', 'Obtenido', 'Estado');
echo str_repeat('-', 115) . "\n";

limpiarPruebas($repo);

try {
    // 1. Casos válidos (5 tipos)
    $validos = [
        'libro_valido.json',
        'fotografia_valida.json',
        'video_valido.json',
        'audio_valido.json',
        'documento_valido.json',
    ];
    foreach ($validos as $archivo) {
        $raw = (string) file_get_contents(__DIR__ . '/../data/validos/' . $archivo);
        $res = $validator->validateJsonString($raw);
        $id = $res['valido'] ? $repo->guardar($res['datos']) : 0;
        $verificar("Valido: {$archivo}", 'valido=true e insertado', ($res['valido'] && $id > 0) ? "valido=true id={$id}" : implode('; ', $res['errores']), $res['valido'] && $id > 0);
    }

    // 2. Casos inválidos (3 archivos + casos borde de validación)
    $invalidos = [
        'falta_campo_obligatorio.json',
        'tipo_dato_invalido.json',
        'json_malformado.json',
    ];
    foreach ($invalidos as $archivo) {
        $raw = (string) file_get_contents(__DIR__ . '/../data/invalidos/' . $archivo);
        $res = $validator->validateJsonString($raw);
        $verificar("Invalido: {$archivo}", 'valido=false', $res['valido'] ? 'valido=true' : 'valido=false', $res['valido'] === false);
    }

    $baseLibro = json_decode((string) file_get_contents(__DIR__ . '/../data/validos/libro_valido.json'), true, 512, JSON_THROW_ON_ERROR);

    foreach (['autores', 'colecciones_ids', 'metadatos'] as $campoRaiz) {
        $sinCampo = $baseLibro;
        unset($sinCampo[$campoRaiz]);
        $resSin = $validator->validateJsonString(json_encode($sinCampo, JSON_THROW_ON_ERROR));
        $okSin = $resSin['valido'] === false && $resSin['errores'] !== [];
        $verificar("Invalido: falta {$campoRaiz}", 'valido=false con error', $okSin ? 'rechazado con mensaje' : 'fallo', $okSin);
    }

    $rawObjEnArreglo = str_replace('"colecciones_ids": [1, 3]', '"colecciones_ids": {"0": 1}', (string) file_get_contents(__DIR__ . '/../data/validos/libro_valido.json'));
    $resObjArr = $validator->validateJsonString($rawObjEnArreglo);
    $verificar('Invalido: objeto {} en colecciones_ids', 'valido=false', $resObjArr['valido'] ? 'valido=true' : 'valido=false', $resObjArr['valido'] === false);

    $fechaMala = $baseLibro;
    $fechaMala['fecha_publicacion'] = '2026-02-31';
    $resFecha = $validator->validateArray($fechaMala);
    $verificar('Invalido: fecha 2026-02-31 inexistente', 'valido=false', $resFecha['valido'] ? 'valido=true' : 'valido=false', $resFecha['valido'] === false);

    $autorDup = $baseLibro;
    $autorDup['autores'] = [
        ['autor_id' => 1, 'rol_autor' => 'autor'],
        ['autor_id' => 1, 'rol_autor' => 'autor'],
    ];
    $resAutDup = $validator->validateArray($autorDup);
    $verificar('Invalido: autor+rol duplicado', 'valido=false', $resAutDup['valido'] ? 'valido=true' : 'valido=false', $resAutDup['valido'] === false);

    // 3. Casos límite (2 archivos)
    $rawMulti = (string) file_get_contents(__DIR__ . '/../data/limites/recurso_multiples_colecciones.json');
    $resMulti = $validator->validateJsonString($rawMulti);
    $idMulti = $resMulti['valido'] ? $repo->guardar($resMulti['datos']) : 0;
    $colsMulti = $query->buscarPorColeccion(1);
    $encontradoMulti = array_values(array_filter($colsMulti, static fn(array $r): bool => $r['codigo_unico'] === 'LIM-2026-201'));
    $totalCols = count($encontradoMulti[0]['colecciones'] ?? []);
    $verificar('Limite: multiples colecciones', '1 recurso en 3 colecciones', "id={$idMulti}, cols={$totalCols}", $resMulti['valido'] && $idMulti > 0 && $totalCols === 3);

    $rawXss = (string) file_get_contents(__DIR__ . '/../data/limites/opcionales_y_xss.json');
    $resXss = $validator->validateJsonString($rawXss);
    $idXss = $resXss['valido'] ? $repo->guardar($resXss['datos']) : 0;
    $verificar('Limite: opcional nulo + unicode/XSS', 'valido=true e insertado', $resXss['valido'] ? "valido=true id={$idXss}" : 'fallo', $resXss['valido'] && $idXss > 0);

    // 4. Consultas y Exportación JSON / XML
    $porAutor = $query->buscarPorAutor(1);
    $verificar('Consulta: buscarPorAutor(1)', '>= 2 recursos', count($porAutor) . ' recursos', count($porAutor) >= 2);

    $porColeccion = $query->buscarPorColeccion(1);
    $verificar('Consulta: buscarPorColeccion(1)', '>= 3 recursos', count($porColeccion) . ' recursos', count($porColeccion) >= 3);

    $porTipo = $query->buscarPorTipo('libro');
    $verificar('Consulta: buscarPorTipo(libro)', '>= 2 libros', count($porTipo) . ' libros', count($porTipo) >= 2);

    $porEtiqueta = $query->buscarPorEtiqueta('PATRIMONIO');
    $verificar('Consulta: JSON_CONTAINS PATRIMONIO', '>= 3 recursos', count($porEtiqueta) . ' recursos', count($porEtiqueta) >= 3);

    $porMeta = $query->buscarPorMetadato('libro', 'editorial', 'Fondo Editorial UNEG');
    $verificar('Consulta: JSON_EXTRACT editorial', '>= 2 libros', count($porMeta) . ' libros', count($porMeta) >= 2);

    $combinados = $query->buscarConFiltros(['autor_id' => 1, 'tipo' => 'libro']);
    $todosSonLibros = $combinados !== [] && count(array_filter($combinados, static fn(array $r): bool => $r['tipo_recurso'] === 'libro')) === count($combinados);
    $verificar('Consulta: filtros combinados', 'solo libros de autor 1', count($combinados) . ' libros', $todosSonLibros);

    $todos = $query->listarTodos();
    $jsonOut = $exporter->aJson($todos);
    $jsonDec = json_decode($jsonOut, true, 512, JSON_THROW_ON_ERROR);
    $verificar('Exportacion: aJson()', 'total coincide', 'total=' . $jsonDec['total'], $jsonDec['total'] === count($todos));

    $xmlOut = $exporter->aXml($query->buscarPorTipo('audio'));
    $dom = new DOMDocument();
    $xmlValido = $dom->loadXML($xmlOut);
    $tieneContenedorCols = str_contains($xmlOut, '<colecciones>') && str_contains($xmlOut, '<autores>');
    $verificar('Exportacion: aXml() + contenedores', 'XML valido con plurales', ($xmlValido && $tieneContenedorCols) ? 'XML OK' : 'XML invalido', $xmlValido && $tieneContenedorCols);

    $soloXss = array_values(array_filter($todos, static fn(array $r): bool => $r['codigo_unico'] === 'LIM-2026-202'));
    $xmlXss = $exporter->aXml($soloXss);
    $domXss = new DOMDocument();
    $xmlXssOk = $domXss->loadXML($xmlXss) && str_contains($xmlXss, '&lt;script&gt;');
    $verificar('Exportacion: aXml() escapa XSS', 'XML bien formado', $xmlXssOk ? 'XML XSS OK' : 'XML roto', $xmlXssOk);

    // 5. Seguridad e integridad
    $duplicadoBloqueado = false;
    try {
        $repo->guardar($baseLibro);
    } catch (RuntimeException) {
        $duplicadoBloqueado = true;
    }
    $verificar('Integridad: codigo_unico duplicado', 'RuntimeException', $duplicadoBloqueado ? 'RuntimeException' : 'no bloqueo', $duplicadoBloqueado);
    $sqliBloqueado = false;
    try {
        $query->buscarPorMetadato('libro', "isbn') OR 1=1 --", 'x');
    } catch (InvalidArgumentException) {
        $sqliBloqueado = true;
    }
    $verificar('Seguridad: lista blanca JSON_EXTRACT', 'InvalidArgumentException', $sqliBloqueado ? 'InvalidArgumentException' : 'no bloqueo', $sqliBloqueado);

    $escapado = e("<script>alert('xss')</script>");
    $xssSeguro = !str_contains($escapado, '<script>') && str_contains($escapado, '&lt;script&gt;');
    $verificar('Seguridad: escape HTML e()', '&lt;script&gt;', $xssSeguro ? 'escapado' : 'sin escapar', $xssSeguro);

    $rollbackOk = false;
    $malFk = $resMulti['datos'];
    $malFk['codigo_unico'] = 'LIM-2026-999';
    $malFk['colecciones_ids'] = [999];
    try {
        $repo->guardar($malFk);
    } catch (RuntimeException) {
        $rollbackOk = !$repo->existeCodigo('LIM-2026-999');
    }
    $verificar('Seguridad: rollback FK inexistente', 'RuntimeException sin fila', $rollbackOk ? 'rollback limpio' : 'dejo fila o no fallo', $rollbackOk);
} finally {
    limpiarPruebas($repo);
}

echo str_repeat('-', 115) . "\n";
echo "Resumen QC: Total=" . ($pasados + $fallidos) . " | PASSED={$pasados} | FAILED={$fallidos}\n";
exit($fallidos === 0 ? 0 : 1);
