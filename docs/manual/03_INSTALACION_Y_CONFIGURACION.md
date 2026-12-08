# 3. Instalación y Configuración Local

Sigue estos pasos para instalar y ejecutar el proyecto en tu máquina local.

---

## 3.1 Requisitos Previos

- **PHP 8.1 o superior** con las extensiones:
  - `pdo_mysql`
  - `json`
  - `dom` (para exportación XML)
- **MySQL 8.0+** o **MariaDB 10.4+** (con soporte para tipo de dato `JSON` y funciones `JSON_EXTRACT` / `JSON_CONTAINS`).
- **Git** para clonar el repositorio.

---

## 3.2 Clonar el Repositorio

```bash
git clone https://github.com/JosGRM21/archivo-digital-multimedia.git
cd archivo-digital-multimedia
```

---

## 3.3 Configurar la Conexión a la Base de Datos

El sistema admite configuración mediante archivo `.env` (recomendado) o mediante `config/database.php`.

### Opción A: Usando `.env` (Recomendado)
Copia `.env.example` a `.env` y ajusta tus credenciales locales:

```bash
cp .env.example .env
```

Contenido de `.env`:
```ini
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=archivo_digital
DB_USER=root
DB_PASS=
DB_CHARSET=utf8mb4
```

### Opción B: Usando `config/database.php`
Copia `config/database.example.php` a `config/database.php` y edita los valores del arreglo retornado:

```bash
cp config/database.example.php config/database.php
```

---

## 3.4 Crear la Base de Datos e Importar Scripts SQL

1. Crea la base de datos en MySQL/MariaDB (si aún no existe):
   ```sql
   CREATE DATABASE archivo_digital CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Importa el esquema de tablas y los datos semilla:
   ```bash
   mysql -u root -p archivo_digital < sql/01_schema.sql
   mysql -u root -p archivo_digital < sql/02_seed.sql
   ```

*(En Windows PowerShell puedes usar `Get-Content sql/01_schema.sql | mysql -u root -p archivo_digital` o importarlos desde phpMyAdmin / MySQL Workbench).*

---

## 3.5 Verificar con las Pruebas Automatizadas

Ejecuta la suite de pruebas desde la raíz del proyecto:

```bash
php tests/run_tests.php
```

Si la configuración es correcta, verás el resumen de pruebas aprobadas para validación JSON, persistencia, consultas y exportación.

---

## 3.6 Levantar el Servidor Web Local

Inicia el servidor embebido de PHP apuntando a la carpeta `public/`:

```bash
php -S localhost:8000 -t public
```

Luego abre en tu navegador:
- **Catálogo e Ingesta:** `http://localhost:8000`
- **Exportación JSON:** `http://localhost:8000/exportar.php?formato=json`
- **Exportación XML:** `http://localhost:8000/exportar.php?formato=xml`
