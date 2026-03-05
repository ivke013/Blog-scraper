<?php

namespace BlogScraper\Db;

use PDO;

class LocalDb
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            // First, try to get settings from database (using default config)
            $config = require dirname(__DIR__, 2) . '/config/database.php';
            $c = $config['local'];
            
            // Try to get settings from database
            try {
                $tempDsn = "mysql:host={$c['host']};dbname={$c['dbname']};charset={$c['charset']}";
                $tempPdo = new PDO($tempDsn, $c['username'], $c['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                
                // Check if settings table exists and has database settings
                $stmt = $tempPdo->query("SELECT `key`, `value` FROM settings WHERE `key` IN ('local_db_host', 'local_db_name', 'local_db_username', 'local_db_password', 'local_db_charset')");
                $settings = $stmt->fetchAll();
                
                if (!empty($settings)) {
                    $dbSettings = [];
                    foreach ($settings as $row) {
                        $dbSettings[$row['key']] = $row['value'];
                    }
                    
                    // Use settings from database if all required fields are present
                    if (!empty($dbSettings['local_db_host']) && !empty($dbSettings['local_db_name'])) {
                        $c = [
                            'host' => $dbSettings['local_db_host'] ?? $c['host'],
                            'dbname' => $dbSettings['local_db_name'] ?? $c['dbname'],
                            'username' => $dbSettings['local_db_username'] ?? $c['username'],
                            'password' => $dbSettings['local_db_password'] ?? $c['password'],
                            'charset' => $dbSettings['local_db_charset'] ?? $c['charset'],
                        ];
                    }
                }
            } catch (\Exception $e) {
                // If we can't connect or read settings, use default config
                // This is fine for initial setup
            }
            
            // Create connection with final config
            $dsn = "mysql:host={$c['host']};dbname={$c['dbname']};charset={$c['charset']}";
            self::$pdo = new PDO($dsn, $c['username'], $c['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }
        return self::$pdo;
    }
    
    /**
     * Reset connection - useful when database settings change
     */
    public static function resetConnection(): void
    {
        self::$pdo = null;
    }
}
