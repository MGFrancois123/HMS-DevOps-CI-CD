<?php
declare(strict_types=1);

function hms_db(): PDO|HmsTursoDatabase
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }
    if ($connection instanceof HmsTursoDatabase) {
        return $connection;
    }

    $tursoUrl = getenv('TURSO_URL') ?: '';
    $tursoAuthToken = getenv('TURSO_AUTH_TOKEN') ?: '';
    if (($tursoUrl === '') !== ($tursoAuthToken === '')) {
        throw new PDOException('Both TURSO_URL and TURSO_AUTH_TOKEN must be configured.');
    }
    if ($tursoUrl !== '') {
        require_once __DIR__ . '/turso_database.php';
        $connection = hms_turso_db($tursoUrl, $tursoAuthToken);
        return $connection;
    }

    $databasePath = getenv('HMS_DB_PATH') ?: __DIR__ . '/../var/hms.sqlite';
    if ($databasePath !== ':memory:') {
        $directory = dirname($databasePath);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create the SQLite database directory.');
        }
    }

    $connection = new PDO(
        'sqlite:' . $databasePath,
        null,
        null,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $connection->exec('PRAGMA foreign_keys = ON');
    $connection->exec('PRAGMA busy_timeout = 5000');

    $version = (int) $connection->query('PRAGMA user_version')->fetchColumn();
    if ($version > 1) {
        throw new RuntimeException('The HMS SQLite database version is newer than this application supports.');
    }
    if ($version === 0) {
        $objectCount = (int) $connection->query(
            "SELECT COUNT(*) FROM sqlite_master WHERE name NOT LIKE 'sqlite_%'"
        )->fetchColumn();
        if ($objectCount !== 0) {
            throw new RuntimeException('The SQLite database is not an initialized HMS database; refusing to modify it.');
        }

        $migrationPath = __DIR__ . '/../database/migrations/001_initial_schema.sql';
        $migration = file_get_contents($migrationPath);
        if ($migration === false) {
            throw new RuntimeException('Unable to read the HMS SQLite schema and seed data.');
        }

        $connection->beginTransaction();
        try {
            $connection->exec($migration);
            $connection->exec('PRAGMA user_version = 1');
            $connection->commit();
        } catch (Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $exception;
        }
    }

    return $connection;
}
