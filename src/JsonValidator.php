<?php
declare(strict_types=1);

class JsonValidator
{
    private array $schema;

    public function __construct(?string $schemaPath = null)
    {
        $ruta = $schemaPath ?? (__DIR__ . '/../schemas/recurso.schema.json');
        if (!is_file($ruta)) {
            throw new RuntimeException('No se encontró el archivo JSON Schema.');
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new RuntimeException('No se pudo leer el archivo JSON Schema.');
        }

        $this->schema = json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Decodifica una cadena JSON cruda, verifica objetos JSON reales y valida contra el schema.
     *
     * @return array{valido: bool, datos: ?array, errores: string[]}
     */
    public function validateJsonString(string $rawJson): array
    {
        try {
            $objeto = json_decode($rawJson, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            return [
                'valido' => false,
                'datos' => null,
                'errores' => ['JSON malformado: ' . $e->getMessage()],
            ];
        }

        if (!is_object($objeto)) {
            return [
                'valido' => false,
                'datos' => null,
                'errores' => ['La raíz del documento JSON debe ser un objeto {}.'],
            ];
        }

        if (property_exists($objeto, 'metadatos') && !is_object($objeto->metadatos)) {
            return [
                'valido' => false,
                'datos' => null,
                'errores' => ['El campo metadatos debe ser un objeto JSON {}.'],
            ];
        }

        if (property_exists($objeto, 'autores') && !is_array($objeto->autores)) {
            return [
                'valido' => false,
                'datos' => null,
                'errores' => ['El campo autores debe ser un arreglo JSON [].'],
            ];
        }

        if (property_exists($objeto, 'colecciones_ids') && !is_array($objeto->colecciones_ids)) {
            return [
                'valido' => false,
                'datos' => null,
                'errores' => ['El campo colecciones_ids debe ser un arreglo JSON [].'],
            ];
        }

        if (property_exists($objeto, 'metadatos')
            && is_object($objeto->metadatos)
            && property_exists($objeto->metadatos, 'etiquetas')
            && !is_array($objeto->metadatos->etiquetas)
        ) {
            return [
                'valido' => false,
                'datos' => null,
                'errores' => ['El campo metadatos.etiquetas debe ser un arreglo JSON [].'],
            ];
        }

        if (property_exists($objeto, 'autores') && is_array($objeto->autores)) {
            foreach ($objeto->autores as $idx => $autor) {
                if (!is_object($autor)) {
                    return [
                        'valido' => false,
                        'datos' => null,
                        'errores' => ["El elemento autores[$idx] debe ser un objeto JSON {}."],
                    ];
                }
            }
        }

        $datos = json_decode($rawJson, true, 512, JSON_THROW_ON_ERROR);
        return $this->validateArray($datos);
    }

    /**
     * Valida un arreglo asociativo en 3 pasos lineales guiados por recurso.schema.json.
     *
     * @return array{valido: bool, datos: ?array, errores: string[]}
     */
    public function validateArray(array $data): array
    {
        $errores = [];

        // Paso 1: Raíz y referencias relacionales (autores, colecciones_ids)
        $this->validarObjeto($data, $this->schema, '', $errores, ['autores', 'colecciones_ids', 'metadatos']);

        if (array_key_exists('autores', $data)) {
            $reglaAutores = $this->schema['properties']['autores'] ?? [];
            $this->validarArreglo($data['autores'], $reglaAutores, 'autores', $errores);
            if (is_array($data['autores']) && array_is_list($data['autores'])) {
                $reglaItem = $reglaAutores['items'] ?? [];
                foreach ($data['autores'] as $i => $autor) {
                    if (!is_array($autor) || (array_is_list($autor) && $autor !== [])) {
                        $errores[] = "El elemento autores[$i] debe ser un objeto.";
                        continue;
                    }
                    $this->validarObjeto($autor, $reglaItem, "autores[$i]", $errores);
                }
            }
        }

        if (array_key_exists('colecciones_ids', $data)) {
            $reglaCol = $this->schema['properties']['colecciones_ids'] ?? [];
            $this->validarArreglo($data['colecciones_ids'], $reglaCol, 'colecciones_ids', $errores);
        }

        // Paso 2: Etiquetas obligatorias dentro de metadatos
        if (!array_key_exists('metadatos', $data)) {
            return ['valido' => false, 'datos' => null, 'errores' => $errores];
        }

        if (!is_array($data['metadatos']) || (array_is_list($data['metadatos']) && $data['metadatos'] !== [])) {
            $errores[] = 'El campo metadatos debe ser un objeto.';
            return ['valido' => false, 'datos' => null, 'errores' => $errores];
        }

        $reglaMetadatosBase = $this->schema['properties']['metadatos'] ?? [];
        if (in_array('etiquetas', $reglaMetadatosBase['required'] ?? [], true)
            && !array_key_exists('etiquetas', $data['metadatos'])
        ) {
            $errores[] = 'Falta el campo obligatorio: metadatos.etiquetas';
        } elseif (array_key_exists('etiquetas', $data['metadatos'])) {
            $reglaEtiquetas = $reglaMetadatosBase['properties']['etiquetas'] ?? [];
            $this->validarArreglo($data['metadatos']['etiquetas'], $reglaEtiquetas, 'metadatos.etiquetas', $errores);
        }

        // Paso 3: Bloque condicional de metadatos en allOf según tipo_recurso
        $tipo = $data['tipo_recurso'] ?? null;
        if (is_string($tipo)) {
            $reglaTipo = $this->buscarReglaPorTipo($tipo);
            if ($reglaTipo !== null) {
                $this->validarObjeto($data['metadatos'], $reglaTipo, 'metadatos', $errores, ['etiquetas']);
            }
        }

        return [
            'valido' => $errores === [],
            'datos' => $errores === [] ? $data : null,
            'errores' => $errores,
        ];
    }

    private function buscarReglaPorTipo(string $tipo): ?array
    {
        foreach ($this->schema['allOf'] ?? [] as $bloque) {
            $const = $bloque['if']['properties']['tipo_recurso']['const'] ?? null;
            if ($const === $tipo) {
                return $bloque['then']['properties']['metadatos'] ?? null;
            }
        }
        return null;
    }

    private function validarObjeto(
        array $objeto,
        array $regla,
        string $prefijo,
        array &$errores,
        array $omitirPropiedades = []
    ): void {
        $ruta = static fn(string $campo): string => $prefijo === '' ? $campo : "{$prefijo}.{$campo}";

        foreach ($regla['required'] ?? [] as $campoReq) {
            if (!array_key_exists($campoReq, $objeto)) {
                $mensaje = 'Falta el campo obligatorio: ' . $ruta($campoReq);
                if (!in_array($mensaje, $errores, true)) {
                    $errores[] = $mensaje;
                }
            }
        }

        $propiedades = $regla['properties'] ?? [];
        if (($regla['additionalProperties'] ?? true) === false) {
            foreach (array_keys($objeto) as $clave) {
                if (!array_key_exists((string) $clave, $propiedades)) {
                    $errores[] = 'Campo adicional no permitido: ' . $ruta((string) $clave);
                }
            }
        }

        foreach ($propiedades as $nombre => $reglaCampo) {
            if (in_array($nombre, $omitirPropiedades, true) || !array_key_exists($nombre, $objeto)) {
                continue;
            }
            $this->validarEscalar($objeto[$nombre], $reglaCampo, $ruta($nombre), $errores);
        }
    }

    private function validarArreglo(mixed $valor, array $regla, string $ruta, array &$errores): void
    {
        if (!is_array($valor) || !array_is_list($valor)) {
            $errores[] = "El campo {$ruta} debe ser un arreglo.";
            return;
        }

        if (isset($regla['minItems']) && count($valor) < (int) $regla['minItems']) {
            $errores[] = "El campo {$ruta} requiere al menos {$regla['minItems']} elemento(s).";
        }

        if (($regla['uniqueItems'] ?? false) === true) {
            $vistos = [];
            foreach ($valor as $item) {
                if (is_array($item)) {
                    ksort($item);
                }
                $firma = json_encode($item, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                if (isset($vistos[$firma])) {
                    $errores[] = "El campo {$ruta} no puede contener elementos duplicados.";
                    break;
                }
                $vistos[$firma] = true;
            }
        }

        if (isset($regla['items']) && ($regla['items']['type'] ?? null) !== 'object') {
            foreach ($valor as $idx => $item) {
                $this->validarEscalar($item, $regla['items'], "{$ruta}[{$idx}]", $errores);
            }
        }
    }

    private function validarEscalar(mixed $valor, array $regla, string $ruta, array &$errores): void
    {
        if (isset($regla['type'])) {
            $tiposPermitidos = is_array($regla['type']) ? $regla['type'] : [$regla['type']];
            $tipoActual = $this->detectarTipo($valor);
            $valido = in_array($tipoActual, $tiposPermitidos, true)
                || ($tipoActual === 'integer' && in_array('number', $tiposPermitidos, true));

            if (!$valido) {
                $errores[] = "Tipo inválido en {$ruta}: se esperaba " . implode('|', $tiposPermitidos) . " y llegó {$tipoActual}.";
                return;
            }
        }

        if ($valor === null) {
            return;
        }

        if (isset($regla['enum']) && !in_array($valor, $regla['enum'], true)) {
            $errores[] = "Valor no permitido en {$ruta}. Opciones: " . implode(', ', $regla['enum']) . '.';
        }

        if (is_string($valor)) {
            $len = function_exists('mb_strlen') ? mb_strlen($valor, 'UTF-8') : strlen($valor);
            if (isset($regla['minLength']) && trim($valor) === '') {
                $errores[] = "El campo {$ruta} no puede estar vacío ni contener solo espacios.";
            } elseif (isset($regla['minLength']) && $len < (int) $regla['minLength']) {
                $errores[] = "El campo {$ruta} debe tener al menos {$regla['minLength']} caracteres.";
            }
            if (isset($regla['maxLength']) && $len > (int) $regla['maxLength']) {
                $errores[] = "El campo {$ruta} supera el máximo de {$regla['maxLength']} caracteres.";
            }
            if (isset($regla['pattern'])) {
                $regex = '~' . str_replace('~', '\~', (string) $regla['pattern']) . '~u';
                if (preg_match($regex, $valor) !== 1) {
                    $errores[] = "El campo {$ruta} no cumple el formato esperado.";
                } elseif ($ruta === 'fecha_publicacion' && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valor, $m) === 1) {
                    if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                        $errores[] = 'El campo fecha_publicacion no es una fecha válida del calendario.';
                    }
                }
            }
        }

        if ((is_int($valor) || is_float($valor)) && isset($regla['minimum']) && $valor < $regla['minimum']) {
            $errores[] = "El campo {$ruta} debe ser mayor o igual a {$regla['minimum']}.";
        }
    }

    private function detectarTipo(mixed $valor): string
    {
        return match (true) {
            $valor === null => 'null',
            is_bool($valor) => 'boolean',
            is_int($valor) => 'integer',
            is_float($valor) => 'number',
            is_string($valor) => 'string',
            is_array($valor) && array_is_list($valor) => 'array',
            is_array($valor) => 'object',
            default => gettype($valor),
        };
    }
}
