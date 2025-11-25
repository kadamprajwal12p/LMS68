<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/db_config.php';

$result = [
    'timestamp' => date('Y-m-d H:i:s'),
    'config_method' => 'Centralized db_config.php',
    'connection_test' => null,
    'error' => null
];

// Get configuration from centralized config
$config = getDbConfig();

$result['config'] = [
    'host' => $config['host'],
    'database' => $config['dbname'],
    'username' => $config['username'],
    'password_set' => !empty($config['password'])
];

// Test connection with timeout
$start = microtime(true);
try {
    $pdo = getDbConnection();
    
    $result['connection_test'] = 'SUCCESS';
    $result['connection_time'] = round((microtime(true) - $start) * 1000, 2) . ' ms';
    
    // Test query
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    $result['user_count'] = $count['count'];
    
} catch (PDOException $e) {
    $result['connection_test'] = 'FAILED';
    $result['connection_time'] = round((microtime(true) - $start) * 1000, 2) . ' ms';
    $result['error'] = $e->getMessage();
    $result['error_code'] = $e->getCode();
} catch (Exception $e) {
    $result['connection_test'] = 'FAILED';
    $result['error'] = $e->getMessage();
}

echo json_encode($result, JSON_PRETTY_PRINT);
