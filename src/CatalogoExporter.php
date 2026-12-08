<?php
declare(strict_types=1);

class CatalogoExporter
{
    public function aJson(array $recursos): string
    {
        $payload = [
            'total' => count($recursos),
            'generado_en' => date(DATE_ATOM),
            'recursos' => array_values($recursos),
        ];

        return json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public function aXml(array $recursos): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $catalogo = $dom->createElement('catalogo');
        $catalogo->setAttribute('total', (string) count($recursos));
        $catalogo->setAttribute('generado_en', date(DATE_ATOM));
        $dom->appendChild($catalogo);

        foreach ($recursos as $recurso) {
            $nodoRecurso = $dom->createElement('recurso');
            $nodoRecurso->setAttribute('id', (string) ($recurso['id'] ?? ''));
            $nodoRecurso->setAttribute('codigo', (string) ($recurso['codigo_unico'] ?? ''));
            $nodoRecurso->setAttribute('tipo', (string) ($recurso['tipo_recurso'] ?? ''));
            $catalogo->appendChild($nodoRecurso);

            $nodoTitulo = $dom->createElement('titulo');
            $nodoTitulo->appendChild($dom->createTextNode((string) ($recurso['titulo'] ?? '')));
            $nodoRecurso->appendChild($nodoTitulo);

            $nodoFecha = $dom->createElement('fecha_publicacion');
            $fecha = $recurso['fecha_publicacion'] ?? null;
            if ($fecha !== null && $fecha !== '') {
                $nodoFecha->appendChild($dom->createTextNode((string) $fecha));
            }
            $nodoRecurso->appendChild($nodoFecha);

            // Contenedor plural obligatorio <autores> incluso con 0 o 1 elemento
            $nodoAutores = $dom->createElement('autores');
            foreach ($recurso['autores'] ?? [] as $autor) {
                $nodoAutor = $dom->createElement('autor');
                $nodoAutor->setAttribute('id', (string) ($autor['id'] ?? ''));
                $nodoAutor->setAttribute('rol', (string) ($autor['rol_autor'] ?? ''));
                $nodoAutor->appendChild($dom->createTextNode((string) ($autor['nombre_completo'] ?? '')));
                $nodoAutores->appendChild($nodoAutor);
            }
            $nodoRecurso->appendChild($nodoAutores);

            // Contenedor plural obligatorio <colecciones> incluso con 0 o 1 elemento
            $nodoColecciones = $dom->createElement('colecciones');
            foreach ($recurso['colecciones'] ?? [] as $coleccion) {
                $nodoColeccion = $dom->createElement('coleccion');
                $nodoColeccion->setAttribute('id', (string) ($coleccion['id'] ?? ''));
                $nodoColeccion->appendChild($dom->createTextNode((string) ($coleccion['nombre'] ?? '')));
                $nodoColecciones->appendChild($nodoColeccion);
            }
            $nodoRecurso->appendChild($nodoColecciones);

            // Contenedor <metadatos> con atributos variables y <etiquetas> siempre plural
            $nodoMetadatos = $dom->createElement('metadatos');
            foreach ($recurso['metadatos'] ?? [] as $clave => $valor) {
                if ($clave === 'etiquetas' && is_array($valor)) {
                    $nodoEtiquetas = $dom->createElement('etiquetas');
                    foreach ($valor as $etiqueta) {
                        $nodoEtiqueta = $dom->createElement('etiqueta');
                        $nodoEtiqueta->appendChild($dom->createTextNode((string) $etiqueta));
                        $nodoEtiquetas->appendChild($nodoEtiqueta);
                    }
                    $nodoMetadatos->appendChild($nodoEtiquetas);
                    continue;
                }

                if (is_array($valor)) {
                    $nodoLista = $dom->createElement((string) $clave);
                    foreach ($valor as $item) {
                        $nodoItem = $dom->createElement('item');
                        $textoItem = (is_scalar($item) || $item === null)
                            ? (string) ($item ?? '')
                            : json_encode($item, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                        $nodoItem->appendChild($dom->createTextNode($textoItem));
                        $nodoLista->appendChild($nodoItem);
                    }
                    $nodoMetadatos->appendChild($nodoLista);
                    continue;
                }

                $texto = is_bool($valor) ? ($valor ? 'true' : 'false') : (string) ($valor ?? '');
                $nodoCampo = $dom->createElement((string) $clave);
                $nodoCampo->appendChild($dom->createTextNode($texto));
                $nodoMetadatos->appendChild($nodoCampo);
            }
            $nodoRecurso->appendChild($nodoMetadatos);
        }

        return $dom->saveXML() ?: '';
    }
}
