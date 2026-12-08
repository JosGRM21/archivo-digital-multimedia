<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/JsonValidator.php';
require_once __DIR__ . '/RecursoRepository.php';
require_once __DIR__ . '/CatalogoQueryService.php';
require_once __DIR__ . '/CatalogoExporter.php';

/**
 * Escapa cualquier valor para salida segura en HTML (prevención XSS).
 */
function e(mixed $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
