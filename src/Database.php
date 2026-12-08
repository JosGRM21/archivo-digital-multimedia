<?php
declare(strict_types=1);

class Database
{
    public static function getConnection(?array $config = null): PDO
    {
        self::cargarEnv(__DIR__ . '/../.env');

        if ($config === null) {
            $configFile = __DIR__ . '/../config/database.php';
            $config = is_file($configFile) ? (array) require $configFile : [];
        }

        $host = (string) ($config['host'] ?? self::env('DB_HOST', '127.0.0.1'));
        $port = (int) ($config['port'] ?? self::env('DB_PORT', '3306'));
        $dbname = (string) ($config['dbname'] ?? self::env('DB_NAME', 'archivo_digital'));
        $charset = (string) ($config['charset'] ?? self::env('DB_CHARSET', 'utf8mb4'));
        $username = (string) ($config['username'] ?? self::env('DB_USER', 'root'));
        $password = (string) ($config['password'] ?? self::env('DB_PASS', ''));

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $dbname, $charset);

        return new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    private static function env(string $clave, string $default): string
    {
        $valor = getenv($clave);
        return $valor !== false ? $valor : $default;
    }

    private static function cargarEnv(string $rutaEnv): void
    {
        if (!is_file($rutaEnv)) {
            return;
        }

        $lineas = file($rutaEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lineas === false) {
            return;
        }

        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '' || str_starts_with($linea, '#') || !str_contains($linea, '=')) {
                continue;
            }

            [$clave, $valor] = explode('=', $linea, 2);
            $clave = trim($clave);
            $valor = trim($valor, " \t\n\r\0\x0B\"'");

            if ($clave !== '' && getenv($clave) === false) {
                putenv("{$clave}={$valor}");
                $_ENV[$clave] = $valor;
            }
        }
    }
}
