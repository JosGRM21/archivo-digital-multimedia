# Guía de Contribución y Flujo de Trabajo — Equipo 5

Este repositorio sigue **GitHub Flow** con revisión cruzada obligatoria para garantizar calidad, seguridad y comprensión colectiva del código.

---

## 1. Reglas de Ramas y Commits

- **`main` está protegida:** Nunca hagas `git push` directo a `main`.
- **Crea una rama por cada Issue** desde `main` actualizado:
  ```bash
  git switch main
  git pull origin main
  git switch -c feat/nombre-corto
  ```
- **Prefijos de ramas:** `feat/` (funcionalidad), `fix/` (error o seguridad), `test/` (pruebas), `docs/` (documentación).
- **Formato de commits (*Conventional Commits*):**
  - `feat(alcance): descripcion corta`
  - `fix(alcance): descripcion corta`
  - `test(alcance): descripcion corta`
  - `docs(alcance): descripcion corta`

---

## 2. Matriz de Revisión Cruzada (Pull Requests)

Al terminar un Issue, abre un Pull Request hacia `main`, incluye **`Closes #<numero_del_issue>`** en la descripción y asigna al revisor asignado en el Issue correspondiente.

---

## 3. Definition of Done (Checklist Obligatorio antes de Merge)

Ningún Pull Request se fusiona en `main` si no cumple todos estos puntos:

- [ ] Respeta los contratos de clases, rutas y esquemas definidos en `docs/diseno_inicial/`.
- [ ] Cero dependencias externas (funciona en PHP 8.1+ nativo vía `src/bootstrap.php`).
- [ ] **Seguridad SQL:** 100% sentencias preparadas con PDO (cero concatenación de variables).
- [ ] **JSON defensivo:** Decodificación y codificación con `JSON_THROW_ON_ERROR` y lectura segura de opcionales con `??`.
- [ ] **Seguridad HTML/XML:** Salidas HTML escapadas con `HtmlHelper::e()` (`htmlspecialchars`); XML generado con `DOMDocument::createTextNode()`.
- [ ] **Cero secretos:** Sin `config/database.php`, contraseñas reales ni datos personales.
- [ ] El autor ejecutó su autoverificación local sin errores ni *warnings* y el revisor comprende el código.
