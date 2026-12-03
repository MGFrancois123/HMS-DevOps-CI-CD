<?php
declare(strict_types=1);

function hms_db(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $host = getenv('HMS_DB_HOST') ?: '127.0.0.1';
    $port = getenv('HMS_DB_PORT') ?: '3306';
    $username = getenv('HMS_DB_USER') ?: 'root';
    $password = getenv('HMS_DB_PASSWORD') ?: '';
    $database = 'hms_db';

    $connection = new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    if ($connection->query('SELECT DATABASE()')->fetchColumn() !== $database) {
        throw new RuntimeException('HMS database isolation check failed.');
    }

    return $connection;
}
