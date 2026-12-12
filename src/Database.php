<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Zarządza połączeniem PDO z bazą danych PostgreSQL na podstawie zmiennych środowiskowych.
 */
final class Database
{
    private string $host;
    private int $port;
    private string $database;
    private string $username;
    private string $password;
    private ?PDO $connection = null;

    public function __construct(
        ?string $host = null,
        ?int $port = null,
        ?string $database = null,
        ?string $username = null,
        ?string $password = null,
    ) {
        $this->host = $host ?? $this->readEnv('POSTGRES_HOST', 'db');
        $this->port = $port ?? $this->readPortEnv('POSTGRES_PORT', 5432);
        $this->database = $database ?? $this->readEnv('POSTGRES_DB');
        $this->username = $username ?? $this->readEnv('POSTGRES_USER');
        $this->password = $password ?? $this->readEnv('POSTGRES_PASSWORD');
    }

    /**
     * Tworzy lub zwraca aktywne połączenie PDO z bazą PostgreSQL.
     */
    public function connect(): PDO
    {
        if ($this->connection !== null) {
            return $this->connection;
        }

        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;sslmode=prefer',
            $this->host,
            $this->port,
            $this->database,
        );

        try {
            $this->connection = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            return $this->connection;
        } catch (PDOException $exception) {
            throw new RuntimeException(
                'Nie udało się połączyć z bazą danych.',
                0,
                $exception,
            );
        }
    }

    private function readEnv(string $key, ?string $default = null): string
    {
        $value = $_ENV[$key] ?? getenv($key);

        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }

        if ($default !== null) {
            return $default;
        }

        throw new RuntimeException(sprintf('Brak wymaganej zmiennej środowiskowej: %s.', $key));
    }

    private function readPortEnv(string $key, int $default): int
    {
        $rawPort = $this->readEnv($key, (string) $default);

        if (!ctype_digit($rawPort)) {
            throw new RuntimeException(sprintf('Nieprawidłowa wartość portu w zmiennej: %s.', $key));
        }

        $port = (int) $rawPort;
        if ($port < 1 || $port > 65535) {
            throw new RuntimeException(sprintf('Port poza zakresem 1–65535 w zmiennej: %s.', $key));
        }

        return $port;
    }
}
