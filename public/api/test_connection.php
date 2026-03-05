<?php

require_once dirname(__DIR__, 2) . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true) ?? [];

try {
    $type = $input['type'] ?? 'local'; // 'local' or 'wp'
    
    if ($type === 'local') {
        // Test local database connection
        $host = $input['host'] ?? 'localhost';
        $dbname = $input['dbname'] ?? 'blog_scraper';
        $username = $input['username'] ?? 'root';
        $password = $input['password'] ?? '';
        $charset = $input['charset'] ?? 'utf8mb4';
        
        $dsn = "mysql:host={$host};dbname={$dbname};charset={$charset}";
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        
        // Test query
        $stmt = $pdo->query("SELECT 1");
        $result = $stmt->fetch();
        
        echo json_encode([
            'success' => true,
            'message' => 'Konekcija uspešna!',
            'server_info' => $pdo->getAttribute(PDO::ATTR_SERVER_INFO) ?? 'Connected'
        ], JSON_UNESCAPED_UNICODE);
        
    } elseif ($type === 'wp') {
        // Test WordPress database connection
        $host = $input['host'] ?? 'localhost';
        $dbname = $input['dbname'] ?? '';
        $username = $input['username'] ?? 'root';
        $password = $input['password'] ?? '';
        $charset = $input['charset'] ?? 'utf8mb4';
        
        if (empty($dbname)) {
            throw new \RuntimeException('Database name je obavezan');
        }
        
        $dsn = "mysql:host={$host};dbname={$dbname};charset={$charset}";
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        
        // Test query - check if wp_posts table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'wp_posts'");
        $hasWpTable = $stmt->rowCount() > 0;
        
        echo json_encode([
            'success' => true,
            'message' => 'Konekcija uspešna!' . ($hasWpTable ? ' (wp_posts tabela pronađena)' : ' (wp_posts tabela nije pronađena)'),
            'has_wp_table' => $hasWpTable,
            'server_info' => $pdo->getAttribute(PDO::ATTR_SERVER_INFO) ?? 'Connected'
        ], JSON_UNESCAPED_UNICODE);
        
    } else {
        throw new \RuntimeException('Nepoznat tip konekcije');
    }
    
} catch (\PDOException $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Greška pri konekciji: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Greška: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
