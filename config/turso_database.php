<?php
declare(strict_types=1);

use Libsql\Connection;
use Libsql\Database;
use Libsql\LibsqlException;
use Libsql\Transaction;

final class HmsTursoDatabase
{
    private Database $database;
    private Connection $connection;
    private ?Transaction $transaction = null;

    public function __construct(string $url, string $authToken, ?Database $database = null)
    {
        $this->database = $database ?? new Database(url: $url, authToken: $authToken);
        $this->connection = $this->database->connect();
    }

    public function __destruct()
    {
        unset($this->connection);
        unset($this->database);
    }

    public function prepare(string $sql): HmsTursoStatement
    {
        try {
            $executor = $this->transaction ?? $this->connection;
            return new HmsTursoStatement($executor->prepare($sql), $sql);
        } catch (LibsqlException $exception) {
            throw new PDOException($exception->getMessage(), 0, $exception);
        }
    }

    public function query(string $sql): HmsTursoStatement
    {
        $statement = $this->prepare($sql);
        $statement->execute();
        return $statement;
    }

    public function exec(string $sql): int
    {
        try {
            $executor = $this->transaction ?? $this->connection;
            return $executor->execute($sql);
        } catch (LibsqlException $exception) {
            throw new PDOException($exception->getMessage(), 0, $exception);
        }
    }

    public function executeBatch(string $sql): void
    {
        try {
            $this->connection->executeBatch($sql);
        } catch (LibsqlException $exception) {
            throw new PDOException($exception->getMessage(), 0, $exception);
        }
    }

    public function beginTransaction(): bool
    {
        if ($this->transaction !== null) {
            throw new PDOException('A transaction is already active.');
        }
        try {
            $this->transaction = $this->connection->transaction();
            return true;
        } catch (LibsqlException $exception) {
            throw new PDOException($exception->getMessage(), 0, $exception);
        }
    }

    public function inTransaction(): bool
    {
        return $this->transaction !== null;
    }

    public function commit(): bool
    {
        if ($this->transaction === null) {
            throw new PDOException('No transaction is active.');
        }
        try {
            $this->transaction->commit();
            $this->transaction = null;
            return true;
        } catch (LibsqlException $exception) {
            throw new PDOException($exception->getMessage(), 0, $exception);
        }
    }

    public function rollBack(): bool
    {
        if ($this->transaction === null) {
            throw new PDOException('No transaction is active.');
        }
        try {
            $this->transaction->rollback();
            $this->transaction = null;
            return true;
        } catch (LibsqlException $exception) {
            throw new PDOException($exception->getMessage(), 0, $exception);
        }
    }

    public function lastInsertId(): string
    {
        try {
            return (string) $this->connection->lastInsertId();
        } catch (LibsqlException $exception) {
            throw new PDOException($exception->getMessage(), 0, $exception);
        }
    }
}

final class HmsTursoStatement
{
    private array $rows = [];
    private int $cursor = 0;
    private int $affectedRows = 0;

    public function __construct(
        private \Libsql\Statement $statement,
        private string $sql
    ) {
    }

    public function execute(?array $parameters = null): bool
    {
        $bound = [];
        foreach ($parameters ?? [] as $key => $value) {
            $bound[is_string($key) && !str_starts_with($key, ':') ? ':' . $key : $key] = $value;
        }

        try {
            $this->statement->bind($bound);
            if (
                preg_match('/^\s*(SELECT|PRAGMA|EXPLAIN|WITH)\b/i', $this->sql) === 1
                || preg_match('/\bRETURNING\b/i', $this->sql) === 1
            ) {
                $this->rows = $this->statement->query()->fetchArray();
                $this->affectedRows = 0;
            } else {
                $this->affectedRows = $this->statement->execute();
                $this->rows = [];
            }
            $this->cursor = 0;
            $this->statement->reset();
            return true;
        } catch (LibsqlException $exception) {
            $this->statement->reset();
            throw new PDOException($exception->getMessage(), 0, $exception);
        }
    }

    public function fetch(): array|false
    {
        if (!array_key_exists($this->cursor, $this->rows)) {
            return false;
        }
        return $this->rows[$this->cursor++];
    }

    public function fetchAll(): array
    {
        $rows = array_slice($this->rows, $this->cursor);
        $this->cursor = count($this->rows);
        return $rows;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        $row = $this->fetch();
        if ($row === false) {
            return false;
        }
        $values = array_values($row);
        return array_key_exists($column, $values) ? $values[$column] : false;
    }

    public function closeCursor(): bool
    {
        $this->cursor = count($this->rows);
        return true;
    }

    public function rowCount(): int
    {
        return $this->affectedRows;
    }
}

function hms_turso_db(string $url, string $authToken): HmsTursoDatabase
{
    static $connection = null;
    if ($connection instanceof HmsTursoDatabase) {
        return $connection;
    }

    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new PDOException('Turso is configured, but Composer dependencies are missing.');
    }
    require_once $autoload;

    try {
        $connection = new HmsTursoDatabase($url, $authToken);
        $hasSchema = $connection->query(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'admin_users'"
        )->fetchColumn();

        if (!$hasSchema) {
            $migrationPath = __DIR__ . '/../database/migrations/001_initial_schema.sql';
            $migration = file_get_contents($migrationPath);
            if ($migration === false) {
                throw new PDOException('Unable to read the HMS SQLite schema and seed data.');
            }
            $connection->executeBatch($migration);
        }
    } catch (LibsqlException $exception) {
        throw new PDOException($exception->getMessage(), 0, $exception);
    }

    return $connection;
}
