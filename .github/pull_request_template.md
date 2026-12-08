## Descripción
Explica brevemente qué resuelve este PR y qué componentes toca.

## Issue relacionado
Closes #

## Tipo de cambio
- [ ] Nueva funcionalidad (`feat`)
- [ ] Corrección de error (`fix`)
- [ ] Pruebas (`test`)
- [ ] Documentación (`docs`)

## Cómo se probó
- [ ] Autoverificación local ejecutada sin errores ni warnings
- [ ] `php tests/run_tests.php` pasó (cuando aplique)

## Checklist de calidad (Definition of Done)
- [ ] Usa sentencias preparadas PDO (cero SQL concatenado)
- [ ] Usa `JSON_THROW_ON_ERROR` y operador `??` para opcionales
- [ ] Escapa toda salida HTML con `e()` (`htmlspecialchars`)
- [ ] No incluye `config/database.php`, contraseñas ni datos personales reales
- [ ] Comprendo cada línea cambiada y puedo defenderla en vivo
