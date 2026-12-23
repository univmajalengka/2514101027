<?php
declare(strict_types=1);

function database(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $settings = [
        'host' => getenv('PICTNIQ_DB_HOST') ?: '127.0.0.1',
        'database' => getenv('PICTNIQ_DB_NAME') ?: 'pictniq_capstone',
        'username' => getenv('PICTNIQ_DB_USER') ?: 'root',
        'password' => getenv('PICTNIQ_DB_PASSWORD') ?: '',
    ];

    $localConfig = __DIR__ . '/db.config.php';
    if (is_file($localConfig)) {
        $privateSettings = require $localConfig;
        if (is_array($privateSettings)) {
            $settings = array_replace($settings, $privateSettings);
        }
    }

    $dsn = "mysql:host={$settings['host']};dbname={$settings['database']};charset=utf8mb4";

    $connection = new PDO($dsn, $settings['username'], $settings['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $connection;
}
