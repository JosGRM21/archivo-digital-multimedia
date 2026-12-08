<?php
return [
    'host' => getenv('DB_HOST') !== false ? getenv('DB_HOST') : '127.0.0.1',
    'port' => getenv('DB_PORT') !== false ? (int) getenv('DB_PORT') : 3306,
    'dbname' => getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'archivo_digital',
    'username' => getenv('DB_USER') !== false ? getenv('DB_USER') : 'root',
    'password' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    'charset' => getenv('DB_CHARSET') !== false ? getenv('DB_CHARSET') : 'utf8mb4',
];
