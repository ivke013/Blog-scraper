<?php

namespace BlogScraper\Db;

use PDO;

class WpDb
{
    private static ?PDO $pdo = null;
    private static array $sourceConnections = [];

    public static function getConnection(?array $sourceConfig = null): PDO
    {
        // If source has custom DB config, use it
        if ($sourceConfig !== null && isset($sourceConfig['wp_db'])) {
            $dbConfig = $sourceConfig['wp_db'];
            $sourceId = $sourceConfig['id'] ?? 'custom';
            
            if (!isset(self::$sourceConnections[$sourceId])) {
                $c = $dbConfig;
                $dsn = "mysql:host={$c['host']};dbname={$c['dbname']};charset=" . ($c['charset'] ?? 'utf8mb4');
                self::$sourceConnections[$sourceId] = new PDO($dsn, $c['username'], $c['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
            }
            return self::$sourceConnections[$sourceId];
        }

        // Default connection
        if (self::$pdo === null) {
            $config = require dirname(__DIR__, 2) . '/config/database.php';
            $c = $config['wp'];
            $dsn = "mysql:host={$c['host']};dbname={$c['dbname']};charset={$c['charset']}";
            self::$pdo = new PDO($dsn, $c['username'], $c['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }
        return self::$pdo;
    }
}
