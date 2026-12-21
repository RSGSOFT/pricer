<?php

namespace App\Services\Frontol;

use PDO;
use RuntimeException;

/**
 * Thin read-only PDO wrapper around the Frontol Firebird database.
 *
 * Laravel 8 has no Firebird driver, so we use plain PDO (pdo_firebird).
 */
class FrontolConnection
{
    /** @var array */
    private $config;

    /** @var PDO|null */
    private $pdo;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function pdo(): PDO
    {
        if ($this->pdo) {
            return $this->pdo;
        }

        if (!extension_loaded('pdo_firebird')) {
            throw new RuntimeException(
                'PHP extension pdo_firebird is not loaded. Enable "extension = pdo_firebird" in php.ini.'
            );
        }

        if (empty($this->config['database'])) {
            throw new RuntimeException('The path to MAIN.GDB is not set. Enter it on the /settings page.');
        }

        $dsn = sprintf(
            'firebird:dbname=%s/%s:%s;charset=%s',
            $this->config['host'],
            $this->config['port'],
            $this->config['database'],
            $this->config['charset']
        );

        $this->pdo = new PDO($dsn, $this->config['username'], $this->config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_CASE => PDO::CASE_LOWER,
        ]);

        return $this->pdo;
    }

    /**
     * Run a SELECT and return all rows as arrays with lower-case keys.
     */
    public function select(string $sql, array $bindings = []): array
    {
        $stmt = $this->pdo()->prepare($sql);
        foreach (array_values($bindings) as $i => $value) {
            // execute($bindings) would send numbers as text, which Firebird 2.1 rejects.
            $stmt->bindValue($i + 1, $this->encodeIn($value), is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll();
        $stmt->closeCursor();

        return array_map(function (array $row) {
            return array_map([$this, 'decodeOut'], $row);
        }, $rows);
    }

    public function selectOne(string $sql, array $bindings = []): ?array
    {
        $rows = $this->select($sql, $bindings);

        return $rows[0] ?? null;
    }

    private function needsConversion(): bool
    {
        return strtoupper($this->config['charset']) !== 'UTF8';
    }

    private function encodeIn($value)
    {
        if (is_string($value) && $this->needsConversion()) {
            return mb_convert_encoding($value, 'Windows-1251', 'UTF-8');
        }

        return $value;
    }

    private function decodeOut($value)
    {
        if (is_string($value)) {
            if ($this->needsConversion()) {
                $value = mb_convert_encoding($value, 'UTF-8', 'Windows-1251');
            }

            // Firebird CHAR columns are space padded.
            return rtrim($value);
        }

        return $value;
    }
}
