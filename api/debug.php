<?php
/**
 * Debug endpoint to check environment configuration
 * Access: http://localhost:8000/debug.php
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Load database configuration
require_once __DIR__ . '/db_config.php';

$config = getDbConfig();

$debug = [
    'config_method' => 'Centralized db_config.php',
    'current_dir' => __DIR__,
    'mysql_credentials' => [
        'MYSQL_HOST' => $config['host'],
        'MYSQL_PORT' => $config['port'],
        'MYSQL_DATABASE' => $config['dbname'],
        'MYSQL_USER' => $config['username'],
        'MYSQL_PASSWORD' => !empty($config['password']) ? '***HIDDEN***' : 'NOT SET',
    ],
    'database_test' => 'pending'
];

// Test database connection
try {
    $pdo = getDbConnection();
    
    $debug['database_test'] = 'SUCCESS - Connected to database';
    $debug['database_info'] = [
        'server_version' => $pdo->getAttribute(PDO::ATTR_SERVER_VERSION),
        'connection_status' => $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS)
    ];
    
} catch (Exception $e) {
    $debug['database_test'] = 'FAILED';
    $debug['database_error'] = $e->getMessage();
}

echo json_encode($debug, JSON_PRETTY_PRINT);
?>
