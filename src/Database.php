<?php
namespace Src;

use PDO, PDOException;

class Database {
    private $pdo;

    public function __construct(array $config) {
        $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ];
        try {
            $this->pdo = new PDO($dsn, $config['user'], $config['pass'], $options);
        } catch (PDOException $e) {
            throw new \RuntimeException('DB connection error: ' . $e->getMessage());
        }
    }

    public function getPdo(): PDO {
        return $this->pdo;
    }

    public function beginTransaction() {
        $this->pdo->beginTransaction();
    }
    public function commit() {
        $this->pdo->commit();
    }
    public function rollBack() {
        $this->pdo->rollBack();
    }

    public function migrate(string $sqlFile): bool {
        $sql = file_get_contents($sqlFile);
        return $this->pdo->exec($sql) !== false;
    }
}